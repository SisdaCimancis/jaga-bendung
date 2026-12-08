<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bendungan;
use App\Models\Monev;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $bendungan = ($user && $user->unit_b) ? Bendungan::find($user->unit_b) : null;

        $today = now()->toDateString();
        $hasFilter = $request->filled('tanggal');
        $tanggalAktif = $hasFilter
            ? Carbon::parse($request->input('tanggal'))->toDateString()
            : $today;

        $latestMonev = null;
        $totalBulanIni = 0;

        if ($bendungan) {
            $latestMonev = Monev::where('bendungan_id', $bendungan->id)
                ->whereDate('tanggal_laporan', $tanggalAktif)
                ->orderByDesc('jam_laporan')
                ->orderByDesc('id')
                ->first();

            $bulanAcuan = Carbon::parse($tanggalAktif);
            $totalBulanIni = Monev::where('bendungan_id', $bendungan->id)
                ->whereBetween('tanggal_laporan', [
                    $bulanAcuan->copy()->startOfMonth()->toDateString(),
                    $bulanAcuan->copy()->endOfMonth()->toDateString(),
                ])
                ->count();
        }

        $statusConfig = $this->resolveStatusConfig($bendungan);
        $elevasiTerkini = ($latestMonev && $latestMonev->elevasi_ma_terkini !== null && $latestMonev->elevasi_ma_terkini !== '')
            ? (float) $latestMonev->elevasi_ma_terkini
            : null;

        $statusKeamanan = $this->determineStatus($elevasiTerkini, $statusConfig);

        return view('admin.dashboard', compact(
            'bendungan',
            'latestMonev',
            'totalBulanIni',
            'statusKeamanan',
            'statusConfig',
            'tanggalAktif',
            'hasFilter',
            'today'
        ));
    }

    private function resolveStatusConfig(?Bendungan $bendungan): array
    {
        $config = config('bendungan_status');
        $default = $config['default'] ?? [
            'normal_label' => 'NORMAL',
            'normal'       => 712.500,
            'waspada'      => 712.650,
            'siaga'        => 712.800,
            'awas'         => 713.570,
        ];

        $namaBendungan = mb_strtolower((string) ($bendungan?->nama ?? ''));

        if ($namaBendungan !== '' && !empty($config['profiles']) && is_array($config['profiles'])) {
            foreach ($config['profiles'] as $profile) {
                $keywords = $profile['match'] ?? [];
                foreach ($keywords as $keyword) {
                    $keyword = mb_strtolower(trim((string) $keyword));
                    if ($keyword !== '' && str_contains($namaBendungan, $keyword)) {
                        return array_merge($default, $profile);
                    }
                }
            }
        }

        return $default;
    }

    private function determineStatus(?float $elevasi, array $statusConfig): string
    {
        $normalLabel = strtoupper((string) ($statusConfig['normal_label'] ?? 'NORMAL'));

        if ($elevasi === null) {
            return $normalLabel;
        }

        $awas    = (float) ($statusConfig['awas'] ?? 713.570);
        $siaga   = (float) ($statusConfig['siaga'] ?? 712.800);
        $waspada = (float) ($statusConfig['waspada'] ?? 712.650);

        if ($elevasi >= $awas) {
            return 'AWAS';
        }
        if ($elevasi >= $siaga) {
            return 'SIAGA';
        }
        if ($elevasi >= $waspada) {
            return 'WASPADA';
        }

        return $normalLabel;
    }
}