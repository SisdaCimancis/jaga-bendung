@extends('layouts.app')

@section('title', 'Laporan Monev Bendungan - BDN')

@section('content')
@php
    $selectCls = 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm text-slate-800 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-200';
    $labelCls  = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500';
    $badge = fn ($s) => match (strtoupper((string) $s)) {
        'AWAS'    => 'bg-red-100 text-red-700',
        'SIAGA'   => 'bg-amber-100 text-amber-800',
        'WASPADA' => 'bg-emerald-100 text-emerald-700',
        'NORMAL', 'AMAN' => 'bg-sky-100 text-sky-700',
        default   => 'bg-slate-100 text-slate-600',
    };
@endphp

<div class="mx-auto max-w-7xl space-y-6">
    <div>
        <h1 class="text-xl font-extrabold text-slate-800">Laporan Kondisi MA & Volume Waduk</h1>
        <p class="text-xs text-slate-500">Rekap laporan seluruh bendungan dengan filter tanggal, bendungan, dan petugas</p>
    </div>

    {{-- Filter --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('superadmin.laporan.index') }}"
              class="grid grid-cols-2 items-end gap-3 md:grid-cols-12">
            <div class="md:col-span-1">
                <label class="{{ $labelCls }}">Hari</label>
                <select name="hari" class="{{ $selectCls }}">
                    <option value="">Semua</option>
                    @for($d = 1; $d <= 31; $d++)
                        <option value="{{ $d }}" {{ request('hari') == $d ? 'selected' : '' }}>{{ $d }}</option>
                    @endfor
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="{{ $labelCls }}">Bulan</label>
                <select name="bulan" class="{{ $selectCls }}">
                    <option value="">Semua</option>
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ request('bulan') == $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                        </option>
                    @endfor
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="{{ $labelCls }}">Tahun</label>
                <select name="tahun" class="{{ $selectCls }}">
                    <option value="">Semua</option>
                    @for($y = now()->year; $y >= 2023; $y--)
                        <option value="{{ $y }}" {{ request('tahun') == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-span-2 md:col-span-3">
                <label class="{{ $labelCls }}">Bendungan</label>
                <select name="bendungan_id" class="{{ $selectCls }}">
                    <option value="">Semua Bendungan</option>
                    @foreach($bendungans as $b)
                        <option value="{{ $b->id }}" {{ request('bendungan_id') == $b->id ? 'selected' : '' }}>{{ $b->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2 md:col-span-2">
                <label class="{{ $labelCls }}">User Penginput</label>
                <select name="user_id" class="{{ $selectCls }}">
                    <option value="">Semua User</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2 flex gap-2 md:col-span-2">
                <button type="submit"
                        class="w-full rounded-lg bg-sky-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-sky-700">
                    Filter
                </button>
                <a href="{{ route('superadmin.laporan.index') }}"
                   class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-slate-50 text-left font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="whitespace-nowrap px-4 py-3">Tanggal & Jam</th>
                        <th class="whitespace-nowrap px-4 py-3">Bendungan</th>
                        <th class="whitespace-nowrap px-4 py-3">Petugas</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Elevasi MA (mdpl)</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Volume Terkini (m³)</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Volume Efektif (m³)</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Tampungan Mati (m³)</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Tampungan Kosong (m³)</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Q-Outflow (m³/det)</th>
                        <th class="whitespace-nowrap px-4 py-3 text-right">Curah Hujan (mm)</th>
                        <th class="whitespace-nowrap px-4 py-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($laporans as $row)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-4 py-3">
                                {{ $row->tanggal_laporan->format('d/m/Y') }}
                                <span class="text-slate-400">{{ substr($row->jam_laporan, 0, 5) }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-900">{{ $row->bendungan?->nama }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $row->user?->name }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $row->elevasi_ma_terkini, 2, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $row->volume_terkini, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $row->volume_efektif, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $row->tampungan_mati, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $row->tampungan_kosong, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $row->q_outflow_total, 3, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $row->curah_hujan, 2, ',', '.') }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-block rounded px-2 py-0.5 text-[11px] font-bold {{ $badge($row->status_keamanan) }}">
                                    {{ $row->status_keamanan }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-5 py-10 text-center text-sm text-slate-500">Data laporan tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($laporans->hasPages())
            <div class="border-t border-slate-200/80 bg-white px-5 py-3">
                {{ $laporans->links() }}
            </div>
        @endif
    </div>
</div>
@endsection