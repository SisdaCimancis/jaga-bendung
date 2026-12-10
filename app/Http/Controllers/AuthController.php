<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Superadmin\StatistikBendunganController;
use App\Models\Bendungan;
use App\Models\Monev;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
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

        return 'NORMAL';
    }

    private function tgl(?Monev $m): ?string
    {
        return $m?->tanggal_laporan ? Carbon::parse($m->tanggal_laporan)->toDateString() : null;
    }

    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }

        $todayStr = now()->toDateString();

        $bendungans = Bendungan::with(['monevs' => function ($q) {
            $q->orderByDesc('tanggal_laporan')->orderByDesc('jam_laporan');
        }])->orderBy('nama')->get();

        $markers = $bendungans->map(function ($b) use ($todayStr) {
            $current = $b->monevs->first(fn ($m) => $this->tgl($m) !== null && $this->tgl($m) <= $todayStr);
            $today   = ($current && $this->tgl($current) === $todayStr) ? $current : null;

            return [
                'id'                 => $b->id,
                'nama'               => $b->nama,
                'alamat'             => $b->alamat,
                'latitude'           => (float) ($b->latitude ?? -6.95),
                'longitude'          => (float) ($b->longitude ?? 108.55),
                'status'             => $this->hitungStatus($b, $today),
                'is_today'           => $today !== null,
                'tanggal'            => $today
                    ? Carbon::parse($today->tanggal_laporan)->format('d/m/Y') . ' ' . substr((string) $today->jam_laporan, 0, 5)
                    : null,
                'elevasi_ma_terkini' => $today?->elevasi_ma_terkini,
                'volume_terkini'     => $today?->volume_terkini,
                'last_report_info'   => (!$today && $current)
                    ? Carbon::parse($current->tanggal_laporan)->format('d/m/Y') . ' ' . substr((string) $current->jam_laporan, 0, 5)
                    : null,
            ];
        })->values();

        return view('auth.login', compact('markers'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return $this->redirectByRole(Auth::user()->role);
        }

        return back()->withErrors([
            'username' => 'Username atau password salah.',
        ])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectByRole(string $role)
    {
        return match ($role) {
            'superadmin' => redirect()->route('superadmin.dashboard'),
            'admin'      => redirect()->route('admin.dashboard'),
            default      => redirect()->route('login'),
        };
    }
}