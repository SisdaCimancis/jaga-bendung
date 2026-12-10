@extends('layouts.app')

@section('title', 'Dashboard Superadmin - BDN')

@push('styles')
<style>
    @keyframes dbFadeUp {
        from { opacity: 0; transform: translateY(14px); }
        to   { opacity: 1; transform: none; }
    }
    @keyframes bdnPulse {
        from { transform: scale(1); opacity: .75; }
        to   { transform: scale(2.35); opacity: 0; }
    }
    @keyframes dbFloatBadge {
        0%, 100% { transform: translateY(0); }
        50%      { transform: translateY(-2px); }
    }

    .db-in {
        opacity: 0;
        animation: dbFadeUp .55s cubic-bezier(.2, .7, .2, 1) forwards;
    }
    .db-card {
        transition: transform .25s cubic-bezier(.2, .7, .2, 1), box-shadow .25s ease, border-color .25s ease;
    }
    .db-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 14px 28px -12px rgba(15, 23, 42, .16);
        border-color: rgba(14, 165, 233, .35);
    }
    .db-badge-float {
        animation: dbFloatBadge 2.8s ease-in-out infinite;
    }
    .db-dam-item {
        transition: background-color .2s ease, transform .2s cubic-bezier(.2, .7, .2, 1), box-shadow .2s ease;
    }
    .db-dam-item:hover {
        background-color: #f8fafc;
        transform: translateX(4px);
    }
    .db-dam-item.is-selected {
        background-color: #f0f9ff;
        box-shadow: inset 3px 0 0 #0284c7;
    }

    .bdn-pin { background: transparent; border: 0; }
    .bdn-dot {
        width: 30px; height: 30px; border-radius: 9999px;
        border: 3px solid #fff; box-shadow: 0 4px 12px rgba(15, 23, 42, .35);
        display: flex; align-items: center; justify-content: center;
        font: 800 14px/1 sans-serif; position: relative;
        transition: transform .22s ease;
    }
    .bdn-dot:hover { transform: scale(1.12); }
    .bdn-dot.pulse::after {
        content: ''; position: absolute; inset: -4px; border-radius: 9999px;
        border: 2.5px solid currentColor; opacity: .75;
        animation: bdnPulse 1.6s ease-out infinite;
    }
    .leaflet-popup-content { margin: 12px 14px; }

    @media (prefers-reduced-motion: reduce) {
        .db-in, .db-card, .db-badge-float, .db-dam-item, .bdn-dot, .bdn-dot.pulse::after {
            animation: none !important;
            transition: none !important;
            opacity: 1 !important;
            transform: none !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $cAwas    = $statusHariIni['AWAS'] ?? 0;
    $cSiaga   = $statusHariIni['SIAGA'] ?? 0;
    $cWaspada = $statusHariIni['WASPADA'] ?? 0;
    $cNormal  = $statusHariIni['NORMAL'] ?? 0;
    $cBelum   = $statusHariIni['BELUM'] ?? 0;
@endphp

<div id="dashboardRoot" class="w-full max-w-none space-y-5">

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="db-in db-card flex items-center justify-between rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm" style="animation-delay:.04s">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Bendungan</p>
                <p class="mt-0.5 text-2xl font-extrabold leading-tight tabular-nums text-sky-700" data-count="{{ (int) $totalBendungan }}">0</p>
            </div>
            <div class="db-badge-float flex h-11 w-11 items-center justify-center rounded-xl border border-sky-200 bg-sky-50 text-xs font-extrabold text-sky-700">BDN</div>
        </div>

        <div class="db-in db-card flex items-center justify-between rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm" style="animation-delay:.1s">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Admin Bendungan</p>
                <p class="mt-0.5 text-2xl font-extrabold leading-tight tabular-nums text-emerald-600" data-count="{{ (int) $totalAdmin }}">0</p>
            </div>
            <div class="db-badge-float flex h-11 w-11 items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 text-xs font-extrabold text-emerald-700" style="animation-delay:.4s">ADM</div>
        </div>

        <div class="db-in db-card flex items-center justify-between rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm" style="animation-delay:.16s">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Laporan Masuk Hari Ini</p>
                <p class="mt-0.5 text-2xl font-extrabold leading-tight tabular-nums text-indigo-600" data-count="{{ (int) $totalLaporanHariIni }}">0</p>
            </div>
            <div class="db-badge-float flex h-11 w-11 items-center justify-center rounded-xl border border-indigo-200 bg-indigo-50 text-xs font-extrabold text-indigo-700" style="animation-delay:.8s">{{ now()->format('d/m') }}</div>
        </div>
    </div>

    {{-- Peta + panel --}}
    <div class="grid gap-4 xl:grid-cols-12">

        {{-- Peta --}}
        <div class="db-in db-card overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm xl:col-span-8" style="animation-delay:.22s">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200/80 px-5 py-3.5">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Peta Sebaran Lokasi Bendungan (Citra Satelit)</h2>
                    <p class="text-[11px] text-slate-500">Kondisi terkini per {{ now()->translatedFormat('d F Y') }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="resetMapBtn"
                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600 transition hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700">
                        Reset Tampilan
                    </button>
                    <span class="hidden rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-500 sm:inline-block">Klik titik untuk detail</span>
                </div>
            </div>

            <div class="relative">
                <div id="map" class="z-0 h-[620px] w-full" data-markers='{{ json_encode($markers, JSON_HEX_APOS | JSON_HEX_QUOT) }}'></div>

                {{-- Legenda --}}
                <div class="absolute bottom-3 left-3 z-[500] rounded-xl bg-white/95 px-3.5 py-2.5 text-[11px] shadow-lg backdrop-blur-sm ring-1 ring-slate-200">
                    <div class="mb-1.5 font-bold uppercase tracking-wider text-slate-500">Status Elevasi MA</div>
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2"><span class="h-3 w-3 rounded-full border border-slate-400 bg-white"></span> Aman</div>
                        <div class="flex items-center gap-2"><span class="h-3 w-3 rounded-full bg-green-500"></span> Waspada</div>
                        <div class="flex items-center gap-2"><span class="h-3 w-3 rounded-full bg-yellow-400"></span> Siaga</div>
                        <div class="flex items-center gap-2"><span class="h-3 w-3 rounded-full bg-red-600"></span> Awas</div>
                        <div class="flex items-center gap-2"><span class="h-3 w-3 rounded-full bg-slate-400"></span> Belum ada laporan</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Panel kanan --}}
        <div class="flex flex-col gap-4 xl:col-span-4">
            <div class="db-in db-card rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm" style="animation-delay:.28s">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-800">Status Hari Ini</h3>
                    <span class="text-[11px] font-medium text-slate-500">{{ now()->format('d/m/Y') }}</span>
                </div>
                <div class="grid grid-cols-4 gap-2 text-center">
                    <div class="rounded-xl bg-red-600 px-1 py-2.5 text-white transition hover:scale-[1.03]">
                        <div class="text-xl font-black leading-none tabular-nums" data-count="{{ (int) $cAwas }}">0</div>
                        <div class="mt-1 text-[10px] font-extrabold uppercase tracking-wide">Awas</div>
                    </div>
                    <div class="rounded-xl bg-yellow-400 px-1 py-2.5 text-yellow-950 transition hover:scale-[1.03]">
                        <div class="text-xl font-black leading-none tabular-nums" data-count="{{ (int) $cSiaga }}">0</div>
                        <div class="mt-1 text-[10px] font-extrabold uppercase tracking-wide">Siaga</div>
                    </div>
                    <div class="rounded-xl bg-green-500 px-1 py-2.5 text-white transition hover:scale-[1.03]">
                        <div class="text-xl font-black leading-none tabular-nums" data-count="{{ (int) $cWaspada }}">0</div>
                        <div class="mt-1 text-[10px] font-extrabold uppercase tracking-wide">Waspada</div>
                    </div>
                    <div class="rounded-xl border border-slate-300 bg-white px-1 py-2.5 text-slate-700 transition hover:scale-[1.03]">
                        <div class="text-xl font-black leading-none tabular-nums" data-count="{{ (int) $cNormal }}">0</div>
                        <div class="mt-1 text-[10px] font-extrabold uppercase tracking-wide">Aman</div>
                    </div>
                </div>
                @if($cBelum > 0)
                    <p class="mt-2.5 text-[11px] text-slate-500">{{ $cBelum }} bendungan belum melapor hari ini.</p>
                @endif
            </div>

            <div class="db-in db-card flex min-h-0 flex-1 flex-col rounded-2xl border border-slate-200/80 bg-white shadow-sm" style="animation-delay:.34s">
                <div class="flex items-center justify-between border-b border-slate-200/80 px-4 py-3.5">
                    <h3 class="text-sm font-bold text-slate-800">Daftar Bendungan</h3>
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">{{ count($markers) }}</span>
                </div>
                <ul id="damList" class="max-h-[470px] divide-y divide-slate-100 overflow-y-auto text-sm"></ul>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const STATUS = {
        AWAS:    { color: '#dc2626', text: '#ffffff', label: 'AWAS',    rank: 0, glyph: '!', pulse: true,  badge: 'background:#fee2e2;color:#b91c1c' },
        SIAGA:   { color: '#facc15', text: '#713f12', label: 'SIAGA',   rank: 1, glyph: '!', pulse: true,  badge: 'background:#fef9c3;color:#854d0e' },
        WASPADA: { color: '#22c55e', text: '#ffffff', label: 'WASPADA', rank: 2, glyph: '!', pulse: false, badge: 'background:#dcfce7;color:#15803d' },
        NORMAL:  { color: '#ffffff', text: '#475569', label: 'AMAN',    rank: 3, glyph: '',  pulse: false, badge: 'background:#f1f5f9;color:#334155' },
        NONE:    { color: '#94a3b8', text: '#ffffff', label: 'BELUM ADA LAPORAN', rank: 4, glyph: '?', pulse: false, badge: 'background:#f1f5f9;color:#64748b' }
    };
    const st = function (s) { return STATUS[s] || STATUS.NONE; };

    const esc = function (v) {
        const d = document.createElement('div');
        d.textContent = v !== null && v !== undefined ? v : '';
        return d.innerHTML;
    };
    const fmt = function (v, dec) {
        const d = typeof dec === 'number' ? dec : 0;
        if (v === null || v === undefined || v === '') return '-';
        return Number(v).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
    };
    const badge = function (s) {
        return '<span style="display:inline-block;padding:1px 8px;border-radius:6px;font:700 11px/18px sans-serif;' + st(s).badge + '">' + st(s).label + '</span>';
    };

    function animateCount(el) {
        const target = parseInt(el.dataset.count || '0', 10);
        if (isNaN(target)) return;
        if (reduceMotion) {
            el.textContent = target.toLocaleString('id-ID');
            return;
        }
        const dur = 750;
        const t0 = performance.now();
        function step(now) {
            const p = Math.min((now - t0) / dur, 1);
            const eased = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.round(target * eased).toLocaleString('id-ID');
            if (p < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    }

    document.querySelectorAll('[data-count]').forEach(animateCount);

    function pinIcon(status) {
        const s = st(status);
        const ring = status === 'NORMAL' ? 'border-color:#64748b;' : '';
        return L.divIcon({
            className: 'bdn-pin',
            html: '<div class="bdn-dot ' + (s.pulse ? 'pulse' : '') + '" style="background:' + s.color + ';color:' + s.text + ';' + ring + '">' + s.glyph + '</div>',
            iconSize: [30, 30],
            iconAnchor: [15, 15],
            popupAnchor: [0, -16]
        });
    }

    function popupHtml(item) {
        const catatan = !item.is_today && item.last_report_info
            ? '<div style="margin-top:6px;font-size:11px;color:#b45309">Belum ada laporan hari ini. Laporan terakhir: ' + esc(item.last_report_info) + '.</div>'
            : '';

        return '<div style="min-width:215px;font-family:sans-serif">' +
            '<div style="font-weight:700;font-size:14px;color:#0f172a">' + esc(item.nama) + '</div>' +
            '<div style="font-size:11px;color:#64748b;margin-top:2px">' + esc(item.alamat) + '</div>' +
            '<div style="font-size:12px;color:#334155;margin-top:8px;padding-top:8px;border-top:1px solid #e2e8f0">' +
                '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px">' +
                    '<span>Status:</span>' + badge(item.status) +
                '</div>' +
                '<div style="display:flex;justify-content:space-between;gap:8px;margin-top:4px">' +
                    '<span>Elevasi MA:</span><strong>' + fmt(item.elevasi_ma_terkini, 2) + ' mdpl</strong>' +
                '</div>' +
                '<div style="display:flex;justify-content:space-between;gap:8px;margin-top:4px">' +
                    '<span>Volume:</span><strong>' + fmt(item.volume_terkini) + ' m³</strong>' +
                '</div>' +
                '<div style="display:flex;justify-content:space-between;gap:8px;margin-top:4px">' +
                    '<span>Laporan:</span><span>' + esc(item.tanggal || '-') + '</span>' +
                '</div>' +
                catatan +
            '</div>' +
            '<a href="' + esc(item.detail_url) + '" ' +
            'style="display:block;margin-top:10px;padding:7px 10px;border-radius:8px;background:#0284c7;color:#ffffff;text-align:center;font:600 12px sans-serif;text-decoration:none">' +
                'Detail Statistik' +
            '</a>' +
        '</div>';
    }

    const mapEl = document.getElementById('map');
    if (!mapEl || typeof L === 'undefined') return;

    let markersData = [];
    try {
        markersData = JSON.parse(mapEl.dataset.markers || '[]');
    } catch (e) {
        markersData = [];
    }

    const map = L.map('map').setView([-6.98, 108.55], 10);

    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: 'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community',
        maxZoom: 19
    }).addTo(map);

    const bounds = [];
    const layers = {};
    const listItems = {};

    function fitAllMarkers() {
        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [50, 50], maxZoom: 13 });
        }
    }

    markersData.forEach(function (item) {
        if (!item.latitude || !item.longitude) return;
        const m = L.marker([item.latitude, item.longitude], { icon: pinIcon(item.status) })
            .addTo(map)
            .bindPopup(popupHtml(item));

        m.on('click', function () {
            Object.keys(listItems).forEach(function (k) {
                listItems[k].classList.remove('is-selected');
            });
            if (listItems[item.id]) {
                listItems[item.id].classList.add('is-selected');
                listItems[item.id].scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'nearest' });
            }
        });

        layers[item.id] = m;
        bounds.push([item.latitude, item.longitude]);
    });

    fitAllMarkers();

    const resetBtn = document.getElementById('resetMapBtn');
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            Object.keys(listItems).forEach(function (k) {
                listItems[k].classList.remove('is-selected');
            });
            map.closePopup();
            fitAllMarkers();
        });
    }

    const list = document.getElementById('damList');
    if (list) {
        const sorted = markersData.slice().sort(function (a, b) {
            return st(a.status).rank - st(b.status).rank || String(a.nama || '').localeCompare(String(b.nama || ''));
        });

        sorted.forEach(function (item, idx) {
            const s = st(item.status);
            const li = document.createElement('li');
            li.className = 'db-in db-dam-item flex cursor-pointer items-center gap-3 px-4 py-3';
            li.style.animationDelay = Math.min(0.36 + idx * 0.04, 0.7) + 's';
            li.innerHTML =
                '<span style="width:12px;height:12px;border-radius:9999px;flex:none;background:' + s.color + ';border:1.5px solid ' + (item.status === 'NORMAL' ? '#64748b' : s.color) + '"></span>' +
                '<div class="min-w-0 flex-1">' +
                    '<div class="truncate font-semibold text-slate-800">' + esc(item.nama) + '</div>' +
                    '<div class="text-[11px] text-slate-500">MA ' + fmt(item.elevasi_ma_terkini, 2) + ' mdpl</div>' +
                '</div>' +
                badge(item.status);

            listItems[item.id] = li;

            li.addEventListener('click', function () {
                const m = layers[item.id];
                if (!m) return;
                Object.keys(listItems).forEach(function (k) {
                    listItems[k].classList.remove('is-selected');
                });
                li.classList.add('is-selected');
                map.flyTo(m.getLatLng(), 13, { duration: reduceMotion ? 0 : 0.8 });
                m.openPopup();
            });

            list.appendChild(li);
        });
    }
})();
</script>
@endpush