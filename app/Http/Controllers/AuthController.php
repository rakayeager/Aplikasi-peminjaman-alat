<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        // Cek kecocokan SHA2('password', 256) sesuai skema database
        $hashedPassword = hash('sha256', $request->password);
        $user = User::where('username', $request->username)
            ->where('password', $hashedPassword)
            ->where('status', 'aktif')
            ->first();

        if ($user) {
            Auth::login($user);
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }

        return back()
            ->withInput($request->only('username'))
            ->with('error', 'Username atau password salah, atau akun nonaktif.');
    }

    public function loginRfid(Request $request)
    {
        $request->validate([
            'rfid' => 'required|string|max:50',
        ]);

        $rfid = trim($request->rfid);
        $user = User::where('rfid', $rfid)
            ->where('role', 'peminjam')
            ->where('status', 'aktif')
            ->first();

        if ($user) {
            Auth::login($user);
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }

        return back()
            ->withInput($request->only('rfid'))
            ->with('login_tab', 'rfid')
            ->with('error', 'Kartu RFID tidak terdaftar atau akun siswa sedang nonaktif.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
