<?php

namespace App\Http\Controllers;

use App\Services\DashboardExport;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard){}

    public function index(Request $request):Response
    {
        return Inertia::render('Dashboard/Index',$this->data($request));
    }

    public function download(Request $request,string $report,string $format,DashboardExport $export):StreamedResponse
    {
        return $export->download($this->data($request),$report,$format);
    }

    /** @return array<string,mixed> */
    private function data(Request $request):array
    {
        $filters=$request->validate([
            'periode'=>['sometimes','regex:/^(terbaru|semua|[1-9][0-9]*)$/'],
            'mulai'=>'nullable|date_format:Y-m-d',
            'akhir'=>['nullable','date_format:Y-m-d',...($request->filled('mulai')?['after_or_equal:mulai']:[])],
            'blok'=>'sometimes|array|list|exists:blok_kebun,id',
            'blok.*'=>'integer|distinct',
        ],['akhir.after_or_equal'=>'Tanggal akhir harus sama atau sesudah tanggal mulai.']);
        return $this->dashboard->report($filters);
    }
}
