<?php

namespace App\Http\Controllers;

use App\Http\SimpanKelompokUpah;
use App\Models\BlokKebun;
use App\Models\Panen;
use App\Models\Pekerja;
use App\Models\PeriodePanen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PanenController extends Controller
{
    public function __construct(private SimpanKelompokUpah $groups) {}

    public function index(): Response
    {
        $panens = Panen::with(['bloks', 'periodePanen'])->latest('id')->get()->map(fn (Panen $nota): array => [
            ...$nota->toArray(),
            'sistem' => $nota->nilaiSistem(),
            'selisih' => $nota->selisih(),
            'alokasi' => $nota->alokasi(),
        ]);

        return Inertia::render('Panen/Index', ['panens' => $panens]);
    }

    public function show(Panen $panen): StreamedResponse
    {
        abort_unless($panen->foto !== null, 404);

        return Storage::disk('local')->response($panen->foto);
    }

    public function create(): Response
    {
        return $this->form();
    }

    public function edit(Panen $panen): Response
    {
        return $this->form($panen);
    }

    private function form(?Panen $panen = null): Response
    {
        return Inertia::render($panen ? 'Panen/Edit' : 'Panen/Create', [
            'panen' => $panen?->load('bloks'), 'pekerjas' => Pekerja::orderBy('nama')->get(),
            'blokKebuns' => BlokKebun::orderBy('nama')->get(),
            'periodePanens' => PeriodePanen::latest('tanggal_mulai')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request);
    }

    public function update(Request $request, Panen $panen): RedirectResponse
    {
        return $this->save($request, $panen);
    }

    private function save(Request $request, ?Panen $existing = null): RedirectResponse
    {
        $data = $request->validate([
            'periode_panen_id' => 'required|integer|exists:periode_panen,id',
            'nota' => 'required|array|list|max:'.($existing ? 1 : 50),
            'nota.*.kelompok' => 'sometimes|array|list|max:50',
            'nota.*.kelompok.*' => 'array',
            'nota.*.tanggal' => 'required|date_format:Y-m-d',
            'nota.*.nomor' => 'nullable|string|max:100',
            'nota.*.rekap' => 'boolean',
            'nota.*.mode' => 'required|in:gabungan,blok',
            'nota.*.berat' => 'required_if:nota.*.mode,gabungan|nullable|decimal:0,2|min:0.01|max:99999999',
            'nota.*.blok' => 'required|array|list',
            'nota.*.blok.*.id' => 'required|integer|exists:blok_kebun,id',
            'nota.*.blok.*.berat' => 'nullable|decimal:0,2|min:0.01|max:99999999',
            'nota.*.harga' => 'required|decimal:0,2|min:0|max:99999999',
            'nota.*.aktual' => 'nullable|decimal:0,2|min:0|max:9999999999999',
            'nota.*.catatan' => 'nullable|string|max:2000',
            'nota.*.foto' => 'nullable|image|mimes:jpeg,png,webp|max:5120',
        ]);
        $uploads = [];
        try {
            DB::transaction(function () use ($data, $existing, &$uploads): void {
                $periode = PeriodePanen::lockForUpdate()->findOrFail((int) $data['periode_panen_id']);
                $groups = [];
                foreach ($data['nota'] as $index => $nota) {
                    $panen = $existing ? Panen::lockForUpdate()->findOrFail($existing->id) : new Panen;
                    $key = "nota.$index";
                    $periode->validasiTanggal($nota['tanggal'], "$key.tanggal");
                    $pivot = [];
                    foreach ($nota['blok'] as $blok) {
                        $id = (int) $blok['id'];
                        if (isset($pivot[$id]) || ($nota['mode'] === 'blok' && ! isset($blok['berat']))) {
                            throw ValidationException::withMessages(["$key.blok" => 'Pilih blok berbeda dan lengkapi berat per blok.']);
                        }
                        $pivot[$id] = ['berat' => $nota['mode'] === 'blok' ? $blok['berat'] : null];
                    }
                    ksort($pivot);
                    $berat = $nota['mode'] === 'blok' ? round(array_sum(array_column($pivot, 'berat')), 2) : (float) $nota['berat'];
                    if (count($pivot) === 1) {
                        $pivot[array_key_first($pivot)]['berat'] = $berat;
                    }
                    if ($berat > 99999999 || $berat * $nota['harga'] > 9999999999999) {
                        throw ValidationException::withMessages(["$key.berat" => 'Berat atau nilai nota terlalu besar.']);
                    }
                    $nomor = $nota['nomor'] ?? null;
                    $rekap = (bool) ($nota['rekap'] ?? false);
                    $others = $periode->panens()->when($existing, fn ($query) => $query->whereKeyNot($existing->id));
                    $duplicate = $nomor !== null && (clone $others)->whereRaw('LOWER(nomor) = ?', [mb_strtolower($nomor)])->exists();
                    $duplicate = $duplicate || $others
                        ->when($nomor !== null, fn ($query) => $query->whereNull('nomor'))
                        ->where('tanggal', $nota['tanggal'])
                        ->where('rekap', $rekap)
                        ->where('berat', $berat)
                        ->with('bloks')->get()
                        ->contains(fn (Panen $other): bool => $other->bloks->pluck('id')->sort()->values()->all() === array_keys($pivot));
                    if ($duplicate) {
                        throw ValidationException::withMessages(["$key.nomor" => 'Nota sudah tercatat. Lengkapi nomor unik pada kedua nota jika transaksinya berbeda.']);
                    }
                    if ($existing && $panen->kelompokUpahs()->exists() && ($rekap || $panen->periode_panen_id !== $periode->id || (float) $panen->berat !== $berat || $panen->bloks->pluck('id')->sort()->values()->all() !== array_keys($pivot))) {
                        throw ValidationException::withMessages(["$key.berat" => 'Lepaskan referensi kelompok upah sebelum mengubah periode, jenis, berat atau blok.']);
                    }
                    if (isset($nota['foto'])) {
                        $path = $nota['foto']->store('nota', 'local');
                        if (! $path) {
                            throw ValidationException::withMessages(["$key.foto" => 'Foto gagal disimpan.']);
                        }
                        $uploads[] = $path;
                        $panen->foto = $path;
                    }
                    $panen->fill([
                        'periode_panen_id' => $periode->id, 'blok_kebun_id' => null, 'tanggal' => $nota['tanggal'],
                        'nomor' => $nomor, 'berat' => $berat, 'harga' => $nota['harga'], 'aktual' => $nota['aktual'] ?? null,
                        'rekap' => $rekap, 'catatan' => $nota['catatan'] ?? null,
                    ])->save();
                    $panen->bloks()->sync($pivot);
                    foreach ($nota['kelompok'] ?? [] as $row) {
                        if ($existing || $rekap) {
                            throw ValidationException::withMessages(["$key.kelompok" => 'Tambah kelompok hanya untuk nota transaksi baru.']);
                        }
                        $groups[] = [...$row, 'periode_panen_id' => $periode->id, 'panen_id' => $panen->id, 'blok' => array_keys($pivot), 'berat' => null];
                    }
                }
                if ($groups) {
                    $this->groups->handle($groups);
                }
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($uploads);
            throw $error;
        }
        if ($existing?->foto && $uploads) {
            Storage::disk('local')->delete($existing->foto);
        }

        return to_route('panen.index');
    }

    public function destroy(Panen $panen): RedirectResponse
    {
        $foto = DB::transaction(function () use ($panen): ?string {
            $locked = Panen::lockForUpdate()->findOrFail($panen->id);
            if ($locked->kelompokUpahs()->exists()) {
                throw ValidationException::withMessages(['hapus' => 'Nota masih digunakan kelompok upah.']);
            }
            $locked->delete();

            return $locked->foto;
        });
        if ($foto) {
            Storage::disk('local')->delete($foto);
        }

        return to_route('panen.index');
    }
}
