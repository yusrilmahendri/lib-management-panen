<?php

namespace App\Http\Controllers;

use App\Models\BiayaOperasional;
use App\Models\PeriodePanen;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BiayaOperasionalController extends Controller
{
    public function index()
    {
        $biayas = BiayaOperasional::with('periodePanen')
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('BiayaOperasional/Index', ['biayas' => $biayas]);
    }

    public function create()
    {
        return Inertia::render('BiayaOperasional/Create', [
            'periodePanens' => PeriodePanen::orderBy('tanggal_mulai', 'desc')->get(),
            'kategoriOptions' => ['bensin', 'kue', 'loader', 'lain-lain'],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'periode_panen_id' => 'required|exists:periode_panen,id',
            'kategori' => 'required|string|max:100',
            'jumlah' => 'required|numeric|min:0',
        ]);
        BiayaOperasional::create($validated);

        return redirect()->route('biaya-operasional.index');
    }

    public function edit(BiayaOperasional $biayaOperasional)
    {
        return Inertia::render('BiayaOperasional/Edit', [
            'biaya' => $biayaOperasional,
            'periodePanens' => PeriodePanen::orderBy('tanggal_mulai', 'desc')->get(),
            'kategoriOptions' => ['bensin', 'kue', 'loader', 'lain-lain'],
        ]);
    }

    public function update(Request $request, BiayaOperasional $biayaOperasional)
    {
        $validated = $request->validate([
            'periode_panen_id' => 'required|exists:periode_panen,id',
            'kategori' => 'required|string|max:100',
            'jumlah' => 'required|numeric|min:0',
        ]);
        $biayaOperasional->update($validated);

        return redirect()->route('biaya-operasional.index');
    }

    public function destroy(BiayaOperasional $biayaOperasional)
    {
        $biayaOperasional->delete();

        return redirect()->route('biaya-operasional.index');
    }
}
