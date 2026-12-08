<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Bendungan;
use App\Models\Monev;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $bendungans = Bendungan::with(['monevs' => function ($query) {
            $query->latest('tanggal_laporan')->latest('jam_laporan')->limit(1);
        }])->orderBy('nama')->get();

        $totalBendungan = $bendungans->count();
        $totalAdmin = User::where('role', 'admin')->count();
        $totalLaporanHariIni = Monev::whereDate('tanggal_laporan', now()->toDateString())->count();

        $markers = $bendungans->map(function ($b) {
            $latest = $b->monevs->first();

            return [
                'id' => $b->id,
                'nama' => $b->nama,
                'alamat' => $b->alamat,
                'latitude' => (float) ($b->latitude ?? -6.95),
                'longitude' => (float) ($b->longitude ?? 108.55),
                'elevasi_ma_terkini' => $latest?->elevasi_ma_terkini,
                'volume_terkini' => $latest?->volume_terkini,
                'status_keamanan' => $latest?->status_keamanan ?? 'NORMAL',
                'detail_url' => route('superadmin.bendungan.statistik', $b->id),
            ];
        })->values();

        return view('superadmin.dashboard', compact(
            'bendungans',
            'totalBendungan',
            'totalAdmin',
            'totalLaporanHariIni',
            'markers'
        ));
    }
}