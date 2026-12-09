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
        <div class="min-h-screen flex">
            {{-- Backdrop Mobile --}}
            <div id="sidebarBackdrop"
                 class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-[1px] hidden lg:hidden"></div>

            {{-- Sidebar --}}
            <aside id="sidebar"
                   class="fixed inset-y-0 left-0 z-50 w-64 bg-[#041c32] text-white border-r-2 border-[#f5b82e]/70 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out shrink-0">
                {{-- Brand Header --}}
                <div class="h-16 px-5 flex items-center justify-between border-b border-sky-900/80">
                    <a href="{{ auth()->user()->role === 'superadmin' ? route('superadmin.dashboard') : route('admin.dashboard') }}"
                       class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-[#f5b82e] text-[#041c32] font-black text-sm flex items-center justify-center shadow-sm">
                            BDN
                        </span>
                        <div>
                            <div class="text-sm font-extrabold tracking-wide text-white leading-tight">BDN SYSTEM</div>
                            <div class="text-[10px] font-semibold uppercase tracking-wider text-[#f5b82e]">Monitoring Waduk</div>
                        </div>
                    </a>

                    <button type="button" id="closeSidebarBtn"
                            class="lg:hidden p-1.5 rounded-lg text-sky-200 hover:bg-[#0a2e52] hover:text-[#f5b82e] transition cursor-pointer"
                            aria-label="Tutup menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Navigation Links --}}
                <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
                    <div class="px-3 pb-2 text-[10px] font-extrabold uppercase tracking-widest text-sky-300/75">
                        Menu Utama
                    </div>

                    @if(auth()->user()->role === 'superadmin')
                        <a href="{{ route('superadmin.dashboard') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('superadmin.dashboard') ? 'bg-[#f5b82e] text-[#041c32] font-extrabold shadow-sm' : 'text-sky-100 hover:bg-[#0a2e52] hover:text-[#f5b82e] font-medium' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                            <span>Dashboard</span>
                        </a>

                        <a href="{{ route('superadmin.users.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('superadmin.users.*') ? 'bg-[#f5b82e] text-[#041c32] font-extrabold shadow-sm' : 'text-sky-100 hover:bg-[#0a2e52] hover:text-[#f5b82e] font-medium' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <span>Master User</span>
                        </a>

                        <a href="{{ route('superadmin.bendungans.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('superadmin.bendungans.*') ? 'bg-[#f5b82e] text-[#041c32] font-extrabold shadow-sm' : 'text-sky-100 hover:bg-[#0a2e52] hover:text-[#f5b82e] font-medium' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                            <span>Master Bendungan</span>
                        </a>

                        <a href="{{ route('superadmin.laporan.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('superadmin.laporan.*') ? 'bg-[#f5b82e] text-[#041c32] font-extrabold shadow-sm' : 'text-sky-100 hover:bg-[#0a2e52] hover:text-[#f5b82e] font-medium' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Laporan</span>
                        </a>
                    @elseif(auth()->user()->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#f5b82e] text-[#041c32] font-extrabold shadow-sm' : 'text-sky-100 hover:bg-[#0a2e52] hover:text-[#f5b82e] font-medium' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                            <span>Dashboard</span>
                        </a>

                        <a href="{{ route('admin.laporan.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.laporan.*') ? 'bg-[#f5b82e] text-[#041c32] font-extrabold shadow-sm' : 'text-sky-100 hover:bg-[#0a2e52] hover:text-[#f5b82e] font-medium' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Laporan</span>
                        </a>
                    @endif
                </nav>

                {{-- User Info & Logout --}}
                <div class="p-4 border-t border-sky-900/80 bg-[#031526] space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="text-xs font-bold text-white truncate">{{ auth()->user()->name }}</div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-[#f5b82e] text-[#041c32] tracking-wide shrink-0">
                            {{ strtoupper(auth()->user()->role) }}
                        </span>
                    </div>

                    <form action="{{ route('logout') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit"
                                class="w-full py-2 px-3 rounded-xl text-xs font-bold text-[#f5b82e] border border-[#f5b82e]/60 hover:bg-[#f5b82e] hover:text-[#041c32] transition cursor-pointer">
                            Logout
                        </button>
                    </form>
                </div>
            </aside>

            {{-- Main Content Area --}}
            <div class="flex-1 lg:pl-64 min-w-0 flex flex-col">
                {{-- Mobile Top Trigger Bar (hanya muncul di layar kecil) --}}
                <div class="lg:hidden sticky top-0 z-30 bg-[#041c32] text-white px-4 py-3 border-b-2 border-[#f5b82e] flex items-center justify-between shadow-sm">
                    <button type="button" id="openSidebarBtn"
                            class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs font-bold bg-[#0a2e52] text-[#f5b82e] hover:bg-sky-900 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <span>Menu</span>
                    </button>
                    <span class="text-sm font-extrabold tracking-wide text-[#f5b82e]">BDN</span>
                </div>

                <main class="flex-1 w-full px-4 sm:px-6 py-6">
                    @if(session('success'))
                        <div class="mb-4 flex items-center justify-between gap-3 rounded-xl bg-[#041c32] border-l-4 border-[#f5b82e] px-4 py-3 text-sm text-white shadow-sm" role="alert">
                            <span><strong class="text-[#f5b82e]">Sukses:</strong> {{ session('success') }}</span>
                            <button type="button" onclick="this.parentElement.remove()" class="text-[#f5b82e] hover:text-white font-bold leading-none cursor-pointer">&times;</button>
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
        const openBtn = document.getElementById('openSidebarBtn');
        const closeBtn = document.getElementById('closeSidebarBtn');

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

        openBtn?.addEventListener('click', openSidebar);
        closeBtn?.addEventListener('click', closeSidebar);
        backdrop?.addEventListener('click', closeSidebar);
    </script>
    @stack('scripts')
</body>
</html>