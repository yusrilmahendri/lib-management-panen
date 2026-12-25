<?php

namespace App\Http\Controllers;

use App\Models\PerhitunganUpah;
use App\Models\PeriodePanen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PerhitunganUpahController extends Controller
{
    public function index(): Response
    {
        $perhitungans = PerhitunganUpah::with('periodePanen')
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('PerhitunganUpah/Index', ['perhitungans' => $perhitungans, 'laporan' => PeriodePanen::laporan(withBlocks: true)]);
    }

    public function create(): Response
    {
        $periodePanens = PeriodePanen::with(['panens', 'detailUpahs', 'biayaOperasionals'])
            ->orderBy('tanggal_mulai', 'desc')
            ->get()
            ->map(function (PeriodePanen $p) {
                return [
                    'id' => $p->id,
                    'nama' => $p->nama,
                    'metode_pembayaran' => $p->metode_pembayaran,
                    'tarif_kg' => $p->tarif_kg,
                    'tarif_harian' => $p->tarif_harian,
                    'total_berat_kg' => $p->totalBeratKg(),
                    'upah_kg' => $p->hitungUpahKg(),
                    'upah_harian' => $p->hitungUpahHarian(),
                    'upah_jam' => $p->hitungUpahJam(),
                    'total_operasional' => $p->totalBiayaOperasional(),
                    'selisih' => $p->selisih(),
                ];
            });

        return Inertia::render('PerhitunganUpah/Create', [
            'periodePanens' => $periodePanens,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'periode_panen_id' => 'required|exists:periode_panen,id',
            'metode_pembayaran' => 'required|in:kg,jam,harian',
        ]);

        /** @var PeriodePanen $periode */
        $periode = PeriodePanen::with(['panens', 'detailUpahs', 'biayaOperasionals'])
            ->findOrFail($validated['periode_panen_id']);

        $upahKg = $periode->hitungUpahKg();
        $upahHarian = $periode->hitungUpahHarian();
        $upahJam = $periode->hitungUpahJam();
        $operasional = $periode->totalBiayaOperasional();
        $totalUpah = match ($validated['metode_pembayaran']) {
            'kg' => $upahKg,
            'jam' => $upahJam,
            default => $upahHarian,
        };
        $totalBiaya = $totalUpah + $operasional;

        PerhitunganUpah::updateOrCreate(
            ['periode_panen_id' => $validated['periode_panen_id']],
            [
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'total_kg' => $upahKg,
                'total_harian' => $upahHarian,
                'total_jam' => $upahJam,
                'total_operasional' => $operasional,
                'total_biaya' => $totalBiaya,
                'selisih' => $upahHarian - $upahKg,
            ]
        );

        return redirect()->route('perhitungan-upah.index');
    }

    public function destroy(PerhitunganUpah $perhitunganUpah): RedirectResponse
    {
        $perhitunganUpah->delete();

        return redirect()->route('perhitungan-upah.index');
    }
}
