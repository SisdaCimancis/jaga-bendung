@extends('layouts.app')

@section('title', 'Cetak Laporan — ' . $bendungan->nama)

@push('styles')
<style>
    .sheet-card {
        border: 2px solid #0f172a;
        background: #ffffff;
        color: #0f172a;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 11.5px;
    }
    .sheet-title {
        background: #93c5fd;
        color: #0f172a;
        font-weight: 800;
        text-align: center;
        font-size: 15px;
        padding: 7px 10px;
        border-bottom: 2px solid #0f172a;
        text-transform: uppercase;
    }
    .sheet-meta {
        width: 100%;
        border-collapse: collapse;
    }
    .sheet-meta td {
        border: 1px solid #1e293b;
        padding: 5px 8px;
        vertical-align: middle;
    }
    .sheet-grid {
        width: 100%;
        border-collapse: collapse;
    }
    .sheet-grid th {
        background: #fde68a;
        color: #0f172a;
        font-weight: 800;
        text-align: center;
        padding: 5px 8px;
        border: 1px solid #1e293b;
        font-size: 11px;
        text-transform: uppercase;
    }
    .sheet-grid td {
        border: 1px solid #1e293b;
        padding: 4.5px 8px;
        vertical-align: middle;
    }
    .sheet-subhead td {
        background: #fed7aa;
        font-weight: 800;
        text-align: center;
        color: #0f172a;
    }
    .sheet-num {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .sheet-pct {
        text-align: right;
        font-weight: 700;
        color: #be123c;
        white-space: nowrap;
    }
    .st-normal  { background: #ffffff; color: #0f172a; }
    .st-waspada { background: #22c55e; color: #052e16; font-weight: 700; }
    .st-siaga   { background: #facc15; color: #422006; font-weight: 700; }
    .st-awas    { background: #ef4444; color: #ffffff; font-weight: 700; }

    .report-page {
        margin-bottom: 20px;
    }
    .report-page:last-child {
        margin-bottom: 0;
    }

    @media print {
        .no-print {
            display: none !important;
        }
        body {
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        #cetakPageWrapper {
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        #previewBox {
            border: 0 !important;
            padding: 0 !important;
            background: #ffffff !important;
            max-height: none !important;
            overflow: visible !important;
        }
        .report-page {
            page-break-after: always;
            break-after: page;
            margin-bottom: 0 !important;
            padding: 8px 12px;
        }
        .report-page:last-child {
            page-break-after: auto;
            break-after: auto;
        }
    }
</style>
@endpush

@section('content')
@php
    $cfgStatus = config('bendungan_status');
    $defaultStatus = $cfgStatus['default'] ?? [
        'normal_label' => 'NORMAL',
        'normal'       => 712.500,
        'waspada'      => 712.650,
        'siaga'        => 712.800,
        'awas'         => 713.570,
    ];
    $activeStatusCfg = $defaultStatus;
    $namaBendunganLower = mb_strtolower((string) ($bendungan->nama ?? ''));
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

    $hitungStatusDariElevasi = function ($elevasiRaw) use ($activeStatusCfg): string {
        $normalLabel = strtoupper((string) ($activeStatusCfg['normal_label'] ?? 'NORMAL'));
        if ($elevasiRaw === null || $elevasiRaw === '') {
            return $normalLabel;
        }
        $elevasi = (float) $elevasiRaw;
        $awas    = (float) ($activeStatusCfg['awas'] ?? 713.570);
        $siaga   = (float) ($activeStatusCfg['siaga'] ?? 712.800);
        $waspada = (float) ($activeStatusCfg['waspada'] ?? 712.650);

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
    };

    $collection = $laporans instanceof \Illuminate\Pagination\AbstractPaginator
        ? $laporans->getCollection()
        : collect($laporans);

    $exportItems = $collection->map(function ($row) use ($hitungStatusDariElevasi, $activeStatusCfg) {
        $st = strtoupper((string) ($row->status_keamanan ?? $hitungStatusDariElevasi($row->elevasi_ma_terkini)));
        return [
            'id'                      => $row->id,
            'tanggal_iso'             => $row->tanggal_laporan->toDateString(),
            'tanggal_fmt'             => $row->tanggal_laporan->format('d/m/Y'),
            'tanggal_panjang'         => $row->tanggal_laporan->translatedFormat('l, d F Y'),
            'jam_fmt'                 => substr((string) $row->jam_laporan, 0, 5) . ' WIB',
            'status'                  => $st,
            'elevasi_man'             => $row->elevasi_man,
            'elevasi_maw'             => $row->elevasi_maw,
            'elevasi_ma_terkini'      => $row->elevasi_ma_terkini,
            'volume_normal'           => $row->volume_normal,
            'volume_tampungan_total'  => $row->volume_tampungan_total,
            'volume_terkini'          => $row->volume_terkini,
            'volume_efektif'          => $row->volume_efektif,
            'volume_efektif_saat_ini' => $row->volume_efektif_saat_ini,
            'tampungan_mati'          => $row->tampungan_mati,
            'elevasi_tampungan_mati'  => $row->elevasi_tampungan_mati,
            'tampungan_kosong'        => $row->tampungan_kosong,
            'tampungan_lebih'         => $row->tampungan_lebih,
            'luas_genangan_man'       => $row->luas_genangan_man,
            'luas_genangan'           => $row->luas_genangan,
            'q_inflow'                => $row->q_inflow,
            'q_outflow_irrigation'    => $row->q_outflow_irrigation,
            'q_outflow_intake_pdam'   => $row->q_outflow_intake_pdam,
            'q_outflow_spillway'      => $row->q_outflow_spillway,
            'q_outflow_total'         => $row->q_outflow_total,
            'rembesan_1'              => $row->rembesan_1,
            'rembesan_2'              => $row->rembesan_2,
            'rembesan_total'          => $row->rembesan_total,
            'curah_hujan'             => $row->curah_hujan,
            'waktu_hujan'             => $row->waktu_hujan,
            'jam_pengamatan_ch'       => $row->jam_pengamatan_ch,
            'cuaca'                   => $row->cuaca,
            'kecepatan_angin'         => $row->kecepatan_angin,
            'suhu'                    => $row->suhu,
            'periode_tanam'           => $row->periode_tanam,
            'layanan_irigasi_total'   => $row->layanan_irigasi_total,
            'normal_label'            => strtoupper((string) ($activeStatusCfg['normal_label'] ?? 'NORMAL')),
            'batas_normal'            => $row->batas_normal ?? $activeStatusCfg['normal'],
            'batas_waspada'           => $row->batas_waspada ?? $activeStatusCfg['waspada'],
            'batas_siaga'             => $row->batas_siaga ?? $activeStatusCfg['siaga'],
            'batas_awas'              => $row->batas_awas ?? $activeStatusCfg['awas'],
        ];
    })->values();
@endphp

<div id="cetakPageWrapper"
     data-bendungan-nama="{{ $bendungan->nama }}"
     data-export-items='{{ json_encode($exportItems, JSON_HEX_APOS | JSON_HEX_QUOT) }}'
     class="max-w-7xl mx-auto space-y-6">

    <!-- Header -->
    <div class="no-print rounded-2xl bg-[#041c32] text-white p-5 sm:p-6 shadow-md border-b-4 border-[#f5b82e] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-[#f5b82e] text-[#041c32] uppercase mb-1.5">
                <span>UNIT {{ strtoupper($bendungan->nama) }}</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                Preview &amp; Cetak Laporan
            </h1>
            <p class="text-xs sm:text-sm text-sky-200">
                Pilih rentang tanggal atau beberapa tanggal, periksa preview, lalu cetak / simpan PDF.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.laporan.index') }}"
               class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-white/10 hover:bg-white/20 text-white border border-white/20 transition">
                &larr; Kembali
            </a>
            <button type="button" onclick="window.print()"
                    class="px-5 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold bg-[#f5b82e] hover:bg-amber-300 text-[#041c32] shadow-sm transition cursor-pointer">
                Cetak / Download PDF
            </button>
        </div>
    </div>

    <!-- Filter Tanggal -->
    <div class="no-print bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div class="grid grid-cols-2 max-w-md gap-1.5 rounded-xl bg-slate-100 p-1">
            <button type="button" id="btnModeRange" onclick="setCetakMode('range')"
                    class="rounded-lg py-2 text-xs font-bold bg-white text-[#041c32] shadow-sm transition cursor-pointer">
                Rentang Tanggal
            </button>
            <button type="button" id="btnModeMulti" onclick="setCetakMode('multi')"
                    class="rounded-lg py-2 text-xs font-bold text-slate-600 hover:text-[#041c32] transition cursor-pointer">
                Pilih Beberapa Tanggal
            </button>
        </div>

        <div id="boxRange" class="grid grid-cols-1 sm:grid-cols-2 max-w-2xl gap-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Dari Tanggal</label>
                <input type="date" id="tglMulai" value="{{ now()->subDays(7)->toDateString() }}"
                       onchange="renderPreview()"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-800">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Sampai Tanggal</label>
                <input type="date" id="tglSelesai" value="{{ now()->toDateString() }}"
                       onchange="renderPreview()"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-800">
            </div>
        </div>

        <div id="boxMulti" class="hidden space-y-2">
            <div class="flex items-center justify-between max-w-2xl">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Pilih Tanggal Laporan</span>
                <div class="flex gap-3 text-xs font-semibold">
                    <button type="button" id="pilihSemuaTgl" class="text-sky-700 hover:underline cursor-pointer">Pilih semua</button>
                    <button type="button" id="hapusSemuaTgl" class="text-slate-500 hover:underline cursor-pointer">Hapus</button>
                </div>
            </div>
            <div id="daftarCheckboxTanggal"
                 class="max-w-2xl max-h-48 overflow-y-auto rounded-xl border border-slate-200 divide-y divide-slate-100 bg-slate-50/50"></div>
        </div>
    </div>

    <!-- Preview -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="no-print px-5 py-3 bg-[#041c32] text-white border-b-2 border-[#f5b82e] flex items-center justify-between">
            <span class="text-xs font-bold uppercase tracking-wider text-[#f5b82e]">Preview Format Cetak</span>
            <span id="labelJumlahPreview" class="text-xs font-semibold text-sky-200">0 laporan</span>
        </div>
        <div id="previewBox" class="p-4 sm:p-6 bg-slate-100 max-h-[75vh] overflow-y-auto"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const wrap = document.getElementById('cetakPageWrapper');
    if (!wrap) return;

    const bendunganNama = wrap.dataset.bendunganNama || 'BENDUNGAN';
    let items = [];
    try {
        items = JSON.parse(wrap.dataset.exportItems || '[]');
    } catch (e) {
        items = [];
    }

    let mode = 'range';

    function esc(v) {
        const d = document.createElement('div');
        d.textContent = v !== null && v !== undefined ? String(v) : '';
        return d.innerHTML;
    }

    function fmtNum(v, dec) {
        if (v === null || v === undefined || v === '') return '-';
        const n = Number(v);
        if (Number.isNaN(n)) return String(v);
        let s = n.toLocaleString('id-ID', { minimumFractionDigits: dec, maximumFractionDigits: dec });
        if (s.indexOf(',') !== -1) {
            s = s.replace(/0+$/, '').replace(/,$/, '');
        }
        return s || '0';
    }

    function fmtPct(part, total) {
        const p = Number(part);
        const t = Number(total);
        if (Number.isNaN(p) || Number.isNaN(t) || t <= 0) return '-';
        return ((p / t) * 100).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';
    }

    function fmtText(v) {
        if (v === null || v === undefined || String(v).trim() === '') return '-';
        return esc(v);
    }

    function buildCheckboxList() {
        const box = document.getElementById('daftarCheckboxTanggal');
        if (!box) return;
        if (!items.length) {
            box.innerHTML = '<div class="p-3 text-xs text-slate-500">Belum ada data laporan.</div>';
            return;
        }
        box.innerHTML = items.map(function (it, idx) {
            return '<label class="flex items-center justify-between px-3.5 py-2 text-xs hover:bg-amber-50/60 cursor-pointer">' +
                '<span class="flex items-center gap-2.5">' +
                    '<input type="checkbox" class="js-tgl-chk rounded border-slate-300" value="' + esc(it.id) + '" ' + (idx === 0 ? 'checked' : '') + ' onchange="renderPreview()">' +
                    '<strong class="text-[#041c32]">' + esc(it.tanggal_fmt) + '</strong>' +
                    '<span class="text-slate-500">(' + esc(it.jam_fmt) + ')</span>' +
                '</span>' +
                '<span class="font-bold text-[11px] px-2 py-0.5 rounded bg-slate-200 text-slate-800">' + esc(it.status) + '</span>' +
            '</label>';
        }).join('');
    }

    window.setCetakMode = function (newMode) {
        mode = newMode;
        const bRange = document.getElementById('btnModeRange');
        const bMulti = document.getElementById('btnModeMulti');
        const boxRange = document.getElementById('boxRange');
        const boxMulti = document.getElementById('boxMulti');

        if (mode === 'multi') {
            bMulti.className = 'rounded-lg py-2 text-xs font-bold bg-white text-[#041c32] shadow-sm transition cursor-pointer';
            bRange.className = 'rounded-lg py-2 text-xs font-bold text-slate-600 hover:text-[#041c32] transition cursor-pointer';
            boxRange.classList.add('hidden');
            boxMulti.classList.remove('hidden');
        } else {
            bRange.className = 'rounded-lg py-2 text-xs font-bold bg-white text-[#041c32] shadow-sm transition cursor-pointer';
            bMulti.className = 'rounded-lg py-2 text-xs font-bold text-slate-600 hover:text-[#041c32] transition cursor-pointer';
            boxMulti.classList.add('hidden');
            boxRange.classList.remove('hidden');
        }
        renderPreview();
    };

    document.getElementById('pilihSemuaTgl')?.addEventListener('click', function () {
        document.querySelectorAll('.js-tgl-chk').forEach(function (c) { c.checked = true; });
        renderPreview();
    });

    document.getElementById('hapusSemuaTgl')?.addEventListener('click', function () {
        document.querySelectorAll('.js-tgl-chk').forEach(function (c) { c.checked = false; });
        renderPreview();
    });

    function getFilteredItems() {
        if (mode === 'multi') {
            const ids = Array.from(document.querySelectorAll('.js-tgl-chk:checked')).map(function (c) { return String(c.value); });
            return items.filter(function (it) { return ids.indexOf(String(it.id)) !== -1; });
        }
        const s = document.getElementById('tglMulai')?.value || '';
        const e = document.getElementById('tglSelesai')?.value || '';
        if (!s || !e) return [];
        const minD = s <= e ? s : e;
        const maxD = s <= e ? e : s;
        return items.filter(function (it) { return it.tanggal_iso >= minD && it.tanggal_iso <= maxD; });
    }

    function renderSingleSheet(it) {
        const volTot = it.volume_tampungan_total || it.volume_normal;
        const pctVol = fmtPct(it.volume_terkini, volTot);
        const pctKosong = fmtPct(it.tampungan_kosong, volTot);
        const pctEfektif = fmtPct(it.volume_efektif_saat_ini || it.volume_efektif, it.volume_terkini || volTot);
        const pctMati = fmtPct(it.tampungan_mati, it.volume_terkini || volTot);

        return '<section class="report-page">' +
            '<div class="sheet-card">' +
                '<div class="sheet-title">' + esc(bendunganNama.toUpperCase()) + '</div>' +

                '<table class="sheet-meta">' +
                    '<tr>' +
                        '<td style="width:22%;font-weight:700">Tanggal</td>' +
                        '<td style="width:46%;text-align:center;font-weight:700">' + esc(it.tanggal_panjang) + '</td>' +
                        '<td style="width:18%;text-align:center;background:#facc15;font-weight:800">' + esc(it.jam_fmt) + '</td>' +
                        '<td style="width:14%;text-align:center;background:#fef08a;font-weight:800">BOBOT %</td>' +
                    '</tr>' +
                '</table>' +

                '<table class="sheet-grid">' +
                    '<tbody>' +
                        '<tr><td style="width:22%">Elevasi MAN</td><td style="width:26%"></td><td style="width:20%" class="sheet-num">' + fmtNum(it.elevasi_man, 3) + ' mdpl</td><td style="width:18%"></td><td style="width:14%"></td></tr>' +
                        '<tr><td>Volume Normal</td><td></td><td class="sheet-num">' + fmtNum(it.volume_normal, 3) + ' m³</td><td></td><td></td></tr>' +
                        '<tr><td>Volume Tampungan Total</td><td></td><td class="sheet-num">' + fmtNum(it.volume_tampungan_total, 3) + ' m³</td><td></td><td></td></tr>' +
                        '<tr><td>Elevasi MAW</td><td></td><td class="sheet-num">' + fmtNum(it.elevasi_maw, 3) + ' mdpl</td><td></td><td></td></tr>' +
                        '<tr><td style="font-weight:700">Elevasi MA Terkini</td><td></td><td class="sheet-num" style="font-weight:700">' + fmtNum(it.elevasi_ma_terkini, 3) + ' mdpl</td><td></td><td></td></tr>' +
                        '<tr><td style="font-weight:700">Volume Terkini</td><td></td><td class="sheet-num" style="font-weight:700">' + fmtNum(it.volume_terkini, 3) + ' m³</td><td></td><td class="sheet-pct">' + pctVol + '</td></tr>' +
                        '<tr><td>Volume Efektif</td><td></td><td class="sheet-num">' + fmtNum(it.volume_efektif, 3) + ' m³</td><td></td><td></td></tr>' +
                        '<tr><td>Volume Efektif Saat Ini</td><td></td><td class="sheet-num">' + fmtNum(it.volume_efektif_saat_ini, 3) + ' m³</td><td></td><td class="sheet-pct">' + pctEfektif + '</td></tr>' +
                        '<tr><td>Elevasi Tampungan Mati</td><td></td><td class="sheet-num">' + fmtNum(it.elevasi_tampungan_mati, 3) + ' mdpl</td><td></td><td class="sheet-pct">' + pctMati + '</td></tr>' +
                        '<tr><td>Luas Genangan MAN</td><td></td><td class="sheet-num">' + fmtNum(it.luas_genangan_man, 4) + ' km²</td><td></td><td></td></tr>' +
                        '<tr><td>Luas Genangan Terkini</td><td></td><td class="sheet-num">' + fmtNum(it.luas_genangan, 4) + ' km²</td><td></td><td class="sheet-pct">' + pctKosong + '</td></tr>' +
                        '<tr><td>Q-Inflow</td><td></td><td class="sheet-num">' + fmtNum(it.q_inflow, 4) + ' m³/det</td><td></td><td></td></tr>' +
                        '<tr><td rowspan="4" style="vertical-align:top;font-weight:700">Q-Outflow</td><td>Irrigation Outlet</td><td class="sheet-num">' + fmtNum(it.q_outflow_irrigation, 4) + ' m³/det</td><td></td><td></td></tr>' +
                        '<tr><td>Intake PDAM</td><td class="sheet-num">' + fmtNum(it.q_outflow_intake_pdam, 4) + ' m³/det</td><td></td><td></td></tr>' +
                        '<tr><td>Spillway</td><td class="sheet-num">' + fmtNum(it.q_outflow_spillway, 4) + ' m³/det</td><td></td><td></td></tr>' +
                        '<tr><td style="text-align:right;font-weight:700">Jumlah</td><td class="sheet-num" style="font-weight:700">' + fmtNum(it.q_outflow_total, 4) + ' m³/det</td><td></td><td></td></tr>' +
                        '<tr><td rowspan="3" style="vertical-align:top;font-weight:700">Rembesan</td><td>Rembesan 1</td><td class="sheet-num">' + fmtNum(it.rembesan_1, 4) + '</td><td></td><td></td></tr>' +
                        '<tr><td>Rembesan 2</td><td class="sheet-num">' + fmtNum(it.rembesan_2, 4) + '</td><td></td><td></td></tr>' +
                        '<tr><td style="text-align:right;font-weight:700">Jumlah</td><td class="sheet-num" style="font-weight:700">' + fmtNum(it.rembesan_total, 4) + '</td><td></td><td></td></tr>' +
                        '<tr><td>Curah Hujan</td><td></td><td class="sheet-num">' + fmtNum(it.curah_hujan, 2) + ' mm</td><td></td><td></td></tr>' +
                        '<tr><td>Waktu Hujan</td><td></td><td>' + fmtText(it.waktu_hujan) + '</td><td></td><td></td></tr>' +
                        '<tr><td>Jam Pengamatan CH</td><td></td><td>' + fmtText(it.jam_pengamatan_ch) + '</td><td></td><td></td></tr>' +
                        '<tr><td>Cuaca</td><td></td><td>' + fmtText(it.cuaca) + '</td><td></td><td></td></tr>' +
                        '<tr><td>Kecepatan Angin</td><td></td><td class="sheet-num">' + fmtNum(it.kecepatan_angin, 2) + ' km/jam</td><td></td><td></td></tr>' +
                        '<tr><td>Suhu</td><td></td><td class="sheet-num">' + fmtNum(it.suhu, 1) + ' °C</td><td></td><td></td></tr>' +
                        '<tr><td>Layanan Irigasi Total</td><td></td><td class="sheet-num">' + fmtNum(it.layanan_irigasi_total, 2) + ' Ha</td><td></td><td></td></tr>' +
                        '<tr class="sheet-subhead"><td colspan="4">INFORMASI IRIGASI</td><td>KET.</td></tr>' +
                        '<tr><td>Periode Tanam</td><td colspan="3">' + fmtText(it.periode_tanam) + '</td><td></td></tr>' +
                        '<tr class="sheet-subhead"><td colspan="5">STATUS ELEVASI MUKA AIR WADUK</td></tr>' +
                        '<tr><td style="font-weight:700">SIGN</td><td style="font-weight:700;text-align:center">STATUS</td><td style="font-weight:700;text-align:center">ELEVASI MUKA AIR</td><td style="font-weight:700;text-align:center">KEAMANAN</td><td></td></tr>' +
                        '<tr class="st-normal"><td>White Alert</td><td style="text-align:center">' + esc(it.normal_label) + '</td><td class="sheet-num">' + fmtNum(it.batas_normal, 3) + ' Mdpl</td><td rowspan="4" style="text-align:center;vertical-align:middle;font-weight:800">' + esc(it.status) + '</td><td></td></tr>' +
                        '<tr class="st-waspada"><td>Green Alert</td><td style="text-align:center">WASPADA</td><td class="sheet-num">' + fmtNum(it.batas_waspada, 3) + ' Mdpl</td><td></td></tr>' +
                        '<tr class="st-siaga"><td>Yellow Alert</td><td style="text-align:center">SIAGA</td><td class="sheet-num">' + fmtNum(it.batas_siaga, 3) + ' Mdpl</td><td></td></tr>' +
                        '<tr class="st-awas"><td>Red Alert</td><td style="text-align:center">AWAS</td><td class="sheet-num">' + fmtNum(it.batas_awas, 3) + ' Mdpl</td><td></td></tr>' +
                        '<tr class="sheet-subhead"><td colspan="5">SISA TAMPUNGAN WADUK</td></tr>' +
                        '<tr><td>Volume Terkini</td><td colspan="2"></td><td class="sheet-num">' + fmtNum(it.volume_terkini, 3) + '</td><td class="sheet-pct">' + pctVol + '</td></tr>' +
                        '<tr><td>Tampungan Kosong</td><td colspan="2"></td><td class="sheet-num">' + fmtNum(it.tampungan_kosong, 3) + '</td><td class="sheet-pct">' + pctKosong + '</td></tr>' +
                        '<tr><td>Tampungan Lebih</td><td colspan="2"></td><td class="sheet-num">' + fmtNum(it.tampungan_lebih, 3) + '</td><td class="sheet-num">-</td></tr>' +
                        '<tr><td>Tampungan Efektif</td><td colspan="2"></td><td class="sheet-num">' + fmtNum(it.volume_efektif, 3) + '</td><td class="sheet-pct">' + pctEfektif + '</td></tr>' +
                        '<tr><td>Tampungan Mati</td><td colspan="2"></td><td class="sheet-num">' + fmtNum(it.tampungan_mati, 3) + '</td><td class="sheet-pct">' + pctMati + '</td></tr>' +
                    '</tbody>' +
                '</table>' +
            '</div>' +
        '</section>';
    }

    window.renderPreview = function () {
        const box = document.getElementById('previewBox');
        const lbl = document.getElementById('labelJumlahPreview');
        if (!box) return;

        const filtered = getFilteredItems();
        if (lbl) {
            lbl.textContent = filtered.length + ' laporan';
        }

        if (!filtered.length) {
            box.innerHTML = '<div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-xs text-slate-500">' +
                'Tidak ada laporan pada pilihan tanggal ini.' +
            '</div>';
            return;
        }

        box.innerHTML = filtered.map(renderSingleSheet).join('');
    };

    buildCheckboxList();
    renderPreview();
})();
</script>
@endpush