<?php

namespace App\Http\Controllers;

use App\Models\Pekerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PekerjaController extends Controller
{
    public function index(): Response
    {
        $pekerjas = Pekerja::orderBy('nama')->get();

        return Inertia::render('Pekerja/Index', ['pekerjas' => $pekerjas]);
    }

    public function create(): Response
    {
        return Inertia::render('Pekerja/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
        ]);
        Pekerja::create($validated);

        return redirect()->route('pekerja.index');
    }

    public function edit(Pekerja $pekerja): Response
    {
        return Inertia::render('Pekerja/Edit', ['pekerja' => $pekerja]);
    }

    public function update(Request $request, Pekerja $pekerja): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
        ]);
        $pekerja->update($validated);

        return redirect()->route('pekerja.index');
    }

    public function destroy(Pekerja $pekerja): RedirectResponse
    {
        if ($pekerja->detailUpahs()->exists()) {
            return back()->withErrors(['hapus' => 'Data masih digunakan dalam panen atau upah.']);
        }
        $pekerja->delete();

        return redirect()->route('pekerja.index');
    }
}
