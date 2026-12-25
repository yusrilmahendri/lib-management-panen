<?php

namespace App\Http\Controllers;

use App\Models\BiayaOperasional;
use App\Models\BlokKebun;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use App\Models\PeriodePanen;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BiayaOperasionalController extends Controller
{
    public function index():Response
    {
        $biayas = BiayaOperasional::with('periodePanen')
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('BiayaOperasional/Index', ['biayas' => $biayas]);
    }

    public function create():Response
    {
        return $this->form();
    }

    public function edit(BiayaOperasional $biayaOperasional):Response
    {
        return $this->form($biayaOperasional);
    }

    private function form(?BiayaOperasional $biaya=null):Response
    {
        return Inertia::render('BiayaOperasional/Create',[
            'biaya'=>$biaya,
            'periodePanens'=>PeriodePanen::latest('tanggal_mulai')->get(),
            'bloks'=>BlokKebun::orderBy('nama')->get(['id','nama']),
            'kategoriOptions'=>array_values(array_unique(['bensin','kue','loader','lain-lain',...($biaya?[$biaya->kategori]:[])])),
        ]);
    }

    public function store(Request $request):RedirectResponse
    {
        return $this->save($request,new BiayaOperasional);
    }

    public function update(Request $request,BiayaOperasional $biayaOperasional):RedirectResponse
    {
        return $this->save($request,$biayaOperasional);
    }

    private function save(Request $request,BiayaOperasional $biaya):RedirectResponse
    {
        $data=$request->validate([
            'periode_panen_id'=>'required|integer|exists:periode_panen,id',
            'tanggal'=>'nullable|date_format:Y-m-d',
            'blok_kebun_id'=>'nullable|integer|exists:blok_kebun,id',
            'kategori'=>'required|string|max:100',
            'jumlah'=>'required|decimal:0,2|min:0|max:9999999999999',
        ]);
        if(isset($data['tanggal'])){
            PeriodePanen::findOrFail((int)$data['periode_panen_id'])->validasiTanggal($data['tanggal'],'tanggal');
        }
        $biaya->fill($data)->save();
        return to_route('biaya-operasional.index');
    }

    public function destroy(BiayaOperasional $biayaOperasional):RedirectResponse
    {
        $biayaOperasional->delete();

        return redirect()->route('biaya-operasional.index');
    }
}
