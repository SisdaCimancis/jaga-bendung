@extends('layouts.app')

@section('title', 'Statistik ' . $bendungan->nama)

@push('styles')
<style>
    @keyframes stFadeUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
    @keyframes stRing   { from { transform: scale(1); opacity: .6; } to { transform: scale(2.6); opacity: 0; } }
    @keyframes stShimmer { from { background-position: -200% 0; } to { background-position: 200% 0; } }

    .st-in      { opacity: 0; animation: stFadeUp .6s cubic-bezier(.2,.7,.2,1) forwards; }
    .st-reveal  { opacity: 0; transform: translateY(14px); transition: opacity .6s ease, transform .6s cubic-bezier(.2,.7,.2,1); }
    .st-reveal.st-visible { opacity: 1; transform: none; }

    .st-ring::after {
        content: ''; position: absolute; inset: 0; border-radius: 9999px;
        background: currentColor; animation: stRing 1.8s ease-out infinite;
    }
    .st-seg { transition: transform .35s cubic-bezier(.2,.7,.2,1), box-shadow .35s ease, opacity .35s ease; }
    .st-seg.st-active { transform: translateY(-4px) scale(1.03); box-shadow: 0 10px 24px -8px rgba(15,23,42,.45); }
    .st-seg.st-dim { opacity: .55; }
    .st-card { transition: transform .25s ease, box-shadow .25s ease; }
    .st-card:hover { transform: translateY(-3px); box-shadow: 0 12px 28px -12px rgba(15,23,42,.25); }
    .st-skeleton {
        background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 37%, #f1f5f9 63%);
        background-size: 200% 100%; animation: stShimmer 1.4s linear infinite;
    }
    @media (prefers-reduced-motion: reduce) {
        .st-in, .st-reveal, .st-seg, .st-card { animation: none !important; transition: none !important; opacity: 1 !important; transform: none !important; }
        .st-ring::after { display: none; }
    }
</style>
@endpush

@section('content')
@php
    $latestRow = $latest ?? null;
    $hasData   = !is_null($latestRow);
    $th        = $thresholds ?? [];

    $labelNormal  = strtoupper((string) ($th['normal_label'] ?? 'NORMAL'));
    $batasNormal  = $latestRow?->batas_normal  ?? ($hasData ? ($th['normal']  ?? null) : null);
    $batasWaspada = $latestRow?->batas_waspada ?? ($hasData ? ($th['waspada'] ?? null) : null);
    $batasSiaga   = $latestRow?->batas_siaga   ?? ($hasData ? ($th['siaga']   ?? null) : null);
    $batasAwas    = $latestRow?->batas_awas    ?? ($hasData ? ($th['awas']    ?? null) : null);
    $maTerkini    = $latestRow?->elevasi_ma_terkini;

    if (!$hasData) {
        $statusKey = 'NONE';
    } elseif (!is_null($maTerkini) && !is_null($batasAwas) && (float) $maTerkini >= (float) $batasAwas) {
        $statusKey = 'AWAS';
    } elseif (!is_null($maTerkini) && !is_null($batasSiaga) && (float) $maTerkini >= (float) $batasSiaga) {
        $statusKey = 'SIAGA';
    } elseif (!is_null($maTerkini) && !is_null($batasWaspada) && (float) $maTerkini >= (float) $batasWaspada) {
        $statusKey = 'WASPADA';
    } else {
        $raw = strtoupper((string) ($latestRow?->status_keamanan ?? ''));
        $statusKey = in_array($raw, ['AWAS', 'SIAGA', 'WASPADA'], true) ? $raw : 'NORMAL';
    }

    $statusLabel = match ($statusKey) {
        'NORMAL' => $labelNormal === 'NORMAL' ? 'AMAN' : $labelNormal,
        'NONE'   => 'BELUM ADA DATA',
        default  => $statusKey,
    };

    $hero = match ($statusKey) {
        'AWAS'    => ['bg' => 'from-red-600 to-red-700',       'text' => 'text-white',      'sub' => 'text-red-100',    'dot' => 'bg-white text-white'],
        'SIAGA'   => ['bg' => 'from-yellow-300 to-yellow-400', 'text' => 'text-yellow-950', 'sub' => 'text-yellow-900/70', 'dot' => 'bg-yellow-900 text-yellow-900'],
        'WASPADA' => ['bg' => 'from-green-500 to-green-600',   'text' => 'text-white',      'sub' => 'text-green-100',  'dot' => 'bg-white text-white'],
        'NORMAL'  => ['bg' => 'from-slate-50 to-slate-100',    'text' => 'text-slate-800',  'sub' => 'text-slate-500',  'dot' => 'bg-slate-500 text-slate-500'],
        default   => ['bg' => 'from-slate-200 to-slate-300',   'text' => 'text-slate-700',  'sub' => 'text-slate-500',  'dot' => 'bg-slate-500 text-slate-500'],
    };

    $segments = [
        ['key' => 'NORMAL',  'name' => $labelNormal === 'NORMAL' ? 'AMAN' : $labelNormal, 'val' => $batasNormal,  'cls' => 'bg-white text-slate-800 ring-1 ring-slate-300'],
        ['key' => 'WASPADA', 'name' => 'WASPADA', 'val' => $batasWaspada, 'cls' => 'bg-green-500 text-white'],
        ['key' => 'SIAGA',   'name' => 'SIAGA',   'val' => $batasSiaga,   'cls' => 'bg-yellow-400 text-yellow-950'],
        ['key' => 'AWAS',    'name' => 'AWAS',    'val' => $batasAwas,    'cls' => 'bg-red-600 text-white'],
    ];

    $chartPayload = [
        'totalRows'  => (int) $totalRows,
        'chartType'  => $chartType,
        'labels'     => $labels,
        'datasets'   => $datasets,
        'pieLabels'  => $pieLabels,
        'pieData'    => $pieData,
    ];
@endphp

<div id="statistikPage"
     data-chart-payload='{{ json_encode($chartPayload, JSON_HEX_APOS | JSON_HEX_QUOT) }}'
     class="w-full max-w-none space-y-5">

    {{-- Header --}}
    <div class="st-in flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" style="animation-delay:.02s">
        <div>
            <a href="{{ route('superadmin.dashboard') }}"
               class="group mb-2 inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 transition hover:text-sky-700">
                <span class="transition group-hover:-translate-x-1">&larr;</span> Kembali ke Peta
            </a>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ $bendungan->nama }}</h1>
            <p class="text-sm text-slate-500">{{ $bendungan->alamat }}</p>
        </div>
        <span class="inline-flex w-fit items-center gap-2 rounded-full border border-sky-200 bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">
            <span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span> Monitoring Hidrologi &amp; Waduk
        </span>
    </div>

    {{-- Status hero + tangga ambang --}}
    <div class="grid gap-4 lg:grid-cols-5">
        <div class="st-in relative overflow-hidden rounded-3xl bg-gradient-to-br {{ $hero['bg'] }} p-6 shadow-sm ring-1 ring-slate-200/70 lg:col-span-2" style="animation-delay:.08s">
            <div class="flex items-center gap-2.5 {{ $hero['sub'] }}">
                <span class="relative flex h-3 w-3 items-center justify-center rounded-full {{ $hero['dot'] }} {{ in_array($statusKey, ['AWAS','SIAGA']) ? 'st-ring' : '' }}">
                    <span class="relative h-3 w-3 rounded-full bg-current"></span>
                </span>
                <span class="text-[11px] font-bold uppercase tracking-widest">Status Elevasi Muka Air</span>
            </div>
            <div class="mt-3 text-4xl font-black tracking-tight {{ $hero['text'] }}">{{ $statusLabel }}</div>

            <div class="mt-5 {{ $hero['text'] }}">
                <div class="text-[11px] font-semibold uppercase tracking-wider {{ $hero['sub'] }}">MA Terkini</div>
                <div class="flex items-baseline gap-1.5">
                    @if(!is_null($maTerkini))
                        <span class="text-3xl font-extrabold tabular-nums" data-count="{{ (float) $maTerkini }}" data-dec="2">0</span>
                        <span class="text-sm font-semibold {{ $hero['sub'] }}">mdpl</span>
                    @else
                        <span class="text-3xl font-extrabold">-</span>
                    @endif
                </div>
            </div>

            <p class="mt-4 text-xs {{ $hero['sub'] }}">
                @if($hasData)
                    Acuan laporan {{ \Carbon\Carbon::parse($latestRow->tanggal_laporan)->format('d M Y') }}
                    pukul {{ substr((string) $latestRow->jam_laporan, 0, 5) }} WIB
                @else
                    Belum ada laporan tersimpan untuk bendungan ini
                @endif
            </p>
        </div>

        <div class="st-in rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm lg:col-span-3" style="animation-delay:.14s">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800">Batas Elevasi Muka Air Waduk</h2>
                <span class="text-[11px] text-slate-400">dalam mdpl</span>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach($segments as $seg)
                    <div class="st-seg rounded-2xl px-4 py-5 {{ $seg['cls'] }} {{ $statusKey === $seg['key'] ? 'st-active' : ($statusKey !== 'NONE' ? 'st-dim' : '') }}">
                        <div class="text-[11px] font-extrabold uppercase tracking-widest opacity-90">{{ $seg['name'] }}</div>
                        <div class="mt-2 font-mono text-lg font-bold tabular-nums">
                            {{ !is_null($seg['val']) ? number_format((float) $seg['val'], 2, ',', '.') : '-' }}
                        </div>
                        @if($statusKey === $seg['key'])
                            <div class="mt-2 text-[10px] font-bold uppercase tracking-wider opacity-80">&bull; Kondisi saat ini</div>
                        @endif
                    </div>
                @endforeach
            </div>
            <p class="mt-4 text-[11px] text-slate-400">Status ditentukan dari elevasi MA terkini dibanding batas di atas.</p>
        </div>
    </div>

    {{-- Filter --}}
    <div class="st-in rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6" style="animation-delay:.2s">
        <form method="GET" action="{{ route('superadmin.bendungan.statistik', $bendungan->id) }}" class="space-y-5">
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Jenis Grafik</label>
                    <div class="grid grid-cols-3 gap-1 rounded-xl bg-slate-100 p-1">
                        @foreach(['line' => 'Line', 'bar' => 'Batang', 'pie' => 'Pie'] as $val => $lbl)
                            <label class="cursor-pointer">
                                <input type="radio" name="chart_type" value="{{ $val }}" class="peer sr-only" {{ $chartType === $val ? 'checked' : '' }}>
                                <span class="block rounded-lg px-2 py-2 text-center text-xs font-semibold text-slate-500 transition peer-checked:bg-white peer-checked:text-sky-700 peer-checked:shadow-sm hover:text-slate-700">{{ $lbl }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Dari Tanggal</label>
                    <input type="date" name="start_date" value="{{ $startDate }}"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 outline-none transition focus:border-sky-500 focus:bg-white focus:ring-4 focus:ring-sky-100">
                </div>
                <div>
                    <label class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Sampai Tanggal</label>
                    <input type="date" name="end_date" value="{{ $endDate }}"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 outline-none transition focus:border-sky-500 focus:bg-white focus:ring-4 focus:ring-sky-100">
                </div>
            </div>

            <div>
                <div class="mb-2 flex items-center justify-between">
                    <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Parameter Data</label>
                    <div class="flex gap-3 text-[11px] font-semibold">
                        <button type="button" id="chipAll" class="text-sky-600 hover:underline">Pilih semua</button>
                        <button type="button" id="chipNone" class="text-slate-400 hover:underline">Hapus</button>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach($availableFields as $key => $label)
                        <label class="cursor-pointer select-none">
                            <input type="checkbox" name="fields[]" value="{{ $key }}" class="peer sr-only chip-input"
                                   {{ in_array($key, $selectedFields) ? 'checked' : '' }}>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 transition
                                         hover:border-sky-300 hover:text-sky-700
                                         peer-checked:border-sky-600 peer-checked:bg-sky-600 peer-checked:text-white peer-checked:shadow-sm">
                                {{ $label }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-sky-700 hover:shadow-md active:translate-y-0">
                    Terapkan Filter
                </button>
            </div>
        </form>
    </div>

    {{-- Nilai terkini per parameter (diisi lewat JS) --}}
    @if($totalRows > 0)
        <div id="statCards" class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4"></div>
    @endif

    {{-- Grafik --}}
    <div class="st-in rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6" style="animation-delay:.28s">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Grafik Data Laporan</h2>
                <p class="text-[11px] text-slate-500">
                    {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
                    @if($totalRows > 0) &bull; {{ $totalRows }} laporan @endif
                </p>
            </div>
        </div>

        @if($totalRows === 0)
            <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-12 text-center">
                <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-200 text-xl text-slate-500">&#128202;</div>
                <p class="text-sm font-semibold text-slate-700">Belum ada laporan pada rentang ini</p>
                <p class="mt-1 text-xs text-slate-500">Ubah rentang tanggal atau tunggu admin bendungan menginput laporan.</p>
            </div>
        @else
            <div id="chartWrap" class="relative w-full">
                <div id="chartSkeleton" class="st-skeleton absolute inset-0 rounded-2xl"></div>
                <canvas id="bendunganChart"></canvas>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const chipAll = document.getElementById('chipAll');
    const chipNone = document.getElementById('chipNone');
    if (chipAll) {
        chipAll.addEventListener('click', function () {
            document.querySelectorAll('.chip-input').forEach(function (c) { c.checked = true; });
        });
    }
    if (chipNone) {
        chipNone.addEventListener('click', function () {
            document.querySelectorAll('.chip-input').forEach(function (c) { c.checked = false; });
        });
    }

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const fmtNum = function (v, dec) {
        const d = typeof dec === 'number' ? dec : 0;
        return Number(v).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
    };
    const fmtPoint = function (v) {
        if (v === null || v === undefined || isNaN(Number(v))) return '-';
        const n = Number(v);
        if (Number.isInteger(n)) return n.toLocaleString('id-ID');
        return n.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
    };

    function countUp(el) {
        const target = parseFloat(el.dataset.count);
        const dec = parseInt(el.dataset.dec || '0', 10);
        if (isNaN(target)) return;
        if (reduceMotion) { el.textContent = fmtNum(target, dec); return; }
        const dur = 1100;
        const t0 = performance.now();
        function tick(now) {
            const p = Math.min((now - t0) / dur, 1);
            const eased = 1 - Math.pow(1 - p, 4);
            el.textContent = fmtNum(target * eased, dec);
            if (p < 1) requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
    }

    document.querySelectorAll('[data-count]').forEach(countUp);

    const rootEl = document.getElementById('statistikPage');
    if (!rootEl || !rootEl.dataset.chartPayload) return;

    let payload;
    try {
        payload = JSON.parse(rootEl.dataset.chartPayload);
    } catch (err) {
        return;
    }

    const totalRows = Number(payload.totalRows || 0);
    if (totalRows <= 0) return;

    const chartType   = payload.chartType || 'line';
    const labels      = Array.isArray(payload.labels) ? payload.labels : [];
    const rawDatasets = Array.isArray(payload.datasets) ? payload.datasets : [];
    const pieLabels   = Array.isArray(payload.pieLabels) ? payload.pieLabels : [];
    const pieData     = Array.isArray(payload.pieData) ? payload.pieData : [];

    const palette = [
        '#0284c7', '#059669', '#dc2626', '#ea580c', '#7c3aed',
        '#0d9488', '#2563eb', '#d97706', '#4f46e5', '#db2777'
    ];

    const cardsEl = document.getElementById('statCards');
    if (cardsEl) {
        rawDatasets.forEach(function (ds, idx) {
            let last = null;
            let prev = null;
            for (let k = ds.data.length - 1; k >= 0; k--) {
                if (ds.data[k] === null) continue;
                if (last === null) last = ds.data[k];
                else { prev = ds.data[k]; break; }
            }
            const color = palette[idx % palette.length];
            const safeVal = last !== null && last !== undefined ? last : 0;
            const dec = Math.abs(safeVal) < 1000 && String(safeVal).indexOf('.') !== -1 ? 2 : 0;
            let delta = '';
            if (last !== null && prev !== null && prev !== last) {
                const up = last > prev;
                delta = '<span class="ml-2 rounded-full px-1.5 py-0.5 text-[10px] font-bold ' +
                    (up ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600') + '">' +
                    (up ? '&#9650;' : '&#9660;') + ' ' + fmtNum(Math.abs(last - prev), dec) + '</span>';
            }
            const card = document.createElement('div');
            card.className = 'st-card st-reveal rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm';
            card.style.transitionDelay = (idx * 70) + 'ms';
            card.style.borderTop = '3px solid ' + color;
            card.innerHTML =
                '<div class="truncate text-[11px] font-semibold uppercase tracking-wider text-slate-500">' + ds.label + '</div>' +
                '<div class="mt-1.5 flex items-center">' +
                '<span class="text-xl font-extrabold tabular-nums text-slate-900" ' +
                (last !== null ? 'data-count="' + last + '" data-dec="' + dec + '"' : '') + '>' +
                (last === null ? '-' : '0') + '</span>' + delta + '</div>';
            cardsEl.appendChild(card);
        });
    }

    const io = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
            if (!e.isIntersecting) return;
            e.target.classList.add('st-visible');
            e.target.querySelectorAll('[data-count]').forEach(countUp);
            io.unobserve(e.target);
        });
    }, { threshold: 0.15 });
    document.querySelectorAll('.st-reveal').forEach(function (el) { io.observe(el); });

    function getDailyMinMax(dataArr, labelArr) {
        const byDay = {};
        dataArr.forEach(function (val, idx) {
            if (val === null || val === undefined || isNaN(Number(val))) return;
            const rawLbl = String(labelArr[idx] || '');
            const dayKey = rawLbl.split(' ').slice(0, 2).join(' ') || String(idx);
            const n = Number(val);
            if (!byDay[dayKey]) {
                byDay[dayKey] = { min: n, max: n };
            } else {
                if (n < byDay[dayKey].min) byDay[dayKey].min = n;
                if (n > byDay[dayKey].max) byDay[dayKey].max = n;
            }
        });

        const days = Object.keys(byDay).map(function (k) { return byDay[k]; });
        if (!days.length) return { min: undefined, max: undefined };

        let minVal = days[0].min;
        let maxVal = days[0].max;
        days.forEach(function (d) {
            if (d.min < minVal) minVal = d.min;
            if (d.max > maxVal) maxVal = d.max;
        });

        if (minVal === maxVal) {
            const pad = Math.abs(minVal) > 0 ? Math.abs(minVal) * 0.08 : 1;
            return { min: minVal - pad, max: maxVal + pad };
        }

        const span = maxVal - minVal;
        return {
            min: minVal - span * 0.14,
            max: maxVal + span * 0.18
        };
    }

    const wrap = document.getElementById('chartWrap');
    const canvasEl = document.getElementById('bendunganChart');
    if (!wrap || !canvasEl) return;

    const ctx = canvasEl.getContext('2d');
    wrap.style.height = chartType === 'pie' ? '460px' : (rawDatasets.length * 175 + 90) + 'px';

    const animation = reduceMotion ? false : { duration: 1300, easing: 'easeOutQuart' };

    const tooltip = {
        backgroundColor: 'rgba(15,23,42,.92)',
        padding: 10,
        cornerRadius: 10,
        titleFont: { weight: 'bold' },
        callbacks: {
            label: function (c) {
                const rawParsed = c.parsed && c.parsed.y !== undefined ? c.parsed.y : c.parsed;
                return c.dataset.label + ': ' + fmtPoint(rawParsed);
            }
        }
    };

    const pointAndRightLabelPlugin = {
        id: 'pointAndRightLabel',
        afterDatasetsDraw: function (chart) {
            const c = chart.ctx;
            const right = chart.chartArea.right;

            chart.data.datasets.forEach(function (ds, i) {
                const meta = chart.getDatasetMeta(i);
                if (!meta || meta.hidden) return;

                const color = ds.borderColor || '#0f172a';
                let lastIdx = -1;

                ds.data.forEach(function (val, k) {
                    if (val === null || val === undefined) return;
                    const pt = meta.data[k];
                    if (!pt || isNaN(pt.x) || isNaN(pt.y)) return;

                    lastIdx = k;

                    const textVal = fmtPoint(val);
                    c.save();
                    c.font = 'bold 11px sans-serif';
                    c.textAlign = 'center';
                    c.textBaseline = 'bottom';

                    c.lineWidth = 4;
                    c.strokeStyle = 'rgba(255, 255, 255, 0.95)';
                    c.strokeText(textVal, pt.x, pt.y - 8);

                    c.fillStyle = color;
                    c.fillText(textVal, pt.x, pt.y - 8);
                    c.restore();
                });

                if (lastIdx !== -1) {
                    const lastPt = meta.data[lastIdx];
                    if (lastPt && !isNaN(lastPt.x) && !isNaN(lastPt.y)) {
                        const labelX = Math.min(lastPt.x + 24, right + 14);
                        c.save();
                        c.font = 'bold 12px sans-serif';
                        c.textAlign = 'left';
                        c.textBaseline = 'middle';

                        c.lineWidth = 4;
                        c.strokeStyle = 'rgba(255, 255, 255, 0.96)';
                        c.strokeText(ds.label, labelX, lastPt.y);

                        c.fillStyle = color;
                        c.fillText(ds.label, labelX, lastPt.y);
                        c.restore();
                    }
                }
            });
        }
    };

    function buildChart() {
        const skel = document.getElementById('chartSkeleton');
        if (skel) skel.remove();

        if (typeof Chart === 'undefined') {
            setTimeout(buildChart, 100);
            return;
        }

        if (chartType === 'pie') {
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: pieLabels,
                    datasets: [{
                        data: pieData,
                        backgroundColor: palette.slice(0, pieLabels.length),
                        borderColor: '#ffffff',
                        borderWidth: 3,
                        hoverOffset: 10
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '55%',
                    animation: reduceMotion ? false : { animateRotate: true, animateScale: true, duration: 1200 },
                    plugins: {
                        legend: { position: 'right', labels: { usePointStyle: true, padding: 14 } },
                        title: { display: true, text: 'Perbandingan Data Laporan Terakhir', color: '#0f172a', font: { size: 14, weight: 'bold' } },
                        tooltip: Object.assign({}, tooltip, {
                            callbacks: {
                                label: function (c) {
                                    return c.label + ': ' + fmtPoint(c.parsed);
                                }
                            }
                        })
                    }
                }
            });
            return;
        }

        const formatted = rawDatasets.map(function (ds, idx) {
            const color = palette[idx % palette.length];
            return {
                label: ds.label,
                data: ds.data,
                yAxisID: 'y' + idx,
                borderColor: color,
                backgroundColor: chartType === 'line' ? color : color + 'cc',
                cubicInterpolationMode: 'monotone',
                tension: 0.4,
                borderWidth: 2.5,
                borderRadius: 6,
                pointRadius: 4.5,
                pointBackgroundColor: '#fff',
                pointBorderColor: color,
                pointBorderWidth: 2,
                pointHoverRadius: 7,
                spanGaps: true,
                fill: false
            };
        });

        const scales = {
            x: {
                title: { display: true, text: 'Tanggal & Jam Laporan', color: '#64748b' },
                ticks: { maxRotation: 45, minRotation: 0, color: '#64748b' },
                grid: { display: false }
            }
        };

        rawDatasets.forEach(function (ds, idx) {
            const color = palette[idx % palette.length];
            const mm = getDailyMinMax(ds.data, labels);

            scales['y' + idx] = {
                type: 'linear',
                position: 'left',
                stack: 'panel',
                stackWeight: 1,
                offset: true,
                min: mm.min,
                max: mm.max,
                title: { display: false },
                ticks: { display: false },
                grid: { color: 'rgba(148,163,184,.18)' },
                border: { color: color }
            };
        });

        new Chart(ctx, {
            type: chartType,
            data: { labels: labels, datasets: formatted },
            plugins: [pointAndRightLabelPlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: {
                        left: 16,
                        right: 230,
                        top: 16,
                        bottom: 8
                    }
                },
                animation: animation,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false }, tooltip: tooltip },
                scales: scales
            }
        });
    }

    const chartIO = new IntersectionObserver(function (entries) {
        if (entries[0].isIntersecting) {
            buildChart();
            chartIO.disconnect();
        }
    }, { threshold: 0.2 });
    chartIO.observe(wrap);
})();
</script>
@endpush