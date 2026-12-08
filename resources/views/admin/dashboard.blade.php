@extends('layouts.app')

@section('title', 'Dashboard Admin - BDN')

@section('content')
@php
    $adaElevasi  = $latestMonev
        && $latestMonev->elevasi_ma_terkini !== null
        && $latestMonev->elevasi_ma_terkini !== '';
    $statusUpper = $adaElevasi ? strtoupper((string) ($statusKeamanan ?? '')) : '';
    $statusBadge = match ($statusUpper) {
        'AWAS'    => 'bg-red-100 text-red-800 border-red-300',
        'SIAGA'   => 'bg-[#f5b82e] text-[#041c32] border-amber-400',
        'WASPADA' => 'bg-emerald-100 text-emerald-900 border-emerald-300',
        default   => 'bg-[#041c32] text-[#f5b82e] border-[#041c32]',
    };
    $labelNormal = strtoupper($statusConfig['normal_label'] ?? 'NORMAL');
@endphp

<div class="w-full space-y-4">
    {{-- Top Bar: Identitas Unit + Filter Tanggal + Aksi --}}
    <div class="rounded-2xl bg-gradient-to-r from-[#041c32] via-[#072644] to-[#041c32] text-white px-5 py-4 shadow-sm border-b-4 border-[#f5b82e] flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center gap-3 min-w-0">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-[#f5b82e] text-[#041c32] tracking-wide uppercase shrink-0 w-fit">
                UNIT BENDUNGAN
            </span>
            <div class="min-w-0">
                <h1 class="text-lg sm:text-xl font-extrabold tracking-tight text-white truncate">
                    {{ $bendungan?->nama ?? 'Unit Bendungan Belum Diatur' }}
                </h1>
                @if($bendungan?->alamat)
                    <p class="text-xs text-sky-200 truncate">{{ $bendungan->alamat }}</p>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center gap-2 bg-white/95 text-[#041c32] px-3 py-1.5 rounded-xl shadow-sm">
                <label for="filterTanggal" class="text-[11px] font-extrabold uppercase tracking-wider text-[#041c32]">
                    Tanggal:
                </label>
                <input type="date"
                       id="filterTanggal"
                       name="tanggal"
                       value="{{ $tanggalAktif }}"
                       class="px-2.5 py-1 rounded-lg border border-slate-300 text-xs sm:text-sm font-medium text-[#041c32] bg-white focus:outline-none focus:border-[#041c32] focus:ring-2 focus:ring-[#f5b82e]/60">

                <button type="submit"
                        class="px-3.5 py-1 rounded-lg text-xs font-extrabold bg-[#041c32] hover:bg-[#0a2e52] text-[#f5b82e] transition cursor-pointer">
                    Terapkan
                </button>

                @if($hasFilter && $tanggalAktif !== $today)
                    <a href="{{ route('admin.dashboard') }}"
                       class="px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-100 hover:bg-amber-200 text-[#041c32] transition">
                        Hari Ini
                    </a>
                @endif
            </form>

            <a href="{{ route('admin.laporan.index') }}"
               class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold bg-[#f5b82e] hover:bg-amber-300 text-[#041c32] shadow-sm transition shrink-0">
                <span>+ Kelola &amp; Input Laporan</span>
            </a>
        </div>
    </div>

    {{-- Strip Info Tanggal Aktif --}}
    <div class="bg-white rounded-xl px-4 py-2.5 shadow-sm border border-sky-100 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="text-slate-600">
            @if($tanggalAktif === $today && !$hasFilter)
                Data aktif hari ini: <strong class="text-[#041c32]">{{ \Carbon\Carbon::parse($tanggalAktif)->translatedFormat('l, d F Y') }}</strong>
            @else
                Data tanggal terpilih: <strong class="text-[#041c32]">{{ \Carbon\Carbon::parse($tanggalAktif)->translatedFormat('l, d F Y') }}</strong>
            @endif
        </div>
        <div class="text-slate-500">
            @if($latestMonev)
                Laporan terakhir: <strong class="text-[#041c32]">{{ \Carbon\Carbon::parse($latestMonev->tanggal_laporan)->format('d/m/Y') }}</strong> pukul <strong class="text-[#041c32]">{{ substr((string) $latestMonev->jam_laporan, 0, 5) }} WIB</strong>
            @else
                Belum ada laporan pada tanggal ini
            @endif
        </div>
    </div>

    {{-- 4 Kartu Metrik Utama (Cerah & Padat) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-gradient-to-br from-white to-sky-50/70 rounded-2xl p-4 sm:p-5 shadow-sm border border-sky-200/80 border-t-4 border-t-[#041c32] flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-sky-900/70">Elevasi MA Terkini</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-black text-[#041c32] font-mono">
                    {{ $latestMonev?->elevasi_ma_terkini !== null && $latestMonev?->elevasi_ma_terkini !== '' ? number_format((float) $latestMonev->elevasi_ma_terkini, 3, ',', '.') : '-' }}
                    <span class="text-xs sm:text-sm font-sans font-bold text-slate-500">mdpl</span>
                </div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-[#041c32] text-[#f5b82e] flex items-center justify-center font-extrabold text-xs shrink-0">
                MA
            </div>
        </div>

        <div class="bg-gradient-to-br from-white to-sky-50/70 rounded-2xl p-4 sm:p-5 shadow-sm border border-sky-200/80 border-t-4 border-t-[#0a2e52] flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-sky-900/70">Volume Terkini</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-black text-[#0a2e52] font-mono">
                    {{ $latestMonev?->volume_terkini !== null && $latestMonev?->volume_terkini !== '' ? number_format((float) $latestMonev->volume_terkini, 0, ',', '.') : '-' }}
                    <span class="text-xs sm:text-sm font-sans font-bold text-slate-500">m³</span>
                </div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-[#0a2e52] text-[#f5b82e] flex items-center justify-center font-extrabold text-xs shrink-0">
                VOL
            </div>
        </div>

        <div class="bg-gradient-to-br from-white to-amber-50/60 rounded-2xl p-4 sm:p-5 shadow-sm border border-amber-200/80 border-t-4 border-t-[#f5b82e] flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-amber-900/80">Status Keamanan</div>
                <div class="mt-2 flex items-center gap-2 flex-wrap">
                    @if($statusUpper !== '')
                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-sm font-black tracking-wide border {{ $statusBadge }}">
                            {{ $statusUpper }}
                        </span>
                        <span class="text-xs font-medium text-slate-500">
                            {{ substr((string) $latestMonev->jam_laporan, 0, 5) }} WIB
                        </span>
                    @else
                        <span class="text-2xl font-black text-slate-400">-</span>
                    @endif
                </div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-[#f5b82e] text-[#041c32] flex items-center justify-center font-black text-xs shrink-0">
                STS
            </div>
        </div>

        <div class="bg-gradient-to-br from-white to-sky-50/70 rounded-2xl p-4 sm:p-5 shadow-sm border border-sky-200/80 border-t-4 border-t-[#041c32] flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-sky-900/70">Laporan Bulan Ini</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-black text-[#041c32]">
                    {{ $totalBulanIni }}
                    <span class="text-xs sm:text-sm font-bold text-slate-500">Laporan</span>
                </div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-sky-100 text-[#041c32] border border-sky-200 flex items-center justify-center font-extrabold text-xs shrink-0">
                {{ now()->format('m/y') }}
            </div>
        </div>
    </div>

    {{-- Ambang Batas Elevasi & Ringkasan Parameter Laporan --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-3 bg-[#041c32] text-white border-b-2 border-[#f5b82e] flex items-center justify-between gap-2">
                <span class="text-xs sm:text-sm font-bold uppercase tracking-wider text-[#f5b82e]">
                    Ambang Batas Elevasi — {{ $bendungan?->nama ?? 'Default' }}
                </span>
                <span class="text-[11px] text-sky-200 font-medium">Acuan TMA</span>
            </div>
            <div class="p-4 grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="p-3.5 rounded-xl bg-sky-50/80 border border-sky-200">
                    <div class="text-[11px] font-extrabold uppercase text-[#041c32]">{{ $labelNormal }}</div>
                    <div class="font-mono text-sm font-bold text-[#041c32] mt-1">
                        &lt; {{ number_format((float) $statusConfig['waspada'], 3, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-slate-500">mdpl</div>
                </div>
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200">
                    <div class="text-[11px] font-extrabold uppercase text-emerald-900">WASPADA</div>
                    <div class="font-mono text-sm font-bold text-emerald-800 mt-1">
                        &ge; {{ number_format((float) $statusConfig['waspada'], 3, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-emerald-700/80">mdpl</div>
                </div>
                <div class="p-3.5 rounded-xl bg-[#f5b82e]/25 border border-[#f5b82e]">
                    <div class="text-[11px] font-extrabold uppercase text-[#041c32]">SIAGA</div>
                    <div class="font-mono text-sm font-bold text-[#041c32] mt-1">
                        &ge; {{ number_format((float) $statusConfig['siaga'], 3, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-[#041c32]/75">mdpl</div>
                </div>
                <div class="p-3.5 rounded-xl bg-red-50 border border-red-200">
                    <div class="text-[11px] font-extrabold uppercase text-red-900">AWAS</div>
                    <div class="font-mono text-sm font-bold text-red-700 mt-1">
                        &ge; {{ number_format((float) $statusConfig['awas'], 3, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-red-600/80">mdpl</div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-3 bg-[#0a2e52] text-white border-b-2 border-[#f5b82e] flex items-center justify-between gap-2">
                <span class="text-xs sm:text-sm font-bold uppercase tracking-wider text-[#f5b82e]">
                    Rincian Laporan Terakhir
                </span>
                <span class="text-[11px] text-sky-200">
                    {{ $latestMonev ? \Carbon\Carbon::parse($latestMonev->tanggal_laporan)->format('d/m/Y') : '-' }}
                </span>
            </div>
            <div class="p-4 grid grid-cols-2 gap-2.5 text-xs">
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                    <span class="text-slate-600 font-medium">Vol. Efektif</span>
                    <strong class="font-mono text-[#041c32]">
                        {{ $latestMonev?->volume_efektif !== null ? number_format((float) $latestMonev->volume_efektif, 0, ',', '.') : '-' }}
                    </strong>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                    <span class="text-slate-600 font-medium">Tamp. Mati</span>
                    <strong class="font-mono text-[#041c32]">
                        {{ $latestMonev?->tampungan_mati !== null ? number_format((float) $latestMonev->tampungan_mati, 0, ',', '.') : '-' }}
                    </strong>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                    <span class="text-slate-600 font-medium">Q-Outflow</span>
                    <strong class="font-mono text-[#041c32]">
                        {{ $latestMonev?->q_outflow_total !== null ? number_format((float) $latestMonev->q_outflow_total, 3, ',', '.') : '-' }}
                    </strong>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                    <span class="text-slate-600 font-medium">Curah Hujan</span>
                    <strong class="font-mono text-[#041c32]">
                        {{ $latestMonev?->curah_hujan !== null ? number_format((float) $latestMonev->curah_hujan, 2, ',', '.') . ' mm' : '-' }}
                    </strong>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection