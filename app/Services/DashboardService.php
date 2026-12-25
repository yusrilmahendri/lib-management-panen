<?php

namespace App\Services;

use App\Models\BiayaOperasional;
use App\Models\BlokKebun;
use App\Models\DetailUpah;
use App\Models\Panen;
use App\Models\Pekerja;
use App\Models\PeriodePanen;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class DashboardService
{
    /**
     * @param array{periode?:string,mulai?:?string,akhir?:?string,blok?:list<int|string>} $filters
     * @return array<string,mixed>
     */
    public function report(array $filters):array
    {
        $periods=PeriodePanen::orderBy('tanggal_mulai')->orderBy('id')->get(['id','nama','tanggal_mulai','tanggal_selesai']);
        $labels=$periods->mapWithKeys(fn(PeriodePanen $p):array=>[$p->id=>$p->nama??$p->tanggal_mulai->format('d/m/Y')]);
        $blocks=BlokKebun::orderBy('nama')->pluck('nama','id');
        $ids=array_map('intval',$filters['blok']??[]);
        $mode=$filters['periode']??'terbaru';
        $id=$mode==='terbaru'?$periods->last()?->id:(int)$mode;
        if($mode!=='semua' && $mode!=='terbaru' && !$labels->has($id)){
            throw ValidationException::withMessages(['periode'=>'Periode tidak ditemukan.']);
        }
        $start=$filters['mulai']??null;
        $end=$filters['akhir']??null;
        $active=$mode==='semua' ? $periods->filter(fn(PeriodePanen $p):bool=>
            (!$end||$p->tanggal_mulai->toDateString()<=$end) && (!$start||!$p->tanggal_selesai||$p->tanggal_selesai->toDateString()>=$start)
        )->modelKeys() : ($id?[$id]:[]);
        $position=array_search($id,$periods->modelKeys(),true);
        $previousId=$mode!=='semua' && $position!==false && $position>0 ? $periods[$position-1]->id:null;
        $scope=$previousId?[...$active,$previousId]:$active;
        $rows=collect();
        $excluded=0;
        $range=static function($builder,string $column='tanggal')use($start,$end):void{
            if($start){
                $builder->where($column,'>=',$start);
            }
            if($end){
                $builder->where($column,'<=',$end);
            }
        };
        $notes=Panen::transaksi()->whereIn('periode_panen_id',$scope)->with('bloks:id,nama');
        $range($notes);
        if($ids){
            $notes->where(fn($q)=>$q->whereIn('blok_kebun_id',$ids)->orWhereHas('bloks',fn($query)=>$query->whereIn('blok_kebun.id',$ids)));
        }
        foreach($notes->orderBy('tanggal')->orderBy('id')->get(['id','blok_kebun_id','periode_panen_id','tanggal','berat','harga','aktual','nomor']) as $note){
            $all=$note->alokasi();
            if(!$all && $note->blok_kebun_id){
                $all[$note->blok_kebun_id]=['nama'=>$blocks[$note->blok_kebun_id],'berat'=>(float)$note->berat,'pendapatan'=>$note->aktual];
            }
            $selected=$ids?array_intersect_key($all,array_flip($ids)):$all;
            $partial=count($selected)!==count($all);
            $weight=$partial?$this->allocated($selected,'berat'):(float)$note->berat;
            $amount=$partial?$this->allocated($selected,'pendapatan'):($note->aktual===null?null:(float)$note->aktual);
            if($partial && ($weight===null||($amount===null && $note->aktual!==null)) && in_array($note->periode_panen_id,$active,true)){
                $excluded++;
            }
            $rows->push([
                'type'=>'nota','id'=>$note->id,'period'=>$note->periode_panen_id,'date'=>$note->tanggal,
                'label'=>$note->nomor??'Nota #'.$note->id,'blocks'=>array_keys($selected),'parts'=>$selected,
                'weight'=>$weight,'amount'=>$amount,'price'=>$note->harga,'confirmed'=>$note->aktual!==null,
                'combined'=>!$selected || in_array(null,array_column($selected,'berat'),true),
            ]);
        }

        $wages=DetailUpah::whereIn('periode_panen_id',$scope)->with(['pekerja:id,nama','kelompok.bloks:id,nama']);
        if($start||$end){
            $wages->whereHas('kelompok',fn($query)=>$range($query));
        }
        foreach($wages->orderBy('id')->get() as $wage){
            $group=$wage->kelompok;
            $groupBlocks=$group?->bloks->modelKeys()??[];
            if($ids && (!$groupBlocks||array_diff($groupBlocks,$ids))){
                if((!$groupBlocks||array_intersect($ids,$groupBlocks)) && in_array($wage->periode_panen_id,$active,true)){
                    $excluded++;
                }
                continue;
            }
            $rows->push([
                'type'=>'upah','id'=>$wage->id,'period'=>$wage->periode_panen_id,'date'=>$group?->tanggal,
                'label'=>$wage->pekerja->nama??'Pekerja #'.$wage->pekerja_id,'worker'=>$wage->pekerja_id,
                'blocks'=>$groupBlocks,'method'=>$wage->metode_pembayaran,'amount'=>(float)$wage->total_upah,
                'hours'=>(float)$wage->jumlah_jam,'days'=>$wage->hari_kerja,'note'=>$group?->panen_id,'group'=>$group?->id,
            ]);
        }
        $costs=BiayaOperasional::whereIn('periode_panen_id',$scope);
        $range($costs);
        foreach($costs->orderBy('id')->get() as $cost){
            if($ids && !in_array($cost->blok_kebun_id,$ids,true)){
                if(!$cost->blok_kebun_id && in_array($cost->periode_panen_id,$active,true)){
                    $excluded++;
                }
                continue;
            }
            $rows->push([
                'type'=>'biaya','id'=>$cost->id,'period'=>$cost->periode_panen_id,'date'=>$cost->tanggal,
                'label'=>$cost->kategori,'blocks'=>$cost->blok_kebun_id?[$cost->blok_kebun_id]:[],'amount'=>(float)$cost->jumlah,
            ]);
        }
        $byPeriod=$rows->groupBy('period');
        $current=$previousId?$rows->where('period','!=',$previousId)->values():$rows;
        $previous=$previousId?$byPeriod->get($previousId):null;
        $baseline=$previous && $current->isNotEmpty()?['name'=>$labels[$previousId],...$this->metrics($previous)]:null;
        $summary=$this->metrics($current);
        $blockChanges=[];
        if($previous && $baseline){
            $old=collect($this->production($previous->where('type','nota')))->keyBy('id');
            foreach($this->production($current->where('type','nota')) as $block){
                $base=$old->get($block['id'])['weight']??null;
                if($block['id'] && $base>0 && $block['weight']!==null){
                    $blockChanges[]=['name'=>$block['name'],'percent'=>round(($block['weight']-$base)*100/$base,2)];
                }
            }
        }
        $changes=[];
        foreach($summary as $metric=>$value){
            $before=$baseline[$metric]??null;
            $changes[$metric]=is_numeric($before) && $before!=0 && $value!==null?round(($value-$before)*100/abs($before),2):null;
        }
        $notes=$current->where('type','nota');
        $wages=$current->where('type','upah');
        $workers=$wages->groupBy('worker')->map(fn(Collection $items,int $id):array=>[
            'id'=>$id,'name'=>$items->first()['label'],'hours'=>round($items->sum('hours'),2),
            'days'=>$items->pluck('date')->filter()->unique()->count()+$items->whereNull('date')->sum('days')?:null,
            'amount'=>round($items->sum('amount'),2),
        ])->sortByDesc('amount')->values();
        $categories=$current->where('type','biaya')->groupBy('label')->map(fn(Collection $items,$key):array=>[
            'name'=>(string)$key,'amount'=>round($items->sum('amount'),2),'type'=>'biaya',
        ])->values();
        if($wages->isNotEmpty()){
            $categories->push(['name'=>'Upah pekerja','amount'=>$summary['totalUpah'],'type'=>'upah']);
        }
        $trend=collect($active)->map(fn(int $key):array=>[
            'id'=>$key,'name'=>$labels[$key],...$this->metrics($byPeriod->get($key,collect())),
        ]);
        $daily=$notes->whereNotNull('date')->groupBy('date')->map(function(Collection $items,string $date):array{
            $sold=$items->whereNotNull('amount');
            return ['date'=>$date,'totalPanenKg'=>$items->whereNotNull('weight')->isEmpty()?null:round($items->sum('weight'),2),
                'harga'=>$this->ratio($sold->sum('amount'),$sold->sum('weight'))];
        })->values();

        return [
            'filters'=>['periode'=>$mode,'mulai'=>$start,'akhir'=>$end,'blok'=>$ids],
            'periods'=>$labels->map(fn(string $nama,int $id):array=>compact('id','nama'))->reverse()->values(),
            'blocks'=>$blocks->map(fn(string $nama,int $id):array=>compact('id','nama'))->values(),
            'summary'=>[...$summary,'totalBlokKebun'=>$blocks->count(),'totalPekerja'=>Pekerja::count(),'totalPeriodePanen'=>$periods->count()],
            'previous'=>$baseline,'blockChanges'=>$blockChanges,'changes'=>$changes,
            'trend'=>$trend,'daily'=>$daily,'workers'=>$workers,'categories'=>$categories->sortByDesc('amount')->values(),
            'production'=>$this->production($notes),'excluded'=>$excluded,
            'methods'=>$wages->groupBy('method')->map(fn(Collection $items):float=>round($items->sum('amount'),2)),
            'transactions'=>$current->sortByDesc('date')->values(),
            'undatedExcluded'=>($start||$end)?Panen::transaksi()->whereIn('periode_panen_id',$active)->whereNull('tanggal')->count()
                + DetailUpah::whereIn('periode_panen_id',$active)->whereNull('kelompok_upah_id')->count()
                + BiayaOperasional::whereIn('periode_panen_id',$active)->whereNull('tanggal')->count():0,
        ];
    }

    /** @param array<int,array<string,mixed>> $parts */
    private function allocated(array $parts,string $key):?float
    {
        $values=array_column($parts,$key);
        return !$values || in_array(null,$values,true)?null:round(array_sum($values),2);
    }

    /**
     * @param Collection<int,array<string,mixed>> $notes
     * @return list<array{id:int,name:string,weight:?float}>
     */
    private function production(Collection $notes):array
    {
        $result=[];
        foreach($notes as $note){
            if($note['combined']){
                $result[0]??=['id'=>0,'name'=>'Gabungan / belum teralokasi','weight'=>null];
                if($note['weight']!==null){
                    $result[0]['weight']=round($result[0]['weight']+$note['weight'],2);
                }
                continue;
            }
            foreach($note['parts'] as $id=>$part){
                $result[$id]??=['id'=>$id,'name'=>$part['nama'],'weight'=>0];
                $result[$id]['weight']=round($result[$id]['weight']+$part['berat'],2);
            }
        }
        return array_values($result);
    }

    /**
     * @param Collection<int,array<string,mixed>> $rows
     * @return array<string,float|int|null>
     */
    private function metrics(Collection $rows):array
    {
        $notes=$rows->where('type','nota');
        $sold=$notes->whereNotNull('amount');
        $wages=$rows->where('type','upah');
        $weight=round($notes->sum('weight'),2);
        $income=round($sold->sum('amount'),2);
        $pay=round($wages->sum('amount'),2);
        $cost=round($rows->where('type','biaya')->sum('amount'),2);
        $expenses=round($pay+$cost,2);
        $profit=round($income-$expenses,2);
        $dated=$notes->whereNotNull('date');
        $days=$dated->pluck('date')->unique()->count();
        $weights=$notes->whereNotNull('weight')->pluck('weight','id');
        $linked=$wages->where('method','jam')->filter(fn(array $wage):bool=>isset($weights[$wage['note']]));
        $linkedWeight=$weights->only($linked->pluck('note')->all())->sum();
        return [
            'totalPanenKg'=>$notes->isNotEmpty() && $notes->whereNotNull('weight')->isEmpty()?null:$weight,'pendapatan'=>$income,'totalDetailUpah'=>$pay,'totalUpah'=>$pay,
            'totalBiayaOperasional'=>$cost,'totalBiaya'=>$expenses,'laba'=>$profit,
            'margin'=>$this->ratio($profit*100,$income),'harga'=>$this->ratio($income,$sold->sum('weight')),
            'blokPanen'=>$notes->pluck('blocks')->flatten()->unique()->count(),'pekerjaAktif'=>$wages->pluck('worker')->unique()->count(),
            'hari'=>$days,'nota'=>$notes->count(),'rataHarian'=>$dated->whereNull('weight')->isNotEmpty()?null:$this->ratio($dated->sum('weight'),$days),
            'upahKg'=>$this->ratio($pay,$weight),'operasionalKg'=>$this->ratio($cost,$weight),
            'biayaKg'=>$this->ratio($expenses,$weight),'labaKg'=>$this->ratio($profit,$weight),
            'produktivitas'=>$this->ratio($linkedWeight,$linked->sum('hours')),
            'pending'=>$notes->where('confirmed',false)->count(),'tanpaTanggal'=>$rows->whereNull('date')->count(),
        ];
    }

    private function ratio(float $numerator,float $denominator):?float
    {
        return $denominator>0?round($numerator/$denominator,2):null;
    }
}
