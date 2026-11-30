<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class KategoriController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kategori' => 'required|string|max:50|unique:kategori,nama_kategori',
            'deskripsi' => 'nullable|string|max:255',
        ]);

        Kategori::create($validated);
        return back()->with('success', 'Kategori baru berhasil ditambahkan.');
    }

    public function destroy($id)
    {
        try {
            $kategori = Kategori::findOrFail($id);
            $kategori->delete();
            return back()->with('success', "Kategori {$kategori->nama_kategori} berhasil dihapus.");
        } catch (QueryException $e) {
            return back()->with('error', 'Gagal menghapus kategori: Masih digunakan oleh data alat.');
        }
    }
}
