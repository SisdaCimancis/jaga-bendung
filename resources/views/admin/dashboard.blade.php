@extends('layouts.app')

@section('title', 'Dashboard Admin - BDN')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">{{ $bendungan?->nama ?? 'Unit Bendungan Belum Diatur' }}</h4>
        <small class="text-muted">{{ $bendungan?->alamat }}</small>
    </div>
    <a href="{{ route('admin.laporan.index') }}" class="btn btn-primary">Kelola & Input Laporan</a>
</div>

<div class="row g-3">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Elevasi MA Terkini</div>
                <div class="fs-4 fw-bold text-primary">{{ $latestMonev?->elevasi_ma_terkini ?? '-' }} <small class="fs-6">mdpl</small></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Volume Terkini</div>
                <div class="fs-4 fw-bold text-info">{{ $latestMonev?->volume_terkini ? number_format((float)$latestMonev->volume_terkini, 0, ',', '.') : '-' }} <small class="fs-6">m³</small></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Status Keamanan</div>
                <div class="fs-4 fw-bold text-success">{{ $latestMonev?->status_keamanan ?? 'NORMAL' }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Laporan Bulan Ini</div>
                <div class="fs-4 fw-bold">{{ $totalBulanIni }} <small class="fs-6">Laporan</small></div>
            </div>
        </div>
    </div>
</div>
@endsection