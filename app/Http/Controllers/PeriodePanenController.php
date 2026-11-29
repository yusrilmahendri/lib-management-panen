<?php

namespace App\Http\Controllers;

use App\Models\PeriodePanen;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PeriodePanenController extends Controller
{
    public function index()
    {
        $periods = PeriodePanen::orderBy('tanggal_mulai', 'desc')->get();

        return Inertia::render('PeriodePanen/Index', ['periods' => $periods]);
    }

    public function create()
    {
        return Inertia::render('PeriodePanen/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'nullable|string|max:255',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'metode_pembayaran' => 'required|in:kg,harian',
            'tarif_kg' => 'nullable|numeric',
            'tarif_harian' => 'nullable|numeric',
        ]);
        PeriodePanen::create($validated);

        return redirect()->route('periode-panen.index');
    }

    public function edit(PeriodePanen $periodePanen)
    {
        return Inertia::render('PeriodePanen/Edit', ['periodePanen' => $periodePanen]);
    }

    public function update(Request $request, PeriodePanen $periodePanen)
    {
        $validated = $request->validate([
            'nama' => 'nullable|string|max:255',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'metode_pembayaran' => 'required|in:kg,harian',
            'tarif_kg' => 'nullable|numeric',
            'tarif_harian' => 'nullable|numeric',
        ]);
        $periodePanen->update($validated);

        return redirect()->route('periode-panen.index');
    }

    public function destroy(PeriodePanen $periodePanen)
    {
        $periodePanen->delete();

        return redirect()->route('periode-panen.index');
    }
}
