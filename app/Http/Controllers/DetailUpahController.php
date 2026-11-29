<?php

namespace App\Http\Controllers;

use App\Models\DetailUpah;
use App\Models\Pekerja;
use App\Models\PeriodePanen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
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
            'pekerja_ids' => 'required|array|min:1',
            'pekerja_ids.*' => 'required|integer|distinct|exists:pekerja,id',
            'periode_panen_id' => 'required|exists:periode_panen,id',
            'metode_pembayaran' => 'required|in:kg,jam',
            'jumlah_kg' => 'required_if:metode_pembayaran,kg|nullable|numeric|min:0',
            'tarif_per_kg' => 'required_if:metode_pembayaran,kg|nullable|numeric|min:0',
            'jumlah_jam' => 'required_if:metode_pembayaran,jam|nullable|numeric|min:0',
            'tarif_per_jam' => 'required_if:metode_pembayaran,jam|nullable|numeric|min:0',
        ]);

        $totalUpah = $validated['metode_pembayaran'] === 'kg'
            ? $validated['jumlah_kg'] * $validated['tarif_per_kg']
            : $validated['jumlah_jam'] * $validated['tarif_per_jam'];

        DB::transaction(function () use ($validated, $totalUpah): void {
            PeriodePanen::whereKey($validated['periode_panen_id'])->lockForUpdate()->firstOrFail();

            $existingWorkerIds = DetailUpah::query()
                ->where('periode_panen_id', $validated['periode_panen_id'])
                ->whereIn('pekerja_id', $validated['pekerja_ids'])
                ->pluck('pekerja_id')
                ->all();

            if ($existingWorkerIds !== []) {
                throw ValidationException::withMessages([
                    'pekerja_ids' => 'Pekerja sudah memiliki detail upah pada periode panen ini.',
                ]);
            }

            $rows = collect($validated['pekerja_ids'])->map(fn (int $pekerjaId): array => [
                'pekerja_id' => $pekerjaId,
                'periode_panen_id' => $validated['periode_panen_id'],
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'hari_kerja' => 0,
                'tarif_harian' => 0,
                'jumlah_kg' => $validated['metode_pembayaran'] === 'kg' ? $validated['jumlah_kg'] : null,
                'tarif_per_kg' => $validated['metode_pembayaran'] === 'kg' ? $validated['tarif_per_kg'] : null,
                'jumlah_jam' => $validated['metode_pembayaran'] === 'jam' ? $validated['jumlah_jam'] : null,
                'tarif_per_jam' => $validated['metode_pembayaran'] === 'jam' ? $validated['tarif_per_jam'] : null,
                'total_upah' => $totalUpah,
                'upah_harian' => $totalUpah,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all();

            DetailUpah::insert($rows);
        });

        return redirect()->route('detail-upah.index')->with('success', 'Detail upah berhasil disimpan.');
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
