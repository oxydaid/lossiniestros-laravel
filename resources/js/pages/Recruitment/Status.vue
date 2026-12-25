<script setup lang="ts">
import { UserPlus } from 'lucide-vue-next';
import SeoHead from '@/components/common/SeoHead.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { RecruitmentStatus, SeoMetaPayload } from '@/types/content';

defineOptions({ layout: AppLayout });

defineProps<{
    application: {
        ic_name: string;
        status: RecruitmentStatus;
        created_at: string;
        updated_at: string;
    };
    seo: SeoMetaPayload;
}>();

const statusText: Record<RecruitmentStatus, { label: string; note: string }> = {
    pending: {
        label: 'Menunggu',
        note: 'Lamaran Anda sedang ditinjau High Command.',
    },
    interview: {
        label: 'Interview',
        note: 'Anda dipanggil interview. Pantau Discord dan WhatsApp untuk jadwalnya.',
    },
    accepted: {
        label: 'Diterima',
        note: 'Selamat! Hubungi High Command untuk langkah selanjutnya.',
    },
    rejected: {
        label: 'Ditolak',
        note: 'Lamaran Anda belum bisa kami terima kali ini.',
    },
};

const formatted = (value: string) =>
    new Date(value).toLocaleString('id-ID', {
        dateStyle: 'long',
        timeStyle: 'short',
    });
</script>

<template>
    <SeoHead :seo="seo" />

    <main class="flex-1 bg-dark px-6 py-16 sm:py-24 lg:px-10">
        <div class="mx-auto max-w-xl border border-white/10 bg-surface p-7">
            <p
                class="mb-4 flex items-center gap-2 text-[10px] tracking-[.35em] text-gold uppercase"
            >
                <UserPlus class="h-3.5 w-3.5" aria-hidden="true" />
                <span>Status Pendaftaran</span>
            </p>
            <h1 class="font-heading text-4xl font-black uppercase">
                {{ application.ic_name }}
            </h1>
            <p class="mt-6 text-[10px] tracking-[.2em] text-white/45 uppercase">
                Status
            </p>
            <p class="font-heading text-3xl font-bold text-gold uppercase">
                {{ statusText[application.status].label }}
            </p>
            <p class="mt-2 text-sm leading-7 text-white/70">
                {{ statusText[application.status].note }}
            </p>
            <dl
                class="mt-6 space-y-1 border-t border-white/10 pt-4 text-xs text-white/50"
            >
                <div>
                    <dt class="inline">Dikirim:</dt>
                    <dd class="inline">
                        {{ formatted(application.created_at) }}
                    </dd>
                </div>
                <div>
                    <dt class="inline">Diperbarui:</dt>
                    <dd class="inline">
                        {{ formatted(application.updated_at) }}
                    </dd>
                </div>
            </dl>
        </div>
    </main>
</template>
