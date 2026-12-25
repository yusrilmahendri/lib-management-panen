<?php

namespace App\Http;

use App\Models\DetailUpah;
use App\Models\KelompokUpah;
use App\Models\PeriodePanen;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SimpanKelompokUpah
{
    public function handle(mixed $groups, ?DetailUpah $editing = null): void
    {
        $rows = Validator::make(['kelompok' => $groups], [
            'kelompok' => 'required|array|list|max:'.($editing ? 1 : 50),
            'kelompok.*.periode_panen_id' => 'required|integer|exists:periode_panen,id',
            'kelompok.*.tanggal' => 'required|date_format:Y-m-d',
            'kelompok.*.tugas' => 'nullable|string|max:100',
            'kelompok.*.metode' => 'required|in:kg,jam',
            'kelompok.*.panen_id' => 'nullable|integer|exists:panen,id',
            'kelompok.*.blok' => 'required|array|list',
            'kelompok.*.blok.*' => 'required|integer|exists:blok_kebun,id',
            'kelompok.*.tarif' => 'required|decimal:0,2|min:0|max:99999999',
            'kelompok.*.berat' => 'nullable|decimal:0,2|min:0.01|max:99999999',
            'kelompok.*.jam' => 'required_if:kelompok.*.metode,jam|nullable|decimal:0,2|min:0.01|max:24',
            'kelompok.*.anggota' => 'required|array|list',
            'kelompok.*.anggota.*.id' => 'required|integer|exists:pekerja,id',
            'kelompok.*.anggota.*.bobot' => 'nullable|decimal:0,2|min:0.01|max:999999',
            'kelompok.*.anggota.*.jam' => 'nullable|decimal:0,2|min:0.01|max:24',
            'kelompok.*.anggota.*.tarif' => 'nullable|decimal:0,2|min:0|max:99999999',
        ])->validate()['kelompok'];

        DB::transaction(function () use ($rows, $editing): void {
            $periods = PeriodePanen::whereKey(array_column($rows, 'periode_panen_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($rows as $index => $row) {
                $key = "kelompok.$index";
                $period = $periods->get((int) $row['periode_panen_id']);
                $period->validasiTanggal($row['tanggal'], "$key.tanggal");
                $group = $editing ? KelompokUpah::lockForUpdate()->findOrFail($editing->kelompok_upah_id) : new KelompokUpah;
                $blocks = array_map('intval', $row['blok']);
                sort($blocks);
                $workers = array_map('intval', array_column($row['anggota'], 'id'));
                if (count(array_unique($blocks)) !== count($blocks) || count(array_unique($workers)) !== count($workers)) {
                    throw ValidationException::withMessages([$key => 'Blok atau pekerja berulang dalam kelompok.']);
                }
                $kg = $row['metode'] === 'kg';
                $nota = isset($row['panen_id']) ? $period->panens()->where('rekap', false)->with('bloks')->lockForUpdate()->find((int) $row['panen_id']) : null;
                if (isset($row['panen_id']) && (! $nota || $nota->bloks->pluck('id')->sort()->values()->all() !== $blocks)) {
                    throw ValidationException::withMessages(["$key.panen_id" => 'Periode dan blok harus sesuai dengan nota transaksi.']);
                }
                $weight = $kg ? (float) ($nota->berat ?? $row['berat'] ?? 0) : null;
                if ($kg && (! $weight || $weight * $row['tarif'] > 9999999999999)) {
                    throw ValidationException::withMessages(["$key.berat" => 'Pilih nota atau lengkapi berat dan tarif yang valid.']);
                }
                $group->fill([
                    'periode_panen_id' => $period->id, 'tanggal' => $row['tanggal'], 'panen_id' => $nota?->id,
                    'tugas' => $row['tugas'] ?? null, 'metode' => $row['metode'], 'tarif' => $row['tarif'],
                    'jam' => $kg ? null : $row['jam'], 'berat' => $weight,
                ]);
                $this->rejectDuplicate($group, $blocks, $workers, $key);
                $group->save();
                $group->bloks()->sync($blocks);
                $group->details()->whereNotIn('pekerja_id', $workers)->delete();
                $this->saveWorkers($group, $row['anggota']);
            }
        });
    }

    /** @param list<int> $blocks
     * @param  list<int>  $workers
     */
    private function rejectDuplicate(KelompokUpah $group, array $blocks, array $workers, string $key): void
    {
        $others = KelompokUpah::where('periode_panen_id', $group->periode_panen_id)->where('metode', $group->metode)
            ->when($group->exists, fn ($query) => $query->whereKeyNot($group->id));
        if ($group->metode === 'kg') {
            if ($group->panen_id && (clone $others)->where('panen_id', $group->panen_id)->exists()) {
                throw ValidationException::withMessages(["$key.panen_id" => 'Berat nota sudah digunakan untuk upah kilogram.']);
            }
            $others->where('berat', $group->berat)->when($group->panen_id, fn ($query) => $query->whereNull('panen_id'));
        } else {
            $others->where('tugas', $group->tugas)->whereHas('details', fn ($query) => $query->whereIn('pekerja_id', $workers));
        }
        foreach ($others->where('tanggal', $group->tanggal)->with('bloks')->get() as $other) {
            if ($other->bloks->pluck('id')->sort()->values()->all() === $blocks && ($group->metode === 'kg' || $other->panen_id === $group->panen_id)) {
                throw ValidationException::withMessages([$key => 'Pekerjaan sudah dicatat. Bedakan tugas atau gunakan nota yang berbeda.']);
            }
        }
    }

    /** @param list<array{id:int,bobot?:numeric|null,jam?:numeric|null,tarif?:numeric|null}> $workers */
    private function saveWorkers(KelompokUpah $group, array $workers): void
    {
        $kg = $group->metode === 'kg';
        $units = collect($workers)->sum(fn (array $worker): int => (int) round((float) ($worker['bobot'] ?? 1) * 100));
        $before = 0;
        $total = round($group->berat * $group->tarif, 2);
        foreach ($workers as $worker) {
            $share = (int) round((float) ($worker['bobot'] ?? 1) * 100);
            $hours = $worker['jam'] ?? $group->jam;
            $rate = $worker['tarif'] ?? $group->tarif;
            $amount = $kg ? self::portion($total, $before, $share, $units) : round($hours * $rate, 2);
            $group->details()->updateOrCreate(['pekerja_id' => $worker['id']], [
                'periode_panen_id' => $group->periode_panen_id, 'metode_pembayaran' => $group->metode,
                'hari_kerja' => 0, 'tarif_harian' => 0, 'upah_harian' => $amount, 'total_upah' => $amount,
                'jumlah_kg' => null, 'tarif_per_kg' => $kg ? $group->tarif : null, 'bobot' => $kg ? $share / 100 : null,
                'jumlah_jam' => $kg ? null : $hours, 'tarif_per_jam' => $kg ? null : $rate,
            ]);
            $before += $share;
        }
    }

    /** Selisih pembulatan kumulatif menjaga jumlah semua bagian sama dengan total. */
    public static function portion(float $total, int $before, int $share, int $units): float
    {
        $cents = round($total * 100);

        return (round($cents * ($before + $share) / $units) - round($cents * $before / $units)) / 100;
    }
}
