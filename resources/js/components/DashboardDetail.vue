<script setup lang="ts">
import {computed,ref,watch,nextTick} from 'vue';
import {formatDate,rupiah,kg,type Pilihan} from '@/lib/utils';
import type {Kind,Transaction} from '@/lib/dashboard';
const props=defineProps<{transactions:Transaction[];periods:Pilihan[];blocks:Pilihan[]}>();
const target=ref<HTMLElement>();
const page=ref(0);
const kind=ref<Kind>('semua');
const context=ref('');
const match=ref<(t:Transaction)=>boolean>(()=>true);
const size=15;
const rows=computed(()=>props.transactions.filter(t=>(kind.value==='semua'||(kind.value==='pengeluaran'?t.type!=='nota':kind.value===t.type))&&match.value(t)));
const visible=computed(()=>rows.value.slice(page.value*size,(page.value+1)*size));
watch(rows,()=>{page.value=0});
function select(type:Kind='semua',label='',predicate:(t:Transaction)=>boolean=()=>true){
kind.value=type;context.value=label;match.value=predicate;
}
async function open(type:Kind,label:string,predicate?:(t:Transaction)=>boolean){
select(type,label,predicate);
await nextTick();
target.value?.scrollIntoView({behavior:'smooth',block:'start'});
}
defineExpose({open,select});
const kinds:Record<Kind,string>={semua:'Semua',nota:'Nota',upah:'Upah',biaya:'Operasional',pengeluaran:'Pengeluaran'};
</script>
<template>
<section ref="target" class="scroll-mt-4 rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
<div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-xl font-bold">Detail transaksi · {{rows.length}}</h2>
<select aria-label="Jenis transaksi" class="rounded-xl border border-stone-200 p-2 text-sm" :value="kind" @change="select(($event.target as HTMLSelectElement).value as Kind)"><option v-for="(name,key) in kinds" :key="key" :value="key">{{name}}</option></select></div>
<p v-if="context" class="mt-3 rounded-xl bg-emerald-50 px-3 py-2 text-sm">{{context}} <button class="ml-3 font-bold text-emerald-800" @click="select()">Tampilkan semua ×</button></p>
<div class="mt-4 overflow-x-auto">
<table class="w-full min-w-[720px] text-left text-sm">
<thead class="bg-stone-50 text-stone-600"><tr><th>Tanggal / Periode</th><th>Transaksi</th><th>Blok</th><th>Rincian</th><th class="text-right">Nominal</th></tr></thead>
<tbody class="divide-y divide-stone-100">
<tr v-for="row in visible" :key="row.type+row.id">
<td>{{formatDate(row.date)}}<small class="block">{{periods.find(p=>p.id===row.period)?.nama}}</small></td>
<td><strong>{{row.label}}</strong><small class="block">{{kinds[row.type]}} #{{row.id}}</small></td>
<td>{{blocks.filter(b=>row.blocks.includes(b.id)).map(b=>b.nama).join(', ')||'—'}}</td>
<td v-if="row.type==='nota'">{{row.weight==null?'Belum teralokasi':kg(row.weight)}} <span v-if="row.price!==null">· {{rupiah(row.price??0)}}/kg</span>
<small v-if="row.combined" class="block text-amber-800">Gabungan · belum teralokasi per blok</small>
<small v-else-if="row.blocks.length>1" class="block" v-for="id in row.blocks" :key="id">{{blocks.find(b=>b.id===id)?.nama}} · {{kg(row.parts?.[id].berat??0)}}</small></td>
<td v-else-if="row.type==='upah'">{{row.method==='jam'?row.hours+' jam':row.method==='kg'?'Per kg':'Harian'}} <span v-if="row.group">· Kelompok #{{row.group}}</span></td>
<td v-else>Biaya operasional</td>
<td class="text-right font-semibold" :class="row.type==='nota'?'text-emerald-800':'text-stone-700'">{{row.amount===null?(row.confirmed?'Belum teralokasi':'Belum dikonfirmasi'):rupiah(row.amount)}}</td>
</tr>
</tbody></table>
</div>
<p v-if="!rows.length" class="py-6 text-center text-sm text-stone-500">Tidak ada transaksi yang sesuai.</p>
<div v-if="rows.length>size" class="mt-4 flex justify-between text-sm"><button :disabled="!page" @click="page--">← Sebelumnya</button>{{page+1}} / {{Math.ceil(rows.length/size)}}<button :disabled="(page+1)*size>=rows.length" @click="page++">Berikutnya →</button></div>
</section>
</template>
<style scoped>th,td{padding:.8rem}button:disabled{opacity:.4}</style>
