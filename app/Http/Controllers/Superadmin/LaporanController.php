<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Bendungan;
use App\Models\Monev;
use App\Models\User;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $query = Monev::with(['bendungan', 'user'])
            ->orderByDesc('tanggal_laporan')
            ->orderByDesc('jam_laporan');

        if ($request->filled('hari')) {
            $query->whereDay('tanggal_laporan', (int) $request->input('hari'));
        }

        if ($request->filled('bulan')) {
            $query->whereMonth('tanggal_laporan', (int) $request->input('bulan'));
        }

        if ($request->filled('tahun')) {
            $query->whereYear('tanggal_laporan', (int) $request->input('tahun'));
        }

        if ($request->filled('bendungan_id')) {
            $query->where('bendungan_id', $request->input('bendungan_id'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        $laporans = $query->paginate(20)->withQueryString();
        $bendungans = Bendungan::orderBy('nama')->get();
        $users = User::orderBy('name')->get();

        return view('superadmin.laporan.index', compact('laporans', 'bendungans', 'users'));
    }
}