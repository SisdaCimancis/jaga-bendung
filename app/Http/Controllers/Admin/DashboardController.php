<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bendungan;
use App\Models\Monev;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $bendungan = Bendungan::find($user->unit_b);

        $latestMonev = null;
        $totalBulanIni = 0;

        if ($bendungan) {
            $latestMonev = Monev::where('bendungan_id', $bendungan->id)
                ->latest('tanggal_laporan')
                ->latest('jam_laporan')
                ->first();

            $totalBulanIni = Monev::where('bendungan_id', $bendungan->id)
                ->whereBetween('tanggal_laporan', [
                    now()->startOfMonth()->toDateString(),
                    now()->endOfMonth()->toDateString(),
                ])
                ->count();
        }

        return view('admin.dashboard', compact('bendungan', 'latestMonev', 'totalBulanIni'));
    }
}