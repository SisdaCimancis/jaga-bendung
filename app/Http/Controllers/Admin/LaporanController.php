<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bendungan;
use App\Models\Monev;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

    /**
     * Status dihitung dari elevasi, sama persis dengan yang tampil di tabel.
     */
    private function idLaporanBerstatus(Bendungan $bendungan, string $status): array
    {
        return Monev::where('bendungan_id', $bendungan->id)
            ->get(['id', 'elevasi_ma_terkini'])
            ->filter(function (Monev $item) use ($bendungan, $status) {
                $hasil = $this->resolveStatusKeamanan($bendungan, $item->elevasi_ma_terkini);

                // Label normal bisa berbeda per bendungan (mis. AMAN)
                return $status === 'NORMAL'
                    ? ! in_array($hasil, ['WASPADA', 'SIAGA', 'AWAS'], true)
                    : $hasil === $status;
            })
            ->pluck('id')
            ->all();
    }

    /**
     * Nilai $elevasiRaw sudah berformat angka standar (titik desimal),
     * baik dari $validated maupun dari database.
     */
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
     * "712,6" -> "712.6" | "21.212" -> "21212" | "21212" -> "21212"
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

    private function validateLaporan(Request $request): array
    {
        $numericFields = [
            'elevasi_man', 'elevasi_maw', 'elevasi_ma_terkini', 'elevasi_tampungan_mati',
            'volume_normal', 'volume_tampungan_total', 'volume_terkini',
            'volume_efektif', 'volume_efektif_saat_ini', 'tampungan_mati',
            'tampungan_kosong', 'tampungan_lebih', 'luas_genangan_man', 'luas_genangan',
            'q_inflow', 'q_outflow_irrigation', 'q_outflow_intake_pdam',
            'q_outflow_spillway', 'q_outflow_total', 'rembesan_1', 'rembesan_2',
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

        if (! empty($normalized)) {
            $request->merge($normalized);
        }

        return $request->validate([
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
            'q_outflow_total' => ['nullable', 'numeric'],
            'rembesan_1' => ['nullable', 'numeric'],
            'rembesan_2' => ['nullable', 'numeric'],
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
    }
}
