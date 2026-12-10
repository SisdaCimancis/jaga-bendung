@extends('layouts.app')

@section('title', 'Master User - BDN')

@push('styles')
<style>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
#userRoot,#userRoot ~ dialog{font-family:'Plus Jakarta Sans',sans-serif}
.um-hero{position:relative;overflow:hidden;border-radius:24px;background:linear-gradient(160deg,#4a76a6,#5d8cb8);color:#fff;padding:28px 28px 64px;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:24px}
.um-hero h1{margin:0;font-size:clamp(22px,3vw,32px);font-weight:800;letter-spacing:-.02em}
.um-hero p{margin:6px 0 0;color:#eef5fb;font-size:13px}
.um-wave{position:absolute;left:0;bottom:0;width:200%;height:42px;fill:rgba(255,255,255,.16);animation:umWave 14s linear infinite}
@keyframes umWave{to{transform:translateX(-50%)}}
.um-filters{display:grid;grid-template-columns:repeat(5,1fr);gap:10px;margin-top:-52px;padding:0 20px;position:relative;z-index:2}
.um-filter{--c:#94a3b8;display:flex;align-items:center;gap:12px;padding:14px 16px;border:2px solid transparent;border-radius:16px;background:#fff;box-shadow:0 10px 24px -14px rgba(11,42,60,.45);cursor:pointer;text-align:left;font:inherit;color:#243447;transition:border-color .2s,background .2s}
.um-filter i{width:10px;height:38px;border-radius:9px;background:var(--c);flex:none}
.um-filter b{display:block;font-size:24px;line-height:1;font-weight:800}
.um-filter small{font-size:12px;color:#5b7380;font-weight:600}
.um-filter:hover{background:#f5f8fb}
.um-filter[aria-pressed=true]{border-color:#41709f;background:#eef5fb}
.um-filter:focus-visible,.um-btn:focus-visible,.um-item:focus-visible,.um-search:focus-visible{outline:3px solid #8fb4d8;outline-offset:1px}
.um-filters{grid-template-columns:repeat(3,1fr)}
.um-add{position:relative;z-index:1;background:#fff;color:#2f5680;border-radius:12px;padding:10px 18px;font-size:14px;font-weight:700}
.um-add:hover{background:#eef5fb}
@media(prefers-reduced-motion:reduce){.um-wave{animation:none}}
</style>
@endpush

@section('content')
@php
    $inputCls = 'w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-slate-600 focus:bg-white focus:ring-4 focus:ring-slate-100';
    $labelCls = 'mb-1.5 block text-sm font-semibold text-slate-700';
    $btnBatal = 'rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100';
    $dialogCls = 'm-auto w-[calc(100%-2rem)] overflow-hidden rounded-3xl p-0 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm';
@endphp

<div id="userRoot" class="w-full space-y-5">
    <header class="um-hero">
        <div>
            <h1>Master User</h1>
            <p>Kelola akun admin bendungan dan superadmin</p>
        </div>
        <button type="button" data-open="modalTambahUser" class="um-add">+ Tambah User</button>
        <svg class="um-wave" viewBox="0 0 1200 40" preserveAspectRatio="none" aria-hidden="true"><path d="M0 20Q75 0 150 20T300 20T450 20T600 20T750 20T900 20T1050 20T1200 20V40H0Z"/></svg>
    </header>

    <div class="um-filters" role="group" aria-label="Saring menurut role">
        @foreach([['', 'Semua user', '#4b6272'], ['admin', 'Admin', '#94a3b8'], ['superadmin', 'Superadmin', '#facc15']] as [$key, $label, $color])
            <button type="button" class="um-filter" data-role-filter="{{ $key }}" aria-pressed="{{ $key === '' ? 'true' : 'false' }}" style="--c:{{ $color }}">
                <i></i><span><b>{{ $key === '' ? $users->count() : $users->where('role', $key)->count() }}</b><small>{{ $label }}</small></span>
            </button>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-[20px] border border-[#e5e7eb] bg-white">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e5e7eb] px-5 py-3.5">
            <h2 class="text-[15px] font-bold text-[#111827]">Daftar User</h2>
            <input type="search" id="userSearch" placeholder="Cari nama, username, atau bendungan" aria-label="Cari user" class="{{ $inputCls }} sm:!w-80">
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-sm text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Pengguna</th>
                        <th class="px-5 py-3 font-semibold">Role</th>
                        <th class="px-5 py-3 font-semibold">Unit Bendungan</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $user)
                        <tr class="user-row transition hover:bg-slate-50/50" data-role="{{ $user->role }}"
                            data-search="{{ $user->name }} {{ $user->username }} {{ $user->bendungan?->nama }}">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full font-extrabold {{ $user->role === 'superadmin' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-700' }}">
                                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                    </span>
                                    <div>
                                        <div class="font-bold text-slate-800">{{ $user->name }}</div>
                                        <div class="text-xs text-slate-500">{{ '@' . $user->username }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $user->role === 'superadmin' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-800' }}">{{ ucfirst($user->role) }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $user->bendungan?->nama ?? '-' }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                <button type="button" data-open="modalEditUser{{ $user->id }}" class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-200">Edit</button>
                                <button type="button" data-open="modalHapusUser{{ $user->id }}" class="rounded-lg px-3 py-1.5 text-xs font-bold text-red-600 hover:bg-red-50">Hapus</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div id="userEmpty" class="px-5 py-10 text-center text-sm text-slate-500 {{ $users->count() ? 'hidden' : '' }}">
            {{ $users->count() ? 'Tidak ada user yang cocok. Ubah pencarian atau filter.' : 'Belum ada user. Klik Tambah User untuk membuat yang pertama.' }}
        </div>
    </div>
</div>

{{-- Modal Tambah (null) dan Edit (per user) memakai satu form --}}
@foreach([null, ...$users] as $u)
    <dialog id="{{ $u ? 'modalEditUser' . $u->id : 'modalTambahUser' }}" class="{{ $dialogCls }} max-w-lg">
        <form method="POST" action="{{ $u ? route('superadmin.users.update', $u->id) : route('superadmin.users.store') }}">
            @csrf
            @if($u) @method('PUT') @endif
            <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                <h2 class="text-lg font-bold text-gray-900">{{ $u ? 'Edit User' : 'Tambah User Baru' }}</h2>
                <button type="button" data-close aria-label="Tutup" class="text-2xl leading-none text-gray-400 hover:text-gray-700">&times;</button>
            </div>
            <div class="space-y-4 px-6 py-5">
                <div>
                    <label class="{{ $labelCls }}">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ $u?->name }}" class="{{ $inputCls }}" required>
                </div>
                <div>
                    <label class="{{ $labelCls }}">Username</label>
                    <input type="text" name="username" value="{{ $u?->username }}" class="{{ $inputCls }}" required>
                </div>
                <div>
                    <label class="{{ $labelCls }}">Password @if($u)<span class="font-normal text-slate-400">(kosongkan jika tidak diubah)</span>@endif</label>
                    <input type="password" name="password" class="{{ $inputCls }}" {{ $u ? '' : 'required' }}>
                </div>
                <div>
                    <label class="{{ $labelCls }}">Role</label>
                    <select name="role" class="{{ $inputCls }} role-selector" data-target="unitWrapper{{ $u?->id }}" required>
                        <option value="admin" @selected($u?->role === 'admin')>admin</option>
                        <option value="superadmin" @selected($u?->role === 'superadmin')>superadmin</option>
                    </select>
                </div>
                <div id="unitWrapper{{ $u?->id }}" class="{{ $u?->role === 'superadmin' ? 'hidden' : '' }}">
                    <label class="{{ $labelCls }}">Unit Bendungan</label>
                    <select name="unit_b" class="{{ $inputCls }}">
                        <option value="">-- Pilih Bendungan --</option>
                        @foreach($bendungans as $b)
                            <option value="{{ $b->id }}" @selected($u && $u->unit_b == $b->id)>{{ $b->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-6 py-4">
                <button type="button" data-close class="{{ $btnBatal }}">Batal</button>
                <button type="submit" class="rounded-xl bg-[#41709f] px-5 py-2 text-sm font-bold text-white hover:bg-[#355c86]">{{ $u ? 'Simpan Perubahan' : 'Simpan' }}</button>
            </div>
        </form>
    </dialog>
@endforeach

@foreach($users as $user)
    <dialog id="modalHapusUser{{ $user->id }}" class="{{ $dialogCls }} max-w-md">
        <form method="POST" action="{{ route('superadmin.users.destroy', $user->id) }}">
            @csrf
            @method('DELETE')
            <div class="px-6 py-6">
                <h2 class="text-lg font-extrabold text-slate-800">Hapus User</h2>
                <p class="mt-2 text-sm text-slate-600">Yakin ingin menghapus user <strong>{{ $user->name }}</strong> ({{ $user->username }})? Data yang dihapus tidak bisa dikembalikan.</p>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-6 py-4">
                <button type="button" data-close class="{{ $btnBatal }}">Batal</button>
                <button type="submit" class="rounded-xl bg-red-600 px-5 py-2 text-sm font-bold text-white hover:bg-red-700">Ya, Hapus</button>
            </div>
        </form>
    </dialog>
@endforeach
@endsection

@push('scripts')
<script>
(function () {
    // Buka / tutup dialog
    document.addEventListener('click', function (e) {
        const opener = e.target.closest('[data-open]');
        if (opener) { document.getElementById(opener.dataset.open)?.showModal(); return; }
        const closer = e.target.closest('[data-close]');
        if (closer) { closer.closest('dialog')?.close(); return; }
        if (e.target.tagName === 'DIALOG') e.target.close();
    });

    // Sembunyikan Unit Bendungan jika role = superadmin
    document.querySelectorAll('.role-selector').forEach(function (select) {
        select.addEventListener('change', function () {
            document.getElementById(this.dataset.target)?.classList.toggle('hidden', this.value === 'superadmin');
        });
    });

    // Pencarian dan filter role
    const search = document.getElementById('userSearch');
    const buttons = document.querySelectorAll('[data-role-filter]');
    const rows = document.querySelectorAll('.user-row');
    let role = '';

    function applyFilter() {
        const q = search.value.trim().toLowerCase();
        let shown = 0;
        rows.forEach(function (row) {
            const ok = (!role || row.dataset.role === role) && row.dataset.search.toLowerCase().includes(q);
            row.classList.toggle('hidden', !ok);
            if (ok) shown++;
        });
        document.getElementById('userEmpty').classList.toggle('hidden', shown > 0);
    }

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            role = btn.dataset.roleFilter;
            buttons.forEach(function (b) { b.setAttribute('aria-pressed', String(b === btn)); });
            applyFilter();
        });
    });
    search.addEventListener('input', applyFilter);
})();
</script>
@endpush
