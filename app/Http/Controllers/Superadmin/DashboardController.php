<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Bendungan;
use App\Models\Monev;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /** Hasil: AWAS | SIAGA | WASPADA | NORMAL, atau null jika tidak ada laporan. */
    private function hitungStatus(Bendungan $bendungan, ?Monev $laporan): ?string
    {
        if (!$laporan) {
            return null;
        }

        $th = StatistikBendunganController::resolveThresholds($bendungan);

        $batasAwas    = $laporan->batas_awas    ?? ($th['awas']    ?? null);
        $batasSiaga   = $laporan->batas_siaga   ?? ($th['siaga']   ?? null);
        $batasWaspada = $laporan->batas_waspada ?? ($th['waspada'] ?? null);
        $ma           = $laporan->elevasi_ma_terkini;

        if (!is_null($ma) && !is_null($batasAwas) && (float) $ma >= (float) $batasAwas) {
            return 'AWAS';
        }
        if (!is_null($ma) && !is_null($batasSiaga) && (float) $ma >= (float) $batasSiaga) {
            return 'SIAGA';
        }
        if (!is_null($ma) && !is_null($batasWaspada) && (float) $ma >= (float) $batasWaspada) {
            return 'WASPADA';
        }

        $raw = strtoupper((string) ($laporan->status_keamanan ?? ''));
        if (in_array($raw, ['AWAS', 'SIAGA', 'WASPADA'], true)) {
            return $raw;
        }

        return 'NORMAL'; // termasuk label AMAN
    }

    private function tgl(?Monev $m): ?string
    {
        return $m?->tanggal_laporan ? Carbon::parse($m->tanggal_laporan)->toDateString() : null;
    }

    public function index()
    {
        $todayStr = now()->toDateString();

        $bendungans = Bendungan::with(['monevs' => function ($q) {
            $q->orderByDesc('tanggal_laporan')->orderByDesc('jam_laporan');
        }])->orderBy('nama')->get();

        $totalBendungan      = $bendungans->count();
        $totalAdmin          = User::where('role', 'admin')->count();
        $totalLaporanHariIni = Monev::whereDate('tanggal_laporan', $todayStr)->count();

        $statusHariIni = ['AWAS' => 0, 'SIAGA' => 0, 'WASPADA' => 0, 'NORMAL' => 0, 'BELUM' => 0];

        $markers = $bendungans->map(function ($b) use ($todayStr, &$statusHariIni) {
            // Laporan terbaru yang tanggalnya <= hari ini (sebagai informasi laporan terakhir jika hari ini belum melapor)
            $current = $b->monevs->first(fn ($m) => $this->tgl($m) !== null && $this->tgl($m) <= $todayStr);

            // Laporan khusus hari ini
            $today = ($current && $this->tgl($current) === $todayStr) ? $current : null;

            $statusToday = $this->hitungStatus($b, $today);
            if ($statusToday === null) {
                $statusHariIni['BELUM']++;
            } else {
                $statusHariIni[$statusToday]++;
            }

            return [
                'id'                 => $b->id,
                'nama'               => $b->nama,
                'alamat'             => $b->alamat,
                'latitude'           => (float) ($b->latitude ?? -6.95),
                'longitude'          => (float) ($b->longitude ?? 108.55),
                'status'             => $statusToday,
                'is_today'           => $today !== null,
                'tanggal'            => $today
                    ? Carbon::parse($today->tanggal_laporan)->format('d/m/Y') . ' ' . substr((string) $today->jam_laporan, 0, 5)
                    : null,
                'elevasi_ma_terkini' => $today?->elevasi_ma_terkini,
                'volume_terkini'     => $today?->volume_terkini,
                'last_report_info'   => (!$today && $current)
                    ? Carbon::parse($current->tanggal_laporan)->format('d/m/Y') . ' ' . substr((string) $current->jam_laporan, 0, 5)
                    : null,
                'detail_url'         => route('superadmin.bendungan.statistik', $b->id),
            ];
        })->values();

        return view('superadmin.dashboard', compact(
            'bendungans',
            'totalBendungan',
            'totalAdmin',
            'totalLaporanHariIni',
            'statusHariIni',
            'markers'
        ));
    }
}