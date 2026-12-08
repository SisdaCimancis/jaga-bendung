@extends('layouts.app')

@section('title', 'Master User - BDN')

@section('content')
@php
    $inputCls = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder-slate-400 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-200';
    $labelCls = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500';
@endphp

<div class="mx-auto max-w-7xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-800">Master User</h1>
            <p class="text-xs text-slate-500">Kelola akun admin bendungan dan superadmin</p>
        </div>
        <button type="button" data-open="modalTambahUser"
                class="rounded-xl bg-sky-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700">
            + Tambah User
        </button>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">#</th>
                        <th class="px-5 py-3">Nama</th>
                        <th class="px-5 py-3">Username</th>
                        <th class="px-5 py-3">Role</th>
                        <th class="px-5 py-3">Unit Bendungan</th>
                        <th class="px-5 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $user)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-3 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-5 py-3 font-semibold text-slate-800">{{ $user->name }}</td>
                            <td class="px-5 py-3">
                                <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-700">{{ $user->username }}</code>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-block rounded px-2 py-0.5 text-[11px] font-bold {{ $user->role === 'superadmin' ? 'bg-slate-800 text-white' : 'bg-sky-100 text-sky-700' }}">
                                    {{ $user->role }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $user->bendungan?->nama ?? '-' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-center">
                                <button type="button" data-open="modalEditUser{{ $user->id }}"
                                        class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100">
                                    Edit
                                </button>
                                <button type="button" data-open="modalHapusUser{{ $user->id }}"
                                        class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada data user.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Tambah User --}}
<dialog id="modalTambahUser" class="m-auto w-full max-w-lg rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
    <form method="POST" action="{{ route('superadmin.users.store') }}">
        @csrf
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-bold text-slate-800">Tambah User Baru</h2>
            <button type="button" data-close class="text-2xl leading-none text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <div class="space-y-4 px-5 py-4">
            <div>
                <label class="{{ $labelCls }}">Nama Lengkap</label>
                <input type="text" name="name" class="{{ $inputCls }}" required>
            </div>
            <div>
                <label class="{{ $labelCls }}">Username</label>
                <input type="text" name="username" class="{{ $inputCls }}" required>
            </div>
            <div>
                <label class="{{ $labelCls }}">Password</label>
                <input type="password" name="password" class="{{ $inputCls }}" required>
            </div>
            <div>
                <label class="{{ $labelCls }}">Role</label>
                <select name="role" class="{{ $inputCls }} role-selector" data-target="tambahUnitWrapper" required>
                    <option value="admin">admin</option>
                    <option value="superadmin">superadmin</option>
                </select>
            </div>
            <div id="tambahUnitWrapper">
                <label class="{{ $labelCls }}">Unit Bendungan</label>
                <select name="unit_b" class="{{ $inputCls }}">
                    <option value="">-- Pilih Bendungan --</option>
                    @foreach($bendungans as $b)
                        <option value="{{ $b->id }}">{{ $b->nama }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
            <button type="button" data-close class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</button>
            <button type="submit" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Simpan</button>
        </div>
    </form>
</dialog>

@foreach($users as $user)
    {{-- Modal Edit User --}}
    <dialog id="modalEditUser{{ $user->id }}" class="m-auto w-full max-w-lg rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
        <form method="POST" action="{{ route('superadmin.users.update', $user->id) }}">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-bold text-slate-800">Edit User</h2>
                <button type="button" data-close class="text-2xl leading-none text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <div class="space-y-4 px-5 py-4">
                <div>
                    <label class="{{ $labelCls }}">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ $user->name }}" class="{{ $inputCls }}" required>
                </div>
                <div>
                    <label class="{{ $labelCls }}">Username</label>
                    <input type="text" name="username" value="{{ $user->username }}" class="{{ $inputCls }}" required>
                </div>
                <div>
                    <label class="{{ $labelCls }}">
                        Password <span class="font-normal normal-case tracking-normal text-slate-400">(kosongkan jika tidak diubah)</span>
                    </label>
                    <input type="password" name="password" class="{{ $inputCls }}">
                </div>
                <div>
                    <label class="{{ $labelCls }}">Role</label>
                    <select name="role" class="{{ $inputCls }} role-selector" data-target="editUnitWrapper{{ $user->id }}" required>
                        <option value="admin" {{ $user->role === 'admin' ? 'selected' : '' }}>admin</option>
                        <option value="superadmin" {{ $user->role === 'superadmin' ? 'selected' : '' }}>superadmin</option>
                    </select>
                </div>
                <div id="editUnitWrapper{{ $user->id }}" class="{{ $user->role === 'superadmin' ? 'hidden' : '' }}">
                    <label class="{{ $labelCls }}">Unit Bendungan</label>
                    <select name="unit_b" class="{{ $inputCls }}">
                        <option value="">-- Pilih Bendungan --</option>
                        @foreach($bendungans as $b)
                            <option value="{{ $b->id }}" {{ $user->unit_b == $b->id ? 'selected' : '' }}>{{ $b->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
                <button type="button" data-close class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</button>
                <button type="submit" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Simpan Perubahan</button>
            </div>
        </form>
    </dialog>

    {{-- Modal Hapus User --}}
    <dialog id="modalHapusUser{{ $user->id }}" class="m-auto w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
        <form method="POST" action="{{ route('superadmin.users.destroy', $user->id) }}">
            @csrf
            @method('DELETE')
            <div class="px-5 py-5">
                <h2 class="text-base font-bold text-slate-800">Hapus User</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Yakin ingin menghapus user <strong>{{ $user->name }}</strong> ({{ $user->username }})?
                    Data yang dihapus tidak bisa dikembalikan.
                </p>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
                <button type="button" data-close class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</button>
                <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Ya, Hapus</button>
            </div>
        </form>
    </dialog>
@endforeach
@endsection

@push('scripts')
<script>
    // Buka / tutup dialog
    document.addEventListener('click', function (e) {
        const opener = e.target.closest('[data-open]');
        if (opener) {
            document.getElementById(opener.dataset.open)?.showModal();
            return;
        }
        const closer = e.target.closest('[data-close]');
        if (closer) {
            closer.closest('dialog')?.close();
            return;
        }
        // Klik area gelap di luar kotak dialog = tutup
        if (e.target.tagName === 'DIALOG') e.target.close();
    });

    // Sembunyikan Unit Bendungan jika role = superadmin
    document.querySelectorAll('.role-selector').forEach(select => {
        select.addEventListener('change', function () {
            const target = document.getElementById(this.dataset.target);
            if (!target) return;
            target.classList.toggle('hidden', this.value === 'superadmin');
        });
    });
</script>
@endpush