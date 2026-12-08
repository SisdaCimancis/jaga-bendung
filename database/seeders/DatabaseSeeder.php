<?php

namespace Database\Seeders;

use App\Models\Bendungan;
use App\Models\Monev;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $darma = Bendungan::updateOrCreate(
            ['nama' => 'Bendungan Darma'],
            [
                'alamat' => 'Kec. Darma, Kab. Kuningan, Jawa Barat',
                'latitude' => -6.9936111,
                'longitude' => 108.4819444,
            ]
        );

        $kuningan = Bendungan::updateOrCreate(
            ['nama' => 'Bendungan Kuningan'],
            [
                'alamat' => 'Kec. Cidahu / Karangkancana, Kab. Kuningan, Jawa Barat',
                'latitude' => -7.0513889,
                'longitude' => 108.6286111,
            ]
        );

        $sedong = Bendungan::updateOrCreate(
            ['nama' => 'Bendungan Situ Sedong'],
            [
                'alamat' => 'Kec. Sedong, Kab. Cirebon, Jawa Barat',
                'latitude' => -6.8891667,
                'longitude' => 108.5677778,
            ]
        );

        User::updateOrCreate(
            ['username' => 'superadmin'],
            [
                'name' => 'Super Admin BDN',
                'password' => Hash::make('password123'),
                'role' => 'superadmin',
                'unit_b' => null,
            ]
        );

        $adminDarma = User::updateOrCreate(
            ['username' => 'admin_darma'],
            [
                'name' => 'Admin Bendungan Darma',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'unit_b' => $darma->id,
            ]
        );

        User::updateOrCreate(
            ['username' => 'admin_kuningan'],
            [
                'name' => 'Admin Bendungan Kuningan',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'unit_b' => $kuningan->id,
            ]
        );

        User::updateOrCreate(
            ['username' => 'admin_sedong'],
            [
                'name' => 'Admin Situ Sedong',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'unit_b' => $sedong->id,
            ]
        );

        Monev::updateOrCreate(
            [
                'bendungan_id' => $darma->id,
                'tanggal_laporan' => now()->toDateString(),
                'jam_laporan' => '07:14:00',
            ],
            [
                'user_id' => $adminDarma->id,
                'elevasi_maw' => 705.620,
                'elevasi_ma_terkini' => 712.500,
                'volume_normal' => 32110000.000,
                'volume_terkini' => 9815600.000,
                'volume_efektif' => 5100600.000,
                'tampungan_mati' => 4715000.000,
                'tampungan_kosong' => 22294400.000,
                'luas_genangan' => 2.4200,
                'q_outflow_irrigation' => 0.0000,
                'q_outflow_intake_pdam' => 0.1350,
                'q_outflow_spillway' => 0.0000,
                'q_outflow_total' => 0.1350,
                'rembesan_1' => 0.0130,
                'rembesan_total' => 0.0130,
                'curah_hujan' => 15.25,
                'jam_pengamatan_ch' => '07:19:00',
                'layanan_irigasi_total' => 19684.00,
                'periode_tanam' => 'MT.I (November-Februari)',
                'batas_normal' => 712.500,
                'batas_waspada' => 712.650,
                'batas_siaga' => 712.800,
                'batas_awas' => 713.570,
                'status_keamanan' => 'NORMAL',
            ]
        );
    }
}