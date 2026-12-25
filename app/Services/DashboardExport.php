<?php
namespace App\Services;

use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardExport
{
    /** @param array<string,mixed> $data */
    public function download(array $data,string $report,string $format):StreamedResponse
    {
        $filters=$data['filters'];
        $blocks=$data['blocks']->pluck('nama','id');
        $periods=$data['periods']->pluck('nama','id');
        $scope=implode(' · ',[
            $filters['periode']==='semua'?'Semua periode':($data['trend']->first()['name']??'Tanpa periode'),
            ($filters['mulai']??'Awal').' – '.($filters['akhir']??'Akhir'),
            $filters['blok']?$blocks->only($filters['blok'])->implode(', '):'Semua blok',
        ]);
        $warning=$data['undatedExcluded'].' transaksi tanpa tanggal dikecualikan. '.$data['excluded'].' transaksi tidak teralokasi penuh. '.$data['summary']['pending'].' nota belum dikonfirmasi. Upah dihitung sekali, status pembayaran tidak tersedia.';
        $transactions=$data['transactions']->where('type',$report);
        [$title,$headings,$rows]=match($report){
            'periode'=>['Periode panen',['Periode','Nota','Hari panen','Blok','Pekerja','Produksi (kg)','Harga (Rp/kg)'],
                $data['trend']->map(fn($r)=>[$r['name'],$r['nota'],$r['hari'],$r['blokPanen'],$r['pekerjaAktif'],$r['totalPanenKg'],$r['harga']])],
            'produksi'=>['Produksi per blok',['Blok','Berat (kg)'],$data['production']?array_map(fn($r)=>[$r['name'],$r['weight']],$data['production']):[]],
            'nota'=>['Nota penjualan',['Periode','Tanggal','Nota','Blok','Berat (kg)','Harga (Rp/kg)','Aktual (Rp)','Status'],
                $transactions->map(fn($r)=>[$periods[$r['period']],$r['date'],$r['label'],$blocks->only($r['blocks'])->implode(', '),$r['weight'],$r['price']===null?null:(float)$r['price'],$r['amount'],!$r['confirmed']?'Belum dikonfirmasi':($r['amount']===null?'Belum teralokasi':'Dikonfirmasi')])],
            'upah'=>['Rekap upah pekerja',['ID','Pekerja','Hari','Jam','Upah (Rp)'],
                $data['workers']->map(fn($r)=>[$r['id'],$r['name'],$r['days'],$r['hours'],$r['amount']])],
            'biaya'=>['Biaya operasional',['Periode','Tanggal','Blok','Kategori','Biaya (Rp)'],
                $transactions->map(fn($r)=>[$periods[$r['period']],$r['date'],$blocks->only($r['blocks'])->implode(', ')?:'Umum',$r['label'],$r['amount']])],
            'laba'=>['Laba rugi operasional',['Periode','Pendapatan (Rp)','Upah (Rp)','Operasional (Rp)','Pengeluaran (Rp)','Laba (Rp)','Margin (%)'],
                $data['trend']->map(fn($r)=>[$r['name'],$r['pendapatan'],$r['totalUpah'],$r['totalBiayaOperasional'],$r['totalBiaya'],$r['laba'],$r['margin']])],
            default=>abort(404),
        };
        /** @var list<list<float|int|string|null>>|\Illuminate\Support\Collection<int,list<float|int|string|null>> $rows */
        $rows=collect($rows)->values();
        $s=$data['summary'];
        if($report==='laba' && $rows->count()>1){
            $rows->push(['Total',$s['pendapatan'],$s['totalUpah'],$s['totalBiayaOperasional'],$s['totalBiaya'],$s['laba'],$s['margin']]);
        }
        $mime=$format==='pdf'?'application/pdf':'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        return response()->streamDownload(function()use($title,$scope,$warning,$headings,$rows,$format):void{
            if($format==='pdf'){
                $pdf=new Dompdf;
                $pdf->setPaper('A4','landscape');
                $pdf->loadHtml(view('dashboard-export',compact('title','scope','warning','headings','rows'))->render(),'UTF-8');
                $pdf->render();
                echo $pdf->output();
                return;
            }
            $book=new Spreadsheet;
            $sheet=$book->getActiveSheet();
            $sheet->setTitle($title);
            $last=chr(64+count($headings));
            foreach([$title,$scope,$warning] as $index=>$line){
                $row=$index+1;
                $sheet->mergeCells("A$row:$last$row")->setCellValueExplicit("A$row",$line,DataType::TYPE_STRING);
                $sheet->getRowDimension($row)->setRowHeight(32);
                $sheet->getStyle("A$row")->getAlignment()->setWrapText(true);
            }
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
            $sheet->fromArray($headings,null,'A4');
            $sheet->getStyle("A4:{$last}4")->getFont()->setBold(true)->getColor()->setRGB('126444');
            foreach($headings as $i=>$heading){
                $sheet->getColumnDimension(chr(65+$i))->setWidth(24);
            }
            foreach($rows as $index=>$values){
                foreach($values as $i=>$value){
                    if($value===null){continue;}
                    $cell=chr(65+$i).($index+5);
                    $sheet->setCellValueExplicit($cell,$value,is_string($value)?DataType::TYPE_STRING:DataType::TYPE_NUMERIC);
                    if(is_float($value)){
                        $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('#,##0.00');
                    }
                }
            }
            $sheet->freezePane('A5');
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        },"panen-$report.$format",['Content-Type'=>$mime,'Cache-Control'=>'private, no-store']);
    }
}
