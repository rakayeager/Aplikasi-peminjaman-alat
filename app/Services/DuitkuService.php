<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class DuitkuService
{
    private string $merchantCode;
    private string $apiKey;
    private string $returnUrl;
    private string $callbackUrl;
    private bool $sandbox;

    public function __construct()
    {
        $cfg = config('services.duitku');
        $this->merchantCode = (string) ($cfg['merchant_code'] ?? '');
        $this->apiKey = (string) ($cfg['api_key'] ?? '');
        $this->returnUrl = (string) ($cfg['return_url'] ?? '');
        $this->callbackUrl = (string) ($cfg['callback_url'] ?? '');
        $this->sandbox = (bool) ($cfg['sandbox'] ?? true);
    }

    public function createTransaction(array $params): array
    {
        $endpoint = $this->sandbox
            ? 'https://sandbox.duitku.com/webapi/api/merchant/v2/inquiry'
            : 'https://passport.duitku.com/webapi/api/merchant/v2/inquiry';

        $merchantOrderId = $params['merchant_order_id'];
        $paymentAmount = (int) $params['amount'];
        $signature = md5($this->merchantCode . $merchantOrderId . $paymentAmount . $this->apiKey);

        $payload = [
            'merchantCode' => $this->merchantCode,
            'paymentAmount' => $paymentAmount,
            'paymentMethod' => $params['duitku_method'],
            'merchantOrderId' => $merchantOrderId,
            'productDetails' => $params['product_details'],
            'additionalParam' => (string) ($params['id_peminjaman'] ?? ''),
            'merchantUserInfo' => $params['customer_name'] ?? 'Peminjam LabRPL',
            'customerVaName' => $params['customer_name'] ?? 'Peminjam LabRPL',
            'email' => $params['email'] ?? 'peminjam@labrpl.sch.id',
            'phoneNumber' => $params['phone'] ?? '081234567890',
            'callbackUrl' => $this->callbackUrl,
            'returnUrl' => $this->returnUrl,
            'signature' => $signature,
            'expiryPeriod' => 60,
        ];

        try {
            $response = Http::timeout(12)
                ->withOptions([
                    'curl' => [
                        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                    ],
                ])
                ->post($endpoint, $payload);
            $data = $response->json() ?? [];

            if ($response->successful() && isset($data['statusCode']) && $data['statusCode'] === '00') {
                return [
                    'ok' => true,
                    'reference' => $data['reference'] ?? null,
                    'payment_url' => $data['paymentUrl'] ?? null,
                    'va_number' => $data['vaNumber'] ?? null,
                    'qr_string' => $data['qrString'] ?? null,
                    'raw' => $data,
                ];
            }

            return [
                'ok' => false,
                'message' => $data['statusMessage'] ?? ($data['Message'] ?? 'Gagal menghubungi Duitku Sandbox.'),
                'raw' => $data,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Koneksi ke Duitku Sandbox gagal: ' . $e->getMessage(),
                'raw' => [],
            ];
        }
    }

    public function checkTransactionStatus(string $merchantOrderId): array
    {
        $endpoint = $this->sandbox
            ? 'https://sandbox.duitku.com/webapi/api/merchant/transactionStatus'
            : 'https://passport.duitku.com/webapi/api/merchant/transactionStatus';

        $signature = md5($this->merchantCode . $merchantOrderId . $this->apiKey);

        try {
            $response = Http::timeout(10)
                ->withOptions([
                    'curl' => [
                        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                    ],
                ])
                ->post($endpoint, [
                'merchantCode' => $this->merchantCode,
                'merchantOrderId' => $merchantOrderId,
                'signature' => $signature,
            ]);

            $data = $response->json() ?? [];
            return [
                'ok' => $response->successful(),
                'status_code' => $data['statusCode'] ?? null,
                'status_message' => $data['statusMessage'] ?? '',
                'raw' => $data,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'status_code' => null,
                'status_message' => $e->getMessage(),
                'raw' => [],
            ];
        }
    }

    public function verifyCallbackSignature(string $merchantCode, string $amount, string $merchantOrderId, string $signature): bool
    {
        $expected = md5($merchantCode . $amount . $merchantOrderId . $this->apiKey);
        return hash_equals($expected, $signature);
    }
}
