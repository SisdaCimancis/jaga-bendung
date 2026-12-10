<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'BDN - Monitoring Bendungan')</title>
    <link rel="shortcut icon" type="image/jpeg" href="{{ asset('logo-cimancis.jpg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    @stack('styles')
</head>
<body class="bg-slate-100 text-slate-900 antialiased min-h-screen">
    @auth
        @php
            $role = auth()->user()->role;
            $iHome = 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6';
            $iUser = 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z';
            $iDam = 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4';
            $iReport = 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z';

            // [nama route, pola aktif, label, ikon]
            $menu = match ($role) {
                'superadmin' => [
                    ['superadmin.dashboard', 'superadmin.dashboard', 'Dashboard', $iHome],
                    ['superadmin.users.index', 'superadmin.users.*', 'Master User', $iUser],
                    ['superadmin.bendungans.index', 'superadmin.bendungans.*', 'Master Bendungan', $iDam],
                    ['superadmin.laporan.index', 'superadmin.laporan.*', 'Laporan', $iReport],
                ],
                'admin' => [
                    ['admin.dashboard', 'admin.dashboard', 'Dashboard', $iHome],
                    ['admin.laporan.index', 'admin.laporan.*', 'Laporan', $iReport],
                ],
                default => [],
            };
        @endphp

        <div class="min-h-screen flex">
            <div id="sidebarBackdrop" class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-[1px] hidden lg:hidden"></div>

            <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-gradient-to-b from-slate-50 to-slate-100 text-slate-700 border-r border-slate-200 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out shrink-0">
                <div class="h-16 px-5 flex items-center justify-between border-b border-slate-200">
                    <a href="{{ $role === 'superadmin' ? route('superadmin.dashboard') : route('admin.dashboard') }}" class="flex items-center gap-2.5">
                        <img src="{{ asset('logo-cimancis.jpg') }}" alt="Logo Cimancis" class="w-10 h-10 shrink-0 rounded-full bg-white object-contain border border-slate-200 shadow-sm p-0.5">
                        <div>
                            <div class="text-sm font-extrabold tracking-wide text-slate-800 leading-tight">BDN SYSTEM</div>
                            <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-700">Monitoring Waduk</div>
                        </div>
                    </a>
                    <button type="button" id="closeSidebarBtn" class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:bg-white hover:text-slate-700 transition cursor-pointer" aria-label="Tutup menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
                    <div class="px-3 pb-2 text-[10px] font-extrabold uppercase tracking-widest text-slate-500">Menu Utama</div>
                    @foreach($menu as [$route, $pattern, $label, $icon])
                        <a href="{{ route($route) }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition {{ request()->routeIs($pattern) ? 'bg-slate-600 text-white font-extrabold shadow-sm' : 'text-slate-700 hover:bg-white hover:text-slate-700 font-medium' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" /></svg>
                            <span>{{ $label }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="p-4 border-t border-slate-200 bg-white space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="text-xs font-bold text-slate-800 truncate">{{ auth()->user()->name }}</div>
                        <span class="sb-badge px-2 py-0.5 rounded-md text-[10px] font-extrabold tracking-wide shrink-0">{{ strtoupper($role) }}</span>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" title="Logout" class="w-full py-2 px-3 rounded-xl text-xs font-bold text-slate-700 border border-slate-700/50 hover:bg-slate-700 hover:text-white transition cursor-pointer">Logout</button>
                    </form>
                </div>
            </aside>

            <div class="flex-1 lg:pl-64 min-w-0 flex flex-col">
                <div class="lg:hidden sticky top-0 z-30 bg-slate-50 text-slate-800 px-4 py-3 border-b border-slate-200 flex items-center justify-between shadow-sm">
                    <button type="button" id="openSidebarBtn" class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs font-bold bg-slate-600 text-white hover:bg-slate-800 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
                        <span>Menu</span>
                    </button>
                    <span class="text-sm font-extrabold tracking-wide text-slate-700">BDN</span>
                </div>

                <main class="flex-1 w-full px-4 sm:px-6 py-6">
                    @if(session('success'))
                        <div class="mb-4 flex items-center justify-between gap-3 rounded-xl bg-slate-800 border-l-4 border-slate-300 px-4 py-3 text-sm text-white shadow-sm" role="alert">
                            <span><strong class="text-slate-200">Sukses:</strong> {{ session('success') }}</span>
                            <button type="button" onclick="this.parentElement.remove()" class="text-slate-200 hover:text-white font-bold leading-none cursor-pointer">&times;</button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="mb-4 flex items-start justify-between gap-3 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800" role="alert">
                            <ul class="list-disc list-inside space-y-0.5 m-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-900 font-bold leading-none cursor-pointer">&times;</button>
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
    @else
        <main class="min-h-screen w-full px-4 sm:px-6 py-6">
            @yield('content')
        </main>
    @endauth

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebarBackdrop');

        function openSidebar() {
            sidebar?.classList.remove('-translate-x-full');
            backdrop?.classList.remove('hidden');
            document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
        }
        function closeSidebar() {
            sidebar?.classList.add('-translate-x-full');
            backdrop?.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
        document.getElementById('openSidebarBtn')?.addEventListener('click', openSidebar);
        document.getElementById('closeSidebarBtn')?.addEventListener('click', closeSidebar);
        backdrop?.addEventListener('click', closeSidebar);
    </script>
<style>
    #sbToggle { display: none; }

    @media (min-width: 1024px) {
        #sbToggle {
            display: flex; position: absolute; top: 18px; right: -15px;
            width: 28px; height: 28px; border-radius: 9999px;
            align-items: center; justify-content: center;
            background: #4b6272; color: #fff; border: 2px solid #fff;
            box-shadow: 0 4px 10px rgba(4, 28, 50, .3); cursor: pointer;
        }
        #sbToggle svg { width: 14px; height: 14px; transition: transform .25s ease; }
        .sb-ready #sidebar, .sb-ready #sidebar + div { transition: width .25s ease, padding .25s ease; }

        .sb-mini #sbToggle svg { transform: rotate(180deg); }
        .sb-mini #sidebar { width: 5rem; }
        .sb-mini #sidebar + div { padding-left: 5rem; }

        /* Logo */
        .sb-mini #sidebar > div:first-of-type { justify-content: center; padding: 0; }
        .sb-mini #sidebar > div:first-of-type a > div { display: none; }

        /* Menu: tinggal ikon */
        .sb-mini #sidebar nav > div,
        .sb-mini #sidebar nav a span { display: none; }
        .sb-mini #sidebar nav a { justify-content: center; padding: .75rem 0; }
        .sb-mini #sidebar nav a svg { width: 1.25rem; height: 1.25rem; }

        /* Bagian user dan logout */
        .sb-mini #sidebar nav + div { padding: .75rem; }
        .sb-mini #sidebar nav + div > div { display: none; }
        .sb-mini #sidebar nav + div button[type="submit"] { font-size: 0; }
        .sb-mini #sidebar nav + div button[type="submit"]::after { content: '⏻'; font-size: 18px; }
    }

    @media (prefers-reduced-motion: reduce) {
        .sb-ready #sidebar, .sb-ready #sidebar + div, #sbToggle svg { transition: none !important; }
    }
</style>

<script>
(function () {
    const aside = document.getElementById('sidebar');
    if (!aside) return;

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.id = 'sbToggle';
    btn.innerHTML = '<svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>';
    aside.appendChild(btn);

    const links = aside.querySelectorAll('nav a');

    function setMini(mini) {
        document.body.classList.toggle('sb-mini', mini);
        const label = mini ? 'Buka sidebar' : 'Tutup sidebar';
        btn.title = label;
        btn.setAttribute('aria-label', label);
        btn.setAttribute('aria-expanded', String(!mini));
        links.forEach(function (a) { a.title = mini ? a.textContent.trim() : ''; });
    }

    let saved = false;
    try { saved = localStorage.getItem('bdnSidebarMini') === '1'; } catch (e) {}
    setMini(saved);
    requestAnimationFrame(function () { document.body.classList.add('sb-ready'); });

    btn.addEventListener('click', function () {
        const mini = !document.body.classList.contains('sb-mini');
        setMini(mini);
        try { localStorage.setItem('bdnSidebarMini', mini ? '1' : '0'); } catch (e) {}
        setTimeout(function () { window.dispatchEvent(new Event('resize')); }, 300);
    });
})();
</script>
<style>
    body { background: #f3f5f8 !important; }
    #sidebar { background: #f7f9fc !important; border-color: #e1e8ef !important; }
    #sidebar nav a.shadow-sm { background: #41709f !important; color: #fff !important; }
    #sidebar nav a:not(.shadow-sm):hover { background: #e3eef8 !important; color: #2f5680 !important; }
    #sidebar span.w-9, #sidebar .sb-badge, #sbToggle { background: #41709f !important; color: #fff !important; }
    #sidebar > div:first-of-type a div div:last-child { color: #41709f !important; }
    #sidebar button[type="submit"] { color: #2f5680 !important; border-color: #9db9d4 !important; }
    #sidebar button[type="submit"]:hover { background: #e3eef8 !important; }
</style>
    @stack('scripts')
</body>
</html>
