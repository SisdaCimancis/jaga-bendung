<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Jaga Bendungan</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('logo-cimancis.jpg') }}?v=2">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        :root{--ink:#0f2f4a;--mute:#587289;--blue:#0a74c9;--blue-dark:#085c9f;--line:#d6e6f2;--sun:#ffc43d}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:var(--ink);background:#e6f4fd}
        .shell{display:grid;grid-template-columns:minmax(380px,430px) 1fr;gap:16px;padding:16px;height:100vh;height:100dvh}
        .card{background:#fff;border-radius:24px;box-shadow:0 20px 40px -28px rgba(15,47,74,.45)}
        .panel{position:relative;display:flex;flex-direction:column;min-height:0;overflow-x:hidden;overflow-y:auto;padding:28px 36px 0}
        .brand{display:flex;align-items:center;gap:12px;text-decoration:none;color:inherit}
        .brand i{display:flex;align-items:center;justify-content:center;width:46px;height:46px;border-radius:14px;background:linear-gradient(140deg,#1494e8,#0861ad)}
        .brand b{display:block;font-size:17px;font-weight:800;letter-spacing:-.01em}
        .brand small{font-size:12px;color:var(--mute)}
        .form-wrap{margin:auto 0;padding:28px 0}
        h1{font-size:30px;font-weight:800;letter-spacing:-.025em;line-height:1.2}
        .sub{margin:8px 0 24px;font-size:14px;line-height:1.65;color:var(--mute)}
        label{display:block;margin-bottom:7px;font-size:13px;font-weight:700}
        .field{position:relative;margin-bottom:16px}
        .field > svg{position:absolute;left:14px;top:50%;width:18px;height:18px;transform:translateY(-50%);color:#7d9ab2;pointer-events:none}
        .field:focus-within > svg{color:var(--blue)}
        input{width:100%;height:48px;padding:0 46px 0 42px;border:1.5px solid var(--line);border-radius:12px;background:#f5faff;font:500 14px 'Plus Jakarta Sans',sans-serif;color:var(--ink);outline:none;transition:border-color .2s,box-shadow .2s}
        input::placeholder{color:#8aa3b8}
        input:focus{border-color:var(--blue);background:#fff;box-shadow:0 0 0 4px rgba(10,116,201,.15)}
        #togglePassword{position:absolute;right:6px;top:6px;display:flex;align-items:center;justify-content:center;width:36px;height:36px;border:0;border-radius:8px;background:none;color:#6c89a1;cursor:pointer}
        #togglePassword[aria-pressed="true"]{background:#e2f1fc;color:var(--blue)}
        .submit{width:100%;height:50px;margin-top:6px;border:0;border-radius:12px;background:var(--blue);color:#fff;font:800 15px 'Plus Jakarta Sans',sans-serif;cursor:pointer;box-shadow:0 12px 22px -14px var(--blue);transition:background .2s}
        .submit:hover{background:var(--blue-dark)}
        button:focus-visible,a:focus-visible{outline:3px solid var(--sun);outline-offset:2px}
        .error{margin-bottom:16px;padding:11px 14px;border:1px solid #fecaca;border-radius:12px;background:#fef2f2;color:#b91c1c;font-size:13px;font-weight:600}
        .water{margin:0 -36px;flex-shrink:0}
        .water svg{display:block;width:200%;height:36px;animation:wave 9s linear infinite}
        .water div{padding:6px 36px 18px;background:#d3ecfc;font-size:12px;color:#3f6483}

        .map-card{display:flex;flex-direction:column;min-width:0;min-height:0;overflow:hidden}
        .map-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 20px}
        .map-head h2{font-size:16px;font-weight:800}
        .map-head p{font-size:12px;color:var(--mute)}
        .map-actions{display:flex;flex-shrink:0;gap:8px}
        .map-actions button{border:1.5px solid var(--line);border-radius:10px;padding:8px 14px;background:#fff;color:var(--blue);font:700 12px 'Plus Jakarta Sans',sans-serif;cursor:pointer}
        .map-actions button:hover{background:#eef7fe}
        .legend{display:flex;flex-wrap:wrap;gap:8px;padding:0 20px 14px;list-style:none}
        .legend li{display:flex;align-items:center;gap:8px;padding:6px 8px 6px 12px;border:1px solid var(--line);border-radius:99px;font-size:12px;font-weight:600}
        .legend li::before{content:'';width:11px;height:11px;border-radius:50%;background:var(--c);border:1px solid rgba(15,47,74,.35)}
        .legend b{min-width:24px;padding:1px 7px;border-radius:99px;background:#eaf5fd;text-align:center;font-weight:800;font-variant-numeric:tabular-nums}
        .map-area{flex:1;position:relative;min-height:0}
        #loginMap{position:absolute;inset:0;z-index:0;background:#cde7f8}

        .bdn-pin{background:transparent;border:0}
        .bdn-dot{width:30px;height:30px;border-radius:50%;border:3px solid #fff;box-shadow:0 4px 12px rgba(15,23,42,.4);display:flex;align-items:center;justify-content:center;font:800 13px/1 sans-serif;position:relative}
        .bdn-dot.pulse::after{content:'';position:absolute;inset:-4px;border-radius:50%;border:2.5px solid currentColor;animation:pulse 1.6s ease-out infinite}
        .leaflet-popup-content-wrapper{border-radius:14px}
        @keyframes pulse{from{transform:scale(1);opacity:.75}to{transform:scale(2.35);opacity:0}}
        @keyframes wave{to{transform:translateX(-50%)}}

        @media(max-width:900px){
            .shell{display:flex;flex-direction:column;height:auto;gap:12px;padding:12px}
            .panel{overflow:hidden;padding:22px 22px 0}
            .water{margin:0 -22px}
            .water div{padding:6px 22px 16px}
            .map-area{flex:none;height:420px}
        }
        .map-card.is-full{position:fixed;inset:0;z-index:2000;border-radius:0}
        .map-card.is-full .map-area{flex:1;height:auto}
        body.map-open{overflow:hidden}
        @media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
    </style>
</head>
<body>
    <div class="shell">
        <main class="card panel">
            <a href="{{ url('/') }}" class="brand">
                <i aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                        <path d="M3 6.5C5.5 5 8.5 5 11 6.5C13.5 8 16.5 8 19 6.5" stroke="#fff" stroke-width="2.2" stroke-linecap="round"/>
                        <path d="M4 11.5H20L18.2 19H5.8L4 11.5Z" fill="#ffc43d"/>
                        <path d="M9.5 11.5V19M14.5 11.5V19" stroke="#0861ad" stroke-width="1.6"/>
                    </svg>
                </i>
                <span><b>Jaga Bendungan</b><small>Monitoring Waduk &amp; Muka Air</small></span>
            </a>

            <div class="form-wrap">
                <h1>Masuk ke Portal</h1>
                <p class="sub">Gunakan akun resmi untuk mengakses sistem pelaporan muka air dan volume waduk.</p>

                @if($errors->any())
                    <div class="error" role="alert">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('login.post') }}">
                    @csrf
                    <label for="username">Username</label>
                    <div class="field">
                        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <input id="username" type="text" name="username" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" required autofocus>
                    </div>

                    <label for="password">Password</label>
                    <div class="field">
                        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                        <input id="password" type="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>
                        <button type="button" id="togglePassword" aria-label="Tampilkan password" aria-pressed="false">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </button>
                    </div>

                    <button type="submit" class="submit">Masuk &rarr;</button>
                </form>
            </div>

            <div class="water">
                <svg viewBox="0 0 1200 36" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0 18Q75 2 150 18T300 18T450 18T600 18T750 18T900 18T1050 18T1200 18V36H0Z" fill="#d3ecfc"/>
                </svg>
                <div>&copy; {{ date('Y') }} Jaga Bendungan</div>
            </div>
        </main>

        <section class="card map-card" id="mapCard" aria-label="Peta sebaran bendungan">
            <div class="map-head">
                <div>
                    <h2>Peta Sebaran Bendungan</h2>
                    <p>Citra satelit &bull; Kondisi terkini per {{ now()->locale('id')->translatedFormat('d F Y') }}</p>
                </div>
                <div class="map-actions">
                    <button type="button" id="resetLoginMapBtn">Reset peta</button>
                    <button type="button" id="fullMapBtn" aria-pressed="false">Layar penuh</button>
                </div>
            </div>

            <ul class="legend" aria-label="Jumlah bendungan per status elevasi muka air">
                <li style="--c:#fff">Aman <b data-count="NORMAL">0</b></li>
                <li style="--c:#22c55e">Waspada <b data-count="WASPADA">0</b></li>
                <li style="--c:#facc15">Siaga <b data-count="SIAGA">0</b></li>
                <li style="--c:#dc2626">Awas <b data-count="AWAS">0</b></li>
                <li style="--c:#94a3b8">Belum ada laporan <b data-count="NONE">0</b></li>
            </ul>

            <div class="map-area">
                <div id="loginMap" data-markers='{{ json_encode($markers ?? [], JSON_HEX_APOS | JSON_HEX_QUOT) }}'></div>
            </div>
        </section>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const toggleBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        toggleBtn.addEventListener('click', () => {
            const show = passwordInput.type === 'password';
            passwordInput.type = show ? 'text' : 'password';
            toggleBtn.setAttribute('aria-pressed', show);
            toggleBtn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        });

        (function () {
            const mapEl = document.getElementById('loginMap');
            if (!mapEl) return;

            const STATUS = {
                AWAS:    ['#dc2626', '#fff', 'AWAS', '!', true, 'background:#fee2e2;color:#b91c1c'],
                SIAGA:   ['#facc15', '#713f12', 'SIAGA', '!', true, 'background:#fef9c3;color:#854d0e'],
                WASPADA: ['#22c55e', '#fff', 'WASPADA', '!', false, 'background:#dcfce7;color:#15803d'],
                NORMAL:  ['#fff', '#475569', 'AMAN', '', false, 'background:#f1f5f9;color:#334155'],
                NONE:    ['#94a3b8', '#fff', 'BELUM ADA LAPORAN', '?', false, 'background:#f1f5f9;color:#64748b']
            };
            const esc = (v) => {
                const d = document.createElement('div');
                d.textContent = v ?? '';
                return d.innerHTML;
            };
            const fmt = (v, d = 0) => (v === null || v === undefined || v === '')
                ? '-'
                : Number(v).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
            const row = (label, value) => '<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:6px"><span>' + label + '</span><strong>' + value + '</strong></div>';

            let data = [];
            try { data = JSON.parse(mapEl.dataset.markers || '[]'); } catch (e) { data = []; }

            const counts = {};
            data.forEach((item) => {
                const key = STATUS[item.status] ? item.status : 'NONE';
                counts[key] = (counts[key] || 0) + 1;
            });
            document.querySelectorAll('[data-count]').forEach((el) => {
                el.textContent = counts[el.dataset.count] || 0;
            });

            if (typeof L === 'undefined') return;

            const map = L.map('loginMap').setView([-6.98, 108.55], 10);
            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                attribution: 'Tiles &copy; Esri',
                maxZoom: 19
            }).addTo(map);

            const bounds = [];
            data.forEach((item) => {
                if (!item.latitude || !item.longitude) return;
                const [color, text, label, glyph, pulse, badge] = STATUS[item.status] || STATUS.NONE;
                const ring = item.status === 'NORMAL' ? 'border-color:#64748b;' : '';
                const icon = L.divIcon({
                    className: 'bdn-pin',
                    html: '<div class="bdn-dot ' + (pulse ? 'pulse' : '') + '" style="background:' + color + ';color:' + text + ';' + ring + '">' + glyph + '</div>',
                    iconSize: [30, 30], iconAnchor: [15, 15], popupAnchor: [0, -15]
                });
                const catatan = !item.is_today && item.last_report_info
                    ? '<div style="margin-top:8px;color:#b45309">Belum ada laporan hari ini. Terakhir: ' + esc(item.last_report_info) + '.</div>'
                    : '';
                L.marker([item.latitude, item.longitude], { icon }).addTo(map).bindPopup(
                    '<div style="min-width:200px;font:12px Plus Jakarta Sans,sans-serif;color:#0f2f4a">' +
                        '<strong style="font-size:14px">' + esc(item.nama) + '</strong>' +
                        '<div style="color:#587289;margin-bottom:8px">' + esc(item.alamat) + '</div>' +
                        row('Status', '<span style="padding:2px 8px;border-radius:6px;' + badge + '">' + label + '</span>') +
                        row('Elevasi MA', fmt(item.elevasi_ma_terkini, 2) + ' mdpl') +
                        row('Volume', fmt(item.volume_terkini) + ' m³') +
                        catatan +
                    '</div>'
                );
                bounds.push([item.latitude, item.longitude]);
            });

            function fitAll() {
                map.invalidateSize();
                if (bounds.length) map.fitBounds(bounds, { padding: [45, 45], maxZoom: 13 });
            }
            fitAll();

            const mapCard = document.getElementById('mapCard');
            const fullBtn = document.getElementById('fullMapBtn');
            function setFull(full) {
                mapCard.classList.toggle('is-full', full);
                document.body.classList.toggle('map-open', full);
                fullBtn.textContent = full ? 'Tutup' : 'Layar penuh';
                fullBtn.setAttribute('aria-pressed', full);
                map.closePopup();
                fitAll();
            }
            fullBtn.addEventListener('click', () => setFull(!mapCard.classList.contains('is-full')));
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && mapCard.classList.contains('is-full')) setFull(false);
            });

            document.getElementById('resetLoginMapBtn').addEventListener('click', () => {
                map.closePopup();
                fitAll();
            });
        })();
    </script>
</body>
</html>
