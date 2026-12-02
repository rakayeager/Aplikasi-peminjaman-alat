<?php

namespace App\Http\Controllers;

use App\Models\Alat;
use App\Models\Kategori;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AlatController extends Controller
{
    public function index()
    {
        // Menggunakan VIEW v_inventaris_alat
        $inventaris = DB::table('v_inventaris_alat')->orderBy('kode_alat')->get();
        $kategori = Kategori::orderBy('nama_kategori')->get();
        $alatMap = Alat::all()->keyBy('id_alat');

        return view('alat.index', compact('inventaris', 'kategori', 'alatMap'));
    }

    public function label(Request $request)
    {
        $items = DB::table('v_inventaris_alat')->orderBy('kode_alat')->get();
        $kategori = Kategori::orderBy('nama_kategori')->get();

        return view('alat.label', compact('items', 'kategori'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_kategori' => 'required|integer|exists:kategori,id_kategori',
            'kode_alat' => 'required|string|max:20|unique:alat,kode_alat',
            'barcode' => 'nullable|string|max:30|unique:alat,barcode',
            'nama_alat' => 'required|string|max:100',
            'stok' => 'required|integer|min:0',
            'kondisi' => 'required|in:baik,rusak ringan,rusak berat',
            'keterangan' => 'nullable|string|max:255',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        try {
            if ($request->hasFile('gambar')) {
                $validated['gambar'] = $this->saveImage($request->file('gambar'), $validated['kode_alat']);
            }

            // Jika barcode dikosongkan, Trigger trg_alat_bi_barcode akan otomatis mengisinya dengan kode_alat
            Alat::create($validated);
            return back()->with('success', 'Alat baru berhasil ditambahkan.');
        } catch (QueryException $e) {
            return back()->withInput()->with('error', 'Gagal menambahkan alat: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $alat = Alat::findOrFail($id);

        $validated = $request->validate([
            'id_kategori' => 'required|integer|exists:kategori,id_kategori',
            'barcode' => 'nullable|string|max:30|unique:alat,barcode,' . $alat->id_alat . ',id_alat',
            'nama_alat' => 'required|string|max:100',
            'stok' => 'sometimes|integer',
            'kondisi' => 'required|in:baik,rusak ringan,rusak berat',
            'keterangan' => 'nullable|string|max:255',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_gambar' => 'nullable|boolean',
        ]);

        if (empty(trim((string) ($validated['barcode'] ?? '')))) {
            $validated['barcode'] = $alat->kode_alat;
        }

        unset($validated['hapus_gambar']);

        if ($request->boolean('hapus_gambar') && ! $request->hasFile('gambar')) {
            $this->deleteImage($alat->gambar);
            $validated['gambar'] = null;
        }

        if ($request->hasFile('gambar')) {
            $this->deleteImage($alat->gambar);
            $validated['gambar'] = $this->saveImage($request->file('gambar'), $alat->kode_alat);
        }

        try {
            $alat->update($validated);
            return back()->with('success', "Data alat {$alat->kode_alat} berhasil diperbarui.");
        } catch (QueryException $e) {
            return back()->with('error', 'Gagal: Stok alat tidak boleh bernilai negatif!');
        }
    }

    public function updateStok(Request $request, $id)
    {
        $request->validate([
            'stok' => 'required|integer',
        ]);

        try {
            $alat = Alat::findOrFail($id);
            $alat->update(['stok' => (int) $request->stok]);
            return back()->with('success', "Stok {$alat->nama_alat} berhasil diperbarui menjadi {$request->stok}.");
        } catch (QueryException $e) {
            // Menangkap Trigger trg_alat_bu_cek_stok jika stok < 0
            return back()->with('error', 'Gagal: Stok alat tidak boleh bernilai negatif!');
        }
    }

    public function destroy($id)
    {
        try {
            $alat = Alat::findOrFail($id);
            $gambar = $alat->gambar;
            $alat->delete();
            $this->deleteImage($gambar);

            return back()->with('success', "Alat {$alat->nama_alat} berhasil dihapus.");
        } catch (QueryException $e) {
            return back()->with('error', 'Gagal menghapus alat: Alat masih memiliki riwayat peminjaman.');
        }
    }

    private function saveImage(UploadedFile $file, string $kodeAlat): string
    {
        $dir = public_path('uploads/alat');
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $slug = Str::slug($kodeAlat);
        $filename = $slug . '-' . time() . '-' . Str::random(5) . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $filename);

        return 'uploads/alat/' . $filename;
    }

    private function deleteImage(?string $relativePath): void
    {
        if (! $relativePath) {
            return;
        }

        $fullPath = public_path($relativePath);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}
