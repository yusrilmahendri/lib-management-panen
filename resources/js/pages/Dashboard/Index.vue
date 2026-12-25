<script setup lang="ts">
import {Head,Link,router,usePoll} from '@inertiajs/vue3';
import {computed,onMounted,onBeforeUnmount,ref,watch} from 'vue';
import DashboardChart from '@/components/DashboardChart.vue';
import DashboardDetail from '@/components/DashboardDetail.vue';
import PilihBanyak from '@/components/PilihBanyak.vue';
import {index as blokIndex} from '@/routes/blok-kebun';
import {index as pekerjaIndex} from '@/routes/pekerja';
import {index as periodeIndex} from '@/routes/periode-panen';
import {index as panenIndex} from '@/routes/panen';
import {index as upahIndex} from '@/routes/detail-upah';
import {index as biayaIndex} from '@/routes/biaya-operasional';
import {dashboard} from '@/routes';
import {download} from '@/routes/dashboard';
import {index as laporan} from '@/routes/perhitungan-upah';
import {rupiah,formatDate} from '@/lib/utils';
import {groups,type Report,type Filters,type Metrics,type Kind,type Transaction} from '@/lib/dashboard';

const props=defineProps<Report>();
const detail=ref<InstanceType<typeof DashboardDetail>>();
const draft=ref<Filters>({...props.filters,blok:[...props.filters.blok]});
const loading=ref(false);
const error=ref('');
const selectedReport=ref('periode');
const reports={periode:'Rekap periode',produksi:'Produksi per blok',nota:'Nota penjualan',upah:'Upah pekerja',biaya:'Biaya operasional',laba:'Laba rugi'};
const dirty=computed(()=>JSON.stringify(draft.value)!==JSON.stringify(props.filters));
const activeName=computed(()=>props.filters.periode==='semua'?'Semua periode':props.trend[0]?.name??'Belum ada periode');
const numeric=(v:number)=>v.toLocaleString('id-ID',{maximumFractionDigits:2});
function format(value:number|null,unit:string){
if(value===null)return '—';
return unit.startsWith('Rp')?rupiah(value)+unit.slice(2):numeric(value)+' '+unit;
}
function failed(){
error.value='Data gagal dimuat. Angka yang terlihat berasal dari pemuatan terakhir.';
return false;
}
function apply(reset=false){
loading.value=true;
error.value='';
router.get(dashboard.url(),reset?{}:{...draft.value},{
preserveScroll:true,preserveState:true,replace:true,
onSuccess:()=>{draft.value={...props.filters,blok:[...props.filters.blok]};detail.value?.select()},
onError:errors=>{error.value=Object.values(errors).join(' ')},
onNetworkError:failed,onHttpException:failed,onFinish:()=>{loading.value=false},
});
}
const reloadOptions={onNetworkError:failed,onHttpException:failed,onSuccess:()=>{error.value=''}};
function refresh(){if(!loading.value)router.reload(reloadOptions)}
usePoll(60000,reloadOptions);
const stopNavigation=router.on('navigate',event=>{
if(event.detail.page.component==='Dashboard/Index' && (event.detail.type==='history'||event.detail.cached))refresh();
});
onMounted(()=>window.addEventListener('focus',refresh));
onBeforeUnmount(()=>{
stopNavigation();
window.removeEventListener('focus',refresh);
});
watch(()=>JSON.stringify(props.filters),()=>{draft.value={...props.filters,blok:[...props.filters.blok]};detail.value?.select()});
function drill(kind:Kind,label:string,match?:(row:Transaction)=>boolean){void detail.value?.open(kind,label,match)}
function card(key:keyof Metrics,kind:Kind,name:string){
if(key==='harga'||key==='pendapatan')return drill(kind,name,row=>row.amount!==null);
if(key==='produktivitas')return drill(kind,name,row=>row.method==='jam' && props.transactions.some(t=>t.type==='nota'&&t.weight!==null&&t.id===row.note));
if(key==='hari'||key==='rataHarian')return drill(kind,name,row=>!!row.date);
drill(kind,name);
}
const periodLabels=computed(()=>props.transactions.length?props.trend.map(r=>r.name):[]);
const moneySeries=computed(()=>[
{label:'Pendapatan',data:props.trend.map(r=>r.pendapatan)},
{label:'Pengeluaran',data:props.trend.map(r=>r.totalBiaya)},
{label:'Laba',data:props.trend.map(r=>r.laba)},
]);
const selectedSeries=computed(()=>props.filters.periode==='semua'?props.trend.map(r=>({...r,label:r.name})):props.daily.map(r=>({...r,label:formatDate(r.date)})));
function drillPeriod(i:number,kind:Kind='semua'){
const r=props.trend[i];drill(kind,r.name,t=>t.period===r.id);
}
function drillSeries(i:number,kind:Kind='semua'){
const r=selectedSeries.value[i];
drill(kind,r.label,t=>t.amount!==null && ('id' in r?t.period===r.id:t.date===r.date));
}
function drillBlock(i:number){
const b=props.production[i];
drill('nota',b.name,t=>b.id===0?!!t.combined:!t.combined&&t.blocks.includes(b.id));
}
function drillCategory(i:number){
const c=props.categories[i];drill(c.type,c.name,t=>c.type==='upah'||t.label===c.name);
}
function drillWorker(i:number){const w=props.workers[i];drill('upah',w.name,t=>t.worker===w.id)}
const insights=computed(()=>{
const result:string[]=[];
const prior=props.previous;
const s=props.summary;
if(prior){
const growth=props.changes.totalPanenKg;
if(growth!==null)result.push(growth===0?'Produksi tetap sama.':'Produksi '+(growth>0?'naik ':'turun ')+numeric(Math.abs(growth))+'% dibanding '+prior.name+'.');
for(const [key,label] of [['biayaKg','Biaya per kg'],['harga','Harga jual per kg'],['margin','Margin operasional']] as const){
const before=prior[key];const current=s[key];
if(before===null||current===null)continue;
const delta=Math.round((current-before)*100)/100;
if(delta!==0)result.push(label+(delta>0?' naik ':' turun ')+(key==='margin'?numeric(Math.abs(delta))+' poin persentase':rupiah(Math.abs(delta)))+'.');
}
}
if(!result.length)result.push('Data pembanding belum mencukupi. Pilih satu periode dengan transaksi pembanding.');
const decline=props.blockChanges.filter(item=>item.percent<0).sort((a,b)=>a.percent-b.percent)[0];
if(decline)result.push('Produksi teralokasi di '+decline.name+' turun '+numeric(Math.abs(decline.percent))+'% dari periode sebelumnya.');
const biggest=props.categories[0];
if(biggest && s.totalBiaya>0)result.push(biggest.name+' menyumbang '+numeric(biggest.amount/s.totalBiaya*100)+'% pengeluaran, sebesar '+rupiah(biggest.amount)+'.');
if(s.pending)result.push(s.pending+' nota belum dikonfirmasi. Nilainya belum masuk pendapatan dan harga tertimbang.');
if(s.tanpaTanggal)result.push(s.tanpaTanggal+' transaksi tanpa tanggal masuk total periode dan dikecualikan dari tren harian.');
return result;
});
const quickLinks = [
    {
        href: blokIndex.url(),
        icon: '🌿',
        title: 'Blok Kebun',
        description: 'Kelola area kebun',
        tone: 'bg-emerald-50 text-emerald-700',
    },
    {
        href: pekerjaIndex.url(),
        icon: '👷',
        title: 'Pekerja',
        description: 'Data tenaga kerja',
        tone: 'bg-sky-50 text-sky-700',
    },
    {
        href: periodeIndex.url(),
        icon: '🗓️',
        title: 'Periode Panen',
        description: 'Atur jadwal panen',
        tone: 'bg-amber-50 text-amber-700',
    },
    {
        href: panenIndex.url(),
        icon: '🌴',
        title: 'Data Panen',
        description: 'Panen dan nota penjualan',
        tone: 'bg-orange-50 text-orange-700',
    },
    {
        href: upahIndex.url(),
        icon: '💰',
        title: 'Detail Upah',
        description: 'Kelompok dan rekap pekerja',
        tone: 'bg-indigo-50 text-indigo-700',
    },
    {
        href: biayaIndex.url(),
        icon: '⛽',
        title: 'Biaya Operasional',
        description: 'Catat biaya kebun',
        tone: 'bg-rose-50 text-rose-700',
    },
];
</script>
<template>
<main class="min-h-screen bg-gradient-to-br from-stone-50 via-emerald-50/40 to-stone-100 px-4 py-6 text-stone-900 sm:px-6 lg:px-8">
<Head title="Dashboard panen"/>
<div class="mx-auto max-w-7xl space-y-7">
<header class="overflow-hidden rounded-3xl bg-emerald-950 p-5 text-white shadow-xl shadow-emerald-950/10 sm:p-8">
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
<div><p class="mb-2 text-xs font-bold tracking-[.2em] text-lime-300 uppercase">Manajemen kebun</p>
<h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Dashboard panen</h1>
<p class="mt-2 text-sm text-emerald-100">{{activeName}} · {{summary.totalPeriodePanen}} periode terdaftar</p></div>
<Link :href="laporan()" class="rounded-xl bg-white px-4 py-3 text-sm font-semibold text-emerald-950">Laporan & simulasi upah →</Link>
</div>
<form class="filters grid items-end gap-3 rounded-2xl bg-white p-4 text-sm font-semibold text-stone-800 sm:grid-cols-2 lg:grid-cols-4" @submit.prevent="apply()">
<label>Periode panen<select v-model="draft.periode"><option value="terbaru">Periode terbaru</option><option value="semua">Semua periode</option><option v-for="p in periods" :key="p.id" :value="String(p.id)">{{p.nama}}</option></select></label>
<label>Dari tanggal<input v-model="draft.mulai" type="date"/></label>
<label>Sampai tanggal<input v-model="draft.akhir" type="date" :min="draft.mulai||undefined"/></label>
<div class="flex gap-2"><button type="submit" :disabled="loading" class="grow rounded-xl bg-emerald-800 p-3 text-white hover:bg-emerald-900">Terapkan</button>
<button type="button" class="rounded-xl bg-stone-100 p-3" @click="apply(true)">Reset</button></div>
<details class="col-span-full"><summary class="cursor-pointer py-1 text-emerald-800">Blok kebun · {{draft.blok.length?draft.blok.length+' dipilih':'Semua blok'}}</summary>
<PilihBanyak v-model="draft.blok" label="Blok kebun" :items="blocks"/></details>
<p v-if="dirty" class="col-span-full text-xs text-amber-800">Terapkan perubahan untuk memperbarui angka dan ekspor.</p>
</form>
</header>
<div v-if="error" role="alert" class="rounded-xl bg-rose-50 p-4 text-rose-800">{{error}} <button class="font-bold underline" @click="apply()">Coba lagi</button></div>
<div v-if="loading" role="status" class="grid animate-pulse grid-cols-2 gap-4 lg:grid-cols-4"><span class="sr-only">Memuat dashboard</span><div v-for="i in 8" :key="i" class="h-32 rounded-2xl bg-stone-200"/></div>
<template v-else>
<div class="flex flex-wrap items-center justify-between gap-3">
<p class="text-sm text-stone-600">Data master · <Link :href="blokIndex()" class="font-bold text-emerald-900">{{summary.totalBlokKebun}} blok terdaftar</Link> · <Link :href="pekerjaIndex()" class="font-bold text-emerald-900">{{summary.totalPekerja}} pekerja terdaftar</Link></p>
<div class="flex flex-wrap gap-2 text-sm">
<select v-model="selectedReport" aria-label="Jenis laporan" class="max-w-full rounded-xl border border-stone-200 bg-white p-2"><option v-for="(name,id) in reports" :key="id" :value="id">{{name}}</option></select>
<a v-for="format in ['xlsx','pdf']" :key="format" :href="download.url({report:selectedReport,format},{query:{...filters}})" class="rounded-xl border border-emerald-200 bg-white px-4 py-2 font-bold text-emerald-800">{{format==='xlsx'?'Excel':'PDF'}} ↓</a>
</div></div>
<p v-if="!transactions.length" class="rounded-2xl border border-dashed border-emerald-900/20 bg-white p-6 text-center text-stone-600">Belum ada transaksi yang cocok. Pilih periode lain atau atur ulang filter.</p>
<div v-if="excluded||undatedExcluded" class="rounded-2xl bg-amber-50 p-4 text-sm text-amber-900" role="status">
<strong>Angka parsial.</strong>
<span v-if="excluded"> {{excluded}} transaksi belum bisa dialokasikan penuh ke blok terpilih. Berat gabungan, nominal bersama, dan biaya umum yang tidak teralokasi tidak dibagi.</span>
<span v-if="undatedExcluded"> {{undatedExcluded}} transaksi tanpa tanggal di periode terkait dikecualikan.</span>
</div>
<section v-for="(section,i) in groups" :key="section.title">
<div class="mb-3 flex flex-wrap items-baseline justify-between gap-2"><h2 class="text-xl font-bold">{{section.title}}</h2>
<p v-if="i===0" class="text-xs text-stone-600">{{previous?'Perubahan dibanding '+previous.name:'Pembanding periode belum tersedia'}} · Klik kartu untuk rincian</p></div>
<div class="grid gap-3 sm:grid-cols-2" :class="i===0?'lg:grid-cols-4':i===1?'lg:grid-cols-3 xl:grid-cols-6':'lg:grid-cols-5'">
<button v-for="c in section.cards" :key="c.key" type="button" class="min-w-0 rounded-2xl border border-stone-200/80 p-4 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-400" :class="c.key==='laba'?'bg-emerald-950 text-white':'bg-white'" @click="card(c.key,c.kind,c.name)">
<span class="text-xs font-semibold opacity-80">{{c.name}}</span>
<strong class="mt-2 block text-xl leading-tight tracking-tight break-words" :class="c.key==='laba'?(summary.laba<0?'text-rose-200':'text-lime-300'):''">{{format(summary[c.key],c.unit)}}</strong>
<span v-if="changes[c.key]!==null" class="mt-3 inline-block rounded-lg px-2 py-1 text-xs font-bold" :class="changes[c.key]===0?'bg-stone-100 text-stone-700':(changes[c.key]!>0)!==!!c.cost?'bg-emerald-50 text-emerald-800':'bg-rose-50 text-rose-700'">{{changes[c.key]!>0?'↑':changes[c.key]!<0?'↓':'='}} {{numeric(Math.abs(changes[c.key]!))}}%</span>
</button>
</div>
<p v-if="i===0" class="mt-3 text-xs leading-5 text-stone-600">Upah aktual berasal dari detail upah tercatat dan masuk pengeluaran satu kali. Simulasi tarif dikecualikan. Status pelunasan belum dicatat.</p>
<p v-if="i===2" class="mt-3 text-xs text-stone-600">Produktivitas memakai berat unik nota dengan jam kerja terkait, dibagi total jam pekerja terkait. Luas blok belum tercatat.</p>
</section>
<section class="rounded-3xl bg-emerald-950 p-6 text-white">
<h2 class="text-xl font-bold text-lime-300">Insight bisnis</h2>
<ul class="mt-4 grid gap-3 text-sm leading-relaxed sm:grid-cols-2"><li v-for="line in insights" :key="line" class="rounded-xl bg-white/10 p-4">{{line}}</li></ul>
</section>
<section>
<h2 class="mb-4 text-xl font-bold">Produksi dan keuangan</h2>
<div class="grid gap-4 lg:grid-cols-2">
<DashboardChart title="Produksi antarperiode" type="line" unit="kg" :labels="periodLabels" :series="[{label:'Produksi',data:trend.map(r=>r.totalPanenKg)}]" @select="i=>drillPeriod(i,'nota')"/>
<DashboardChart title="Produksi per tanggal" type="line" unit="kg" :labels="daily.map(d=>formatDate(d.date))" :series="[{label:'Produksi',data:daily.map(r=>r.totalPanenKg)}]" @select="i=>drill('nota',formatDate(daily[i].date),t=>t.date===daily[i].date)"/>
<DashboardChart title="Produksi per blok" type="bar" horizontal unit="kg" :labels="production.map(b=>b.name)" :series="[{label:'Produksi',data:production.map(r=>r.weight)}]" @select="drillBlock"/>
<DashboardChart title="Harga jual tertimbang" type="line" unit="Rp/kg" :labels="selectedSeries.map(r=>r.label)" :series="[{label:'Harga',data:selectedSeries.map(r=>r.harga)}]" @select="i=>drillSeries(i,'nota')"/>
<DashboardChart title="Pendapatan, pengeluaran, dan laba" type="bar" unit="Rp" :labels="periodLabels" :series="moneySeries" @select="(i,j)=>drillPeriod(i,j===0?'nota':j===1?'pengeluaran':'semua')"/>
<DashboardChart title="Margin operasional" type="line" unit="%" :labels="periodLabels" :series="[{label:'Margin',data:trend.map(r=>r.margin)}]" @select="i=>drillPeriod(i)"/>
</div>
</section>
<section>
<h2 class="mb-4 text-xl font-bold">Biaya dan pekerja</h2>
<div class="grid gap-4 lg:grid-cols-2">
<DashboardChart title="Komposisi pengeluaran" type="doughnut" unit="Rp" :labels="categories.map(c=>c.name)" :series="[{label:'Biaya',data:categories.map(c=>c.amount)}]" @select="drillCategory"/>
<DashboardChart title="Biaya dan laba per kilogram" type="line" unit="Rp/kg" :labels="periodLabels" :series="[{label:'Biaya',data:trend.map(r=>r.biayaKg)},{label:'Laba',data:trend.map(r=>r.labaKg)}]" @select="i=>drillPeriod(i)"/>
<DashboardChart title="Upah per periode" type="bar" unit="Rp" :labels="periodLabels" :series="[{label:'Upah',data:trend.map(r=>r.totalUpah)}]" @select="i=>drillPeriod(i,'upah')"/>
<DashboardChart title="Akumulasi upah pekerja" type="bar" unit="Rp" :labels="workers.map(w=>w.name)" :series="[{label:'Upah',data:workers.map(w=>w.amount)}]" @select="drillWorker"/>
</div>
<div class="my-4 flex flex-wrap gap-3 text-sm">
<button v-for="m in ['kg','jam','harian']" :key="m" class="rounded-xl border border-stone-200 bg-white p-3 hover:bg-emerald-50" @click="drill('upah','Metode '+m,t=>t.method===m)">{{m==='harian'?'Harian':'Per '+m}} · <strong>{{rupiah(methods[m]??0)}}</strong></button>
</div>
<div v-if="workers.length" class="overflow-auto rounded-2xl border border-stone-200 bg-white p-4">
<table class="w-full min-w-96 text-left text-sm"><thead><tr><th>Pekerja</th><th>Hari kerja</th><th>Jam</th><th class="text-right">Upah</th></tr></thead><tbody>
<tr v-for="(w,i) in workers" :key="w.id" class="border-t border-stone-100"><td class="py-3"><button class="font-semibold text-emerald-800 underline" @click="drillWorker(i)">{{w.name}}</button></td><td>{{w.days??'—'}}</td><td>{{numeric(w.hours)}}</td><td class="text-right">{{rupiah(w.amount)}}</td></tr>
</tbody></table></div>
</section>
<DashboardDetail ref="detail" :transactions="transactions" :blocks="blocks" :periods="periods"/>
</template>
            <section>
                <div class="mb-4">
                    <p
                        class="text-sm font-semibold tracking-wider text-emerald-700 uppercase"
                    >
                        Menu utama
                    </p>
                    <h2
                        class="mt-1 text-xl font-bold tracking-tight text-stone-900"
                    >
                        Kelola data kebun
                    </h2>
                </div>
                <div
                    class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <Link
                        v-for="item in quickLinks"
                        :key="item.href"
                        :href="item.href"
                        class="group flex items-center gap-4 rounded-2xl border border-stone-200/80 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-lg"
                    >
                        <span
                            :class="item.tone"
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-xl"
                            >{{ item.icon }}</span
                        >
                        <span class="min-w-0"
                            ><span
                                class="block font-semibold text-stone-800 group-hover:text-emerald-800"
                                >{{ item.title }}</span
                            ><span class="mt-1 block text-sm text-stone-500">{{
                                item.description
                            }}</span></span
                        >
                        <span
                            class="ml-auto text-stone-300 transition group-hover:translate-x-1 group-hover:text-emerald-600"
                            aria-hidden="true"
                            >→</span
                        >
                    </Link>
                </div>
            </section>
        </div>
    </main>
</template>
<style scoped>
@reference "../../../css/app.css";
.filters :is(select,input:not([type=checkbox])){@apply mt-1 block min-h-11 w-full rounded-xl border border-stone-200 bg-white px-3 font-normal focus:ring-2 focus:ring-emerald-600}
.filters :deep(input[type=search]){@apply rounded-xl border border-stone-200 p-2}
.filters :deep(fieldset button){@apply rounded-xl bg-emerald-50 p-2 text-emerald-800}
</style>
