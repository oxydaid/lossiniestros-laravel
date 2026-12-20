<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { index as homeIndex } from '@/actions/App/Http/Controllers/HomeController';
import AppLayout from '@/layouts/AppLayout.vue';

defineOptions({ layout: AppLayout });

const props = defineProps<{ status: number }>();

const copy: Record<number, { title: string; message: string }> = {
    403: {
        title: 'Akses Ditolak',
        message: 'Kamu tidak punya izin untuk membuka halaman ini.',
    },
    404: {
        title: 'Tidak Ditemukan',
        message: 'Halaman yang kamu cari tidak ada atau sudah dipindahkan.',
    },
    419: {
        title: 'Sesi Kedaluwarsa',
        message: 'Sesi kamu sudah habis. Muat ulang halaman lalu coba lagi.',
    },
    429: {
        title: 'Terlalu Banyak Permintaan',
        message: 'Tunggu sebentar sebelum mencoba lagi.',
    },
    503: {
        title: 'Sedang Perawatan',
        message: 'Situs sedang diperbarui. Coba lagi sebentar lagi.',
    },
};

const info = computed(
    () =>
        copy[props.status] ?? {
            title: 'Terjadi Masalah',
            message: 'Ada yang salah di sisi kami. Coba lagi nanti.',
        },
);
</script>

<template>
    <Head :title="`${status} — ${info.title}`">
        <meta name="robots" content="noindex" />
    </Head>

    <main
        class="flex flex-1 flex-col items-center justify-center px-6 py-24 text-center"
    >
        <p class="text-[10px] tracking-[.35em] text-gold uppercase">
            Error {{ status }}
        </p>
        <h1
            class="mt-3 font-heading text-7xl leading-none font-black text-gold sm:text-9xl"
        >
            {{ status }}
        </h1>
        <h2
            class="mt-4 font-heading text-2xl font-bold uppercase sm:text-3xl"
        >
            {{ info.title }}
        </h2>
        <p class="mt-3 max-w-md text-sm text-white/60">{{ info.message }}</p>
        <Link
            :href="homeIndex.url()"
            class="mt-8 inline-flex h-10 items-center bg-gold px-6 text-xs font-bold tracking-widest text-dark uppercase transition hover:bg-cream"
        >
            Kembali ke Beranda
        </Link>
    </main>
</template>
