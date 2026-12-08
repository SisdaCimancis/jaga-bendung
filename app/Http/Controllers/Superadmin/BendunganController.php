<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Bendungan;
use Illuminate\Http\Request;

class BendunganController extends Controller
{
    public function index()
    {
        $bendungans = Bendungan::withCount(['users', 'monevs'])->orderBy('nama')->get();

        return view('superadmin.bendungans.index', compact('bendungans'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        Bendungan::create($validated);

        return back()->with('success', 'Data bendungan berhasil ditambahkan.');
    }

    public function update(Request $request, Bendungan $bendungan)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $bendungan->update($validated);

        return back()->with('success', 'Data bendungan berhasil diperbarui.');
    }

    public function destroy(Bendungan $bendungan)
    {
        $bendungan->delete();

        return back()->with('success', 'Data bendungan berhasil dihapus.');
    }
}