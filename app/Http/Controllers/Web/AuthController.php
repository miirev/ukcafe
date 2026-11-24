<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function form()
    {
        return view('auth.login');
    }

    public function login(Request $r)
    {
        $d = $r->validate(['username' => 'required|string', 'password' => 'required|string']);
        $u = User::where('username', trim($d['username']))->first();

        if (! $u || ! Hash::check($d['password'], $u->password)) {
            return back()->withInput($r->only('username'))->with('error', 'Username atau password salah.');
        }
        if (! $u->isRole('kasir', 'manajer')) {
            return back()->withInput($r->only('username'))->with('error', 'Akun Pelanggan hanya dapat login lewat aplikasi (APK).');
        }

        Auth::login($u);
        $r->session()->regenerate();

        return redirect('/');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function passwordForm()
    {
        return view('auth.password');
    }

    public function passwordUpdate(Request $r)
    {
        $d = $r->validate([
            'password_lama' => 'required|string',
            'password' => ['required', 'string', 'confirmed', 'different:password_lama', Password::min(8)],
        ]);
        $u = $r->user();
        if (! Hash::check($d['password_lama'], $u->password)) {
            return back()->with('error', 'Password lama salah.');
        }
        $u->update(['password' => $d['password'], 'must_change_password' => false]);

        return back()->with('success', 'Password berhasil diganti.');
    }
}
