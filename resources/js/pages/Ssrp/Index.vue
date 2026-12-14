<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Search, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { show } from '@/actions/App/Http/Controllers/StoryController';
import SeoHead from '@/components/common/SeoHead.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SeoMetaPayload, StorySummary } from '@/types/content';
import { formatDate } from '@/utils/date';
import { thumbUrl, useOriginal } from '@/utils/thumb';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    stories: StorySummary[];
    seo: SeoMetaPayload;
}>();

const search = ref('');
const selectedYear = ref('ALL');

const years = computed(() =>
    [...new Set(props.stories.flatMap((s) => s.story_date?.slice(0, 4) ?? []))]
        .sort()
        .reverse(),
);

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.stories.filter(
        (s) =>
            (selectedYear.value === 'ALL' ||
                s.story_date?.startsWith(selectedYear.value)) &&
            `${s.title} ${s.participants}`.toLowerCase().includes(q),
    );
});
</script>

<template>
    <SeoHead :seo="seo" />

    <main class="mx-auto w-full max-w-7xl px-6 py-14 lg:px-10">
        <div v-reveal class="border-b border-white/10 pb-8">
            <p class="text-[10px] tracking-[.35em] text-gold uppercase">
                Screenshot Roleplay
            </p>
            <h1
                class="mt-2 font-heading text-5xl font-bold uppercase sm:text-7xl"
            >
                OUR <span class="text-gold">STORIES.</span>
            </h1>
        </div>

        <div
            v-if="stories.length"
            class="mt-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div class="relative max-w-md flex-1">
                <Search
                    class="absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-white/40"
                    aria-hidden="true"
                />
                <input
                    v-model="search"
                    type="search"
                    aria-label="Cari cerita SSRP"
                    placeholder="Cari judul episode atau nama partisipan..."
                    class="w-full border border-white/15 bg-surface py-2.5 pr-9 pl-10 text-sm text-cream transition outline-none focus:border-gold"
                />
                <button
                    v-if="search"
                    type="button"
                    class="absolute top-1/2 right-2.5 -translate-y-1/2 cursor-pointer text-white/45 hover:text-gold"
                    aria-label="Hapus pencarian"
                    @click="search = ''"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>

            <div
                v-if="years.length > 1"
                class="flex flex-wrap gap-2"
                role="group"
                aria-label="Filter tahun"
            >
                <button
                    v-for="year in ['ALL', ...years]"
                    :key="year"
                    type="button"
                    :aria-pressed="selectedYear === year"
                    :class="[
                        'cursor-pointer border px-3.5 py-2 text-[10px] tracking-[.2em] uppercase transition',
                        selectedYear === year
                            ? 'border-gold bg-gold font-bold text-dark'
                            : 'border-white/15 text-white/65 hover:border-gold',
                    ]"
                    @click="selectedYear = year"
                >
                    {{ year === 'ALL' ? 'Semua' : year }}
                </button>
            </div>
        </div>

        <p
            v-if="!stories.length"
            class="mt-12 text-center text-sm text-white/50"
        >
            Belum ada cerita.
        </p>
        <p
            v-else-if="!filtered.length"
            class="mt-12 text-center text-sm text-white/50"
        >
            Tidak ada cerita yang cocok dengan pencarian Anda.
        </p>

        <ul v-else class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <li
                v-for="(story, index) in filtered"
                :key="story.id"
                v-reveal="(index % 3) * 100"
            >
                <Link
                    :href="show.url(story.id)"
                    prefetch
                    class="group block h-full border border-white/10 transition hover:border-gold/60"
                >
                    <img
                        :src="thumbUrl(story.cover_url)"
                        @error="useOriginal($event, story.cover_url)"
                        alt=""
                        loading="lazy"
                        class="aspect-video w-full object-cover transition group-hover:opacity-85"
                    />
                    <span class="block p-4">
                        <span
                            class="block font-heading text-2xl text-cream uppercase group-hover:text-gold"
                        >
                            {{ story.title }}
                        </span>
                        <span
                            class="mt-1 block text-[10px] tracking-wider text-white/45 uppercase"
                        >
                            {{
                                [
                                    formatDate(story.story_date ?? ''),
                                    `${story.panel_count} panel`,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </span>
                        <span
                            v-if="story.participants"
                            class="mt-2 block text-xs text-white/55"
                        >
                            {{ story.participants }}
                        </span>
                    </span>
                </Link>
            </li>
        </ul>
    </main>
</template>
