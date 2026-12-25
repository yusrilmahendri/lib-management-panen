import type {Pilihan} from './utils';
export type Filters={periode:string;mulai:string|null;akhir:string|null;blok:number[]};
export type Metrics={
 totalPanenKg:number|null;pendapatan:number;totalDetailUpah:number;totalUpah:number;totalBiayaOperasional:number;totalBiaya:number;laba:number;
 margin:number|null;harga:number|null;blokPanen:number;pekerjaAktif:number;hari:number;nota:number;rataHarian:number|null;
 upahKg:number|null;operasionalKg:number|null;biayaKg:number|null;labaKg:number|null;produktivitas:number|null;pending:number;tanpaTanggal:number;
};
export type Kind='nota'|'upah'|'biaya'|'semua'|'pengeluaran';
export type Transaction={
 id:number;period:number;type:'nota'|'upah'|'biaya';date:string|null;label:string;blocks:number[];weight?:number|null;amount:number|null;confirmed?:boolean;price?:string|null;combined?:boolean;
 worker?:number;hours?:number;method?:string;group?:number|null;note?:number|null;parts?:Record<number,{berat:number|null;pendapatan:number|null}>;
};
export type Report={
 filters:Filters;periods:Pilihan[];blocks:Pilihan[];
 summary:Metrics&{totalBlokKebun:number;totalPekerja:number;totalPeriodePanen:number};
 previous:(Metrics&{name:string})|null;changes:Record<keyof Metrics,number|null>;
 trend:(Metrics&{id:number;name:string})[];daily:(Pick<Metrics,'totalPanenKg'|'harga'>&{date:string})[];blockChanges:{name:string;percent:number}[];
 production:{id:number;name:string;weight:number|null}[];
 categories:{name:string;amount:number;type:'upah'|'biaya'}[];
 workers:{id:number;name:string;days:number|null;hours:number;amount:number}[];
 methods:Record<string,number>;excluded:number;undatedExcluded:number;transactions:Transaction[];
};
type Card={key:keyof Metrics;name:string;kind:Kind;unit:string;cost?:boolean};
export const groups:{title:string;cards:Card[]}[]=[
{title:'Keuangan',cards:[
{key:'pendapatan',name:'Pendapatan terkonfirmasi',unit:'Rp',kind:'nota'},
{key:'totalBiaya',name:'Total pengeluaran',unit:'Rp',kind:'pengeluaran',cost:true},
{key:'laba',name:'Laba bersih operasional',unit:'Rp',kind:'semua'},
{key:'margin',name:'Margin operasional',unit:'%',kind:'semua'},
{key:'totalDetailUpah',name:'Upah tercatat',unit:'Rp',kind:'upah',cost:true},
{key:'totalUpah',name:'Upah aktual',unit:'Rp',kind:'upah',cost:true},
{key:'totalBiayaOperasional',name:'Biaya operasional',unit:'Rp',kind:'biaya',cost:true},
{key:'harga',name:'Harga jual tertimbang',unit:'Rp/kg',kind:'nota'},
]},
{title:'Operasional',cards:[
{key:'totalPanenKg',name:'Total produksi',unit:'kg',kind:'nota'},
{key:'blokPanen',name:'Blok dipanen',unit:'blok',kind:'nota'},
{key:'pekerjaAktif',name:'Pekerja terlibat',unit:'orang',kind:'upah'},
{key:'hari',name:'Hari panen',unit:'hari',kind:'nota'},
{key:'nota',name:'Nota penjualan',unit:'nota',kind:'nota'},
{key:'rataHarian',name:'Produksi harian',unit:'kg/hari',kind:'nota'},
]},
{title:'Efisiensi',cards:[
{key:'upahKg',name:'Biaya upah',unit:'Rp/kg',kind:'upah',cost:true},
{key:'operasionalKg',name:'Biaya operasional',unit:'Rp/kg',kind:'biaya',cost:true},
{key:'biayaKg',name:'Total biaya',unit:'Rp/kg',kind:'pengeluaran',cost:true},
{key:'labaKg',name:'Laba',unit:'Rp/kg',kind:'semua'},
{key:'produktivitas',name:'Produksi per jam kerja',unit:'kg/jam',kind:'upah'},
]}];
