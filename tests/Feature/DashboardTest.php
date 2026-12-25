<?php

use App\Models\BlokKebun;
use App\Models\Panen;
use App\Models\Pekerja;
use App\Models\PeriodePanen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

uses(RefreshDatabase::class);

beforeEach(function():void{
    $this->withoutVite();
    $this->old=PeriodePanen::create(['tanggal_mulai'=>'2026-01-01','tanggal_selesai'=>'2026-01-31','nama'=>'Januari','metode_pembayaran'=>'kg']);
    $this->latest=PeriodePanen::create(['tanggal_mulai'=>'2026-02-01','nama'=>'Februari','metode_pembayaran'=>'kg']);
    $this->a=BlokKebun::create(['nama'=>'A'])->id;
    $this->b=BlokKebun::create(['nama'=>'B'])->id;
    $this->sale=['tanggal'=>'2026-02-02','nomor'=>'F1','mode'=>'gabungan','blok'=>[['id'=>$this->a],['id'=>$this->b]],'berat'=>115,'harga'=>3000,'aktual'=>345000];
});

it('uses the latest period, compares distinct harvests and handles empty denominators',function():void{
    $this->get(route('dashboard'))->assertInertia(fn(Assert $p)=>$p->where('summary.margin',null)->where('summary.biayaKg',null)->where('previous',null));
    $this->post(route('panen.store'),['periode_panen_id'=>$this->old->id,'nota'=>[[...$this->sale,'tanggal'=>'2026-01-05','berat'=>100,'aktual'=>250000]]])->assertSessionHasNoErrors();
    $this->post(route('panen.store'),['periode_panen_id'=>$this->latest->id,'nota'=>[$this->sale,[...$this->sale,'nomor'=>'R','rekap'=>true]]])->assertSessionHasNoErrors();
    $this->get(route('dashboard'))->assertInertia(fn(Assert $p)=>$p->where('changes.totalPanenKg',15)->where('summary.totalPanenKg',115)->where('summary.harga',3000)->where('summary.blokPanen',2)->where('summary.nota',1)->where('production.0.id',0)->where('summary.pendapatan',345000));
    $this->get(route('dashboard',['periode'=>'semua']))->assertInertia(fn(Assert $p)=>$p->has('trend',2)->where('summary.totalPanenKg',215)->where('summary.harga',2767.44));
    $this->get(route('dashboard',['periode'=>'semua','akhir'=>'2026-01-31']))->assertInertia(fn(Assert $p)=>$p->where('summary.totalPanenKg',100)->has('trend',1));
});

it('filters split weights and excludes shared allocations and unconfirmed sales from price',function():void{
    $split=[...$this->sale,'nomor'=>'F2','mode'=>'blok','blok'=>[['id'=>$this->a,'berat'=>35],['id'=>$this->b,'berat'=>15]],'aktual'=>150000];
    $this->post(route('panen.store'),['periode_panen_id'=>$this->latest->id,'nota'=>[$this->sale,$split,[...$split,'nomor'=>'F3','aktual'=>null]]])->assertSessionHasNoErrors();
    $this->get(route('dashboard',['blok'=>[$this->a]]))->assertInertia(fn(Assert $p)=>$p->where('summary.totalPanenKg',70)->where('summary.pendapatan',105000)->where('summary.harga',3000)->where('excluded',1)->where('summary.pending',1));
    $this->get(route('dashboard',['blok'=>[$this->a,$this->b]]))->assertInertia(fn(Assert $p)=>$p->where('summary.totalPanenKg',215)->where('summary.pendapatan',495000)->where('excluded',0));
});

it('refreshes expenses after CRUD and counts each hourly group once regardless of simulations',function():void{
    $period=$this->latest->id;
    $workers=collect(['Ani','Bari'])->map(fn(string $nama):array=>['id'=>Pekerja::create(['nama'=>$nama])->id])->all();
    Pekerja::create(['nama'=>'Cici']);
    $group=['tanggal'=>'2026-02-02','metode'=>'jam','jam'=>2,'tarif'=>10000,'anggota'=>$workers];
    $this->post(route('panen.store'),['periode_panen_id'=>$period,'nota'=>[[...$this->sale,'kelompok'=>[$group]]]])->assertSessionHasNoErrors();
    $this->post(route('perhitungan-upah.store'),['periode_panen_id'=>$period,'metode_pembayaran'=>'jam'])->assertSessionHasNoErrors();
    $cost=['periode_panen_id'=>$period,'kategori'=>'Bensin','jumlah'=>6000,'tanggal'=>'2026-02-02','blok_kebun_id'=>$this->a];
    $this->post(route('biaya-operasional.store'),$cost)->assertSessionHasNoErrors();
    $this->get(route('dashboard'))->assertInertia(fn(Assert $p)=>$p->where('summary.totalPekerja',3)->where('summary.pekerjaAktif',2)->where('summary.totalUpah',40000)->where('summary.totalBiaya',46000)->where('summary.laba',299000)->where('summary.margin',86.67)->where('summary.biayaKg',400)->where('summary.produktivitas',28.75)->where('workers.0.days',1));
    $id=$this->latest->biayaOperasionals()->sole()->id;
    $this->put(route('biaya-operasional.update',$id),[...$cost,'jumlah'=>9000])->assertSessionHasNoErrors();
    $this->get(route('dashboard',['blok'=>[$this->a]]))->assertInertia(fn(Assert $p)=>$p->where('summary.totalBiaya',9000)->where('summary.totalUpah',0));
    $this->delete(route('biaya-operasional.destroy',$id))->assertSessionHasNoErrors();
    $this->get(route('dashboard'))->assertInertia(fn(Assert $p)=>$p->where('summary.totalBiaya',40000));
    $this->get(route('dashboard',['mulai'=>'2026-02-03']))->assertInertia(fn(Assert $p)=>$p->has('transactions',0));
});

it('exports each filtered report in Excel and PDF',function(string $report):void{
    $this->post(route('panen.store'),['periode_panen_id'=>$this->latest->id,'nota'=>[$this->sale]])->assertSessionHasNoErrors();
    $options=['report'=>$report,'periode'=>$this->old->id];
    $excel=$this->get(route('dashboard.download',[...$options,'format'=>'xlsx']))->assertDownload("panen-$report.xlsx")->streamedContent();
    expect($excel)->toStartWith('PK');
    $file=tmpfile();
    fwrite($file,$excel);
    $sheet=(new Xlsx)->load(stream_get_meta_data($file)['uri'])->getActiveSheet();
    expect($sheet->getCell('A2')->getValue())->toContain('Januari');
    if($report==='nota'){
        expect($sheet->getHighestDataRow())->toBe(4);
    }
    fclose($file);
    $pdf=$this->get(route('dashboard.download',[...$options,'format'=>'pdf']))->assertDownload("panen-$report.pdf")->streamedContent();
    expect($pdf)->toStartWith('%PDF-');
})->with(['periode','produksi','nota','upah','biaya','laba']);

it('keeps period-wide costs distinct from unknown dates and unallocated production',function():void{
    $payload=['periode_panen_id'=>$this->latest->id,'nota'=>[$this->sale]];
    $this->post(route('panen.store'),$payload)->assertSessionHasNoErrors();
    $this->post(route('biaya-operasional.store'),['periode_panen_id'=>$this->latest->id,'kategori'=>'Umum','jumlah'=>2500])->assertSessionHasNoErrors();
    $this->get(route('dashboard',['blok'=>[$this->a]]))->assertInertia(fn(Assert $p)=>$p->where('summary.totalPanenKg',null)->where('summary.biayaKg',null)->where('excluded',2));
    $this->get(route('dashboard',['mulai'=>'2026-02-01']))->assertInertia(fn(Assert $p)=>$p->where('undatedExcluded',1)->where('summary.totalBiaya',0));
    $this->get(route('dashboard'))->assertInertia(fn(Assert $p)=>$p->where('summary.totalBiaya',2500));
    $sale=Panen::sole();
    $this->put(route('panen.update',$sale),[...$payload,'nota'=>[[...$this->sale,'aktual'=>300000]]])->assertSessionHasNoErrors();
    $this->get(route('dashboard'))->assertInertia(fn(Assert $p)=>$p->where('summary.laba',297500));
    $this->delete(route('panen.destroy',$sale))->assertSessionHasNoErrors();
    $this->get(route('dashboard'))->assertInertia(fn(Assert $p)=>$p->where('summary.laba',-2500)->where('summary.margin',null)->where('summary.nota',0));
});

it('exports filtered numeric sales and preserves text references as literal Excel cells',function():void{
    $this->post(route('panen.store'),['periode_panen_id'=>$this->latest->id,'nota'=>[[...$this->sale,'nomor'=>'=1+2']]])->assertSessionHasNoErrors();
    $response=$this->get(route('dashboard.download',['report'=>'nota','format'=>'xlsx','blok'=>[$this->a,$this->b]]))->assertOk();
    $file=tmpfile();
    fwrite($file,$response->streamedContent());
    $sheet=(new Xlsx)->load(stream_get_meta_data($file)['uri'])->getActiveSheet();
    expect($sheet->getCell('C5')->getDataType())->toBe('s');
    expect($sheet->getCell('G5')->getValue())->toEqual(345000);
    fclose($file);
});

it('validates date ranges, duplicate blocks and unsupported export paths',function():void{
    $this->getJson(route('dashboard',['mulai'=>'2026-02-01','akhir'=>'2026-01-01','blok'=>[$this->a,$this->a]]))->assertUnprocessable()->assertJsonValidationErrors(['akhir','blok.0']);
    $this->get(route('dashboard.download',['report'=>'nota','format'=>'txt']))->assertNotFound();
});
