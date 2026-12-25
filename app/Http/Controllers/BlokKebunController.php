<?php

namespace App\Http\Controllers;

use App\Models\BlokKebun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BlokKebunController extends Controller
{
    public function index(): Response
    {
        $blokKebuns = BlokKebun::orderBy('nama')->get();

        return Inertia::render('BlokKebun/Index', ['blokKebuns' => $blokKebuns]);
    }

    public function create(): Response
    {
        return Inertia::render('BlokKebun/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'lokasi' => 'nullable|string|max:255',
        ]);
        BlokKebun::create($validated);

        return redirect()->route('blok-kebun.index');
    }

    public function edit(BlokKebun $blokKebun): Response
    {
        return Inertia::render('BlokKebun/Edit', ['blokKebun' => $blokKebun]);
    }

    public function update(Request $request, BlokKebun $blokKebun): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'lokasi' => 'nullable|string|max:255',
        ]);
        $blokKebun->update($validated);

        return redirect()->route('blok-kebun.index');
    }

    public function destroy(BlokKebun $blokKebun): RedirectResponse
    {
        if (\App\Models\BiayaOperasional::where('blok_kebun_id',$blokKebun->id)->exists() || $blokKebun->panens()->exists() || $blokKebun->kelompokUpahs()->exists()) {
            return back()->withErrors(['hapus' => 'Data masih digunakan dalam panen, upah, atau biaya.']);
        }
        $blokKebun->delete();

        return redirect()->route('blok-kebun.index');
    }
}
