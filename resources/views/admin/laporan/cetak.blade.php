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
    /* Disamakan dengan badge status di index.blade.php */
    .st-normal  { background: #ffffff; color: #334155; font-weight: 700; }
    .st-waspada { background: #22c55e; color: #ffffff; font-weight: 700; }
    .st-siaga   { background: #fde047; color: #422006; font-weight: 700; }
    .st-awas    { background: #dc2626; color: #ffffff; font-weight: 700; }

    .pie-section {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        padding: 12px;
        background: #ffffff;
        border-top: 1px solid #1e293b;
    }
    .pie-box {
        border: 1px solid #94a3b8;
        padding: 8px 10px;
        background: #ffffff;
    }
    .pie-box-title {
        text-align: center;
        font-weight: 800;
        font-size: 12px;
        color: #0f172a;
        text-transform: uppercase;
        margin-bottom: 6px;
    }
    .pie-legend {
        margin-top: 6px;
        font-size: 10.5px;
        color: #0f172a;
    }
    .pie-legend-item {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-top: 2px;
    }
    .pie-swatch {
        width: 9px;
        height: 9px;
        display: inline-block;
        flex: none;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .report-page {
        margin-bottom: 20px;
    }
    .report-page:last-child {
        margin-bottom: 0;
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 8mm;
        }

        /* Sembunyikan semua elemen luar dari layout utama tanpa menyisakan ruang */
        body > *:not(:has(#cetakPageWrapper)) {
            display: none !important;
        }
        body *:not(:has(#cetakPageWrapper)):not(#cetakPageWrapper):not(#cetakPageWrapper *) {
            display: none !important;
        }

        .no-print {
            display: none !important;
        }

        html,
        body {
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* Hilangkan padding/margin container pembungkus dari layouts.app */
        body *:has(#cetakPageWrapper) {
            margin: 0 !important;
            padding: 0 !important;
            max-width: 100% !important;
            width: 100% !important;
            border: none !important;
            box-shadow: none !important;
            background: #ffffff !important;
        }

        #cetakPageWrapper {
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        #cetakPageWrapper > div {
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        #previewBox {
            border: 0 !important;
            padding: 0 !important;
            margin: 0 !important;
            background: #ffffff !important;
            max-height: none !important;
            overflow: visible !important;
        }

        /* Satu laporan = satu halaman, tidak boleh terbelah */
        .report-page {
            break-inside: avoid;
            page-break-inside: avoid;
            break-after: page;
            page-break-after: always;
            margin: 0 !important;
            padding: 0 !important;
        }
        .report-page:last-child {
            break-after: auto;
            page-break-after: auto;
        }

        /* Pemadatan agar muat satu halaman A4 */
        .sheet-card {
            font-size: 10px;
            line-height: 1.2;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .sheet-title {
            font-size: 13px;
            padding: 4px 8px;
        }
        .sheet-meta td {
            padding: 3px 6px;
        }
        .sheet-grid {
            table-layout: fixed;
        }
        .sheet-grid td,
        .sheet-grid th {
            padding: 2px 6px;
            font-size: 10px;
            overflow-wrap: anywhere;
        }
        .pie-section {
            gap: 8px;
            padding: 6px;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .pie-box {
            padding: 4px 6px;
        }
        .pie-box-title {
            font-size: 10.5px;
            margin-bottom: 2px;
        }
        .pie-box svg {
            max-width: 150px !important;
        }
        .pie-legend {
            font-size: 9.5px;
            margin-top: 2px;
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

    $isJatigede = str_contains($namaBendunganLower, 'jatigede');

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
            'q_outflow_pww'           => $row->q_outflow_pww,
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
            'batas_normal'            => $activeStatusCfg['normal'] ?? null,
            'batas_waspada'           => $activeStatusCfg['waspada'] ?? null,
            'batas_siaga'             => $activeStatusCfg['siaga'] ?? null,
            'batas_awas'              => $activeStatusCfg['awas'] ?? null,
        ];
    })->values();
@endphp

<div id="cetakPageWrapper"
     data-bendungan-nama="{{ $bendungan->nama }}"
     data-is-jatigede="{{ $isJatigede ? '1' : '0' }}"
     data-export-items='{{ json_encode($exportItems, JSON_HEX_APOS | JSON_HEX_QUOT) }}'
     class="max-w-7xl mx-auto space-y-6">

    <!-- Header -->
    <header class="no-print rounded-3xl bg-gradient-to-br from-sky-100 via-sky-50 to-white border border-sky-200 p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0">
            <p class="text-xs font-semibold text-sky-700">Unit {{ $bendungan->nama }}</p>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#0f2f4a]">Preview &amp; Cetak Laporan</h1>
            <p class="mt-1 text-sm text-slate-600">Pilih tanggal, periksa preview, lalu cetak atau simpan sebagai PDF.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.laporan.index') }}"
               class="px-4 py-2.5 rounded-xl text-sm font-bold bg-white hover:bg-sky-50 text-sky-800 border border-sky-200">
                &larr; Kembali
            </a>
            <button type="button" onclick="window.print()"
                    class="px-5 py-2.5 rounded-xl text-sm font-bold bg-[#0a74c9] hover:bg-[#085c9f] text-white cursor-pointer">
                Cetak / Download PDF
            </button>
        </div>
    </header>

    <!-- Filter Tanggal -->
    <div class="no-print bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div class="grid grid-cols-2 max-w-md gap-1.5 rounded-full bg-sky-50 border border-sky-100 p-1">
            <button type="button" id="btnModeRange" onclick="setCetakMode('range')"
                    class="rounded-full py-2 text-xs font-bold bg-[#0a74c9] text-white shadow-sm transition cursor-pointer">
                Rentang Tanggal
            </button>
            <button type="button" id="btnModeMulti" onclick="setCetakMode('multi')"
                    class="rounded-full py-2 text-xs font-bold text-slate-600 hover:text-sky-800 transition cursor-pointer">
                Pilih Beberapa Tanggal
            </button>
        </div>

        <div id="boxRange" class="grid grid-cols-1 sm:grid-cols-2 max-w-2xl gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Dari Tanggal</label>
                <input type="date" id="tglMulai" value="{{ now()->subDays(7)->toDateString() }}"
                       onchange="renderPreview()"
                       class="w-full h-11 rounded-xl border border-slate-200 bg-sky-50/50 px-3 text-sm text-[#0f2f4a] focus:outline-none focus:border-sky-600 focus:ring-2 focus:ring-sky-200">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
                <input type="date" id="tglSelesai" value="{{ now()->toDateString() }}"
                       onchange="renderPreview()"
                       class="w-full h-11 rounded-xl border border-slate-200 bg-sky-50/50 px-3 text-sm text-[#0f2f4a] focus:outline-none focus:border-sky-600 focus:ring-2 focus:ring-sky-200">
            </div>
        </div>

        <div id="boxMulti" class="hidden space-y-2">
            <div class="flex items-center justify-between max-w-2xl">
                <span class="text-xs font-semibold text-slate-600">Pilih Tanggal Laporan</span>
                <div class="flex gap-3 text-xs font-semibold">
                    <button type="button" id="pilihSemuaTgl" class="text-sky-700 hover:underline cursor-pointer">Pilih semua</button>
                    <button type="button" id="hapusSemuaTgl" class="text-slate-500 hover:underline cursor-pointer">Hapus</button>
                </div>
            </div>
            <div id="daftarCheckboxTanggal"
                 class="max-w-2xl max-h-56 overflow-y-auto rounded-xl border border-slate-200 divide-y divide-slate-100 bg-white"></div>
        </div>
    </div>

    <!-- Preview -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="no-print px-5 py-3.5 border-b border-sky-100 flex items-center justify-between gap-2">
            <h2 class="text-base font-extrabold text-[#0f2f4a]">Preview Format Cetak</h2>
            <span id="labelJumlahPreview" class="px-3 py-1 rounded-full bg-sky-50 border border-sky-200 text-xs font-bold text-sky-800">0 laporan</span>
        </div>
        <div id="previewBox" class="p-4 sm:p-6 bg-sky-50/60 max-h-[75vh] overflow-y-auto"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const wrap = document.getElementById('cetakPageWrapper');
    if (!wrap) return;

    const bendunganNama = wrap.dataset.bendunganNama || 'BENDUNGAN';
    const isJatigede = wrap.dataset.isJatigede === '1';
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

    function calcPct(part, total) {
        const p = Number(part);
        const t = Number(total);
        if (Number.isNaN(p) || Number.isNaN(t) || t <= 0 || p <= 0) return null;
        return (p / t) * 100;
    }

    function fmtPct(pct) {
        if (pct === null || pct === undefined || Number.isNaN(pct)) return '-';
        return pct.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';
    }

    function fmtText(v) {
        if (v === null || v === undefined || String(v).trim() === '') return '-';
        return esc(v);
    }

    function polarToCartesian(cx, cy, r, angleDeg) {
        const rad = ((angleDeg - 90) * Math.PI) / 180;
        return {
            x: cx + r * Math.cos(rad),
            y: cy + r * Math.sin(rad)
        };
    }

    function buildPieSvg(slices) {
        const cx = 110;
        const cy = 62;
        const r = 50;
        const validSlices = slices.filter(function (sl) { return sl.value > 0; });
        const total = validSlices.reduce(function (acc, sl) { return acc + sl.value; }, 0);

        if (total <= 0) {
            return '<svg viewBox="0 0 220 124" class="w-full max-w-[240px] h-auto mx-auto block">' +
                '<circle cx="' + cx + '" cy="' + cy + '" r="' + r + '" fill="#e2e8f0" stroke="#64748b" stroke-width="1"></circle>' +
                '<text x="' + cx + '" y="' + (cy + 4) + '" text-anchor="middle" font-size="10" fill="#475569" font-family="Arial,sans-serif">0%</text>' +
            '</svg>';
        }

        let startAngle = 0;
        let paths = '';
        let labels = '';

        validSlices.forEach(function (sl) {
            const pct = (sl.value / total) * 100;
            const sweep = (pct / 100) * 360;
            const endAngle = startAngle + sweep;

            if (sweep >= 359.99) {
                paths += '<circle cx="' + cx + '" cy="' + cy + '" r="' + r + '" fill="' + sl.color + '" stroke="#ffffff" stroke-width="1"></circle>';
            } else {
                const p1 = polarToCartesian(cx, cy, r, startAngle);
                const p2 = polarToCartesian(cx, cy, r, endAngle);
                const largeArc = sweep > 180 ? 1 : 0;
                paths += '<path d="M ' + cx + ' ' + cy + ' L ' + p1.x.toFixed(2) + ' ' + p1.y.toFixed(2) +
                    ' A ' + r + ' ' + r + ' 0 ' + largeArc + ' 1 ' + p2.x.toFixed(2) + ' ' + p2.y.toFixed(2) +
                    ' Z" fill="' + sl.color + '" stroke="#ffffff" stroke-width="1"></path>';
            }

            if (pct >= 7) {
                const midAngle = startAngle + sweep / 2;
                const lp = polarToCartesian(cx, cy, r * 0.62, midAngle);
                labels += '<text x="' + lp.x.toFixed(1) + '" y="' + (lp.y + 3).toFixed(1) + '" text-anchor="middle" ' +
                    'font-size="9.5" font-weight="800" fill="' + (sl.textColor || '#ffffff') + '" font-family="Arial,sans-serif">' +
                    pct.toFixed(2).replace('.', ',') + '%</text>';
            }

            startAngle = endAngle;
        });

        return '<svg viewBox="0 0 220 124" class="w-full max-w-[240px] h-auto mx-auto block">' +
            paths + labels +
        '</svg>';
    }

    function renderPieCard(title, slices) {
        const visibleSlices = slices.filter(function (sl) { return Number(sl.value) > 0; });

        const legendHtml = visibleSlices.map(function (sl) {
            return '<div class="pie-legend-item">' +
                '<span class="pie-swatch" style="background:' + sl.color + '"></span>' +
                '<span>' + esc(sl.label) + '</span>' +
            '</div>';
        }).join('');

        return '<div class="pie-box">' +
            '<div class="pie-box-title">' + esc(title) + '</div>' +
            buildPieSvg(visibleSlices) +
            '<div class="pie-legend">' + legendHtml + '</div>' +
        '</div>';
    }

    // Warna status sama dengan index.blade.php
    function warnaStatus(st) {
        const upper = String(st || '').toUpperCase();
        if (upper === 'AWAS') return 'bg-red-600 text-white';
        if (upper === 'SIAGA') return 'bg-yellow-300 text-yellow-950';
        if (upper === 'WASPADA') return 'bg-green-500 text-white';
        return 'bg-white text-slate-700 ring-1 ring-slate-300';
    }

    function kelasBarisStatus(st) {
        const upper = String(st || '').toUpperCase();
        if (upper === 'AWAS') return 'st-awas';
        if (upper === 'SIAGA') return 'st-siaga';
        if (upper === 'WASPADA') return 'st-waspada';
        return 'st-normal';
    }

    function buildCheckboxList() {
        const box = document.getElementById('daftarCheckboxTanggal');
        if (!box) return;
        if (!items.length) {
            box.innerHTML = '<div class="p-3 text-xs text-slate-500">Belum ada data laporan.</div>';
            return;
        }
        box.innerHTML = items.map(function (it, idx) {
            return '<label class="flex items-center justify-between px-3.5 py-2 text-xs hover:bg-sky-50 cursor-pointer">' +
                '<span class="flex items-center gap-2.5">' +
                    '<input type="checkbox" class="js-tgl-chk rounded border-slate-300" value="' + esc(it.id) + '" ' + (idx === 0 ? 'checked' : '') + ' onchange="renderPreview()">' +
                    '<strong class="text-[#0f2f4a]">' + esc(it.tanggal_fmt) + '</strong>' +
                    '<span class="text-slate-500">(' + esc(it.jam_fmt) + ')</span>' +
                '</span>' +
                '<span class="font-bold text-[11px] px-2.5 py-0.5 rounded-full ' + warnaStatus(it.status) + '">' + esc(it.status) + '</span>' +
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
            bMulti.className = 'rounded-full py-2 text-xs font-bold bg-[#0a74c9] text-white shadow-sm transition cursor-pointer';
            bRange.className = 'rounded-full py-2 text-xs font-bold text-slate-600 hover:text-sky-800 transition cursor-pointer';
            boxRange.classList.add('hidden');
            boxMulti.classList.remove('hidden');
        } else {
            bRange.className = 'rounded-full py-2 text-xs font-bold bg-[#0a74c9] text-white shadow-sm transition cursor-pointer';
            bMulti.className = 'rounded-full py-2 text-xs font-bold text-slate-600 hover:text-sky-800 transition cursor-pointer';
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
        const volTot = Number(it.volume_tampungan_total || it.volume_normal || 0);
        const volTerkini = Number(it.volume_terkini || 0);
        const volKosong = Number(it.tampungan_kosong || 0);
        const volLebih = Number(it.tampungan_lebih || 0);
        const volEfektif = Number(it.volume_efektif_saat_ini || it.volume_efektif || 0);
        const volMati = Number(it.tampungan_mati || 0);

        const pctVol = calcPct(volTerkini, volTot);
        const pctKosong = calcPct(volKosong, volTot);
        const pctLebih = calcPct(volLebih, volTot);

        const baseTerkini = volTerkini > 0 ? volTerkini : (volEfektif + volMati);
        const pctEfektif = calcPct(volEfektif, baseTerkini);
        const pctMati = calcPct(volMati, baseTerkini);

        const sisaSlices = [
            { label: 'Volume Terkini', value: volTerkini, color: '#4f81bd', textColor: '#ffffff' },
            { label: 'Tampungan Waduk Kosong', value: volKosong, color: '#c0504d', textColor: '#ffffff' },
            { label: 'Tampungan Waduk Lebih', value: volLebih, color: '#22c55e', textColor: '#052e16' }
        ];

        const terkiniSlices = [
            { label: 'Tampungan Efektif', value: volEfektif, color: '#38bdf8', textColor: '#0f172a' },
            { label: 'Tampungan Mati', value: volMati, color: '#0f172a', textColor: '#ffffff' }
        ];

        const outflowRowspan = isJatigede ? 5 : 4;
        const pwwRowHtml = isJatigede
            ? '<tr><td>PWW</td><td class="sheet-num">' + fmtNum(it.q_outflow_pww, 4) + ' m³/det</td><td></td><td></td></tr>'
            : '';

        const adaRembesan2 = items.some(function (row) {
            const v = Number(row.rembesan_2);
            return row.rembesan_2 !== null && row.rembesan_2 !== undefined && row.rembesan_2 !== '' && !Number.isNaN(v) && v !== 0;
        });
        const rembesanRowspan = adaRembesan2 ? 3 : 2;
        const rembesan2RowHtml = adaRembesan2
            ? '<tr><td>Rembesan 2</td><td class="sheet-num">' + fmtNum(it.rembesan_2, 4) + '</td><td></td><td></td></tr>'
            : '';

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
                        '<tr><td style="font-weight:700">Volume Terkini</td><td></td><td class="sheet-num" style="font-weight:700">' + fmtNum(it.volume_terkini, 3) + ' m³</td><td></td><td class="sheet-pct">' + fmtPct(pctVol) + '</td></tr>' +
                        '<tr><td>Volume Efektif</td><td></td><td class="sheet-num">' + fmtNum(it.volume_efektif, 3) + ' m³</td><td></td><td></td></tr>' +
                        '<tr><td>Volume Efektif Saat Ini</td><td></td><td class="sheet-num">' + fmtNum(it.volume_efektif_saat_ini, 3) + ' m³</td><td></td><td class="sheet-pct">' + fmtPct(pctEfektif) + '</td></tr>' +
                        '<tr><td>Elevasi Tampungan Mati</td><td></td><td class="sheet-num">' + fmtNum(it.elevasi_tampungan_mati, 3) + ' mdpl</td><td></td><td class="sheet-pct">' + fmtPct(pctMati) + '</td></tr>' +
                        '<tr><td>Luas Genangan MAN</td><td></td><td class="sheet-num">' + fmtNum(it.luas_genangan_man, 4) + ' km²</td><td></td><td></td></tr>' +
                        '<tr><td>Luas Genangan Terkini</td><td></td><td class="sheet-num">' + fmtNum(it.luas_genangan, 4) + ' km²</td><td></td><td class="sheet-pct">' + fmtPct(pctKosong) + '</td></tr>' +
                        '<tr><td>Q-Inflow</td><td></td><td class="sheet-num">' + fmtNum(it.q_inflow, 4) + ' m³/det</td><td></td><td></td></tr>' +
                        '<tr><td rowspan="' + outflowRowspan + '" style="vertical-align:top;font-weight:700">Q-Outflow</td><td>Irrigation Outlet</td><td class="sheet-num">' + fmtNum(it.q_outflow_irrigation, 4) + ' m³/det</td><td></td><td></td></tr>' +
                        '<tr><td>Intake PDAM</td><td class="sheet-num">' + fmtNum(it.q_outflow_intake_pdam, 4) + ' m³/det</td><td></td><td></td></tr>' +
                        '<tr><td>Spillway</td><td class="sheet-num">' + fmtNum(it.q_outflow_spillway, 4) + ' m³/det</td><td></td><td></td></tr>' +
                        pwwRowHtml +
                        '<tr><td style="text-align:right;font-weight:700">Jumlah</td><td class="sheet-num" style="font-weight:700">' + fmtNum(it.q_outflow_total, 4) + ' m³/det</td><td></td><td></td></tr>' +
                        '<tr><td rowspan="' + rembesanRowspan + '" style="vertical-align:top;font-weight:700">Rembesan</td><td>Rembesan 1</td><td class="sheet-num">' + fmtNum(it.rembesan_1, 4) + '</td><td></td><td></td></tr>' +
                        rembesan2RowHtml +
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
                        '<tr class="st-normal"><td>White Alert</td><td style="text-align:center">' + esc(it.normal_label) + '</td><td class="sheet-num">' + fmtNum(it.batas_normal, 3) + ' Mdpl</td><td rowspan="4" class="' + kelasBarisStatus(it.status) + '" style="text-align:center;vertical-align:middle;font-weight:800">' + esc(it.status) + '</td><td></td></tr>' +
                        '<tr class="st-waspada"><td>Green Alert</td><td style="text-align:center">WASPADA</td><td class="sheet-num">' + fmtNum(it.batas_waspada, 3) + ' Mdpl</td><td></td></tr>' +
                        '<tr class="st-siaga"><td>Yellow Alert</td><td style="text-align:center">SIAGA</td><td class="sheet-num">' + fmtNum(it.batas_siaga, 3) + ' Mdpl</td><td></td></tr>' +
                        '<tr class="st-awas"><td>Red Alert</td><td style="text-align:center">AWAS</td><td class="sheet-num">' + fmtNum(it.batas_awas, 3) + ' Mdpl</td><td></td></tr>' +
                        '<tr class="sheet-subhead"><td colspan="5">SISA TAMPUNGAN WADUK</td></tr>' +
                        '<tr><td>Volume Terkini</td><td colspan="2"></td><td class="sheet-num">' + fmtNum(it.volume_terkini, 3) + '</td><td class="sheet-pct">' + fmtPct(pctVol) + '</td></tr>' +
                        '<tr><td>Tampungan Waduk Kosong</td><td colspan="2"></td><td class="sheet-num">' + fmtNum(it.tampungan_kosong, 3) + '</td><td class="sheet-pct">' + fmtPct(pctKosong) + '</td></tr>' +
                        '<tr><td>Tampungan Waduk Lebih</td><td colspan="2"></td><td class="sheet-num">' + fmtNum(it.tampungan_lebih, 3) + '</td><td class="sheet-pct">' + fmtPct(pctLebih) + '</td></tr>' +
                        '<tr><td>Tampungan Efektif</td><td colspan="2"></td><td class="sheet-num">' + fmtNum(it.volume_efektif, 3) + '</td><td class="sheet-pct">' + fmtPct(pctEfektif) + '</td></tr>' +
                        '<tr><td>Tampungan Mati</td><td colspan="2"></td><td class="sheet-num">' + fmtNum(it.tampungan_mati, 3) + '</td><td class="sheet-pct">' + fmtPct(pctMati) + '</td></tr>' +
                    '</tbody>' +
                '</table>' +

                '<div class="pie-section">' +
                    renderPieCard('SISA TAMPUNGAN', sisaSlices) +
                    renderPieCard('TAMPUNGAN TERKINI', terkiniSlices) +
                '</div>' +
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

    // ---- Nama file default saat Print / Save as PDF: Bendungan_Nama_Tanggal ----
    function buildFileTitle() {
        const nama = String(bendunganNama)
            .replace(/^bendungan\s+/i, '')       // hindari "Bendungan_Bendungan_..."
            .trim()
            .replace(/[^\w\-]+/g, '_')
            .replace(/^_+|_+$/g, '') || 'Unit';

        const dates = getFilteredItems().map(function (it) { return it.tanggal_iso; }).sort();
        let tgl;
        if (!dates.length) {
            tgl = new Date().toISOString().slice(0, 10);
        } else if (dates[0] === dates[dates.length - 1]) {
            tgl = dates[0];
        } else {
            tgl = dates[0] + '_sd_' + dates[dates.length - 1];
        }
        return 'Bendungan_' + nama + '_' + tgl;
    }

    const originalTitle = document.title;
    window.addEventListener('beforeprint', function () {
        document.title = buildFileTitle();
    });
    window.addEventListener('afterprint', function () {
        document.title = originalTitle;
    });

    buildCheckboxList();
    renderPreview();
})();
</script>
@endpush
