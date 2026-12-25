<?php

namespace App\Http\Controllers;

use App\Http\SimpanKelompokUpah;
use App\Models\BlokKebun;
use App\Models\DetailUpah;
use App\Models\KelompokUpah;
use App\Models\Panen;
use App\Models\Pekerja;
use App\Models\PeriodePanen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DetailUpahController extends Controller
{
    public function __construct(private SimpanKelompokUpah $groups) {}

    public function index(): Response
    {
        $detailUpahs = DetailUpah::with(['pekerja', 'periodePanen', 'kelompok.bloks', 'kelompok.panen:id,nomor'])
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

    public function create(): Response
    {
        return $this->form();
    }

    public function edit(DetailUpah $detailUpah): Response
    {
        return $this->form($detailUpah->load(['kelompok.details', 'kelompok.bloks']));
    }

    private function form(?DetailUpah $detail = null): Response
    {
        return Inertia::render('DetailUpah/Create', [
            'detail' => $detail,
            'pekerjas' => Pekerja::orderBy('nama')->get(),
            'periodePanens' => PeriodePanen::latest('tanggal_mulai')->get(),
            'blokKebuns' => BlokKebun::orderBy('nama')->get(),
            'panens' => Panen::transaksi()->with('bloks:id,nama')->latest('id')->get(['id', 'nomor', 'tanggal', 'berat', 'periode_panen_id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->has('kelompok')) {
            return $this->saveGroups($request);
        }

        return $this->saveLegacy($request);
    }

    private function saveLegacy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pekerja_ids' => 'required|array|list|min:1',
            'pekerja_ids.*' => 'required|integer|distinct|exists:pekerja,id',
            'periode_panen_id' => 'required|exists:periode_panen,id',
            'metode_pembayaran' => 'required|in:kg,jam',
            'jumlah_kg' => 'required_if:metode_pembayaran,kg|nullable|decimal:0,2|min:0|max:9999999',
            'tarif_per_kg' => 'required_if:metode_pembayaran,kg|nullable|decimal:0,2|min:0|max:999999',
            'jumlah_jam' => 'required_if:metode_pembayaran,jam|nullable|decimal:0,2|min:0|max:24',
            'tarif_per_jam' => 'required_if:metode_pembayaran,jam|nullable|decimal:0,2|min:0|max:9999999',
        ]);

        $totalUpah = $validated['metode_pembayaran'] === 'kg'
            ? round($validated['jumlah_kg'] * $validated['tarif_per_kg'], 2)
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

            /** @var list<int> $workerIds */
            $workerIds = $validated['pekerja_ids'];
            $rows = collect($workerIds)->map(function (int $pekerjaId, int $index) use ($validated, $totalUpah): array {
                $amount = $validated['metode_pembayaran'] === 'kg' ? SimpanKelompokUpah::portion($totalUpah, $index, 1, count($validated['pekerja_ids'])) : $totalUpah;

                return [
                    'pekerja_id' => $pekerjaId,
                    'periode_panen_id' => $validated['periode_panen_id'],
                    'metode_pembayaran' => $validated['metode_pembayaran'],
                    'hari_kerja' => 0,
                    'tarif_harian' => 0,
                    'jumlah_kg' => $validated['metode_pembayaran'] === 'kg' ? SimpanKelompokUpah::portion($validated['jumlah_kg'], $index, 1, count($validated['pekerja_ids'])) : null,
                    'tarif_per_kg' => $validated['metode_pembayaran'] === 'kg' ? $validated['tarif_per_kg'] : null,
                    'jumlah_jam' => $validated['metode_pembayaran'] === 'jam' ? $validated['jumlah_jam'] : null,
                    'tarif_per_jam' => $validated['metode_pembayaran'] === 'jam' ? $validated['tarif_per_jam'] : null,
                    'total_upah' => $amount,
                    'upah_harian' => $amount,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->all();

            DetailUpah::insert($rows);
        });

        return redirect()->route('detail-upah.index')->with('success', 'Detail upah berhasil disimpan.');
    }

    public function update(Request $request, DetailUpah $detailUpah): RedirectResponse
    {
        if ($detailUpah->kelompok_upah_id) {
            return $this->saveGroups($request, $detailUpah);
        }
        [$quantity,$rate] = match ($detailUpah->metode_pembayaran) {
            'kg' => ['jumlah_kg', 'tarif_per_kg'],
            'jam' => ['jumlah_jam', 'tarif_per_jam'],
            default => ['hari_kerja', 'tarif_harian'],
        };
        $values = $request->validate([
            $quantity => $quantity === 'hari_kerja' ? 'required|integer|min:1|max:10000' : 'required|decimal:0,2|min:0|max:9999999',
            $rate => 'required|decimal:0,2|min:0|max:999999',
        ]);
        $total = round($values[$quantity] * $values[$rate], 2);
        $detailUpah->update([...$values, 'total_upah' => $total, 'upah_harian' => $total]);

        return to_route('detail-upah.index');
    }

    private function saveGroups(Request $request, ?DetailUpah $editing = null): RedirectResponse
    {
        $this->groups->handle($request->input('kelompok'), $editing);

        return to_route('detail-upah.index')->with('success', 'Detail upah berhasil disimpan.');
    }

    public function destroy(DetailUpah $detailUpah): RedirectResponse
    {
        if ($detailUpah->kelompok_upah_id) {
            KelompokUpah::findOrFail($detailUpah->kelompok_upah_id)->delete();
        } else {
            $detailUpah->delete();
        }

        return to_route('detail-upah.index');
    }
}
