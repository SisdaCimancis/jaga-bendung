<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Jaga Bendungan</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('logo-cimancis.jpg') }}?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        @keyframes bdnPulse {
            from { transform: scale(1); opacity: .75; }
            to   { transform: scale(2.35); opacity: 0; }
        }
        .bdn-pin { background: transparent; border: 0; }
        .bdn-dot {
            width: 28px; height: 28px; border-radius: 9999px;
            border: 3px solid #fff; box-shadow: 0 4px 12px rgba(15, 23, 42, .4);
            display: flex; align-items: center; justify-content: center;
            font: 800 13px/1 sans-serif; position: relative;
            transition: transform .22s ease;
        }
        .bdn-dot:hover { transform: scale(1.12); }
        .bdn-dot.pulse::after {
            content: ''; position: absolute; inset: -4px; border-radius: 9999px;
            border: 2.5px solid currentColor; opacity: .75;
            animation: bdnPulse 1.6s ease-out infinite;
        }
        .leaflet-popup-content { margin: 10px 12px; }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased min-h-screen w-full">
    <div class="min-h-screen w-full grid lg:grid-cols-12">
        {{-- Panel Kiri (Form Login lebih ringkas & proporsional) --}}
        <div class="lg:col-span-4 xl:col-span-3 bg-white flex flex-col justify-between p-5 sm:p-7 border-b lg:border-b-0 lg:border-r border-slate-200/80">
            <div class="flex items-center justify-between gap-2">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 min-w-0">
                    {{-- Logo SVG Jaga Bendungan --}}
                    <span class="w-9 h-9 rounded-xl bg-[#041c32] border border-[#f5b82e]/50 flex items-center justify-center shadow-sm shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M3 6.5C5.5 5 8.5 5 11 6.5C13.5 8 16.5 8 19 6.5" stroke="#f5b82e" stroke-width="2.2" stroke-linecap="round"/>
                            <path d="M4 11.5H20L18.2 19H5.8L4 11.5Z" fill="#f5b82e"/>
                            <path d="M9.5 11.5V19M14.5 11.5V19" stroke="#041c32" stroke-width="1.6"/>
                        </svg>
                    </span>
                    <div class="min-w-0 leading-tight">
                        <div class="text-sm font-extrabold tracking-tight text-[#041c32] truncate">Jaga Bendungan</div>
                        <div class="text-[10px] font-semibold text-slate-500 truncate">Monitoring Waduk &amp; MA</div>
                    </div>
                </a>
                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wider bg-[#041c32] text-[#f5b82e] shrink-0">
                    Portal
                </span>
            </div>

            <div class="w-full max-w-xs mx-auto my-8">
                <h1 class="text-2xl font-extrabold tracking-tight text-[#041c32]">
                    Masuk ke Portal
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1 mb-5">
                    Gunakan akun resmi untuk mengakses sistem pelaporan kondisi MA &amp; volume waduk.
                </p>

                @if($errors->any())
                    <div class="mb-4 rounded-xl bg-red-50 border border-red-200 px-3.5 py-2.5 text-xs font-medium text-red-700" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.post') }}" class="space-y-3.5">
                    @csrf

                    <div>
                        <label for="username" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Username
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </span>
                            <input id="username"
                                   type="text"
                                   name="username"
                                   value="{{ old('username') }}"
                                   placeholder="Masukkan username"
                                   required
                                   autofocus
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 pl-9 pr-3 py-2.5 text-sm text-slate-900 placeholder-slate-400 outline-none transition focus:border-[#041c32] focus:bg-white focus:ring-4 focus:ring-[#041c32]/10">
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Password
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                </svg>
                            </span>
                            <input id="password"
                                   type="password"
                                   name="password"
                                   placeholder="••••••••"
                                   required
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 pl-9 pr-9 py-2.5 text-sm text-slate-900 placeholder-slate-400 outline-none transition focus:border-[#041c32] focus:bg-white focus:ring-4 focus:ring-[#041c32]/10">
                            <button type="button"
                                    id="togglePassword"
                                    aria-label="Tampilkan atau sembunyikan password"
                                    class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-[#041c32] transition cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit"
                            class="mt-2 w-full rounded-xl bg-[#041c32] hover:bg-[#0a2e52] text-[#f5b82e] font-extrabold text-sm py-2.5 px-4 shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
                        <span>Masuk</span>
                        <span aria-hidden="true">&rarr;</span>
                    </button>
                </form>
            </div>

            <div class="text-[11px] text-slate-400">
                &copy; {{ date('Y') }} Jaga Bendungan
            </div>
        </div>

        {{-- Panel Kanan (Peta Sebaran Bendungan diperlebar) --}}
        <div class="lg:col-span-8 xl:col-span-9 bg-[#041c32] text-white border-t-2 lg:border-t-0 lg:border-l-2 border-[#f5b82e]/70 flex flex-col min-h-[500px] lg:min-h-screen">
            <div class="px-5 py-3 border-b border-sky-900/80 flex flex-wrap items-center justify-between gap-2 bg-[#031526]">
                <div>
                    <div class="text-xs font-extrabold uppercase tracking-wider text-[#f5b82e]">
                        Peta Sebaran Lokasi Bendungan
                    </div>
                    <div class="text-[11px] text-sky-200/80">
                        Citra Satelit &bull; Kondisi terkini per {{ now()->translatedFormat('d F Y') }}
                    </div>
                </div>
                <button type="button" id="resetLoginMapBtn"
                        class="rounded-lg border border-[#f5b82e]/50 bg-[#0a2e52] px-3 py-1 text-[11px] font-bold text-[#f5b82e] hover:bg-[#f5b82e] hover:text-[#041c32] transition cursor-pointer">
                    Reset Peta
                </button>
            </div>

            <div class="relative flex-1 min-h-[440px] w-full">
                <div id="loginMap" class="h-full w-full min-h-[440px] z-0"
                     data-markers='{{ json_encode($markers ?? [], JSON_HEX_APOS | JSON_HEX_QUOT) }}'></div>

                <div class="absolute bottom-3 left-3 z-[500] rounded-xl bg-[#041c32]/95 border border-[#f5b82e]/40 px-3.5 py-2.5 text-[11px] text-white shadow-lg backdrop-blur-sm">
                    <div class="mb-1.5 font-bold uppercase tracking-wider text-[#f5b82e]">Status Elevasi MA</div>
                    <div class="space-y-1">
                        <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full border border-slate-400 bg-white"></span> Aman</div>
                        <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-green-500"></span> Waspada</div>
                        <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-yellow-400"></span> Siaga</div>
                        <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-red-600"></span> Awas</div>
                        <div class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-slate-400"></span> Belum ada laporan</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const toggleBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        toggleBtn?.addEventListener('click', () => {
            if (!passwordInput) return;
            passwordInput.type = passwordInput.type === 'password' ? 'text' : 'password';
        });

        (function () {
            const mapEl = document.getElementById('loginMap');
            if (!mapEl || typeof L === 'undefined') return;

            const STATUS = {
                AWAS:    { color: '#dc2626', text: '#ffffff', label: 'AWAS',    glyph: '!', pulse: true,  badge: 'background:#fee2e2;color:#b91c1c' },
                SIAGA:   { color: '#facc15', text: '#713f12', label: 'SIAGA',   glyph: '!', pulse: true,  badge: 'background:#fef9c3;color:#854d0e' },
                WASPADA: { color: '#22c55e', text: '#ffffff', label: 'WASPADA', glyph: '!', pulse: false, badge: 'background:#dcfce7;color:#15803d' },
                NORMAL:  { color: '#ffffff', text: '#475569', label: 'AMAN',    glyph: '',  pulse: false, badge: 'background:#f1f5f9;color:#334155' },
                NONE:    { color: '#94a3b8', text: '#ffffff', label: 'BELUM ADA LAPORAN', glyph: '?', pulse: false, badge: 'background:#f1f5f9;color:#64748b' }
            };
            const st = (s) => STATUS[s] || STATUS.NONE;

            const esc = (v) => {
                const d = document.createElement('div');
                d.textContent = v !== null && v !== undefined ? v : '';
                return d.innerHTML;
            };
            const fmt = (v, dec) => {
                const d = typeof dec === 'number' ? dec : 0;
                if (v === null || v === undefined || v === '') return '-';
                return Number(v).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
            };
            const badge = (s) => '<span style="display:inline-block;padding:1px 7px;border-radius:6px;font:700 10px/16px sans-serif;' + st(s).badge + '">' + st(s).label + '</span>';

            function pinIcon(status) {
                const s = st(status);
                const ring = status === 'NORMAL' ? 'border-color:#64748b;' : '';
                return L.divIcon({
                    className: 'bdn-pin',
                    html: '<div class="bdn-dot ' + (s.pulse ? 'pulse' : '') + '" style="background:' + s.color + ';color:' + s.text + ';' + ring + '">' + s.glyph + '</div>',
                    iconSize: [28, 28],
                    iconAnchor: [14, 14],
                    popupAnchor: [0, -14]
                });
            }

            function popupHtml(item) {
                const catatan = !item.is_today && item.last_report_info
                    ? '<div style="margin-top:6px;font-size:10px;color:#b45309">Belum ada laporan hari ini. Terakhir: ' + esc(item.last_report_info) + '.</div>'
                    : '';

                return '<div style="min-width:195px;font-family:sans-serif">' +
                    '<div style="font-weight:700;font-size:13px;color:#0f172a">' + esc(item.nama) + '</div>' +
                    '<div style="font-size:11px;color:#64748b;margin-top:2px">' + esc(item.alamat) + '</div>' +
                    '<div style="font-size:11px;color:#334155;margin-top:7px;padding-top:7px;border-top:1px solid #e2e8f0">' +
                        '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px">' +
                            '<span>Status:</span>' + badge(item.status) +
                        '</div>' +
                        '<div style="display:flex;justify-content:space-between;gap:8px;margin-top:4px">' +
                            '<span>Elevasi MA:</span><strong>' + fmt(item.elevasi_ma_terkini, 2) + ' mdpl</strong>' +
                        '</div>' +
                        '<div style="display:flex;justify-content:space-between;gap:8px;margin-top:4px">' +
                            '<span>Volume:</span><strong>' + fmt(item.volume_terkini) + ' m³</strong>' +
                        '</div>' +
                        catatan +
                    '</div>' +
                '</div>';
            }

            let markersData = [];
            try {
                markersData = JSON.parse(mapEl.dataset.markers || '[]');
            } catch (e) {
                markersData = [];
            }

            const map = L.map('loginMap').setView([-6.98, 108.55], 10);

            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                attribution: 'Tiles &copy; Esri',
                maxZoom: 19
            }).addTo(map);

            const bounds = [];
            markersData.forEach((item) => {
                if (!item.latitude || !item.longitude) return;
                L.marker([item.latitude, item.longitude], { icon: pinIcon(item.status) })
                    .addTo(map)
                    .bindPopup(popupHtml(item));
                bounds.push([item.latitude, item.longitude]);
            });

            function fitAll() {
                if (bounds.length > 0) {
                    map.fitBounds(bounds, { padding: [45, 45], maxZoom: 13 });
                }
            }

            fitAll();
            document.getElementById('resetLoginMapBtn')?.addEventListener('click', () => {
                map.closePopup();
                fitAll();
            });
        })();
    </script>
</body>
</html>