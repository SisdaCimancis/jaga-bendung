@extends('layouts.app')

@section('title', 'Dashboard Superadmin - BDN')

@push('styles')
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
#dashboardRoot{--ink:#0f172a;--mute:#64748b;--line:#e8edf3;--bg:#f5f7fb;--primary:#2563eb;--primary-soft:#eaf1ff;font-family:'Inter',system-ui,sans-serif;color:var(--ink)}
#dashboardRoot *{box-sizing:border-box}

/* Panggung peta layar penuh */
.dm-stage{position:relative;height:calc(100vh - 96px);min-height:620px;border-radius:24px;overflow:hidden;background:#0b1620;box-shadow:0 10px 30px -10px rgba(15,23,42,.35)}
.dm-stage:fullscreen{height:100vh;border-radius:0}
#map{position:absolute;inset:0;z-index:0}

/* Panel kaca di atas peta */
.glass{background:rgba(255,255,255,.92);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border-radius:20px;box-shadow:0 10px 30px -10px rgba(15,23,42,.45)}
.dm-left{position:absolute;z-index:600;top:16px;left:16px;width:300px;max-height:calc(100% - 32px);display:flex;flex-direction:column;gap:12px;overflow-y:auto;scrollbar-width:none}
.dm-left::-webkit-scrollbar{display:none}
.dm-title{padding:18px}
.dm-title h1{margin:0;font-size:21px;font-weight:800;letter-spacing:-.02em}
.dm-title p{margin:3px 0 0;font-size:13px;color:var(--mute)}
.dm-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:14px}
.dm-stat{padding:10px;border-radius:14px;background:var(--bg)}
.dm-stat b{display:block;font-size:22px;line-height:1.1;font-weight:800;font-variant-numeric:tabular-nums;letter-spacing:-.02em}
.dm-stat span{display:block;margin-top:3px;font-size:11px;line-height:1.25;color:var(--mute);font-weight:500}

.dm-filters{padding:8px;display:grid;gap:2px}
.dm-filters h2{margin:6px 10px 4px;font-size:12px;font-weight:600;color:var(--mute)}
.dm-filter{--c:#94a3b8;--soft:#f1f5f9;display:grid;grid-template-columns:auto 1fr auto;align-items:center;gap:6px 10px;padding:9px 10px;border:0;border-radius:12px;background:transparent;cursor:pointer;text-align:left;font:inherit;color:var(--ink)}
.dm-filter:hover{background:var(--bg)}
.dm-filter[aria-pressed=true]{background:var(--soft);box-shadow:inset 0 0 0 2px var(--c)}
.dm-filter .dot{width:12px;height:12px;border-radius:50%;background:var(--c);box-shadow:0 0 0 4px var(--soft)}
.dm-filter small{font-size:13px;font-weight:600}
.dm-filter b{font-size:16px;font-weight:800;font-variant-numeric:tabular-nums}
.dm-bar{grid-column:2/4;height:4px;border-radius:99px;background:var(--line);overflow:hidden}
.dm-bar i{display:block;height:100%;border-radius:99px;background:var(--c);width:var(--w,0%)}

/* Kanan: daftar bendungan */
.dm-right{position:absolute;z-index:600;top:16px;right:16px;bottom:16px;width:340px;display:flex;flex-direction:column;overflow:hidden;transition:transform .3s,opacity .3s}
.dm-stage.list-closed .dm-right{transform:translateX(calc(100% + 24px));opacity:0;pointer-events:none}
.dm-head{padding:16px 18px 10px}
.dm-head h2{margin:0;font-size:16px;font-weight:700}
.dm-head p{margin:2px 0 0;font-size:13px;color:var(--mute)}
.dm-search{margin:0 14px 10px;padding:11px 14px;border:1px solid var(--line);border-radius:12px;font:500 14px 'Inter',sans-serif;background:var(--bg);color:var(--ink)}
#damList{list-style:none;margin:0;padding:0 8px 8px;overflow-y:auto;flex:1;min-height:0}
.dm-item{display:flex;align-items:center;gap:12px;padding:10px;margin-bottom:2px;border-radius:14px;cursor:pointer;font-size:14px}
.dm-item[hidden]{display:none}
.dm-item:hover{background:var(--bg)}
.dm-item.is-selected{background:var(--primary-soft)}
.dm-avatar{width:36px;height:36px;border-radius:11px;flex:none;display:grid;place-items:center;font:800 14px/1 'Inter',sans-serif}
.dm-empty{padding:24px 18px;text-align:center;font-size:14px;color:var(--mute)}

/* Tombol melayang */
.dm-tools{position:absolute;z-index:600;top:16px;right:372px;display:flex;gap:8px;transition:right .3s}
.dm-stage.list-closed .dm-tools{right:16px}
.dm-btn{display:inline-flex;align-items:center;gap:8px;border:0;background:rgba(255,255,255,.94);border-radius:12px;padding:10px 14px;font:600 13px 'Inter',sans-serif;color:var(--ink);cursor:pointer;white-space:nowrap;box-shadow:0 6px 18px -6px rgba(15,23,42,.5)}
.dm-btn:hover{background:#fff;color:var(--primary)}
.dm-btn svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

.dm-legend{position:absolute;z-index:600;left:50%;bottom:16px;transform:translateX(-50%);display:flex;flex-wrap:wrap;justify-content:center;gap:6px 14px;max-width:calc(100% - 700px);padding:9px 16px;border-radius:14px;font-size:12px;font-weight:500}
.dm-legend span::before{content:'';display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:6px;background:var(--c);border:1px solid #94a3b8;vertical-align:-1px}
.dm-filter:focus-visible,.dm-btn:focus-visible,.dm-item:focus-visible,.dm-search:focus-visible{outline:3px solid #93b4f5;outline-offset:2px}

/* Pin */
.bdn-pin{background:transparent;border:0}
.bdn-dot{width:32px;height:32px;border-radius:50%;border:3px solid #fff;box-shadow:0 6px 16px rgba(15,23,42,.45);display:flex;align-items:center;justify-content:center;font:800 14px/1 'Inter',sans-serif;position:relative}
.bdn-dot.pulse::after{content:'';position:absolute;inset:-4px;border-radius:50%;border:2.5px solid currentColor;animation:bdnPulse 1.6s ease-out infinite}
@keyframes bdnPulse{from{transform:scale(1);opacity:.75}to{transform:scale(2.3);opacity:0}}
.leaflet-popup-content-wrapper{border-radius:18px;box-shadow:0 16px 40px -12px rgba(15,23,42,.4)}
.leaflet-popup-content{margin:16px 18px}
.leaflet-bottom.leaflet-left{margin-bottom:8px}

@media(max-width:1100px){.dm-legend{max-width:calc(100% - 340px);left:calc(50% - 10px)}}
@media(max-width:900px){
  .dm-stage{height:calc(100vh - 80px);min-height:560px}
  .dm-left{width:calc(100% - 32px);flex-direction:column}
  .dm-stats{display:none}
  .dm-title{padding:14px 16px}
  .dm-filters{display:flex;overflow-x:auto;padding:8px;gap:6px}
  .dm-filters h2{display:none}
  .dm-filter{flex:none;grid-template-columns:auto auto auto}
  .dm-bar{display:none}
  .dm-right{top:auto;left:16px;width:auto;height:46%}
  .dm-stage.list-closed .dm-right{transform:translateY(calc(100% + 24px))}
  .dm-tools{top:auto;bottom:calc(46% + 28px);right:16px}
  .dm-stage.list-closed .dm-tools{bottom:16px}
  .dm-legend{display:none}
}
@media(prefers-reduced-motion:reduce){.bdn-dot.pulse::after{animation:none}.dm-right,.dm-tools{transition:none}}
</style>
@endpush

@section('content')
@php
    $cAwas    = (int) ($statusHariIni['AWAS'] ?? 0);
    $cSiaga   = (int) ($statusHariIni['SIAGA'] ?? 0);
    $cWaspada = (int) ($statusHariIni['WASPADA'] ?? 0);
    $cNormal  = (int) ($statusHariIni['NORMAL'] ?? 0);
    $cBelum   = (int) ($statusHariIni['BELUM'] ?? 0);
    $sumStatus = max(1, $cAwas + $cSiaga + $cWaspada + $cNormal + $cBelum);
    $pct = fn ($n) => round($n / $sumStatus * 100);
@endphp

<div id="dashboardRoot">
    <div class="dm-stage" id="mapStage">
        <div id="map" data-markers='{{ json_encode($markers, JSON_HEX_APOS | JSON_HEX_QUOT) }}' aria-label="Peta sebaran bendungan"></div>

        <div class="dm-left" id="leftPanel">
            <header class="glass dm-title">
                <h1>Pantauan Bendungan</h1>
                <p>Kondisi per {{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
                <div class="dm-stats">
                    <div class="dm-stat"><b data-count="{{ (int) $totalBendungan }}">0</b><span>Bendungan</span></div>
                    <div class="dm-stat"><b data-count="{{ (int) $totalAdmin }}">0</b><span>Admin</span></div>
                    <div class="dm-stat"><b data-count="{{ (int) $totalLaporanHariIni }}">0</b><span>Laporan hari ini</span></div>
                </div>
            </header>

            <div class="glass dm-filters" role="group" aria-label="Saring menurut status hari ini">
                <h2>Status hari ini</h2>
                <button type="button" class="dm-filter" data-filter="AWAS" aria-pressed="false" style="--c:#ef4444;--soft:#fee2e2">
                    <span class="dot"></span><small>Awas</small><b data-count="{{ $cAwas }}">0</b><span class="dm-bar"><i style="--w:{{ $pct($cAwas) }}%"></i></span>
                </button>
                <button type="button" class="dm-filter" data-filter="SIAGA" aria-pressed="false" style="--c:#eab308;--soft:#fef9c3">
                    <span class="dot"></span><small>Siaga</small><b data-count="{{ $cSiaga }}">0</b><span class="dm-bar"><i style="--w:{{ $pct($cSiaga) }}%"></i></span>
                </button>
                <button type="button" class="dm-filter" data-filter="WASPADA" aria-pressed="false" style="--c:#22c55e;--soft:#dcfce7">
                    <span class="dot"></span><small>Waspada</small><b data-count="{{ $cWaspada }}">0</b><span class="dm-bar"><i style="--w:{{ $pct($cWaspada) }}%"></i></span>
                </button>
                <button type="button" class="dm-filter" data-filter="NORMAL" aria-pressed="false" style="--c:#38bdf8;--soft:#e0f2fe">
                    <span class="dot"></span><small>Aman</small><b data-count="{{ $cNormal }}">0</b><span class="dm-bar"><i style="--w:{{ $pct($cNormal) }}%"></i></span>
                </button>
                <button type="button" class="dm-filter" data-filter="BELUM" aria-pressed="false" style="--c:#94a3b8;--soft:#f1f5f9">
                    <span class="dot"></span><small>Belum melapor</small><b data-count="{{ $cBelum }}">0</b><span class="dm-bar"><i style="--w:{{ $pct($cBelum) }}%"></i></span>
                </button>
            </div>
        </div>

        <div class="dm-tools" id="tools">
            <button type="button" id="listToggleBtn" class="dm-btn" aria-expanded="true" aria-controls="listPanel">
                <svg viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg><span>Daftar</span>
            </button>
            <button type="button" id="resetMapBtn" class="dm-btn">
                <svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5"/></svg><span>Reset</span>
            </button>
            <button type="button" id="fsBtn" class="dm-btn">
                <svg viewBox="0 0 24 24"><path d="M8 3H5a2 2 0 0 0-2 2v3M21 8V5a2 2 0 0 0-2-2h-3M3 16v3a2 2 0 0 0 2 2h3M16 21h3a2 2 0 0 0 2-2v-3"/></svg><span id="fsLabel">Layar penuh</span>
            </button>
        </div>

        <aside class="glass dm-right" id="listPanel">
            <div class="dm-head"><h2>Daftar Bendungan</h2><p id="damCount">{{ count($markers) }} bendungan</p></div>
            <input type="search" id="damSearch" class="dm-search" placeholder="Cari nama bendungan" aria-label="Cari nama bendungan">
            <ul id="damList"></ul>
            <div id="damEmpty" class="dm-empty" hidden>Tidak ada bendungan yang cocok. Ubah pencarian atau tekan Reset.</div>
        </aside>

        <div class="glass dm-legend" id="legend">
            <span style="--c:#fff">Aman</span><span style="--c:#22c55e">Waspada</span><span style="--c:#facc15">Siaga</span><span style="--c:#dc2626">Awas</span><span style="--c:#94a3b8">Belum ada laporan</span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const STATUS = {
        AWAS:    { color: '#dc2626', text: '#fff', label: 'Awas', rank: 0, glyph: '!', pulse: true, badge: 'background:#fee2e2;color:#b91c1c', soft: '#fee2e2', fg: '#b91c1c' },
        SIAGA:   { color: '#facc15', text: '#713f12', label: 'Siaga', rank: 1, glyph: '!', pulse: true, badge: 'background:#fef9c3;color:#854d0e', soft: '#fef9c3', fg: '#854d0e' },
        WASPADA: { color: '#22c55e', text: '#fff', label: 'Waspada', rank: 2, glyph: '!', pulse: false, badge: 'background:#dcfce7;color:#15803d', soft: '#dcfce7', fg: '#15803d' },
        NORMAL:  { color: '#fff', text: '#475569', label: 'Aman', rank: 3, glyph: '', pulse: false, badge: 'background:#e0f2fe;color:#0369a1', soft: '#e0f2fe', fg: '#0369a1' },
        NONE:    { color: '#94a3b8', text: '#fff', label: 'Belum ada laporan', rank: 4, glyph: '?', pulse: false, badge: 'background:#f1f5f9;color:#64748b', soft: '#f1f5f9', fg: '#64748b' }
    };
    const st = function (s) { return STATUS[s] || STATUS.NONE; };
    const esc = function (v) {
        const d = document.createElement('div');
        d.textContent = v !== null && v !== undefined ? v : '';
        return d.innerHTML;
    };
    const fmt = function (v, dec) {
        if (v === null || v === undefined || v === '') return '-';
        return Number(v).toLocaleString('id-ID', { minimumFractionDigits: dec || 0, maximumFractionDigits: dec || 0 });
    };
    const badge = function (s) {
        return '<span style="display:inline-block;padding:3px 10px;border-radius:999px;font:700 11px/16px Inter,sans-serif;white-space:nowrap;' + st(s).badge + '">' + st(s).label + '</span>';
    };

    document.querySelectorAll('[data-count]').forEach(function (el) {
        const target = parseInt(el.dataset.count || '0', 10) || 0;
        if (reduceMotion) { el.textContent = target.toLocaleString('id-ID'); return; }
        const t0 = performance.now();
        requestAnimationFrame(function step(now) {
            const p = Math.max(0, Math.min((now - t0) / 750, 1));
            el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))).toLocaleString('id-ID');
            if (p < 1) requestAnimationFrame(step);
        });
    });

    function pinIcon(status) {
        const s = st(status);
        const ring = status === 'NORMAL' ? 'border-color:#38bdf8;' : '';
        return L.divIcon({
            className: 'bdn-pin',
            html: '<div class="bdn-dot ' + (s.pulse ? 'pulse' : '') + '" style="background:' + s.color + ';color:' + s.text + ';' + ring + '">' + s.glyph + '</div>',
            iconSize: [32, 32], iconAnchor: [16, 16], popupAnchor: [0, -18]
        });
    }

    function popupHtml(item) {
        const row = function (label, value) {
            return '<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding:7px 0;border-bottom:1px solid #f1f5f9"><span style="color:#64748b">' + label + '</span>' + value + '</div>';
        };
        const catatan = !item.is_today && item.last_report_info
            ? '<div style="margin-top:10px;padding:8px 10px;border-radius:10px;background:#fff7ed;font-size:12px;color:#b45309">Belum ada laporan hari ini. Laporan terakhir: ' + esc(item.last_report_info) + '.</div>'
            : '';
        return '<div style="min-width:240px;font-family:Inter,sans-serif">' +
            '<div style="font-weight:700;font-size:16px;color:#0f172a;letter-spacing:-.01em">' + esc(item.nama) + '</div>' +
            '<div style="font-size:12px;color:#64748b;margin:2px 0 10px">' + esc(item.alamat) + '</div>' +
            '<div style="font-size:13px;color:#0f172a">' +
                row('Status', badge(item.status)) +
                row('Elevasi MA', '<strong>' + fmt(item.elevasi_ma_terkini, 2) + ' mdpl</strong>') +
                row('Volume', '<strong>' + fmt(item.volume_terkini) + ' m³</strong>') +
                row('Laporan', '<span>' + esc(item.tanggal || '-') + '</span>') +
            '</div>' + catatan +
            '<a href="' + esc(item.detail_url) + '" style="display:block;margin-top:14px;padding:11px;border-radius:12px;background:#2563eb;color:#fff;text-align:center;font:600 13px Inter,sans-serif;text-decoration:none">Lihat statistik</a>' +
        '</div>';
    }

    const mapEl = document.getElementById('map');
    if (!mapEl || typeof L === 'undefined') return;

    let markersData = [];
    try { markersData = JSON.parse(mapEl.dataset.markers || '[]'); } catch (e) { markersData = []; }

    const map = L.map('map', { zoomControl: false, maxZoom: 20 }).setView([-6.98, 108.55], 10);
    L.control.zoom({ position: 'bottomleft' }).addTo(map);
    // Gambar asli Esri diminta sampai zoom 17 (maxNativeZoom). Zoom 18-20 tetap bisa
    // dipakai: gambar zoom 17 diperbesar, jadi agak buram tapi tidak abu-abu.
    // Kalau di lokasi Anda abu-abu sebelum zoom 17, turunkan maxNativeZoom (mis. 16).
    const satelit = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: 'Tiles &copy; Esri &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community',
        maxNativeZoom: 17,
        maxZoom: 20
    });
    satelit.addTo(map);

    // Panel di atas peta tidak boleh ikut menggeser/zoom peta
    ['leftPanel', 'tools', 'listPanel', 'legend'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) { L.DomEvent.disableClickPropagation(el); L.DomEvent.disableScrollPropagation(el); }
    });

    const stage = document.getElementById('mapStage');
    const bounds = [];
    const layers = {};
    const listItems = {};
    const clearSelected = function () {
        Object.keys(listItems).forEach(function (k) { listItems[k].classList.remove('is-selected'); });
    };
    // Sisakan ruang untuk panel kiri/kanan saat menyesuaikan tampilan
    function fitAllMarkers() {
        if (bounds.length === 0) return;
        const wide = stage.clientWidth > 900;
        const right = wide && !stage.classList.contains('list-closed') ? 380 : 40;
        map.fitBounds(bounds, { paddingTopLeft: [wide ? 340 : 40, wide ? 40 : 150], paddingBottomRight: [right, 60], maxZoom: 13 });
    }

    markersData.forEach(function (item) {
        if (!item.latitude || !item.longitude) return;
        const m = L.marker([item.latitude, item.longitude], { icon: pinIcon(item.status) }).addTo(map).bindPopup(popupHtml(item), { autoPanPaddingTopLeft: [330, 20], autoPanPaddingBottomRight: [20, 20] });
        m.on('click', function () {
            clearSelected();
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
    const list = document.getElementById('damList');
    const search = document.getElementById('damSearch');
    const filters = document.querySelectorAll('[data-filter]');
    let active = null;

    const sorted = markersData.slice().sort(function (a, b) {
        return st(a.status).rank - st(b.status).rank || String(a.nama || '').localeCompare(String(b.nama || ''));
    });

    sorted.forEach(function (item) {
        const s = st(item.status);
        const li = document.createElement('li');
        li.className = 'dm-item';
        li.tabIndex = 0;
        const initial = esc(String(item.nama || '?').trim().charAt(0).toUpperCase());
        li.innerHTML =
            '<span class="dm-avatar" style="background:' + s.soft + ';color:' + s.fg + '">' + initial + '</span>' +
            '<div style="flex:1;min-width:0">' +
                '<div style="font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + esc(item.nama) + '</div>' +
                '<div style="font-size:12px;color:#64748b;margin-top:2px">MA ' + fmt(item.elevasi_ma_terkini, 2) + ' mdpl</div>' +
            '</div>' + badge(item.status);
        listItems[item.id] = li;

        function open() {
            const m = layers[item.id];
            if (!m) return;
            clearSelected();
            li.classList.add('is-selected');
            map.flyTo(m.getLatLng(), 13, { duration: reduceMotion ? 0 : 0.8 });
            m.openPopup();
        }
        li.addEventListener('click', open);
        li.addEventListener('keydown', function (e) { if (e.key === 'Enter') open(); });
        list.appendChild(li);
    });

    function applyFilter() {
        const q = search.value.trim().toLowerCase();
        let shown = 0;
        sorted.forEach(function (item) {
            const statusOk = !active || (active === 'BELUM' ? !item.is_today : item.is_today && item.status === active);
            const ok = statusOk && String(item.nama || '').toLowerCase().includes(q);
            listItems[item.id].hidden = !ok;
            if (ok) shown++;
            const m = layers[item.id];
            if (m) { if (ok) m.addTo(map); else map.removeLayer(m); }
        });
        document.getElementById('damCount').textContent = shown + ' bendungan';
        document.getElementById('damEmpty').hidden = shown > 0;
        filters.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.filter === active); });
    }

    filters.forEach(function (b) {
        b.addEventListener('click', function () {
            active = active === b.dataset.filter ? null : b.dataset.filter;
            applyFilter();
        });
    });
    search.addEventListener('input', applyFilter);

    if (resetBtn) resetBtn.addEventListener('click', function () {
        clearSelected();
        map.closePopup();
        active = null;
        search.value = '';
        applyFilter();
        fitAllMarkers();
    });

    // Buka/tutup daftar bendungan (di layar kecil tertutup secara bawaan)
    const listBtn = document.getElementById('listToggleBtn');
    function setList(open) {
        stage.classList.toggle('list-closed', !open);
        listBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    if (window.innerWidth <= 900) setList(false);
    listBtn.addEventListener('click', function () {
        setList(stage.classList.contains('list-closed'));
    });

    // Layar penuh sungguhan (Fullscreen API)
    const fsBtn = document.getElementById('fsBtn');
    const fsLabel = document.getElementById('fsLabel');
    if (!stage.requestFullscreen) {
        fsBtn.hidden = true;
    } else {
        fsBtn.addEventListener('click', function () {
            if (document.fullscreenElement) document.exitFullscreen();
            else stage.requestFullscreen();
        });
        document.addEventListener('fullscreenchange', function () {
            fsLabel.textContent = document.fullscreenElement ? 'Keluar layar penuh' : 'Layar penuh';
            setTimeout(function () { map.invalidateSize(); }, 150);
        });
    }
    window.addEventListener('resize', function () { map.invalidateSize(); });
})();
</script>
@endpush
