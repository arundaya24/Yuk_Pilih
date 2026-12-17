<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat 4 Divisi sesuai simulasi soal
        $pembayaran = Division::create(['name' => 'Pembayaran']);
        $pengadaan  = Division::create(['name' => 'Pengadaan']);
        $ti         = Division::create(['name' => 'TI']);
        $keuangan   = Division::create(['name' => 'Keuangan']);

        // 2. Akun Admin (is_default_password = false agar bisa langsung tes buat poll)
        User::create([
            'division_id' => $ti->id,
            'username' => 'admin',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'is_default_password' => false,
        ]);

        // 3. Akun User dengan kata sandi bawaan (untuk uji redirect ke halaman ganti password)
        User::create([
            'division_id' => $pembayaran->id,
            'username' => 'user_baru',
            'password' => Hash::make('123456'),
            'role' => 'user',
            'is_default_password' => true,
        ]);

        // 4. Akun User siap vote (untuk uji pemungutan suara dan perhitungan poin divisi)
        User::create([
            'division_id' => $pembayaran->id,
            'username' => 'user_pembayaran1',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'is_default_password' => false,
        ]);

        User::create([
            'division_id' => $pengadaan->id,
            'username' => 'user_pengadaan1',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'is_default_password' => false,
        ]);

        User::create([
            'division_id' => $ti->id,
            'username' => 'user_ti1',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'is_default_password' => false,
        ]);

        User::create([
            'division_id' => $ti->id,
            'username' => 'user_ti2',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'is_default_password' => false,
        ]);
    }
}
