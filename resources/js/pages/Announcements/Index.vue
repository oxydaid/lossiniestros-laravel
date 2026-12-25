<script setup lang="ts">
import { Megaphone } from 'lucide-vue-next';
import { index } from '@/actions/App/Http/Controllers/AnnouncementController';
import PagerNav from '@/components/common/PagerNav.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type {
    AnnouncementRecord,
    PaginatedData,
    SeoMetaPayload,
} from '@/types/content';
import { renderWhatsAppText } from '@/utils/whatsappText';

defineOptions({ layout: AppLayout });

defineProps<{
    announcements: PaginatedData<AnnouncementRecord>;
    seo: SeoMetaPayload;
}>();

const postedAt = (value: string) =>
    new Date(value).toLocaleDateString('id-ID', { dateStyle: 'long' });
</script>

<template>
    <SeoHead :seo="seo" />

    <main class="flex-1 bg-dark px-6 py-16 sm:py-24 lg:px-10">
        <div class="mx-auto max-w-3xl">
            <div v-reveal class="border-b border-white/10 pb-10">
                <p
                    class="mb-4 flex items-center gap-2 text-[10px] tracking-[.35em] text-gold uppercase"
                >
                    <Megaphone class="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Kabar Terbaru</span>
                </p>
                <h1
                    class="font-heading text-5xl leading-none font-black uppercase sm:text-7xl"
                >
                    Pengu<span class="text-gold">muman.</span>
                </h1>
            </div>

            <p
                v-if="!announcements.data.length"
                class="mt-10 border border-white/10 p-10 text-center text-sm text-white/50"
            >
                Belum ada pengumuman.
            </p>

            <div v-else class="mt-10 space-y-6">
                <article
                    v-for="item in announcements.data"
                    :key="item.id"
                    v-reveal
                    class="border border-white/10 bg-surface p-6 sm:p-7"
                >
                    <p
                        class="text-[10px] tracking-[.2em] text-white/45 uppercase"
                    >
                        <time :datetime="item.created_at">
                            {{ postedAt(item.created_at) }}
                        </time>
                        · {{ item.author_name }}
                    </p>
                    <h2
                        class="mt-2 font-heading text-2xl font-bold text-cream uppercase sm:text-3xl"
                    >
                        {{ item.title }}
                    </h2>
                    <div
                        class="mt-4 text-sm leading-7 break-words whitespace-pre-line text-white/75"
                        v-html="renderWhatsAppText(item.body)"
                    ></div>
                </article>
            </div>

            <PagerNav
                label="Halaman pengumuman"
                :current="announcements.current_page"
                :last="announcements.last_page"
                :href="(page) => index.url({ query: page > 1 ? { page } : {} })"
            />
        </div>
    </main>
</template>
