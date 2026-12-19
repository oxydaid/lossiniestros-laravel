<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { index, show } from '@/actions/App/Http/Controllers/StoryController';
import PagerNav from '@/components/common/PagerNav.vue';
import SearchBox from '@/components/common/SearchBox.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import { useDebouncedSearch } from '@/composables/useDebouncedSearch';
import AppLayout from '@/layouts/AppLayout.vue';
import type {
    PaginatedData,
    SeoMetaPayload,
    StorySummary,
} from '@/types/content';
import { formatDate } from '@/utils/date';
import { thumbUrl, useOriginal } from '@/utils/thumb';

defineOptions({ layout: AppLayout });

type Filters = { q: string; year: string; order: 'newest' | 'oldest' };

const props = defineProps<{
    stories: PaginatedData<StorySummary>;
    years: string[];
    filters: Filters;
    seo: SeoMetaPayload;
}>();

function href(change: Partial<Filters> & { page?: number } = {}): string {
    const { page = 1, ...filters } = { ...props.filters, ...change };
    const query: Record<string, string | number> = {};
    if (filters.q) query.q = filters.q;
    if (filters.year) query.year = filters.year;
    if (filters.order !== 'newest') query.order = filters.order;
    if (page > 1) query.page = page;
    return index.url(Object.keys(query).length ? { query } : undefined);
}

function visit(change: Partial<Filters>) {
    router.get(
        href(change),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['stories', 'years', 'filters'],
        },
    );
}

const search = useDebouncedSearch(
    () => props.filters.q,
    (q) => visit({ q }),
);

const orders = [
    { value: 'newest', label: 'Terbaru' },
    { value: 'oldest', label: 'Dari Chapter 1' },
] as const;

const chip = (active: boolean) => [
    'cursor-pointer border px-3.5 py-2 text-[10px] tracking-[.2em] uppercase transition',
    active
        ? 'border-gold bg-gold font-bold text-dark'
        : 'border-white/15 text-white/65 hover:border-gold',
];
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

        <div class="mt-8 flex flex-col gap-4">
            <div
                class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
            >
                <SearchBox
                    v-model="search"
                    label="Cari cerita SSRP"
                    placeholder="Cari judul episode atau nama partisipan..."
                />

                <div
                    class="flex flex-wrap gap-2"
                    role="group"
                    aria-label="Urutan cerita"
                >
                    <button
                        v-for="order in orders"
                        :key="order.value"
                        type="button"
                        :aria-pressed="filters.order === order.value"
                        :class="chip(filters.order === order.value)"
                        @click="visit({ order: order.value })"
                    >
                        {{ order.label }}
                    </button>
                </div>
            </div>

            <div
                v-if="years.length > 1"
                class="flex flex-wrap gap-2"
                role="group"
                aria-label="Filter tahun"
            >
                <button
                    v-for="year in ['', ...years]"
                    :key="year"
                    type="button"
                    :aria-pressed="filters.year === year"
                    :class="chip(filters.year === year)"
                    @click="visit({ year })"
                >
                    {{ year || 'Semua' }}
                </button>
            </div>
        </div>

        <p
            v-if="!stories.data.length"
            class="mt-12 text-center text-sm text-white/50"
        >
            {{
                filters.q || filters.year
                    ? 'Tidak ada cerita yang cocok dengan pencarian Anda.'
                    : 'Belum ada cerita.'
            }}
        </p>

        <ul v-else class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <li
                v-for="(story, i) in stories.data"
                :key="story.id"
                v-reveal="(i % 3) * 100"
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
                            class="block text-[10px] tracking-[.25em] text-gold uppercase"
                        >
                            Chapter {{ story.chapter }}
                        </span>
                        <span
                            class="mt-1 block font-heading text-2xl text-cream uppercase group-hover:text-gold"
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

        <PagerNav
            label="Halaman cerita"
            :current="stories.current_page"
            :last="stories.last_page"
            :href="(page) => href({ page })"
        />
    </main>
</template>
