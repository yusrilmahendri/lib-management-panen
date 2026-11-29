<?php

namespace App\Http\Controllers;

use App\Models\BlokKebun;
use App\Models\Panen;
use App\Models\PeriodePanen;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PanenController extends Controller
{
    public function index()
    {
        $panens = Panen::with(['blokKebun', 'periodePanen'])->orderBy('created_at', 'desc')->get();

        return Inertia::render('Panen/Index', ['panens' => $panens]);
    }

    public function create()
    {
        return Inertia::render('Panen/Create', [
            'blokKebuns' => BlokKebun::orderBy('nama')->get(),
            'periodePanens' => PeriodePanen::orderBy('tanggal_mulai', 'desc')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'blok_kebun_id' => 'required|exists:blok_kebun,id',
            'periode_panen_id' => 'required|exists:periode_panen,id',
            'berat' => 'required|numeric|min:0',
        ]);
        Panen::create($validated);

        return redirect()->route('panen.index');
    }

    public function edit(Panen $panen)
    {
        return Inertia::render('Panen/Edit', [
            'panen' => $panen,
            'blokKebuns' => BlokKebun::orderBy('nama')->get(),
            'periodePanens' => PeriodePanen::orderBy('tanggal_mulai', 'desc')->get(),
        ]);
    }

    public function update(Request $request, Panen $panen)
    {
        $validated = $request->validate([
            'blok_kebun_id' => 'required|exists:blok_kebun,id',
            'periode_panen_id' => 'required|exists:periode_panen,id',
            'berat' => 'required|numeric|min:0',
        ]);
        $panen->update($validated);

        return redirect()->route('panen.index');
    }

    public function destroy(Panen $panen)
    {
        $panen->delete();

        return redirect()->route('panen.index');
    }
}
