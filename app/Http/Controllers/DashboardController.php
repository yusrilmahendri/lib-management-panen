<?php

namespace App\Http\Controllers;

use App\Models\BiayaOperasional;
use App\Models\BlokKebun;
use App\Models\DetailUpah;
use App\Models\Panen;
use App\Models\Pekerja;
use App\Models\PerhitunganUpah;
use App\Models\PeriodePanen;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        // Gather summary statistics for the dashboard
        $summary = [
            'totalBlokKebun' => BlokKebun::count(),
            'totalPekerja' => Pekerja::count(),
            'totalPeriodePanen' => PeriodePanen::count(),
            'totalPanenKg' => Panen::sum('berat'),
            'totalDetailUpah' => DetailUpah::sum('upah_harian'),
            'totalBiayaOperasional' => BiayaOperasional::sum('jumlah'),
            'totalUpah' => PerhitunganUpah::sum('total_biaya'),
        ];

        return Inertia::render('Dashboard/Index', [
            'summary' => $summary,
        ]);
    }
}
