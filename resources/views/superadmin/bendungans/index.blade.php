@extends('layouts.app')

@section('title', 'Master Bendungan - BDN')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Master Bendungan</h4>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahBendungan">+ Tambah Bendungan</button>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Nama Bendungan</th>
                    <th>Alamat</th>
                    <th>Koordinat (Lat, Lng)</th>
                    <th width="160">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bendungans as $b)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="fw-semibold">{{ $b->nama }}</td>
                        <td>{{ $b->alamat }}</td>
                        <td>{{ $b->latitude }}, {{ $b->longitude }}</td>
                        <td>
                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#modalEditBendungan{{ $b->id }}">Edit</button>
                            <form action="{{ route('superadmin.bendungans.destroy', $b->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus bendungan ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>

                    <!-- Modal Edit Bendungan -->
                    <div class="modal fade" id="modalEditBendungan{{ $b->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <form method="POST" action="{{ route('superadmin.bendungans.update', $b->id) }}" class="modal-content">
                                @csrf
                                @method('PUT')
                                <div class="modal-header">
                                    <h5 class="modal-title">Edit Bendungan</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Bendungan</label>
                                        <input type="text" name="nama" value="{{ $b->nama }}" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Alamat</label>
                                        <textarea name="alamat" class="form-control" rows="2" required>{{ $b->alamat }}</textarea>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="form-label">Latitude</label>
                                            <input type="text" name="latitude" value="{{ $b->latitude }}" class="form-control">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label">Longitude</label>
                                            <input type="text" name="longitude" value="{{ $b->longitude }}" class="form-control">
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada data bendungan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Bendungan -->
<div class="modal fade" id="modalTambahBendungan" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('superadmin.bendungans.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Tambah Bendungan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama Bendungan</label>
                    <input type="text" name="nama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" class="form-control" rows="2" required></textarea>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label">Latitude</label>
                        <input type="text" name="latitude" placeholder="-6.993611" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Longitude</label>
                        <input type="text" name="longitude" placeholder="108.481944" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection