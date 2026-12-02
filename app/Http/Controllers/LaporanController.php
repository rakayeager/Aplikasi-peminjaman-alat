<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $tglMulai = $request->input('tgl_mulai');
        $tglSelesai = $request->input('tgl_selesai');
        $status = $request->input('status', 'semua');

        $query = DB::table('v_laporan_peminjaman as v')
            ->join('peminjaman as p', 'v.id_peminjaman', '=', 'p.id_peminjaman')
            ->select('v.*', 'p.catatan');

        if ($tglMulai) {
            $query->whereDate('v.tgl_pinjam', '>=', $tglMulai);
        }

        if ($tglSelesai) {
            $query->whereDate('v.tgl_pinjam', '<=', $tglSelesai);
        }

        if ($status && $status !== 'semua') {
            $query->where('v.status', $status);
        }

        $laporan = $query->orderByDesc('v.id_peminjaman')->get();

        $totalTransaksi = $laporan->count();
        $totalUnit = $laporan->sum('jumlah');
        $totalDikembalikan = $laporan->where('status', 'dikembalikan')->count();
        $totalDenda = $laporan->sum('denda');

        $backupDir = storage_path('app/backups');
        $backups = [];
        if (File::exists($backupDir)) {
            $files = File::files($backupDir);
            usort($files, fn($a, $b) => $b->getMTime() <=> $a->getMTime());
            foreach ($files as $f) {
                if (strtolower($f->getExtension()) === 'sql') {
                    $backups[] = [
                        'name' => $f->getFilename(),
                        'size' => $f->getSize(),
                        'modified' => date('Y-m-d H:i:s', $f->getMTime()),
                    ];
                }
            }
        }

        return view('laporan.index', compact(
            'laporan', 'tglMulai', 'tglSelesai', 'status',
            'totalTransaksi', 'totalUnit', 'totalDikembalikan', 'totalDenda', 'backups'
        ));
    }

    public function downloadSql(): StreamedResponse
    {
        $sql = $this->generateSqlDump();
        $filename = 'backup_' . config('database.connections.mysql.database', 'db_peminjaman_alat') . '_' . date('Y-m-d_His') . '.sql';

        return response()->streamDownload(function () use ($sql) {
            echo $sql;
        }, $filename, [
            'Content-Type' => 'application/sql; charset=UTF-8',
        ]);
    }

    public function backupServer()
    {
        $dir = storage_path('app/backups');
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $filename = 'backup_' . date('Y-m-d_His') . '.sql';
        File::put($dir . DIRECTORY_SEPARATOR . $filename, $this->generateSqlDump());

        return back()->with('success', "Backup database berhasil disimpan di server: {$filename}");
    }

    public function downloadBackupFile(string $filename)
    {
        $safeName = basename($filename);
        $path = storage_path('app/backups/' . $safeName);

        if (! File::exists($path)) {
            return back()->with('error', 'File backup tidak ditemukan.');
        }

        return response()->download($path, $safeName, [
            'Content-Type' => 'application/sql; charset=UTF-8',
        ]);
    }

    public function restoreSql(Request $request)
    {
        $request->validate([
            'sql_file' => 'nullable|file|max:20480',
            'server_backup' => 'nullable|string',
        ]);

        $sqlContent = null;

        if ($request->hasFile('sql_file')) {
            $ext = strtolower($request->file('sql_file')->getClientOriginalExtension());
            if ($ext !== 'sql') {
                return back()->with('error', 'File restore harus berformat .sql');
            }
            $sqlContent = File::get($request->file('sql_file')->getRealPath());
        } elseif ($request->filled('server_backup')) {
            $safeName = basename($request->server_backup);
            $path = storage_path('app/backups/' . $safeName);
            if (! File::exists($path)) {
                return back()->with('error', 'File backup server tidak ditemukan.');
            }
            $sqlContent = File::get($path);
        } else {
            return back()->with('error', 'Pilih file .sql untuk di-restore.');
        }

        if (empty(trim((string) $sqlContent))) {
            return back()->with('error', 'File SQL kosong.');
        }

        try {
            $this->executeSqlRestore($sqlContent);
            return back()->with('success', 'Database berhasil di-restore dari file SQL!');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal restore SQL: ' . $e->getMessage());
        }
    }

    public function deleteAll(Request $request)
    {
        $request->validate([
            'konfirmasi' => 'required|in:HAPUS',
        ], [
            'konfirmasi.in' => 'Ketik HAPUS dengan huruf kapital untuk mengonfirmasi penghapusan seluruh data.',
        ]);

        try {
            $currentAdminId = Auth::id();

            DB::statement('SET FOREIGN_KEY_CHECKS = 0');
            DB::table('pengembalian')->truncate();
            DB::table('peminjaman')->truncate();
            DB::table('log_aktivitas')->truncate();
            DB::table('alat')->truncate();
            DB::table('kategori')->truncate();
            DB::table('users')->where('id_user', '!=', $currentAdminId)->delete();
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');

            session()->forget('keranjang_peminjaman');

            return back()->with('success', 'Seluruh data transaksi, alat, kategori, log, dan akun non-admin berhasil dihapus.');
        } catch (\Throwable $e) {
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            return back()->with('error', 'Gagal menghapus data: ' . $e->getMessage());
        }
    }

    private function generateSqlDump(): string
    {
        $cfg = config('database.connections.mysql');
        $dbName = $cfg['database'];
        $host = $cfg['host'] ?? '127.0.0.1';
        $port = $cfg['port'] ?? '3306';
        $user = $cfg['username'] ?? 'root';
        $pass = $cfg['password'] ?? '';

        $mysqldumpBin = $this->findMysqlBinary('mysqldump');
        if ($mysqldumpBin) {
            $cmd = sprintf(
                '%s --host=%s --port=%s --user=%s %s --routines --triggers --single-transaction --add-drop-table %s',
                escapeshellarg($mysqldumpBin),
                escapeshellarg($host),
                escapeshellarg((string) $port),
                escapeshellarg($user),
                $pass !== '' ? '--password=' . escapeshellarg($pass) : '',
                escapeshellarg($dbName)
            );

            $descriptors = [
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];
            $proc = proc_open($cmd, $descriptors, $pipes);
            if (is_resource($proc)) {
                $stdout = stream_get_contents($pipes[1]);
                $stderr = stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                $exitCode = proc_close($proc);

                if ($exitCode === 0 && ! empty(trim($stdout))) {
                    return $stdout;
                }
            }
        }

        // Fallback pure-PHP PDO exporter
        $pdo = DB::connection()->getPdo();
        $out = "-- Backup Database {$dbName}\n-- Generated at " . date('Y-m-d H:i:s') . "\n\nSET FOREIGN_KEY_CHECKS=0;\n\n";

        $tables = ['users', 'kategori', 'alat', 'peminjaman', 'pengembalian', 'log_aktivitas'];
        foreach ($tables as $table) {
            $createRes = DB::select("SHOW CREATE TABLE `{$table}`");
            if (! empty($createRes)) {
                $rowArr = (array) $createRes[0];
                $createSql = $rowArr['Create Table'] ?? '';
                $out .= "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n";
            }

            $rows = DB::table($table)->get();
            foreach ($rows as $row) {
                $arr = (array) $row;
                $cols = implode('`, `', array_keys($arr));
                $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($arr));
                $out .= "INSERT INTO `{$table}` (`{$cols}`) VALUES (" . implode(', ', $vals) . ");\n";
            }
            $out .= "\n";
        }

        $out .= "SET FOREIGN_KEY_CHECKS=1;\n";
        return $out;
    }

    private function executeSqlRestore(string $sqlContent): void
    {
        $cfg = config('database.connections.mysql');
        $dbName = $cfg['database'];
        $host = $cfg['host'] ?? '127.0.0.1';
        $port = $cfg['port'] ?? '3306';
        $user = $cfg['username'] ?? 'root';
        $pass = $cfg['password'] ?? '';

        $mysqlBin = $this->findMysqlBinary('mysql');
        if ($mysqlBin) {
            $cmd = sprintf(
                '%s --host=%s --port=%s --user=%s %s %s',
                escapeshellarg($mysqlBin),
                escapeshellarg($host),
                escapeshellarg((string) $port),
                escapeshellarg($user),
                $pass !== '' ? '--password=' . escapeshellarg($pass) : '',
                escapeshellarg($dbName)
            );

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];
            $proc = proc_open($cmd, $descriptors, $pipes);
            if (is_resource($proc)) {
                fwrite($pipes[0], $sqlContent);
                fclose($pipes[0]);
                $stdout = stream_get_contents($pipes[1]);
                $stderr = stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                $exitCode = proc_close($proc);

                if ($exitCode === 0) {
                    return;
                }

                throw new \RuntimeException(trim($stderr ?: $stdout ?: 'mysql restore failed'));
            }
        }

        // Fallback: execute via DB::unprepared
        DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        DB::unprepared($sqlContent);
        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
    }

    private function findMysqlBinary(string $name): ?string
    {
        $ext = PHP_OS_FAMILY === 'Windows' ? '.exe' : '';
        $candidates = [
            "c:\\xampp\\mysql\\bin\\{$name}{$ext}",
            "C:\\xampp\\mysql\\bin\\{$name}{$ext}",
            "/usr/bin/{$name}",
            "/usr/local/bin/{$name}",
        ];

        foreach ($candidates as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        return null;
    }
}
