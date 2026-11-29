<?php

namespace App\Http\Controllers;

use App\Models\DetailUpah;
use Inertia\Inertia;
use Inertia\Response;

class SharedUpahController extends Controller
{
    public function show(DetailUpah $detailUpah): Response
    {
        $detailUpah->load([
            'pekerja:id,nama',
            'periodePanen:id,nama,tanggal_mulai',
        ]);

        $tonasePanen = $detailUpah->periodePanen?->panens()->sum('berat') ?? 0;

        return Inertia::render('DetailUpah/Shared', [
            'pekerja' => $detailUpah->pekerja?->nama,
            'periode' => $detailUpah->periodePanen?->nama
                ?? $detailUpah->periodePanen?->tanggal_mulai?->format('d M Y'),
            'tonasePanen' => (float) $tonasePanen,
            'gaji' => (float) $detailUpah->upah_harian,
        ]);
    }
}
