<?php

namespace App\Http\Controllers;

use App\Models\Pekerja;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PekerjaController extends Controller
{
    public function index()
    {
        $pekerjas = Pekerja::orderBy('nama')->get();

        return Inertia::render('Pekerja/Index', ['pekerjas' => $pekerjas]);
    }

    public function create()
    {
        return Inertia::render('Pekerja/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
        ]);
        Pekerja::create($validated);

        return redirect()->route('pekerja.index');
    }

    public function edit(Pekerja $pekerja)
    {
        return Inertia::render('Pekerja/Edit', ['pekerja' => $pekerja]);
    }

    public function update(Request $request, Pekerja $pekerja)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
        ]);
        $pekerja->update($validated);

        return redirect()->route('pekerja.index');
    }

    public function destroy(Pekerja $pekerja)
    {
        $pekerja->delete();

        return redirect()->route('pekerja.index');
    }
}
