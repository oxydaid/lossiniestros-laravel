<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    cash,
    deposits,
    index,
    inventory,
} from '@/actions/App/Http/Controllers/TreasuryController';

defineProps<{ title: string; accent: string }>();

const page = usePage();
const currentPath = computed(() => page.url.split('?')[0]);

const tabs = [
    { href: index.url(), label: 'Dashboard' },
    { href: deposits.url(), label: 'Setoran Mingguan' },
    { href: cash.url(), label: 'Arus Kas' },
    { href: inventory.url(), label: 'Inventaris' },
];
</script>

<template>
    <div>
        <div v-reveal class="border-b border-white/10 pb-8">
            <p class="text-[10px] tracking-[.35em] text-gold uppercase">
                Transparansi Kas
            </p>
            <h1
                class="mt-2 font-heading text-5xl font-bold uppercase sm:text-7xl"
            >
                {{ title }} <span class="text-gold">{{ accent }}</span>
            </h1>
        </div>

        <nav class="mt-6 flex flex-wrap gap-2" aria-label="Halaman kas">
            <Link
                v-for="tab in tabs"
                :key="tab.href"
                :href="tab.href"
                prefetch
                :aria-current="currentPath === tab.href ? 'page' : undefined"
                :class="[
                    'border px-4 py-2 text-[10px] tracking-[.2em] uppercase transition',
                    currentPath === tab.href
                        ? 'border-gold bg-gold font-bold text-dark'
                        : 'border-white/15 text-white/65 hover:border-gold',
                ]"
            >
                {{ tab.label }}
            </Link>
        </nav>
    </div>
</template>
