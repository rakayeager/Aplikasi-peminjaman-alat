<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('pengembalian')) {
            Schema::table('pengembalian', function (Blueprint $table) {
                if (! Schema::hasColumn('pengembalian', 'metode_pembayaran')) {
                    $table->string('metode_pembayaran', 30)->nullable()->after('denda');
                }
                if (! Schema::hasColumn('pengembalian', 'status_pembayaran')) {
                    $table->string('status_pembayaran', 20)->default('lunas')->after('metode_pembayaran');
                }
                if (! Schema::hasColumn('pengembalian', 'referensi_pembayaran')) {
                    $table->string('referensi_pembayaran', 100)->nullable()->after('status_pembayaran');
                }
            });
        }

        if (! Schema::hasTable('pembayaran_denda')) {
            Schema::create('pembayaran_denda', function (Blueprint $table) {
                $table->increments('id_pembayaran');
                $table->integer('id_peminjaman');
                $table->integer('id_petugas');
                $table->string('merchant_order_id', 80)->unique();
                $table->string('reference', 100)->nullable();
                $table->string('metode', 30); // tunai, transfer, qris
                $table->string('duitku_method', 10)->nullable();
                $table->decimal('jumlah_denda', 10, 2);
                $table->date('tgl_kembali');
                $table->enum('kondisi_kembali', ['baik', 'rusak ringan', 'rusak berat'])->default('baik');
                $table->text('payment_url')->nullable();
                $table->string('va_number', 60)->nullable();
                $table->text('qr_string')->nullable();
                $table->enum('status', ['pending', 'paid', 'failed'])->default('pending');
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('id_peminjaman')->references('id_peminjaman')->on('peminjaman')->onUpdate('cascade')->onDelete('cascade');
                $table->foreign('id_petugas')->references('id_user')->on('users')->onUpdate('cascade')->onDelete('cascade');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('pembayaran_denda');
        if (Schema::hasTable('pengembalian')) {
            Schema::table('pengembalian', function (Blueprint $table) {
                $table->dropColumn(['metode_pembayaran', 'status_pembayaran', 'referensi_pembayaran']);
            });
        }
    }
};
