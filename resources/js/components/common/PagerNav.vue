<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    label: string;
    current: number;
    last: number;
    /** URL of a page, keeping the active search and filters. */
    href: (page: number) => string;
}>();

const pages = computed(() => {
    const start = Math.max(1, props.current - 2);
    const end = Math.min(props.last, props.current + 2);
    return Array.from({ length: end - start + 1 }, (_, i) => start + i);
});

const base =
    'border px-3.5 py-2 text-[11px] tracking-[.2em] uppercase transition';
</script>

<template>
    <nav
        v-if="last > 1"
        :aria-label="label"
        class="mt-10 flex flex-wrap items-center justify-center gap-2"
    >
        <Link
            v-if="current > 1"
            :href="href(current - 1)"
            preserve-scroll
            :class="[
                base,
                'border-gold/60 text-gold hover:bg-gold hover:text-dark',
            ]"
        >
            Sebelumnya
        </Link>
        <Link
            v-for="page in pages"
            :key="page"
            :href="href(page)"
            preserve-scroll
            :aria-current="page === current ? 'page' : undefined"
            :class="[
                base,
                page === current
                    ? 'border-gold bg-gold font-bold text-dark'
                    : 'border-white/15 text-white/65 hover:border-gold',
            ]"
        >
            {{ page }}
        </Link>
        <Link
            v-if="current < last"
            :href="href(current + 1)"
            preserve-scroll
            :class="[
                base,
                'border-gold/60 text-gold hover:bg-gold hover:text-dark',
            ]"
        >
            Berikutnya
        </Link>
    </nav>
</template>
