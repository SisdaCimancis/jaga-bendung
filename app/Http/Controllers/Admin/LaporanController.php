<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bendungan;
use App\Models\Monev;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $bendungan = $this->getAuthorizedBendungan();

        $request->validate([
            'status' => ['nullable', 'in:NORMAL,WASPADA,SIAGA,AWAS'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $laporans = Monev::with('user')
            ->where('bendungan_id', $bendungan->id)
            ->when($request->filled('dari'), fn ($query) => $query->whereDate('tanggal_laporan', '>=', $request->input('dari')))
            ->when($request->filled('sampai'), fn ($query) => $query->whereDate('tanggal_laporan', '<=', $request->input('sampai')))
            ->when($request->filled('status'), function ($query) use ($request, $bendungan) {
                $query->whereIn('id', $this->idLaporanBerstatus($bendungan, $request->input('status')));
            })
            ->orderByDesc('tanggal_laporan')
            ->orderByDesc('jam_laporan')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $laporans->getCollection()->transform(function (Monev $item) use ($bendungan) {
            $item->status_keamanan = $this->resolveStatusKeamanan($bendungan, $item->elevasi_ma_terkini);

            return $item;
        });

        return view('admin.laporan.index', compact('bendungan', 'laporans'));
    }

    public function store(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $bendungan = $this->getAuthorizedBendungan();

        $validated = $this->validateLaporan($request);
        $validated['bendungan_id'] = $bendungan->id;
        $validated['user_id'] = $user->id;
        $validated['status_keamanan'] = $this->resolveStatusKeamanan($bendungan, $validated['elevasi_ma_terkini'] ?? null);

        Monev::create($validated);

        return redirect()
            ->route('admin.laporan.index')
            ->with('success', 'Laporan kondisi bendungan berhasil disimpan.');
    }

    public function update(Request $request, Monev $monev)
    {
        $bendungan = $this->authorizeLaporan($monev);

        $validated = $this->validateLaporan($request);
        $validated['status_keamanan'] = $this->resolveStatusKeamanan($bendungan, $validated['elevasi_ma_terkini'] ?? null);

        $monev->update($validated);

        return redirect()
            ->route('admin.laporan.index')
            ->with('success', 'Laporan berhasil diperbarui.');
    }

    public function destroy(Monev $monev)
    {
        $this->authorizeLaporan($monev);

        $monev->delete();

        return redirect()
            ->route('admin.laporan.index')
            ->with('success', 'Laporan berhasil dihapus.');
    }

    public function cetak()
    {
        $bendungan = $this->getAuthorizedBendungan();

        $laporans = Monev::with('user')
            ->where('bendungan_id', $bendungan->id)
            ->orderByDesc('tanggal_laporan')
            ->orderByDesc('jam_laporan')
            ->orderByDesc('id')
            ->get()
            ->map(function (Monev $item) use ($bendungan) {
                $item->status_keamanan = $this->resolveStatusKeamanan($bendungan, $item->elevasi_ma_terkini);

                return $item;
            });

        return view('admin.laporan.cetak', compact('bendungan', 'laporans'));
    }

    /**
     * Data pos curah hujan (API) untuk mengisi otomatis form laporan baru.
     * Pos ditentukan dari bendungan milik akun admin yang login.
     * Yang diisi otomatis: curah hujan, jam pengamatan, dan suhu.
     */
    public function curahHujanOtomatis(): JsonResponse
    {
        $bendungan = $this->getAuthorizedBendungan();
        $deviceId = $this->resolveDeviceId($bendungan);

        if (! $deviceId) {
            return response()->json([
                'ok' => false,
                'message' => 'Pos curah hujan belum dipetakan untuk bendungan ini. Isi manual.',
            ]);
        }

        $cacheKey = 'pos_ch:' . $deviceId;
        $payload = Cache::get($cacheKey);

        if ($payload === null) {
            try {
                $res = Http::timeout(8)
                    ->acceptJson()
                    ->get(rtrim((string) config('pos_curah_hujan.base_url'), '/') . '/' . $deviceId);

                if ($res->successful() && is_array($res->json())) {
                    $payload = $res->json();
                    Cache::put($cacheKey, $payload, now()->addSeconds(60));
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        if (! is_array($payload)) {
            return response()->json([
                'ok' => false,
                'message' => 'Data pos curah hujan belum dapat diambil dari API. Isi manual.',
            ]);
        }

        $fmt = fn ($v, int $dec) => is_numeric($v)
            ? str_replace('.', ',', (string) round((float) $v, $dec))
            : null;

        // ---- Format A: daftar pembacaan (mis. Jatigede): {"response":[...]} ----
        if (isset($payload['response']) && is_array($payload['response'])) {
            $rows = array_values(array_filter(
                $payload['response'],
                fn ($r) => is_array($r) && ! empty($r['reading_at'])
            ));

            if (empty($rows)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Data pos curah hujan belum dapat diambil dari API. Isi manual.',
                ]);
            }

            usort($rows, fn ($a, $b) => strcmp((string) $b['reading_at'], (string) $a['reading_at']));

            $latest = $rows[0];
            $at = Carbon::parse($latest['reading_at'], 'Asia/Jakarta');
            $tanggal = $at->toDateString();

            $total = 0.0;
            foreach ($rows as $r) {
                if (Carbon::parse($r['reading_at'], 'Asia/Jakarta')->toDateString() === $tanggal) {
                    $total += is_numeric($r['rainfall'] ?? null) ? (float) $r['rainfall'] : 0.0;
                }
            }

            return response()->json([
                'ok' => true,
                'station' => $latest['station'] ?? 'Pos Curah Hujan',
                'tanggal' => $tanggal,
                'jam' => $at->format('H:i'),
                'curah_hujan' => $fmt($total, 2),
                'suhu' => $fmt($latest['temperature'] ?? $latest['devicetemperature'] ?? null, 1),
            ]);
        }

        // ---- Format B: objek tunggal (Sedong, Darma, dll.) ----
        $reading = $payload;

        if (empty($reading['reading_at'])) {
            return response()->json([
                'ok' => false,
                'message' => 'Data pos curah hujan belum dapat diambil dari API. Isi manual.',
            ]);
        }

        $keyUtama = ctype_digit($deviceId) ? 'devicetemperature' : 'temperature';
        $keyCadangan = $keyUtama === 'devicetemperature' ? 'temperature' : 'devicetemperature';
        $suhuRaw = $reading[$keyUtama] ?? $reading[$keyCadangan] ?? null;

        $at = Carbon::parse($reading['reading_at'], 'Asia/Jakarta');

        return response()->json([
            'ok' => true,
            'station' => $reading['station'] ?? 'Pos Curah Hujan',
            'tanggal' => $at->toDateString(),
            'jam' => $at->format('H:i'),
            'curah_hujan' => $fmt($reading['rainfall'] ?? null, 2),
            'suhu' => $fmt($suhuRaw, 1),
        ]);
    }

    private function resolveDeviceId(Bendungan $bendungan): ?string
    {
        $nama = mb_strtolower((string) $bendungan->nama);

        foreach (config('pos_curah_hujan.pos', []) as $pos) {
            foreach ($pos['match'] ?? [] as $kw) {
                $kw = mb_strtolower(trim((string) $kw));
                if ($kw !== '' && str_contains($nama, $kw)) {
                    return (string) $pos['device'];
                }
            }
        }

        return null;
    }

    private function getAuthorizedBendungan(): Bendungan
    {
        /** @var User|null $user */
        $user = Auth::user();

        abort_if(
            ! $user || ! $user->unit_b,
            403,
            'Akun admin belum terhubung ke unit bendungan.'
        );

        return Bendungan::findOrFail($user->unit_b);
    }

    private function authorizeLaporan(Monev $monev): Bendungan
    {
        $bendungan = $this->getAuthorizedBendungan();

        abort_if(
            (int) $monev->bendungan_id !== (int) $bendungan->id,
            403,
            'Anda tidak berhak mengakses laporan ini.'
        );

        return $bendungan;
    }

    private function idLaporanBerstatus(Bendungan $bendungan, string $status): array
    {
        return Monev::where('bendungan_id', $bendungan->id)
            ->get(['id', 'elevasi_ma_terkini'])
            ->filter(function (Monev $item) use ($bendungan, $status) {
                $hasil = $this->resolveStatusKeamanan($bendungan, $item->elevasi_ma_terkini);

                return $status === 'NORMAL'
                    ? ! in_array($hasil, ['WASPADA', 'SIAGA', 'AWAS'], true)
                    : $hasil === $status;
            })
            ->pluck('id')
            ->all();
    }

    private function resolveStatusKeamanan(Bendungan $bendungan, mixed $elevasiRaw): string
    {
        $config = config('bendungan_status');
        $default = $config['default'] ?? [
            'normal_label' => 'NORMAL',
            'normal' => 712.500,
            'waspada' => 712.650,
            'siaga' => 712.800,
            'awas' => 713.570,
        ];

        $profileConfig = $default;
        $namaBendungan = mb_strtolower((string) $bendungan->nama);

        if ($namaBendungan !== '' && ! empty($config['profiles']) && is_array($config['profiles'])) {
            foreach ($config['profiles'] as $profile) {
                foreach ($profile['match'] ?? [] as $keyword) {
                    $keyword = mb_strtolower(trim((string) $keyword));
                    if ($keyword !== '' && str_contains($namaBendungan, $keyword)) {
                        $profileConfig = array_merge($default, $profile);
                        break 2;
                    }
                }
            }
        }

        $normalLabel = strtoupper((string) ($profileConfig['normal_label'] ?? 'NORMAL'));

        if ($elevasiRaw === null || $elevasiRaw === '' || ! is_numeric($elevasiRaw)) {
            return $normalLabel;
        }

        $elevasi = (float) $elevasiRaw;
        $awas = (float) ($profileConfig['awas'] ?? 713.570);
        $siaga = (float) ($profileConfig['siaga'] ?? 712.800);
        $waspada = (float) ($profileConfig['waspada'] ?? 712.650);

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

    /**
     * Input form: koma = desimal, titik = pemisah ribuan (dibuang).
     */
    private function normalizeDecimal(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $v = trim($value);
        if ($v === '') {
            return null;
        }

        $v = str_replace('.', '', $v);

        return str_replace(',', '.', $v);
    }

    private function validateLaporan(Request $request): array
    {
        $numericFields = [
            'elevasi_man', 'elevasi_maw', 'elevasi_ma_terkini', 'elevasi_tampungan_mati',
            'volume_normal', 'volume_tampungan_total', 'volume_terkini',
            'volume_efektif', 'volume_efektif_saat_ini', 'tampungan_mati',
            'tampungan_kosong', 'tampungan_lebih', 'luas_genangan_man', 'luas_genangan',
            'q_inflow', 'q_outflow_irrigation', 'q_outflow_intake_pdam',
            'q_outflow_spillway', 'q_outflow_pww', 'q_outflow_total', 'rembesan_1', 'rembesan_2',
            'rembesan_total', 'kecepatan_angin', 'curah_hujan', 'suhu',
            'layanan_irigasi_total', 'batas_normal', 'batas_waspada',
            'batas_siaga', 'batas_awas',
        ];

        $normalized = [];
        foreach ($numericFields as $field) {
            if ($request->has($field)) {
                $normalized[$field] = $this->normalizeDecimal($request->input($field));
            }
        }

        $extraRembesanRaw = $request->input('rembesan_tambahan', []);
        $extraRembesanNorm = [];
        if (is_array($extraRembesanRaw)) {
            foreach ($extraRembesanRaw as $itemVal) {
                $normVal = $this->normalizeDecimal($itemVal);
                if ($normVal !== null && $normVal !== '') {
                    $extraRembesanNorm[] = (float) $normVal;
                }
            }
            $normalized['rembesan_tambahan'] = $extraRembesanNorm;
        }

        if (! empty($normalized)) {
            $request->merge($normalized);
        }

        $validated = $request->validate([
            'tanggal_laporan' => ['required', 'date'],
            'jam_laporan' => ['required', 'string', 'max:10'],
            'elevasi_man' => ['nullable', 'numeric'],
            'elevasi_maw' => ['nullable', 'numeric'],
            'elevasi_ma_terkini' => ['nullable', 'numeric'],
            'volume_normal' => ['nullable', 'numeric'],
            'volume_tampungan_total' => ['nullable', 'numeric'],
            'volume_terkini' => ['nullable', 'numeric'],
            'volume_efektif' => ['nullable', 'numeric'],
            'volume_efektif_saat_ini' => ['nullable', 'numeric'],
            'tampungan_mati' => ['nullable', 'numeric'],
            'elevasi_tampungan_mati' => ['nullable', 'numeric'],
            'tampungan_kosong' => ['nullable', 'numeric'],
            'tampungan_lebih' => ['nullable', 'numeric'],
            'luas_genangan_man' => ['nullable', 'numeric'],
            'luas_genangan' => ['nullable', 'numeric'],
            'q_inflow' => ['nullable', 'numeric'],
            'q_outflow_irrigation' => ['nullable', 'numeric'],
            'q_outflow_intake_pdam' => ['nullable', 'numeric'],
            'q_outflow_spillway' => ['nullable', 'numeric'],
            'q_outflow_pww' => ['nullable', 'numeric'],
            'q_outflow_total' => ['nullable', 'numeric'],
            'rembesan_1' => ['nullable', 'numeric'],
            'rembesan_2' => ['nullable', 'numeric'],
            'rembesan_tambahan' => ['nullable', 'array'],
            'rembesan_tambahan.*' => ['nullable', 'numeric'],
            'rembesan_total' => ['nullable', 'numeric'],
            'cuaca' => ['nullable', 'string', 'max:100'],
            'kecepatan_angin' => ['nullable', 'numeric'],
            'curah_hujan' => ['nullable', 'numeric'],
            'waktu_hujan' => ['nullable', 'string', 'max:100'],
            'jam_pengamatan_ch' => ['nullable', 'string', 'max:50'],
            'suhu' => ['nullable', 'numeric'],
            'periode_tanam' => ['nullable', 'string', 'max:150'],
            'layanan_irigasi_total' => ['nullable', 'numeric'],
            'batas_normal' => ['nullable', 'numeric'],
            'batas_waspada' => ['nullable', 'numeric'],
            'batas_siaga' => ['nullable', 'numeric'],
            'batas_awas' => ['nullable', 'numeric'],
        ]);

        // Rumus Sisa Volume Tampungan: Volume Normal - Volume Terkini
        if (
            (! isset($validated['tampungan_kosong']) || $validated['tampungan_kosong'] === null)
            && isset($validated['volume_normal'], $validated['volume_terkini'])
            && $validated['volume_normal'] !== null
            && $validated['volume_terkini'] !== null
        ) {
            $validated['tampungan_kosong'] = round((float) $validated['volume_normal'] - (float) $validated['volume_terkini'], 3);
        }

        // Rumus Q-Outflow Jumlah: jumlah seluruh komponen Q-Outflow
        $qParts = array_filter([
            $validated['q_outflow_irrigation'] ?? null,
            $validated['q_outflow_intake_pdam'] ?? null,
            $validated['q_outflow_spillway'] ?? null,
            $validated['q_outflow_pww'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        if (! empty($qParts)) {
            $validated['q_outflow_total'] = round(array_sum(array_map('floatval', $qParts)), 4);
        }

        // Rumus Rembesan Jumlah: jumlah Rembesan 1, Rembesan 2, dan rembesan tambahan
        $rParts = array_filter([
            $validated['rembesan_1'] ?? null,
            $validated['rembesan_2'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        foreach ($extraRembesanNorm as $exVal) {
            $rParts[] = $exVal;
        }

        if (! empty($rParts)) {
            $validated['rembesan_total'] = round(array_sum(array_map('floatval', $rParts)), 4);
        }

        if (! empty($extraRembesanNorm)) {
            $validated['detail_irigasi'] = [
                'rembesan_tambahan' => $extraRembesanNorm,
            ];
        }

        unset($validated['rembesan_tambahan']);

        return $validated;
    }
}