@extends('layouts.app')

@section('title', 'Laporan ' . $bendungan->nama)

@section('content')
@php
    $fmtFloat = function ($val, int $maxDec = 4): string {
        if ($val === null || $val === '') {
            return '-';
        }
        $str = number_format((float) $val, $maxDec, ',', '.');
        if (str_contains($str, ',')) {
            $str = rtrim(rtrim($str, '0'), ',');
        }
        return $str;
    };

    $namaBendunganLower = mb_strtolower((string) ($bendungan->nama ?? ''));
    $isJatigede = str_contains($namaBendunganLower, 'jatigede');

    // [field, label, tipe, desimal, tebal?]
    // tipe: 'num' = angka (rata kanan), 'text' = teks (rata kiri)
    $kolom = [
        // Bagian 2: Elevasi, Volume & Tampungan
        ['elevasi_man',             'Elevasi MAN (mdpl)',              'num', 3, false],
        ['elevasi_maw',             'Elevasi MAW (mdpl)',              'num', 3, false],
        ['elevasi_ma_terkini',      'Elevasi MA Terkini (mdpl)',       'num', 3, true],
        ['volume_normal',           'Vol. Normal (m³)',                'num', 3, false],
        ['volume_tampungan_total',  'Vol. Tampungan Total (m³)',       'num', 3, false],
        ['volume_terkini',          'Vol. Terkini (m³)',               'num', 3, true],
        ['volume_efektif',          'Vol. Efektif (m³)',               'num', 3, false],
        ['volume_efektif_saat_ini', 'Vol. Efektif Saat Ini (m³)',      'num', 3, false],
        ['tampungan_mati',          'Tamp. Mati (m³)',                 'num', 3, false],
        ['elevasi_tampungan_mati',  'Elev. Tamp. Mati (mdpl)',         'num', 3, false],
        ['tampungan_kosong',        'Tamp. Kosong (m³)',               'num', 3, false],
        ['tampungan_lebih',         'Tamp. Lebih (m³)',                'num', 3, false],
        ['luas_genangan_man',       'Luas Genangan MAN (km²)',         'num', 4, false],
        ['luas_genangan',           'Luas Genangan Terkini (km²)',     'num', 4, false],
        // Bagian 3: Debit, Rembesan & Cuaca
        ['q_inflow',                'Q-Inflow (m³/det)',               'num', 4, false],
        ['q_outflow_irrigation',    'Q-Outflow Irigasi (m³/det)',      'num', 4, false],
        ['q_outflow_intake_pdam',   'Q-Outflow Intake PDAM (m³/det)',  'num', 4, false],
        ['q_outflow_spillway',      'Q-Outflow Spillway (m³/det)',     'num', 4, false],
    ];
    if ($isJatigede) {
        $kolom[] = ['q_outflow_pww', 'Q-Outflow PWW (m³/det)', 'num', 4, false];
    }
    $kolom = array_merge($kolom, [
        ['q_outflow_total',         'Q-Outflow Jumlah (m³/det)',       'num', 4, true],
        ['rembesan_1',              'Rembesan 1',                      'num', 4, false],
        ['rembesan_total',          'Rembesan Jumlah',                 'num', 4, false],
        ['curah_hujan',             'Curah Hujan (mm)',                'num', 2, false],
        ['waktu_hujan',             'Waktu Hujan',                     'text', 0, false],
        ['jam_pengamatan_ch',       'Jam Pengamatan CH',               'text', 0, false],
        ['cuaca',                   'Cuaca',                           'text', 0, false],
        ['kecepatan_angin',         'Kec. Angin (km/jam)',             'num', 2, false],
        ['suhu',                    'Suhu (°C)',                       'num', 1, false],
        // Bagian 4: Irigasi
        ['periode_tanam',           'Periode Tanam',                   'text', 0, false],
        ['layanan_irigasi_total',   'Layanan Irigasi Total (Ha)',      'num', 2, false],
    ]);

    $adaRembesan2 = collect($laporans)->contains(function ($row) {
        $val = is_array($row) ? ($row['rembesan_2'] ?? null) : ($row->rembesan_2 ?? null);
        return $val !== null && $val !== '' && (float) $val != 0.0;
    });
    if ($adaRembesan2) {
        $idxRembesan1 = array_search('rembesan_1', array_column($kolom, 0), true);
        array_splice($kolom, $idxRembesan1 + 1, 0, [
            ['rembesan_2', 'Rembesan 2', 'num', 4, false],
        ]);
    }
    $totalKolom = count($kolom) + 4; // + tanggal, jam, status, aksi

    $status    = strtoupper((string) request('status'));
    $dari      = (string) request('dari');
    $sampai    = (string) request('sampai');
    $adaFilter = $status !== '' || $dari !== '' || $sampai !== '';

    $cfgStatus = config('bendungan_status');
    $defaultStatus = $cfgStatus['default'] ?? [
        'normal_label' => 'NORMAL',
        'normal'       => 712.500,
        'waspada'      => 712.650,
        'siaga'        => 712.800,
        'awas'         => 713.570,
    ];
    $activeStatusCfg = $defaultStatus;
    if ($namaBendunganLower !== '' && !empty($cfgStatus['profiles']) && is_array($cfgStatus['profiles'])) {
        foreach ($cfgStatus['profiles'] as $prof) {
            foreach ($prof['match'] ?? [] as $kw) {
                $kw = mb_strtolower(trim((string) $kw));
                if ($kw !== '' && str_contains($namaBendunganLower, $kw)) {
                    $activeStatusCfg = array_merge($defaultStatus, $prof);
                    break 2;
                }
            }
        }
    }

    $normalLabel = strtoupper((string) ($activeStatusCfg['normal_label'] ?? 'NORMAL'));
    $waspadaBat  = (float) ($activeStatusCfg['waspada'] ?? 712.650);
    $siagaBat    = (float) ($activeStatusCfg['siaga'] ?? 712.800);
    $awasBat     = (float) ($activeStatusCfg['awas'] ?? 713.570);

    $hitungStatusDariElevasi = function ($elevasiRaw) use ($normalLabel, $waspadaBat, $siagaBat, $awasBat): string {
        if ($elevasiRaw === null || $elevasiRaw === '' || !is_numeric($elevasiRaw)) {
            return $normalLabel;
        }
        $elevasi = (float) $elevasiRaw;

        if ($elevasi >= $awasBat) {
            return 'AWAS';
        }
        if ($elevasi >= $siagaBat) {
            return 'SIAGA';
        }
        if ($elevasi >= $waspadaBat) {
            return 'WASPADA';
        }
        return $normalLabel;
    };
@endphp

<div id="laporanPageState"
     data-has-errors="{{ $errors->any() ? '1' : '0' }}"
     data-edit-id="{{ old('edit_id') }}"
     class="max-w-7xl mx-auto space-y-6">

    <!-- Header -->
    <header class="rounded-3xl bg-gradient-to-br from-sky-100 via-sky-50 to-white border border-sky-200 p-5 sm:p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="min-w-0">
            <p class="text-xs font-semibold text-sky-700">Unit {{ $bendungan->nama }}</p>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#0f2f4a]">Daftar Semua Laporan</h1>
            <p class="mt-1 text-sm text-slate-600">
                Petugas <strong class="text-[#0f2f4a]">{{ auth()->user()->name }}</strong>
                &bull; <strong class="text-[#0f2f4a]">{{ $laporans->total() }}</strong> laporan
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.laporan.cetak') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl text-sm font-bold bg-white hover:bg-sky-50 text-sky-800 border border-sky-200">
                Cetak Laporan
            </a>
            <button type="button" onclick="openModal('modalInputLaporan')"
                    class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl text-sm font-bold bg-[#0a74c9] hover:bg-[#085c9f] text-white cursor-pointer">
                + Input Laporan Baru
            </button>
        </div>
    </header>

    <!-- Pencarian & filter tanggal -->
    <form method="GET" action="{{ route('admin.laporan.index') }}" id="formFilter"
          class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[14rem_11rem_11rem_auto] gap-3 items-end">
        <label class="text-xs font-semibold text-slate-600 sm:col-span-2 lg:col-span-1">
            Status
            <select name="status" class="mt-1 w-full h-10 px-3 rounded-xl border border-slate-200 bg-sky-50/50 text-sm text-[#0f2f4a] focus:outline-none focus:border-sky-600 focus:ring-2 focus:ring-sky-200">
                <option value="">Semua status</option>
                <option value="NORMAL" @selected($status === 'NORMAL' || ($normalLabel !== 'NORMAL' && $status === $normalLabel))>{{ $normalLabel }}</option>
                <option value="WASPADA" @selected($status === 'WASPADA')>WASPADA</option>
                <option value="SIAGA" @selected($status === 'SIAGA')>SIAGA</option>
                <option value="AWAS" @selected($status === 'AWAS')>AWAS</option>
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">
            Dari tanggal
            <input type="date" name="dari" id="filterDari" value="{{ $dari }}" class="mt-1 w-full h-10 px-3 rounded-xl border border-slate-200 bg-sky-50/50 text-sm text-[#0f2f4a] focus:outline-none focus:border-sky-600 focus:ring-2 focus:ring-sky-200">
        </label>
        <label class="text-xs font-semibold text-slate-600">
            Sampai tanggal
            <input type="date" name="sampai" id="filterSampai" value="{{ $sampai }}" class="mt-1 w-full h-10 px-3 rounded-xl border border-slate-200 bg-sky-50/50 text-sm text-[#0f2f4a] focus:outline-none focus:border-sky-600 focus:ring-2 focus:ring-sky-200">
        </label>
        <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-1">
            <noscript>
                <button type="submit" class="h-10 px-5 rounded-xl text-sm font-bold bg-[#0a74c9] text-white">Terapkan</button>
            </noscript>
            @if($adaFilter)
                <a href="{{ route('admin.laporan.index') }}" class="h-10 px-4 inline-flex items-center rounded-xl text-sm font-bold text-sky-800 border border-sky-200 hover:bg-sky-50">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 border-b border-sky-100">
            <h2 class="text-base font-extrabold text-[#0f2f4a]">Rekapitulasi Data Hidrologi &amp; Tampungan</h2>
            <div class="flex flex-wrap items-center gap-2" aria-label="Lompat ke kelompok kolom">
                @foreach(['elevasi_man' => 'Elevasi & Volume', 'q_inflow' => 'Debit & Cuaca', 'periode_tanam' => 'Irigasi'] as $awal => $nama)
                    <button type="button" data-lompat="{{ $awal }}"
                            class="px-3 py-1.5 rounded-full text-xs font-bold bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-200 cursor-pointer">
                        {{ $nama }}
                    </button>
                @endforeach
            </div>
        </div>

        <div id="tabelScroll" class="overflow-auto max-h-[70vh]">
            <table class="w-full text-xs sm:text-sm text-left border-collapse">
                <thead>
                    <tr class="text-slate-600 text-[11px]">
                        <th class="sticky top-0 left-0 z-30 bg-sky-50 border-b border-sky-200 py-3 px-3.5 font-bold whitespace-nowrap">Tanggal</th>
                        <th class="sticky top-0 z-20 bg-sky-50 border-b border-sky-200 py-3 px-3.5 font-bold whitespace-nowrap">Jam</th>
                        <th class="sticky top-0 z-20 bg-sky-50 border-b border-sky-200 py-3 px-3.5 font-bold whitespace-nowrap text-center">Status</th>
                        @foreach($kolom as [$field, $label, $tipe])
                            <th data-kolom="{{ $field }}" class="sticky top-0 z-20 bg-sky-50 border-b border-sky-200 py-3 px-3.5 font-bold whitespace-nowrap {{ $tipe === 'num' ? 'text-right' : 'text-left' }}">{{ $label }}</th>
                        @endforeach
                        <th class="sticky top-0 z-20 bg-sky-50 border-b border-sky-200 py-3 px-3.5 font-bold whitespace-nowrap text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-slate-700">
                    @forelse($laporans as $item)
                        @php
                            $st = strtoupper((string) ($item->status_keamanan ?? $hitungStatusDariElevasi($item->elevasi_ma_terkini)));
                            $badgeClass = match ($st) {
                                'AWAS'    => 'bg-red-600 text-white',
                                'SIAGA'   => 'bg-yellow-300 text-yellow-950',
                                'WASPADA' => 'bg-green-500 text-white',
                                default   => 'bg-white text-slate-700 ring-1 ring-slate-300',
                            };
                        @endphp
                        <tr class="group hover:bg-sky-50 transition">
                            <td class="sticky left-0 z-10 bg-white group-hover:bg-sky-50 py-3 px-3.5 font-medium text-[#0f2f4a] whitespace-nowrap">
                                {{ $item->tanggal_laporan->format('d/m/Y') }}
                            </td>
                            <td class="py-3 px-3.5 tabular-nums text-slate-600 whitespace-nowrap">
                                {{ substr($item->jam_laporan, 0, 5) }}
                            </td>

                            <td class="py-3 px-3.5 text-center whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold tracking-wide {{ $badgeClass }}">
                                    {{ $st }}
                                </span>
                            </td>

                            @foreach($kolom as [$field, $label, $tipe, $dec, $tebal])
                                @if($tipe === 'num')
                                    <td class="py-3 px-3.5 tabular-nums text-right whitespace-nowrap {{ $tebal ? 'font-bold text-[#0f2f4a] bg-sky-50/60' : '' }}">
                                        {{ $fmtFloat($item->{$field}, $dec) }}
                                    </td>
                                @else
                                    <td class="py-3 px-3.5 whitespace-nowrap">
                                        {{ filled($item->{$field}) ? $item->{$field} : '-' }}
                                    </td>
                                @endif
                            @endforeach

                            <td class="py-3 px-3.5 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            onclick="openModal('modalEditLaporan{{ $item->id }}')"
                                            class="px-3 py-1 rounded-lg text-xs font-bold bg-sky-100 hover:bg-sky-200 text-sky-800 transition cursor-pointer">
                                        Edit
                                    </button>
                                    <button type="button"
                                            onclick="openModal('modalHapusLaporan{{ $item->id }}')"
                                            class="px-3 py-1 rounded-lg text-xs font-semibold bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 transition cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $totalKolom }}" class="py-10 px-4 text-center">
                                <div class="inline-flex flex-col items-center gap-1 text-slate-500">
                                    <span class="text-sm font-semibold text-[#0f2f4a]">{{ $adaFilter ? 'Tidak ada laporan yang cocok.' : 'Belum ada laporan yang diinput.' }}</span>
                                    <span class="text-xs">
                                        @if($adaFilter)
                                            Ubah status atau rentang tanggal.
                                        @else
                                            Klik tombol <strong>+ Input Laporan Baru</strong> di bagian atas halaman untuk menambahkan data.
                                        @endif
                                    </span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    @if($laporans->hasPages())
        <div class="bg-white rounded-xl px-4 py-3 shadow-sm border border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs sm:text-sm">
            <span class="text-slate-600">
                Menampilkan <strong class="text-[#0f2f4a]">{{ $laporans->firstItem() }}</strong>–<strong class="text-[#0f2f4a]">{{ $laporans->lastItem() }}</strong>
                dari <strong class="text-[#0f2f4a]">{{ $laporans->total() }}</strong> laporan
            </span>
            <div class="flex flex-wrap items-center gap-1">
                @if($laporans->onFirstPage())
                    <span class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-400 cursor-not-allowed">&laquo;</span>
                @else
                    <a href="{{ $laporans->previousPageUrl() }}"
                       class="px-3 py-1.5 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-800 font-semibold transition">&laquo;</a>
                @endif

                @foreach($laporans->getUrlRange(1, $laporans->lastPage()) as $page => $url)
                    @if($page == $laporans->currentPage())
                        <span class="px-3 py-1.5 rounded-lg bg-[#0a74c9] text-white font-extrabold">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}"
                           class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium transition">{{ $page }}</a>
                    @endif
                @endforeach

                @if($laporans->hasMorePages())
                    <a href="{{ $laporans->nextPageUrl() }}"
                       class="px-3 py-1.5 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-800 font-semibold transition">&raquo;</a>
                @else
                    <span class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-400 cursor-not-allowed">&raquo;</span>
                @endif
            </div>
        </div>
    @endif
</div>

<!-- Modal Input Laporan Baru -->
<div id="modalInputLaporan"
     class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/50 backdrop-blur-[2px] p-4 sm:p-6"
     role="dialog" aria-modal="true">
    <div class="min-h-full flex items-center justify-center">
        <form method="POST" action="{{ route('admin.laporan.store') }}"
              class="w-full max-w-6xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
            @csrf
            <div class="px-6 py-4 bg-sky-50 text-[#0f2f4a] flex items-center justify-between border-b border-sky-200 shrink-0">
                <div>
                    <span class="text-[11px] font-bold text-sky-700">Form Pencatatan</span>
                    <h2 class="text-base sm:text-lg font-bold text-[#0f2f4a]">
                        Input Laporan Kondisi MA &amp; Volume Waduk — {{ $bendungan->nama }}
                    </h2>
                </div>
                <button type="button" onclick="closeModal('modalInputLaporan')"
                        class="w-8 h-8 rounded-lg bg-white hover:bg-sky-100 border border-sky-200 text-slate-600 flex items-center justify-center font-bold transition cursor-pointer">
                    &times;
                </button>
            </div>

            <div class="p-6 overflow-y-auto space-y-4">
                @include('admin.laporan.form_fields', ['laporan' => null])
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5 shrink-0">
                <button type="button" onclick="closeModal('modalInputLaporan')"
                        class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-700 bg-slate-200 hover:bg-slate-300 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl text-sm font-extrabold bg-[#0a74c9] hover:bg-[#085c9f] text-white shadow-sm transition cursor-pointer">
                    Simpan Laporan
                </button>
            </div>
        </form>
    </div>
</div>

@foreach($laporans as $item)
    <!-- Modal Edit Laporan #{{ $item->id }} -->
    <div id="modalEditLaporan{{ $item->id }}"
         class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/50 backdrop-blur-[2px] p-4 sm:p-6"
         role="dialog" aria-modal="true">
        <div class="min-h-full flex items-center justify-center">
            <form method="POST" action="{{ route('admin.laporan.update', $item->id) }}"
                  class="w-full max-w-6xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
                @csrf
                @method('PUT')
                <input type="hidden" name="edit_id" value="{{ $item->id }}">

                <div class="px-6 py-4 bg-sky-50 text-[#0f2f4a] flex items-center justify-between border-b border-sky-200 shrink-0">
                    <div>
                        <span class="text-[11px] font-bold text-sky-700">Perbarui Data</span>
                        <h2 class="text-base sm:text-lg font-bold text-[#0f2f4a]">
                            Edit Laporan {{ $item->tanggal_laporan->format('d/m/Y') }} {{ substr($item->jam_laporan, 0, 5) }} — {{ $bendungan->nama }}
                        </h2>
                    </div>
                    <button type="button" onclick="closeModal('modalEditLaporan{{ $item->id }}')"
                            class="w-8 h-8 rounded-lg bg-white hover:bg-sky-100 border border-sky-200 text-slate-600 flex items-center justify-center font-bold transition cursor-pointer">
                        &times;
                    </button>
                </div>

                <div class="p-6 overflow-y-auto space-y-4">
                    @include('admin.laporan.form_fields', ['laporan' => $item])
                </div>

                <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5 shrink-0">
                    <button type="button" onclick="closeModal('modalEditLaporan{{ $item->id }}')"
                            class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-700 bg-slate-200 hover:bg-slate-300 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2 rounded-xl text-sm font-extrabold bg-[#0a74c9] hover:bg-[#085c9f] text-white shadow-sm transition cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus #{{ $item->id }} -->
    <div id="modalHapusLaporan{{ $item->id }}"
         class="fixed inset-0 z-50 hidden overflow-y-auto bg-slate-900/50 backdrop-blur-[2px] p-4"
         role="dialog" aria-modal="true">
        <div class="min-h-full flex items-center justify-center">
            <form method="POST" action="{{ route('admin.laporan.destroy', $item->id) }}"
                  class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
                @csrf
                @method('DELETE')

                <div class="px-6 py-4 bg-sky-50 text-[#0f2f4a] flex items-center justify-between border-b border-sky-200">
                    <h2 class="text-base font-bold text-[#0f2f4a]">Konfirmasi Hapus Laporan</h2>
                    <button type="button" onclick="closeModal('modalHapusLaporan{{ $item->id }}')"
                            class="w-8 h-8 rounded-lg bg-white hover:bg-sky-100 border border-sky-200 text-slate-600 flex items-center justify-center font-bold transition cursor-pointer">
                        &times;
                    </button>
                </div>

                <div class="p-6 text-sm text-slate-700 leading-relaxed">
                    Yakin ingin menghapus laporan tanggal
                    <strong class="text-[#0f2f4a]">{{ $item->tanggal_laporan->format('d/m/Y') }}</strong> jam
                    <strong class="text-[#0f2f4a]">{{ substr($item->jam_laporan, 0, 5) }}</strong>?
                    <p class="text-xs text-red-600 font-medium mt-2">
                        Data yang dihapus tidak bisa dikembalikan.
                    </p>
                </div>

                <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeModal('modalHapusLaporan{{ $item->id }}')"
                            class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-700 bg-slate-200 hover:bg-slate-300 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl text-sm font-bold bg-red-600 hover:bg-red-700 text-white shadow-sm transition cursor-pointer">
                        Ya, Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
    function openModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden');
        const anyOpen = document.querySelector('[role="dialog"]:not(.hidden)');
        if (!anyOpen) {
            document.body.classList.remove('overflow-hidden');
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('[role="dialog"]:not(.hidden)').forEach(function (modal) {
                modal.classList.add('hidden');
            });
            document.body.classList.remove('overflow-hidden');
        }
    });

    document.querySelectorAll('[data-lompat]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            const wadah = document.getElementById('tabelScroll');
            const tujuan = wadah.querySelector('[data-kolom="' + tombol.dataset.lompat + '"]');
            const tetap = wadah.querySelector('thead th');
            if (!tujuan) return;
            const geser = tujuan.getBoundingClientRect().left - tetap.getBoundingClientRect().right;
            wadah.scrollBy({ left: geser, behavior: 'smooth' });
        });
    });

    // Cegah rentang tanggal terbalik
    const dari = document.getElementById('filterDari');
    const sampai = document.getElementById('filterSampai');
    function batasiTanggal() {
        sampai.min = dari.value;
        dari.max = sampai.value;
    }
    dari.addEventListener('change', batasiTanggal);
    sampai.addEventListener('change', batasiTanggal);
    batasiTanggal();

    // Filter otomatis: kirim form setiap kali status atau tanggal berubah
    const formFilter = document.getElementById('formFilter');
    let jedaFilter;
    formFilter.addEventListener('change', function (e) {
        clearTimeout(jedaFilter);
        // Tahun yang belum selesai diketik (mis. 0002) jangan dikirim dulu
        if (e.target.type === 'date' && e.target.value && e.target.value < '2000') return;
        const jeda = e.target.type === 'date' ? 800 : 0;
        jedaFilter = setTimeout(function () {
            formFilter.requestSubmit();
        }, jeda);
    });

    document.addEventListener('DOMContentLoaded', function () {
        const stateEl = document.getElementById('laporanPageState');
        if (!stateEl) return;

        const hasErrors = stateEl.dataset.hasErrors === '1';
        if (!hasErrors) return;

        const editId = stateEl.dataset.editId;
        const target = editId ? 'modalEditLaporan' + editId : 'modalInputLaporan';
        openModal(target);
    });
</script>
@endpush
