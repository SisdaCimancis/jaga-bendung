@extends('layouts.app')

@section('title', 'Dashboard Admin - BDN')

@section('content')
@php
    $adaElevasi  = $latestMonev
        && $latestMonev->elevasi_ma_terkini !== null
        && $latestMonev->elevasi_ma_terkini !== '';
    $statusUpper = $adaElevasi ? strtoupper((string) ($statusKeamanan ?? '')) : '';
    $labelNormal = strtoupper($statusConfig['normal_label'] ?? 'NORMAL');
    $levelAktif  = match (true) {
        $statusUpper === '' => null,
        in_array($statusUpper, ['AWAS', 'SIAGA', 'WASPADA'], true) => $statusUpper,
        default => 'NORMAL',
    };
    $statusBadge = match ($levelAktif) {
        'AWAS'    => 'bg-red-600 text-white border-red-600',
        'SIAGA'   => 'bg-yellow-300 text-yellow-950 border-yellow-400',
        'WASPADA' => 'bg-green-500 text-white border-green-500',
        default   => 'bg-white text-slate-700 border-slate-300',
    };
    $angka = fn ($v, $d = 0) => ($v === null || $v === '') ? '-' : number_format((float) $v, $d, ',', '.');
    $ambang = [
        ['NORMAL',  $labelNormal, '<',        $statusConfig['waspada'], 'border-t-slate-300',  'bg-slate-100'],
        ['WASPADA', 'WASPADA',    '&ge;',     $statusConfig['waspada'], 'border-t-green-500',  'bg-green-100'],
        ['SIAGA',   'SIAGA',      '&ge;',     $statusConfig['siaga'],   'border-t-yellow-400', 'bg-yellow-100'],
        ['AWAS',    'AWAS',       '&ge;',     $statusConfig['awas'],    'border-t-red-600',    'bg-red-100'],
    ];
    $rincian = [
        ['Volume efektif', $angka($latestMonev?->volume_efektif), 'm³'],
        ['Tampungan mati', $angka($latestMonev?->tampungan_mati), 'm³'],
        ['Q outflow',      $angka($latestMonev?->q_outflow_total, 3), ''],
        ['Curah hujan',    $angka($latestMonev?->curah_hujan, 2), 'mm'],
    ];
@endphp

<div class="w-full space-y-4 text-[#0f2f4a]">
    {{-- Header: identitas unit, filter tanggal, aksi --}}
    <header class="rounded-3xl bg-gradient-to-br from-sky-100 via-sky-50 to-white border border-sky-200 p-5 sm:p-6 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
        <div class="min-w-0">
            <p class="text-xs font-semibold text-sky-700">Unit Bendungan</p>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight break-words">
                {{ $bendungan?->nama ?? 'Unit Bendungan Belum Diatur' }}
            </h1>
            @if($bendungan?->alamat)
                <p class="text-sm text-slate-600">{{ $bendungan->alamat }}</p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center gap-2 bg-white border border-sky-200 pl-3 pr-1.5 py-1.5 rounded-xl">
                <label for="filterTanggal" class="text-xs font-semibold text-slate-500">Tanggal</label>
                <input type="date" id="filterTanggal" name="tanggal" value="{{ $tanggalAktif }}"
                       class="px-2 py-1 rounded-lg text-sm font-semibold bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                <button type="submit" class="px-3.5 py-1.5 rounded-lg text-xs font-bold bg-sky-100 hover:bg-sky-200 text-sky-800 cursor-pointer">
                    Terapkan
                </button>
                @if($hasFilter && $tanggalAktif !== $today)
                    <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 rounded-lg text-xs font-bold text-sky-800 hover:bg-sky-50">Hari Ini</a>
                @endif
            </form>

            <a href="{{ route('admin.laporan.index') }}"
               class="inline-flex items-center px-4 py-2.5 rounded-xl text-sm font-bold bg-[#0a74c9] hover:bg-[#085c9f] text-white">
                + Kelola &amp; Input Laporan
            </a>
        </div>
    </header>

    <p class="px-1 flex flex-wrap justify-between gap-2 text-xs text-slate-500">
        <span>
            {{ $tanggalAktif === $today && !$hasFilter ? 'Data aktif hari ini:' : 'Data tanggal terpilih:' }}
            <strong class="text-[#0f2f4a]">{{ \Carbon\Carbon::parse($tanggalAktif)->locale('id')->translatedFormat('l, d F Y') }}</strong>
        </span>
        <span>
            @if($latestMonev)
                Laporan terakhir: <strong class="text-[#0f2f4a]">{{ \Carbon\Carbon::parse($latestMonev->tanggal_laporan)->format('d/m/Y') }}, {{ substr((string) $latestMonev->jam_laporan, 0, 5) }} WIB</strong>
            @else
                Belum ada laporan pada tanggal ini
            @endif
        </span>
    </p>

    {{-- Elevasi dan status: informasi utama --}}
    <section class="rounded-3xl bg-white border border-sky-100 shadow-sm p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-500">Elevasi muka air terkini</h2>
                <p class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight tabular-nums">
                    {{ $angka($latestMonev?->elevasi_ma_terkini, 3) }}
                    <span class="text-base font-semibold text-slate-400">mdpl</span>
                </p>
            </div>
            <div class="sm:text-right">
                <h2 class="text-sm font-semibold text-slate-500 mb-2">Status keamanan</h2>
                @if($statusUpper !== '')
                    <span class="inline-block px-5 py-2 rounded-full border text-lg font-extrabold {{ $statusBadge }}">{{ $statusUpper }}</span>
                @else
                    <span class="inline-block px-5 py-2 rounded-full border border-dashed border-slate-300 text-sm font-bold text-slate-400">Belum ada data</span>
                @endif
            </div>
        </div>

        <h3 class="mt-6 mb-2 text-xs font-semibold text-slate-500">Ambang batas elevasi (mdpl)</h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            @foreach($ambang as [$level, $nama, $tanda, $nilai, $garis, $latar])
                <div class="rounded-xl border border-t-8 p-3 {{ $garis }} {{ $levelAktif === $level ? $latar . ' border-x-sky-700 border-b-sky-700' : 'bg-white border-x-slate-200 border-b-slate-200' }}">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-xs font-extrabold">{{ $nama }}</span>
                        @if($levelAktif === $level)
                            <span class="text-[10px] font-bold text-sky-800">Saat ini</span>
                        @endif
                    </div>
                    <div class="mt-1 text-sm font-semibold tabular-nums">{!! $tanda !!} {{ $angka($nilai, 3) }}</div>
                </div>
            @endforeach
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-4">
            <div class="rounded-3xl bg-sky-50 border border-sky-200 p-5">
                <h2 class="text-sm font-semibold text-slate-500">Volume terkini</h2>
                <p class="mt-1 text-3xl font-extrabold tabular-nums">
                    {{ $angka($latestMonev?->volume_terkini) }}
                    <span class="text-sm font-semibold text-slate-400">m³</span>
                </p>
            </div>
            <div class="rounded-3xl bg-amber-50 border border-amber-200 p-5">
                <h2 class="text-sm font-semibold text-slate-500">Laporan bulan ini</h2>
                <p class="mt-1 text-3xl font-extrabold tabular-nums">
                    {{ $totalBulanIni }}
                    <span class="text-sm font-semibold text-slate-400">laporan</span>
                </p>
            </div>
        </div>

        <section class="lg:col-span-2 rounded-3xl bg-white border border-sky-100 shadow-sm p-5 sm:p-6">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-extrabold">Rincian laporan terakhir</h2>
                <span class="text-xs text-slate-500">{{ $latestMonev ? \Carbon\Carbon::parse($latestMonev->tanggal_laporan)->format('d/m/Y') : '-' }}</span>
            </div>
            <dl class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-x-8">
                @foreach($rincian as [$nama, $nilai, $satuan])
                    <div class="flex items-center justify-between gap-3 py-3.5 border-b border-slate-100">
                        <dt class="text-sm text-slate-500">{{ $nama }}</dt>
                        <dd class="text-base font-bold tabular-nums">
                            {{ $nilai }}
                            @if($satuan && $nilai !== '-') <span class="text-xs font-semibold text-slate-400">{{ $satuan }}</span> @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>
</div>
@endsection
