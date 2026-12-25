<script setup lang="ts">
import Create from './Create.vue';
import type { Nota, Pilihan, Periode } from '@/lib/utils';
defineProps<{
    panen: Nota;
    pekerjas: Pilihan[];
    blokKebuns: Pilihan[];
    periodePanens: Periode[];
}>();
</script>
<template><Create v-bind="$props" /></template>
