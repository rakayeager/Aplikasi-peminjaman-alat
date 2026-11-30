<?php

namespace Database\Seeders;

use App\Models\Alat;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $users = [
            [
                'nama_lengkap' => 'Administrator',
                'username' => 'admin',
                'password' => hash('sha256', 'admin123'),
                'role' => 'admin',
                'status' => 'aktif',
            ],
            [
                'nama_lengkap' => 'Budi Petugas',
                'username' => 'petugas1',
                'password' => hash('sha256', 'petugas123'),
                'role' => 'petugas',
                'status' => 'aktif',
            ],
            [
                'nama_lengkap' => 'Siti Aminah',
                'username' => 'siswa1',
                'password' => hash('sha256', 'siswa123'),
                'role' => 'peminjam',
                'status' => 'aktif',
            ],
            [
                'nama_lengkap' => 'Andi Pratama',
                'username' => 'siswa2',
                'password' => hash('sha256', 'siswa123'),
                'role' => 'peminjam',
                'status' => 'aktif',
            ],
        ];

        foreach ($users as $u) {
            User::firstOrCreate(['username' => $u['username']], $u);
        }

        $categories = [
            ['nama_kategori' => 'Komputer', 'deskripsi' => 'Perangkat komputer dan aksesoris'],
            ['nama_kategori' => 'Jaringan', 'deskripsi' => 'Perangkat jaringan komputer'],
            ['nama_kategori' => 'Elektronika', 'deskripsi' => 'Alat ukur dan solder elektronika'],
            ['nama_kategori' => 'Presentasi', 'deskripsi' => 'Perangkat pendukung presentasi'],
        ];

        foreach ($categories as $c) {
            Kategori::firstOrCreate(['nama_kategori' => $c['nama_kategori']], $c);
        }

        $katMap = Kategori::pluck('id_kategori', 'nama_kategori');

        $tools = [
            ['id_kategori' => $katMap['Komputer'], 'kode_alat' => 'ALT-001', 'nama_alat' => 'Laptop Praktik', 'stok' => 10, 'kondisi' => 'baik'],
            ['id_kategori' => $katMap['Komputer'], 'kode_alat' => 'ALT-002', 'nama_alat' => 'Mouse USB', 'stok' => 15, 'kondisi' => 'baik'],
            ['id_kategori' => $katMap['Jaringan'], 'kode_alat' => 'ALT-003', 'nama_alat' => 'Router MikroTik', 'stok' => 5, 'kondisi' => 'baik'],
            ['id_kategori' => $katMap['Jaringan'], 'kode_alat' => 'ALT-004', 'nama_alat' => 'Switch 8 Port', 'stok' => 6, 'kondisi' => 'baik'],
            ['id_kategori' => $katMap['Jaringan'], 'kode_alat' => 'ALT-005', 'nama_alat' => 'Crimping Tool', 'stok' => 8, 'kondisi' => 'baik'],
            ['id_kategori' => $katMap['Elektronika'], 'kode_alat' => 'ALT-006', 'nama_alat' => 'Multimeter Digital', 'stok' => 6, 'kondisi' => 'baik'],
            ['id_kategori' => $katMap['Elektronika'], 'kode_alat' => 'ALT-007', 'nama_alat' => 'Solder Set', 'stok' => 5, 'kondisi' => 'rusak ringan'],
            ['id_kategori' => $katMap['Presentasi'], 'kode_alat' => 'ALT-008', 'nama_alat' => 'Proyektor', 'stok' => 3, 'kondisi' => 'baik'],
            ['id_kategori' => $katMap['Komputer'], 'kode_alat' => 'ALT-009', 'nama_alat' => 'Keyboard USB', 'stok' => 12, 'kondisi' => 'baik'],
        ];

        foreach ($tools as $t) {
            Alat::firstOrCreate(['kode_alat' => $t['kode_alat']], $t);
        }
    }
}
