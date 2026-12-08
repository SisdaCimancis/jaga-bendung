@extends('layouts.app')

@section('title', 'Master User - BDN')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Master User</h4>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahUser">+ Tambah User</button>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Unit Bendungan (unit_b)</th>
                    <th width="160">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $user->name }}</td>
                        <td><code>{{ $user->username }}</code></td>
                        <td><span class="badge {{ $user->role === 'superadmin' ? 'bg-dark' : 'bg-primary' }}">{{ $user->role }}</span></td>
                        <td>{{ $user->bendungan?->nama ?? '-' }}</td>
                        <td>
                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#modalEditUser{{ $user->id }}">Edit</button>
                            <form action="{{ route('superadmin.users.destroy', $user->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus user ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>

                    <!-- Modal Edit User -->
                    <div class="modal fade" id="modalEditUser{{ $user->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <form method="POST" action="{{ route('superadmin.users.update', $user->id) }}" class="modal-content">
                                @csrf
                                @method('PUT')
                                <div class="modal-header">
                                    <h5 class="modal-title">Edit User</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Nama Lengkap</label>
                                        <input type="text" name="name" value="{{ $user->name }}" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Username</label>
                                        <input type="text" name="username" value="{{ $user->username }}" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Password <small class="text-muted">(kosongkan jika tidak diubah)</small></label>
                                        <input type="password" name="password" class="form-control">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Role</label>
                                        <select name="role" class="form-select role-selector" data-target="#editUnitWrapper{{ $user->id }}" required>
                                            <option value="admin" {{ $user->role === 'admin' ? 'selected' : '' }}>admin</option>
                                            <option value="superadmin" {{ $user->role === 'superadmin' ? 'selected' : '' }}>superadmin</option>
                                        </select>
                                    </div>
                                    <div class="mb-3" id="editUnitWrapper{{ $user->id }}" style="{{ $user->role === 'superadmin' ? 'display:none;' : '' }}">
                                        <label class="form-label">Unit Bendungan</label>
                                        <select name="unit_b" class="form-select">
                                            <option value="">-- Pilih Bendungan --</option>
                                            @foreach($bendungans as $b)
                                                <option value="{{ $b->id }}" {{ $user->unit_b == $b->id ? 'selected' : '' }}>{{ $b->nama }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">Belum ada data user.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah User -->
<div class="modal fade" id="modalTambahUser" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('superadmin.users.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Tambah User Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-select role-selector" data-target="#tambahUnitWrapper" required>
                        <option value="admin">admin</option>
                        <option value="superadmin">superadmin</option>
                    </select>
                </div>
                <div class="mb-3" id="tambahUnitWrapper">
                    <label class="form-label">Unit Bendungan</label>
                    <select name="unit_b" class="form-select">
                        <option value="">-- Pilih Bendungan --</option>
                        @foreach($bendungans as $b)
                            <option value="{{ $b->id }}">{{ $b->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.role-selector').forEach(select => {
        select.addEventListener('change', function () {
            const target = document.querySelector(this.dataset.target);
            if (!target) return;
            target.style.display = this.value === 'superadmin' ? 'none' : 'block';
        });
    });
</script>
@endpush