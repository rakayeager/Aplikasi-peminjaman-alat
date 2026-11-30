<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('id_user')->get();
        return view('users.index', compact('users'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:100',
            'username' => 'required|string|max:50|unique:users,username',
            'rfid' => 'nullable|string|max:50|unique:users,rfid',
            'password' => 'required|string|min:6',
            'role' => 'required|in:admin,petugas,peminjam',
            'no_telp' => 'nullable|string|max:15',
        ]);

        User::create([
            'nama_lengkap' => $validated['nama_lengkap'],
            'username' => $validated['username'],
            'rfid' => ! empty(trim((string) ($validated['rfid'] ?? ''))) ? trim($validated['rfid']) : null,
            'password' => hash('sha256', $validated['password']),
            'role' => $validated['role'],
            'no_telp' => $validated['no_telp'] ?? null,
            'status' => 'aktif',
        ]);

        return back()->with('success', "Pengguna {$validated['username']} berhasil ditambahkan.");
    }

    public function updateRfid(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'rfid' => 'nullable|string|max:50|unique:users,rfid,' . $user->id_user . ',id_user',
        ]);

        $rfid = ! empty(trim((string) ($validated['rfid'] ?? ''))) ? trim($validated['rfid']) : null;
        $user->update(['rfid' => $rfid]);

        $msg = $rfid
            ? "RFID untuk {$user->nama_lengkap} berhasil disimpan (batas pinjam: 5)."
            : "RFID untuk {$user->nama_lengkap} dihapus (batas pinjam: 3).";

        return back()->with('success', $msg);
    }

    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);

        if ($user->id_user === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->status = $user->status === 'aktif' ? 'nonaktif' : 'aktif';
        $user->save();

        return back()->with('success', "Status akun {$user->username} diubah menjadi {$user->status}.");
    }
}
