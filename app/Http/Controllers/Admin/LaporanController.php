<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bendungan;
use App\Models\Monev;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        abort_if(!$user->unit_b, 403, 'Akun admin belum terhubung ke unit bendungan.');

        $bendungan = Bendungan::findOrFail($user->unit_b);

        $laporans = Monev::with('user')
            ->where('bendungan_id', $bendungan->id)
            ->orderByDesc('tanggal_laporan')
            ->orderByDesc('jam_laporan')
            ->paginate(25);

        return view('admin.laporan.index', compact('bendungan', 'laporans'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        if (!$user->unit_b) {
            return back()->withErrors(['unit_b' => 'Akun admin belum terhubung ke unit bendungan.']);
        }

        $validated = $this->validateLaporan($request);

        // Selalu dari akun yang login, bukan dari form
        $validated['bendungan_id']    = $user->unit_b;
        $validated['user_id']         = $user->id;
        $validated['status_keamanan'] = $validated['status_keamanan'] ?? 'NORMAL';

        Monev::create($validated);

        return redirect()
            ->route('admin.laporan.index')
            ->with('success', 'Laporan kondisi bendungan berhasil disimpan.');
    }

    public function update(Request $request, Monev $monev)
    {
        $this->authorizeLaporan($monev);

        $validated = $this->validateLaporan($request);
        $validated['status_keamanan'] = $validated['status_keamanan'] ?? 'NORMAL';

        // bendungan_id dan user_id (penginput awal) tidak diubah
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

    /** Admin hanya boleh mengubah/menghapus laporan milik bendungannya sendiri. */
    private function authorizeLaporan(Monev $monev): void
    {
        $user = auth()->user();

        abort_if(
            !$user->unit_b || (int) $monev->bendungan_id !== (int) $user->unit_b,
            403,
            'Anda tidak berhak mengakses laporan ini.'
        );
    }

    private function validateLaporan(Request $request): array
    {
        return $request->validate([
            'tanggal_laporan'         => ['required', 'date'],
            'jam_laporan'             => ['required'],
            'elevasi_man'             => ['nullable', 'numeric'],
            'elevasi_maw'             => ['nullable', 'numeric'],
            'elevasi_ma_terkini'      => ['nullable', 'numeric'],
            'volume_normal'           => ['nullable', 'numeric'],
            'volume_tampungan_total'  => ['nullable', 'numeric'],
            'volume_terkini'          => ['nullable', 'numeric'],
            'volume_efektif'          => ['nullable', 'numeric'],
            'volume_efektif_saat_ini' => ['nullable', 'numeric'],
            'tampungan_mati'          => ['nullable', 'numeric'],
            'elevasi_tampungan_mati'  => ['nullable', 'numeric'],
            'tampungan_kosong'        => ['nullable', 'numeric'],
            'tampungan_lebih'         => ['nullable', 'numeric'],
            'luas_genangan_man'       => ['nullable', 'numeric'],
            'luas_genangan'           => ['nullable', 'numeric'],
            'q_inflow'                => ['nullable', 'numeric'],
            'q_outflow_irrigation'    => ['nullable', 'numeric'],
            'q_outflow_intake_pdam'   => ['nullable', 'numeric'],
            'q_outflow_spillway'      => ['nullable', 'numeric'],
            'q_outflow_total'         => ['nullable', 'numeric'],
            'rembesan_1'              => ['nullable', 'numeric'],
            'rembesan_2'              => ['nullable', 'numeric'],
            'rembesan_total'          => ['nullable', 'numeric'],
            'cuaca'                   => ['nullable', 'string', 'max:100'],
            'kecepatan_angin'         => ['nullable', 'numeric'],
            'curah_hujan'             => ['nullable', 'numeric'],
            'waktu_hujan'             => ['nullable', 'string', 'max:100'],
            'jam_pengamatan_ch'       => ['nullable', 'string', 'max:50'],
            'suhu'                    => ['nullable', 'numeric'],
            'periode_tanam'           => ['nullable', 'string', 'max:150'],
            'layanan_irigasi_total'   => ['nullable', 'numeric'],
            'batas_normal'            => ['nullable', 'numeric'],
            'batas_waspada'           => ['nullable', 'numeric'],
            'batas_siaga'             => ['nullable', 'numeric'],
            'batas_awas'              => ['nullable', 'numeric'],
            'status_keamanan'         => ['nullable', 'in:NORMAL,WASPADA,SIAGA,AWAS'],
        ]);
    }
}