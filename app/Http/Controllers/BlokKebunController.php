<?php

namespace App\Http\Controllers;

use App\Models\BlokKebun;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BlokKebunController extends Controller
{
    public function index()
    {
        $blokKebuns = BlokKebun::orderBy('nama')->get();

        return Inertia::render('BlokKebun/Index', ['blokKebuns' => $blokKebuns]);
    }

    public function create()
    {
        return Inertia::render('BlokKebun/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'lokasi' => 'nullable|string|max:255',
        ]);
        BlokKebun::create($validated);

        return redirect()->route('blok-kebun.index');
    }

    public function edit(BlokKebun $blokKebun)
    {
        return Inertia::render('BlokKebun/Edit', ['blokKebun' => $blokKebun]);
    }

    public function update(Request $request, BlokKebun $blokKebun)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'lokasi' => 'nullable|string|max:255',
        ]);
        $blokKebun->update($validated);

        return redirect()->route('blok-kebun.index');
    }

    public function destroy(BlokKebun $blokKebun)
    {
        $blokKebun->delete();

        return redirect()->route('blok-kebun.index');
    }
}
