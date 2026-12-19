<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ paid: number; total: number }>();

const percent = computed(() =>
    props.total ? Math.round((props.paid / props.total) * 100) : 0,
);
</script>

<template>
    <div>
        <div class="flex flex-wrap justify-between gap-x-4 text-xs">
            <span class="text-emerald-300">{{ paid }} lunas</span>
            <span class="text-white/55">{{ percent }}%</span>
            <span class="text-amber-300">{{ total - paid }} belum lunas</span>
        </div>
        <div
            class="mt-2 h-2.5 bg-amber-500/25"
            role="progressbar"
            aria-label="Anggota yang sudah lunas"
            :aria-valuenow="percent"
            aria-valuemin="0"
            aria-valuemax="100"
        >
            <div
                class="h-full bg-emerald-500 transition-[width]"
                :style="{ width: `${percent}%` }"
            />
        </div>
    </div>
</template>
