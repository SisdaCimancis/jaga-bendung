@extends('layouts.app')

@section('title', 'Master Bendungan - BDN')

@section('content')
@php
    $inputCls = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder-slate-400 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-200';
    $labelCls = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500';
@endphp

<div class="mx-auto max-w-7xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-slate-800">Master Bendungan</h1>
            <p class="text-xs text-slate-500">Kelola data bendungan dan koordinat lokasinya</p>
        </div>
        <button type="button" data-open="modalTambahBendungan"
                class="rounded-xl bg-sky-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700">
            + Tambah Bendungan
        </button>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">#</th>
                        <th class="px-5 py-3">Nama Bendungan</th>
                        <th class="px-5 py-3">Alamat</th>
                        <th class="px-5 py-3">Koordinat (Lat, Lng)</th>
                        <th class="px-5 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($bendungans as $b)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-3 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-5 py-3 font-semibold text-slate-800">{{ $b->nama }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $b->alamat }}</td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $b->latitude }}, {{ $b->longitude }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-center">
                                <button type="button" data-open="modalEditBendungan{{ $b->id }}"
                                        class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100">
                                    Edit
                                </button>
                                <button type="button" data-open="modalHapusBendungan{{ $b->id }}"
                                        class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada data bendungan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Tambah --}}
<dialog id="modalTambahBendungan" class="m-auto w-full max-w-lg rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
    <form method="POST" action="{{ route('superadmin.bendungans.store') }}">
        @csrf
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-bold text-slate-800">Tambah Bendungan</h2>
            <button type="button" data-close class="text-2xl leading-none text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <div class="space-y-4 px-5 py-4">
            <div>
                <label class="{{ $labelCls }}">Nama Bendungan</label>
                <input type="text" name="nama" class="{{ $inputCls }}" required>
            </div>
            <div>
                <label class="{{ $labelCls }}">Alamat</label>
                <textarea name="alamat" rows="2" class="{{ $inputCls }}" required></textarea>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="{{ $labelCls }}">Latitude</label>
                    <input type="text" name="latitude" placeholder="-6.993611" class="{{ $inputCls }}">
                </div>
                <div>
                    <label class="{{ $labelCls }}">Longitude</label>
                    <input type="text" name="longitude" placeholder="108.481944" class="{{ $inputCls }}">
                </div>
            </div>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
            <button type="button" data-close class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</button>
            <button type="submit" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Simpan</button>
        </div>
    </form>
</dialog>

@foreach($bendungans as $b)
    {{-- Modal Edit --}}
    <dialog id="modalEditBendungan{{ $b->id }}" class="m-auto w-full max-w-lg rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
        <form method="POST" action="{{ route('superadmin.bendungans.update', $b->id) }}">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-bold text-slate-800">Edit Bendungan</h2>
                <button type="button" data-close class="text-2xl leading-none text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <div class="space-y-4 px-5 py-4">
                <div>
                    <label class="{{ $labelCls }}">Nama Bendungan</label>
                    <input type="text" name="nama" value="{{ $b->nama }}" class="{{ $inputCls }}" required>
                </div>
                <div>
                    <label class="{{ $labelCls }}">Alamat</label>
                    <textarea name="alamat" rows="2" class="{{ $inputCls }}" required>{{ $b->alamat }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="{{ $labelCls }}">Latitude</label>
                        <input type="text" name="latitude" value="{{ $b->latitude }}" class="{{ $inputCls }}">
                    </div>
                    <div>
                        <label class="{{ $labelCls }}">Longitude</label>
                        <input type="text" name="longitude" value="{{ $b->longitude }}" class="{{ $inputCls }}">
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
                <button type="button" data-close class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Batal</button>
                <button type="submit" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Simpan Perubahan</button>
            </div>
        </form>
    </dialog>

    {{-- Modal Hapus --}}
    <dialog id="modalHapusBendungan{{ $b->id }}" class="m-auto w-full max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
        <form method="POST" action="{{ route('superadmin.bendungans.destroy', $b->id) }}">
            @csrf
            @method('DELETE')
            <div class="px-5 py-5">
                <h2 class="text-base font-bold text-slate-800">Hapus Bendungan</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Yakin ingin menghapus <strong>{{ $b->nama }}</strong>? Data yang dihapus tidak bisa dikembalikan.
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
</script>
@endpush