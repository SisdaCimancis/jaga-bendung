@extends('layouts.app')

@section('title', 'Statistik ' . $bendungan->nama)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Statistik Data: {{ $bendungan->nama }}</h4>
        <small class="text-muted">{{ $bendungan->alamat }}</small>
    </div>
    <a href="{{ route('superadmin.dashboard') }}" class="btn btn-outline-secondary btn-sm">Kembali ke Peta</a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('superadmin.bendungan.statistik', $bendungan->id) }}" class="row g-3">
            <div class="col-md-2">
                <label class="form-label fw-semibold">Jenis Grafik</label>
                <select name="chart_type" class="form-select">
                    <option value="line" {{ $chartType === 'line' ? 'selected' : '' }}>Line Curve</option>
                    <option value="bar" {{ $chartType === 'bar' ? 'selected' : '' }}>Grafik Batang (Bar)</option>
                    <option value="pie" {{ $chartType === 'pie' ? 'selected' : '' }}>Pie Chart</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Pilih Parameter Data (Bisa lebih dari 1)</label>
                <div class="border rounded p-2 bg-white" style="max-height: 115px; overflow-y: auto;">
                    <div class="row g-1">
                        @foreach($availableFields as $key => $label)
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="fields[]" value="{{ $key }}" id="field_{{ $key }}"
                                        {{ in_array($key, $selectedFields) ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="field_{{ $key }}">{{ $label }}</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-12 d-flex justify-content-end">
                <button type="submit" class="btn btn-primary">Terapkan Filter Grafik</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        @if($totalRows === 0)
            <div class="alert alert-warning mb-0">
                Belum ada laporan untuk {{ $bendungan->nama }} pada rentang
                {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}.
            </div>
        @else
            <div id="chartWrap" style="position: relative;">
                <canvas id="bendunganChart"></canvas>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
@if($totalRows > 0)
<script>
    const chartType   = @json($chartType);
    const labels      = @json($labels);
    const rawDatasets = @json($datasets);
    const pieLabels   = @json($pieLabels);
    const pieData     = @json($pieData);

    const palette = [
        '#0d6efd', '#198754', '#dc3545', '#fd7e14', '#6f42c1',
        '#20c997', '#0dcaf0', '#ffc107', '#6610f2', '#d63384'
    ];

    const fmt  = (v) => Number(v).toLocaleString('id-ID');
    const wrap = document.getElementById('chartWrap');
    const ctx  = document.getElementById('bendunganChart').getContext('2d');

    if (chartType === 'pie') {
        wrap.style.height = '460px';
        new Chart(ctx, {
            type: 'pie',
            data: {
                labels: pieLabels,
                datasets: [{
                    data: pieData,
                    backgroundColor: palette.slice(0, pieLabels.length),
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: { display: true, text: 'Perbandingan Data Laporan Terakhir' }
                }
            }
        });
    } else {
        // Tinggi mengikuti jumlah parameter: tiap panel ~170px + ruang sumbu tanggal
        wrap.style.height = (rawDatasets.length * 170 + 90) + 'px';

        // Menulis nilai terkini (titik data terakhir) di dekat titik, warna sesuai garis
        const lastValuePlugin = {
            id: 'lastValue',
            afterDatasetsDraw(chart) {
                const c = chart.ctx;
                chart.data.datasets.forEach((ds, i) => {
                    const meta = chart.getDatasetMeta(i);
                    for (let k = ds.data.length - 1; k >= 0; k--) {
                        if (ds.data[k] === null || ds.data[k] === undefined) continue;
                        const pt = meta.data[k];
                        const alignRight = pt.x > chart.width / 2;
                        c.save();
                        c.fillStyle = ds.borderColor;
                        c.font = 'bold 13px sans-serif';
                        c.textAlign = alignRight ? 'right' : 'left';
                        c.textBaseline = 'bottom';
                        c.fillText(fmt(ds.data[k]), pt.x + (alignRight ? -10 : 10), pt.y - 10);
                        c.restore();
                        break;
                    }
                });
            }
        };

        const formattedDatasets = rawDatasets.map((ds, idx) => {
            const color = palette[idx % palette.length];
            return {
                label: ds.label,
                data: ds.data,
                yAxisID: 'y' + idx,
                borderColor: color,
                backgroundColor: chartType === 'line' ? color : color + 'cc',
                cubicInterpolationMode: 'monotone',
                tension: 0.4,
                borderWidth: 2.5,
                pointRadius: 4,
                pointHoverRadius: 6,
                spanGaps: true,
                fill: false
            };
        });

        const scales = {
            x: {
                title: { display: true, text: 'Tanggal & Jam Laporan' },
                ticks: { maxRotation: 45, minRotation: 0 }
            }
        };

        // Sumbu Y ditumpuk atas-bawah (stack), masing-masing punya panel sendiri
        rawDatasets.forEach((ds, idx) => {
            const color = palette[idx % palette.length];
            scales['y' + idx] = {
                type: 'linear',
                position: 'left',
                stack: 'panel',
                stackWeight: 1,
                offset: true,
                title: { display: true, text: ds.label, color: color, font: { size: 11 } },
                ticks: { color: color, maxTicksLimit: 3, callback: (v) => fmt(v) },
                grid: { color: 'rgba(0,0,0,0.06)' },
                border: { color: color },
                grace: '10%'
            };
        });

        new Chart(ctx, {
            type: chartType,
            data: { labels: labels, datasets: formattedDatasets },
            plugins: [lastValuePlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false }, // nama parameter sudah ada di judul tiap panel
                    tooltip: {
                        callbacks: {
                            label: (c) => c.dataset.label + ': ' + fmt(c.parsed.y)
                        }
                    }
                },
                scales: scales
            }
        });
    }
</script>
@endif
@endpush