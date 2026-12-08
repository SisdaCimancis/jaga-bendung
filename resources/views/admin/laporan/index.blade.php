@extends('layouts.app')

@section('title', 'Laporan ' . $bendungan->nama)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Daftar Semua Laporan</h4>
        <small class="text-muted">Unit: {{ $bendungan->nama }} | Petugas: {{ auth()->user()->name }} | Total: {{ $laporans->total() }} laporan</small>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalInputLaporan">
        + Input Laporan Baru
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Jam</th>
                    <th>Elevasi MA (mdpl)</th>
                    <th>Volume Normal (m³)</th>
                    <th>Volume Terkini (m³)</th>
                    <th>Volume Efektif (m³)</th>
                    <th>Tampungan Mati (m³)</th>
                    <th>Tampungan Kosong (m³)</th>
                    <th>Q-Outflow Total</th>
                    <th>Curah Hujan (mm)</th>
                    <th>Status</th>
                    <th class="text-center" style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($laporans as $item)
                    <tr>
                        <td>{{ $item->tanggal_laporan->format('d/m/Y') }}</td>
                        <td>{{ substr($item->jam_laporan, 0, 5) }}</td>
                        <td>{{ number_format((float)$item->elevasi_ma_terkini, 2, ',', '.') }}</td>
                        <td>{{ number_format((float)$item->volume_normal, 0, ',', '.') }}</td>
                        <td>{{ number_format((float)$item->volume_terkini, 0, ',', '.') }}</td>
                        <td>{{ number_format((float)$item->volume_efektif, 0, ',', '.') }}</td>
                        <td>{{ number_format((float)$item->tampungan_mati, 0, ',', '.') }}</td>
                        <td>{{ number_format((float)$item->tampungan_kosong, 0, ',', '.') }}</td>
                        <td>{{ number_format((float)$item->q_outflow_total, 3, ',', '.') }}</td>
                        <td>{{ number_format((float)$item->curah_hujan, 2, ',', '.') }}</td>
                        <td><span class="badge bg-success">{{ $item->status_keamanan }}</span></td>
                        <td class="text-center text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal" data-bs-target="#modalEditLaporan{{ $item->id }}">
                                Edit
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger"
                                    data-bs-toggle="modal" data-bs-target="#modalHapusLaporan{{ $item->id }}">
                                Hapus
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="text-center text-muted py-4">Belum ada laporan yang diinput.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($laporans->hasPages())
    <div class="mt-3 d-flex justify-content-between align-items-center small">
        <span class="text-muted">
            Menampilkan {{ $laporans->firstItem() }}–{{ $laporans->lastItem() }} dari {{ $laporans->total() }} laporan
        </span>
        {{ $laporans->links('pagination::bootstrap-5') }}
    </div>
@endif

<!-- Modal Input Laporan Baru -->
<div class="modal fade" id="modalInputLaporan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form method="POST" action="{{ route('admin.laporan.store') }}" class="modal-content">
            @csrf
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Input Laporan Kondisi MA & Volume Waduk — {{ $bendungan->nama }}</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @include('admin.laporan.form_fields', ['laporan' => null])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Laporan</button>
            </div>
        </form>
    </div>
</div>

@foreach($laporans as $item)
    <!-- Modal Edit Laporan #{{ $item->id }} -->
    <div class="modal fade" id="modalEditLaporan{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <form method="POST" action="{{ route('admin.laporan.update', $item->id) }}" class="modal-content">
                @csrf
                @method('PUT')
                <input type="hidden" name="edit_id" value="{{ $item->id }}">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title">
                        Edit Laporan {{ $item->tanggal_laporan->format('d/m/Y') }} {{ substr($item->jam_laporan, 0, 5) }} — {{ $bendungan->nama }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @include('admin.laporan.form_fields', ['laporan' => $item])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus #{{ $item->id }} -->
    <div class="modal fade" id="modalHapusLaporan{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('admin.laporan.destroy', $item->id) }}" class="modal-content">
                @csrf
                @method('DELETE')
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Hapus Laporan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Yakin ingin menghapus laporan tanggal
                    <strong>{{ $item->tanggal_laporan->format('d/m/Y') }}</strong> jam
                    <strong>{{ substr($item->jam_laporan, 0, 5) }}</strong>?
                    Data yang dihapus tidak bisa dikembalikan.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
@if($errors->any())
<script>
    // Buka kembali modal yang gagal validasi supaya error terlihat dan input tidak hilang
    document.addEventListener('DOMContentLoaded', function () {
        const editId = @json(old('edit_id'));
        const target = editId ? 'modalEditLaporan' + editId : 'modalInputLaporan';
        const el = document.getElementById(target);
        if (el) new bootstrap.Modal(el).show();
    });
</script>
@endif
@endpush