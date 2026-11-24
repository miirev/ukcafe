<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Akun uji. Password hanya diisi saat akun dibuat; menjalankan ulang tidak mereset password yang sudah diganti. */
class AkunSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['username' => 'kasir'], ['name' => 'Kasir Senja', 'role' => 'kasir', 'password' => 'password']);
        User::firstOrCreate(['username' => 'manajer'], ['name' => 'Manajer', 'role' => 'manajer', 'password' => 'password']);
        // akun pelanggan untuk uji di APK
        User::firstOrCreate(['phone' => '081200000001'], ['name' => 'Alya Putri', 'role' => 'pelanggan', 'password' => 'Pelanggan#2026']);
    }
}