<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Text;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private function keluarkanToken(User $u): string
    {
        $plain = Str::random(60);
        $u->forceFill(['api_token' => hash('sha256', $plain)])->save();

        return $plain;
    }

    private function user(User $u): array
    {
        return ['id' => $u->id, 'nama' => $u->name, 'phone' => $u->phone, 'must_change_password' => $u->must_change_password];
    }

    public function register(Request $r)
    {
        $r->merge(['phone' => Text::phone($r->input('phone'))]);
        $d = Validator::make($r->all(), [
            'nama' => 'required|string|max:100',
            'phone' => ['required', 'regex:/^[0-9]+$/', 'min:10', 'max:13', 'starts_with:08', 'unique:users,phone'],
            'password' => 'required|string|min:8|max:100',
        ], [
            'phone.regex' => 'Nomor HP hanya boleh berisi angka (tanpa huruf atau simbol).',
            'phone.min' => 'Nomor HP minimal 10 digit.',
            'phone.max' => 'Nomor HP maksimal 13 digit.',
            'phone.starts_with' => 'Nomor HP harus diawali 08 (atau +62/62).',
            'phone.unique' => 'Nomor HP sudah terdaftar.',
            'password.min' => 'Password minimal 8 karakter.',
        ])->validate();

        $u = User::create(['name' => trim($d['nama']), 'phone' => $d['phone'], 'password' => $d['password'], 'role' => 'pelanggan']);

        return response()->json(['message' => 'Pendaftaran berhasil.', 'token' => $this->keluarkanToken($u), 'user' => $this->user($u)], 201);
    }

    public function login(Request $r)
    {
        $d = $r->validate(['phone' => 'required|string', 'password' => 'required|string']);
        $u = User::where('phone', Text::phone($d['phone']))->where('role', 'pelanggan')->first();

        if (! $u || ! Hash::check($d['password'], $u->password)) {
            return response()->json(['message' => 'Nomor HP atau password salah.'], 401);
        }

        return response()->json([
            'token' => $this->keluarkanToken($u), 'user' => $this->user($u),
            'must_change_password' => $u->must_change_password,
        ]);
    }

    public function me(Request $r)
    {
        return response()->json(['user' => $this->user($r->user())]);
    }

    public function logout(Request $r)
    {
        $r->user()->forceFill(['api_token' => null])->save();

        return response()->json(['message' => 'Berhasil logout.']);
    }

    public function changePassword(Request $r)
    {
        $d = $r->validate([
            'password_lama' => 'required|string',
            'password_baru' => 'required|string|min:8|max:100|different:password_lama',
        ]);
        $u = $r->user();
        if (! Hash::check($d['password_lama'], $u->password)) {
            return response()->json(['message' => 'Password lama salah.'], 422);
        }
        $u->forceFill(['password' => $d['password_baru'], 'must_change_password' => false])->save();

        return response()->json(['message' => 'Password berhasil diganti.', 'user' => $this->user($u)]);
    }
}
