@extends('layouts.app')

@section('title', 'Dashboard Superadmin - BDN')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Total Bendungan</div>
                <div class="fs-3 fw-bold text-primary">{{ $totalBendungan }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Total Admin Bendungan</div>
                <div class="fs-3 fw-bold text-success">{{ $totalAdmin }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Laporan Masuk Hari Ini</div>
                <div class="fs-3 fw-bold text-info">{{ $totalLaporanHariIni }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold">Peta Sebaran Lokasi Bendungan</div>
    <div class="card-body p-0">
        <div id="map"
             style="height: 520px; width: 100%;"
             data-markers="{{ json_encode($markers) }}"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function esc(str) {
        const d = document.createElement('div');
        d.textContent = str ?? '';
        return d.innerHTML;
    }

    const mapEl = document.getElementById('map');
    const markersData = JSON.parse(mapEl.dataset.markers || '[]');
    const map = L.map('map').setView([-6.98, 108.55], 10);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const bounds = [];

    markersData.forEach(function (item) {
        if (item.latitude && item.longitude) {
            const formattedVol = item.volume_terkini
                ? Number(item.volume_terkini).toLocaleString('id-ID')
                : '-';

            const popupHtml = `
                <div style="min-width:190px">
                    <h6 class="fw-bold mb-1">${esc(item.nama)}</h6>
                    <div class="small text-muted mb-2">${esc(item.alamat)}</div>
                    <div class="small mb-2">
                        Status: <strong>${esc(item.status_keamanan)}</strong><br>
                        Elevasi MA: <strong>${item.elevasi_ma_terkini ?? '-'} mdpl</strong><br>
                        Volume: <strong>${formattedVol} m³</strong>
                    </div>
                    <a href="${item.detail_url}" class="btn btn-sm btn-primary w-100 text-white">Detail</a>
                </div>
            `;

            L.marker([item.latitude, item.longitude])
                .addTo(map)
                .bindPopup(popupHtml);

            bounds.push([item.latitude, item.longitude]);
        }
    });

    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [40, 40] });
    }
</script>
@endpush