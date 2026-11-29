<?php

namespace App\Http\Controllers;

use App\Models\DetailUpah;
use App\Models\Pekerja;
use App\Models\PeriodePanen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class DetailUpahController extends Controller
{
    public function index(): Response
    {
        $detailUpahs = DetailUpah::with(['pekerja', 'periodePanen'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function (DetailUpah $detailUpah): array {
                return [
                    ...$detailUpah->toArray(),
                    'share_url' => URL::signedRoute('hasil-upah.show', [
                        'detailUpah' => $detailUpah->id,
                    ]),
                ];
            });

        return Inertia::render('DetailUpah/Index', ['detailUpahs' => $detailUpahs]);
    }

    public function create()
    {
        return Inertia::render('DetailUpah/Create', [
            'pekerjas' => Pekerja::orderBy('nama')->get(),
            'periodePanens' => PeriodePanen::orderBy('tanggal_mulai', 'desc')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pekerja_id' => 'required|exists:pekerja,id',
            'periode_panen_id' => 'required|exists:periode_panen,id',
            'hari_kerja' => 'required|integer|min:1',
            'tarif_harian' => 'required|numeric|min:0',
        ]);

        // Calculate upah_harian automatically
        $validated['upah_harian'] = $validated['hari_kerja'] * $validated['tarif_harian'];

        DetailUpah::create($validated);

        return redirect()->route('detail-upah.index');
    }

    public function edit(DetailUpah $detailUpah)
    {
        return Inertia::render('DetailUpah/Edit', [
            'detailUpah' => $detailUpah,
            'pekerjas' => Pekerja::orderBy('nama')->get(),
            'periodePanens' => PeriodePanen::orderBy('tanggal_mulai', 'desc')->get(),
        ]);
    }

    public function update(Request $request, DetailUpah $detailUpah)
    {
        $validated = $request->validate([
            'pekerja_id' => 'required|exists:pekerja,id',
            'periode_panen_id' => 'required|exists:periode_panen,id',
            'hari_kerja' => 'required|integer|min:1',
            'tarif_harian' => 'required|numeric|min:0',
        ]);
        $validated['upah_harian'] = $validated['hari_kerja'] * $validated['tarif_harian'];

        $detailUpah->update($validated);

        return redirect()->route('detail-upah.index');
    }

    public function destroy(DetailUpah $detailUpah)
    {
        $detailUpah->delete();

        return redirect()->route('detail-upah.index');
    }
}
