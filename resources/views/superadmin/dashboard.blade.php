@extends('layouts.app')

@section('title', 'Dashboard Superadmin - BDN')

@push('styles')
<style>
    .bdn-pin { background: transparent; border: 0; }
    .bdn-dot {
        width: 28px; height: 28px; border-radius: 9999px;
        border: 3px solid #fff; box-shadow: 0 2px 8px rgba(15,23,42,.45);
        display: flex; align-items: center; justify-content: center;
        font: 800 14px/1 sans-serif; position: relative;
    }
    .bdn-dot.pulse::after {
        content: ''; position: absolute; inset: -3px; border-radius: 9999px;
        border: 2px solid currentColor; opacity: .7; animation: bdnPulse 1.6s ease-out infinite;
    }
    @keyframes bdnPulse { from { transform: scale(1); opacity: .7; } to { transform: scale(2.2); opacity: 0; } }
    .leaflet-popup-content { margin: 12px 14px; }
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

<div class="mx-auto max-w-7xl space-y-4">

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="flex items-center justify-between rounded-2xl border border-slate-200/80 bg-white px-4 py-3 shadow-sm">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Bendungan</p>
                <p class="text-2xl font-extrabold leading-tight text-sky-700">{{ $totalBendungan }}</p>
            </div>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl border border-sky-200 bg-sky-50 text-xs font-bold text-sky-700">BDN</div>
        </div>
        <div class="flex items-center justify-between rounded-2xl border border-slate-200/80 bg-white px-4 py-3 shadow-sm">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Admin Bendungan</p>
                <p class="text-2xl font-extrabold leading-tight text-emerald-600">{{ $totalAdmin }}</p>
            </div>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 text-xs font-bold text-emerald-700">ADM</div>
        </div>
        <div class="flex items-center justify-between rounded-2xl border border-slate-200/80 bg-white px-4 py-3 shadow-sm">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Laporan Masuk Hari Ini</p>
                <p class="text-2xl font-extrabold leading-tight text-indigo-600">{{ $totalLaporanHariIni }}</p>
            </div>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl border border-indigo-200 bg-indigo-50 text-xs font-bold text-indigo-700">{{ now()->format('d/m') }}</div>
        </div>
    </div>

    {{-- Peta + panel --}}
    <div class="grid gap-4 lg:grid-cols-3">

        {{-- Peta --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between gap-2 border-b border-slate-200/80 px-4 py-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Peta Sebaran Lokasi Bendungan</h2>
                    <p class="text-[11px] text-slate-500">Kondisi terkini per {{ now()->translatedFormat('d F Y') }}</p>
                </div>
                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-500">Klik titik untuk detail</span>
            </div>

            <div class="relative">
                <div id="map" class="z-0 h-[560px] w-full" data-markers="{{ json_encode($markers) }}"></div>

                {{-- Legenda --}}
                <div class="absolute bottom-3 left-3 z-[500] rounded-xl bg-white/95 px-3 py-2 text-[11px] shadow-lg ring-1 ring-slate-200">
                    <div class="mb-1 font-bold uppercase tracking-wider text-slate-500">Status Elevasi MA</div>
                    <div class="space-y-1">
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
        <div class="flex flex-col gap-4">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-800">Status Hari Ini</h3>
                    <span class="text-[11px] text-slate-500">{{ now()->format('d/m/Y') }}</span>
                </div>
                <div class="grid grid-cols-4 gap-2 text-center">
                    <div class="rounded-xl bg-red-600 px-1 py-2 text-white">
                        <div class="text-xl font-black leading-none">{{ $cAwas }}</div>
                        <div class="mt-1 text-[10px] font-extrabold uppercase tracking-wide">Awas</div>
                    </div>
                    <div class="rounded-xl bg-yellow-400 px-1 py-2 text-yellow-950">
                        <div class="text-xl font-black leading-none">{{ $cSiaga }}</div>
                        <div class="mt-1 text-[10px] font-extrabold uppercase tracking-wide">Siaga</div>
                    </div>
                    <div class="rounded-xl bg-green-500 px-1 py-2 text-white">
                        <div class="text-xl font-black leading-none">{{ $cWaspada }}</div>
                        <div class="mt-1 text-[10px] font-extrabold uppercase tracking-wide">Waspada</div>
                    </div>
                    <div class="rounded-xl border border-slate-300 bg-white px-1 py-2 text-slate-700">
                        <div class="text-xl font-black leading-none">{{ $cNormal }}</div>
                        <div class="mt-1 text-[10px] font-extrabold uppercase tracking-wide">Aman</div>
                    </div>
                </div>
                @if($cBelum > 0)
                    <p class="mt-2 text-[11px] text-slate-500">{{ $cBelum }} bendungan belum melapor hari ini.</p>
                @endif
            </div>

            <div class="flex min-h-0 flex-1 flex-col rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="border-b border-slate-200/80 px-4 py-3">
                    <h3 class="text-sm font-bold text-slate-800">Daftar Bendungan</h3>
                </div>
                <ul id="damList" class="max-h-[420px] divide-y divide-slate-100 overflow-y-auto text-sm"></ul>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const STATUS = {
        AWAS:    { color: '#dc2626', text: '#ffffff', label: 'AWAS',    rank: 0, glyph: '!', pulse: true,  badge: 'background:#fee2e2;color:#b91c1c' },
        SIAGA:   { color: '#facc15', text: '#713f12', label: 'SIAGA',   rank: 1, glyph: '!', pulse: true,  badge: 'background:#fef9c3;color:#854d0e' },
        WASPADA: { color: '#22c55e', text: '#ffffff', label: 'WASPADA', rank: 2, glyph: '!', pulse: false, badge: 'background:#dcfce7;color:#15803d' },
        NORMAL:  { color: '#ffffff', text: '#475569', label: 'AMAN',    rank: 3, glyph: '',  pulse: false, badge: 'background:#f1f5f9;color:#334155' },
        NONE:    { color: '#94a3b8', text: '#ffffff', label: 'BELUM ADA LAPORAN', rank: 4, glyph: '?', pulse: false, badge: 'background:#f1f5f9;color:#64748b' }
    };
    const st = (s) => STATUS[s] || STATUS.NONE;

    const esc = (v) => { const d = document.createElement('div'); d.textContent = v ?? ''; return d.innerHTML; };
    const fmt = (v, dec = 0) => (v === null || v === undefined || v === '') ? '-' :
        Number(v).toLocaleString('id-ID', { minimumFractionDigits: dec, maximumFractionDigits: dec });
    const badge = (s) => `<span style="display:inline-block;padding:1px 8px;border-radius:6px;font:700 11px/18px sans-serif;${st(s).badge}">${st(s).label}</span>`;

    function pinIcon(status) {
        const s = st(status);
        const ring = status === 'NORMAL' ? 'border-color:#64748b;' : '';
        return L.divIcon({
            className: 'bdn-pin',
            html: `<div class="bdn-dot ${s.pulse ? 'pulse' : ''}" style="background:${s.color};color:${s.text};${ring}">${s.glyph}</div>`,
            iconSize: [28, 28],
            iconAnchor: [14, 14],
            popupAnchor: [0, -16]
        });
    }

    function popupHtml(item) {
        const catatan = item.status && !item.is_today
            ? `<div style="margin-top:6px;font-size:11px;color:#b45309">Belum ada laporan hari ini, menampilkan laporan terakhir.</div>` : '';

        return `
            <div style="min-width:215px;font-family:sans-serif">
                <div style="font-weight:700;font-size:14px;color:#0f172a">${esc(item.nama)}</div>
                <div style="font-size:11px;color:#64748b;margin-top:2px">${esc(item.alamat)}</div>
                <div style="font-size:12px;color:#334155;margin-top:8px;padding-top:8px;border-top:1px solid #e2e8f0">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                        <span>Status:</span>${badge(item.status)}
                    </div>
                    <div style="display:flex;justify-content:space-between;gap:8px;margin-top:4px">
                        <span>Elevasi MA:</span><strong>${fmt(item.elevasi_ma_terkini, 2)} mdpl</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;gap:8px;margin-top:4px">
                        <span>Volume:</span><strong>${fmt(item.volume_terkini)} m³</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;gap:8px;margin-top:4px">
                        <span>Laporan:</span><span>${esc(item.tanggal ?? '-')}</span>
                    </div>
                    ${catatan}
                </div>
                <a href="${item.detail_url}"
                style="display:block;margin-top:10px;padding:7px 10px;border-radius:8px;background:#0284c7;color:#ffffff;text-align:center;font:600 12px sans-serif;text-decoration:none">
                    Detail Statistik
                </a>
            </div>`;
    }

    const mapEl = document.getElementById('map');
    const markersData = JSON.parse(mapEl.dataset.markers || '[]');
    const map = L.map('map').setView([-6.98, 108.55], 10);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const bounds = [];
    const layers = {};

    markersData.forEach(function (item) {
        if (!item.latitude || !item.longitude) return;
        const m = L.marker([item.latitude, item.longitude], { icon: pinIcon(item.status) })
            .addTo(map)
            .bindPopup(popupHtml(item));
        layers[item.id] = m;
        bounds.push([item.latitude, item.longitude]);
    });

    if (bounds.length > 0) map.fitBounds(bounds, { padding: [50, 50], maxZoom: 13 });

    // Daftar bendungan, diurutkan dari yang paling berbahaya
    const list = document.getElementById('damList');
    [...markersData]
        .sort((a, b) => st(a.status).rank - st(b.status).rank || a.nama.localeCompare(b.nama))
        .forEach(function (item) {
            const s = st(item.status);
            const li = document.createElement('li');
            li.className = 'flex cursor-pointer items-center gap-3 px-4 py-2.5 transition hover:bg-slate-50';
            li.innerHTML = `
                <span style="width:12px;height:12px;border-radius:9999px;flex:none;background:${s.color};border:1.5px solid ${item.status === 'NORMAL' ? '#64748b' : s.color}"></span>
                <div class="min-w-0 flex-1">
                    <div class="truncate font-semibold text-slate-800">${esc(item.nama)}</div>
                    <div class="text-[11px] text-slate-500">MA ${fmt(item.elevasi_ma_terkini, 2)} mdpl</div>
                </div>
                ${badge(item.status)}`;
            li.addEventListener('click', function () {
                const m = layers[item.id];
                if (!m) return;
                map.flyTo(m.getLatLng(), 13, { duration: 0.8 });
                m.openPopup();
            });
            list.appendChild(li);
        });
</script>
@endpush