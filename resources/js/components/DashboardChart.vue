<script setup lang="ts">
import Chart from 'chart.js/auto';
import {computed,onMounted,onBeforeUnmount,ref,watch} from 'vue';
import {rupiah} from '@/lib/utils';

const props=defineProps<{
 title:string;unit:string;type:'line'|'bar'|'doughnut';horizontal?:boolean;
 labels:string[]; series:{label:string;data:(number|null)[]}[];
}>();
const emit=defineEmits<{select:[index:number,dataset:number]}>();
const canvas=ref<HTMLCanvasElement>();
const palette=['#047857','#d97706','#0369a1','#9333ea','#be123c','#0e7490','#64748b'];
const empty=computed(()=>!props.labels.length||!props.series.some(s=>s.data.some(v=>v!==null && (props.type!=='doughnut'||v>0))));
let chart:Chart|undefined;
function draw(){
chart?.destroy();
if(!canvas.value||empty.value)return;
const donut=props.type==='doughnut';
const valueAxis=props.horizontal?'x':'y';
chart=new Chart(canvas.value,{
type:props.type,
data:{labels:[...props.labels],datasets:props.series.map((s,i)=>({
label:s.label,data:[...s.data],borderColor:donut?'white':palette[i],backgroundColor:donut?props.labels.map((_,j)=>palette[j%palette.length]):palette[i],
borderWidth:props.type==='bar'?0:2,pointRadius:4,pointHitRadius:12,borderRadius:5,maxBarThickness:36,
}))},
options:{
responsive:true,maintainAspectRatio:false,animation:false,indexAxis:props.horizontal?'y':'x',
interaction:{mode:'nearest',axis:donut?'xy':props.horizontal?'y':'x',intersect:donut},
onClick:(_event,hits)=>{if(hits[0])emit('select',hits[0].index,hits[0].datasetIndex)},
onHover:(_event,hits,c)=>{c.canvas.style.cursor=hits.length?'pointer':'default'},
plugins:{
legend:{display:donut||props.series.length>1,position:'bottom',labels:{usePointStyle:true,boxWidth:9,padding:14}},
tooltip:{callbacks:{label:ctx=>{
 const value=Number(ctx.raw);
 const text=props.unit.startsWith('Rp')?rupiah(value)+props.unit.slice(2):value.toLocaleString('id-ID')+' '+props.unit;
 return (donut?ctx.label:ctx.dataset.label)+' · '+text;
}}},
},
scales:donut?{}:{
[valueAxis]:{beginAtZero:props.type==='bar',ticks:{callback:(value:string|number)=>Number(value).toLocaleString('id-ID',{notation:'compact'})},grid:{color:'#edf1ec'}},
[props.horizontal?'y':'x']:{grid:{display:false},ticks:{maxTicksLimit:props.horizontal?20:8}},
},
},
});
}
onMounted(draw);
watch(()=>[props.labels,props.series,props.type],draw,{flush:'post'});
onBeforeUnmount(()=>chart?.destroy());
</script>
<template>
<article class="min-w-0 rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
<div class="mb-4 flex items-start justify-between gap-3"><h3 class="font-bold text-emerald-950">{{title}}</h3><span class="shrink-0 rounded-lg bg-stone-100 px-2 py-1 text-xs font-semibold text-stone-600">{{unit}}</span></div>
<div v-if="empty" class="grid h-60 place-items-center rounded-xl bg-stone-50 text-center text-sm text-stone-500">Data belum tersedia untuk pilihan ini.</div>
<div v-else class="max-h-96 overflow-auto">
<div class="relative h-64" :style="horizontal?{height:Math.max(256,labels.length*34)+'px'}:{minWidth:Math.max(0,labels.length*32)+'px'}">
<canvas ref="canvas" role="img" :aria-label="title"/>
</div>
</div>
<details v-if="!empty" class="mt-3 text-xs text-stone-600"><summary class="cursor-pointer font-semibold text-emerald-800">Angka dan transaksi</summary>
<button v-for="(label,i) in labels" :key="i" type="button" class="mt-1 flex w-full flex-wrap justify-between gap-2 border-b border-stone-100 py-2 text-left hover:bg-emerald-50" @click="emit('select',i,0)">
<strong>{{label}}</strong><span v-for="s in series" :key="s.label">{{s.label}} {{s.data[i]?.toLocaleString('id-ID')??'—'}} {{unit}}</span>
</button></details>
</article>
</template>
