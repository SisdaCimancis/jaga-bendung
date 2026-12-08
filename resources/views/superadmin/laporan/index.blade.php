@extends('layouts.app')

@section('title', 'Laporan Monev Bendungan - BDN')

@section('content')
<h4 class="fw-bold mb-3">Laporan Kondisi MA & Volume Waduk</h4>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('superadmin.laporan.index') }}" class="row g-2 align-items-end">
            <div class="col-md-1">
                <label class="form-label small">Hari</label>
                <select name="hari" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @for($d = 1; $d <= 31; $d++)
                        <option value="{{ $d }}" {{ request('hari') == $d ? 'selected' : '' }}>{{ $d }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Bulan</label>
                <select name="bulan" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ request('bulan') == $m ? 'selected' : '' }}>{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Tahun</label>
                <select name="tahun" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @for($y = now()->year; $y >= 2023; $y--)
                        <option value="{{ $y }}" {{ request('tahun') == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Bendungan</label>
                <select name="bendungan_id" class="form-select form-select-sm">
                    <option value="">Semua Bendungan</option>
                    @foreach($bendungans as $b)
                        <option value="{{ $b->id }}" {{ request('bendungan_id') == $b->id ? 'selected' : '' }}>{{ $b->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">User Penginput</label>
                <select name="user_id" class="form-select form-select-sm">
                    <option value="">Semua User</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
                <a href="{{ route('superadmin.laporan.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Tanggal & Jam</th>
                    <th>Bendungan</th>
                    <th>Petugas</th>
                    <th>Elevasi MA (mdpl)</th>
                    <th>Volume Terkini (m³)</th>
                    <th>Volume Efektif (m³)</th>
                    <th>Tampungan Mati (m³)</th>
                    <th>Tampungan Kosong (m³)</th>
                    <th>Q-Outflow (m³/det)</th>
                    <th>Curah Hujan (mm)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($laporans as $row)
                    <tr>
                        <td>{{ $row->tanggal_laporan->format('d/m/Y') }} {{ substr($row->jam_laporan, 0, 5) }}</td>
                        <td class="fw-semibold">{{ $row->bendungan?->nama }}</td>
                        <td>{{ $row->user?->name }}</td>
                        <td>{{ number_format((float)$row->elevasi_ma_terkini, 2, ',', '.') }}</td>
                        <td>{{ number_format((float)$row->volume_terkini, 0, ',', '.') }}</td>
                        <td>{{ number_format((float)$row->volume_efektif, 0, ',', '.') }}</td>
                        <td>{{ number_format((float)$row->tampungan_mati, 0, ',', '.') }}</td>
                        <td>{{ number_format((float)$row->tampungan_kosong, 0, ',', '.') }}</td>
                        <td>{{ number_format((float)$row->q_outflow_total, 3, ',', '.') }}</td>
                        <td>{{ number_format((float)$row->curah_hujan, 2, ',', '.') }}</td>
                        <td><span class="badge bg-success">{{ $row->status_keamanan }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="text-center text-muted py-3">Data laporan tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">
        {{ $laporans->links() }}
    </div>
</div>
@endsection