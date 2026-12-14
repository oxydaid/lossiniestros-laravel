<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { index } from '@/actions/App/Http/Controllers/GalleryController';
import SeoHead from '@/components/common/SeoHead.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiDialog from '@/components/ui/UiDialog.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { GalleryItem, SeoMetaPayload } from '@/types/content';
import { formatDate } from '@/utils/date';
import { thumbUrl, useOriginal } from '@/utils/thumb';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    items: {
        data: GalleryItem[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    categories: string[];
    category: string;
    seo: SeoMetaPayload;
}>();

const selectedIndex = ref<number | null>(null);
const selected = computed(() =>
    selectedIndex.value === null
        ? null
        : (props.items.data[selectedIndex.value] ?? null),
);

const caption = (item: GalleryItem) =>
    [item.category, formatDate(item.taken_at ?? '')]
        .filter(Boolean)
        .join(' · ');

function step(delta: -1 | 1) {
    if (selectedIndex.value === null) return;
    const target = selectedIndex.value + delta;
    if (props.items.data[target]) selectedIndex.value = target;
}

function handleKeydown(event: KeyboardEvent) {
    if (event.key === 'ArrowLeft') step(-1);
    else if (event.key === 'ArrowRight') step(1);
}

// Another page or category reuses this component, so close the viewer.
watch(
    () => props.items,
    () => (selectedIndex.value = null),
);

onMounted(() => window.addEventListener('keydown', handleKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <SeoHead :seo="seo" />

    <main class="mx-auto w-full max-w-7xl px-6 py-14 lg:px-10">
        <div v-reveal class="border-b border-white/10 pb-8">
            <p class="text-[10px] tracking-[.35em] text-gold uppercase">
                Gang Archive
            </p>
            <h1
                class="mt-2 font-heading text-5xl font-bold uppercase sm:text-7xl"
            >
                OUR <span class="text-gold">GALLERY.</span>
            </h1>
        </div>

        <nav
            v-if="categories.length"
            class="mt-8 flex flex-wrap gap-2"
            aria-label="Filter kategori"
        >
            <Link
                v-for="c in ['', ...categories]"
                :key="c"
                :href="index.url(c ? { query: { category: c } } : undefined)"
                preserve-scroll
                :aria-current="category === c ? 'true' : undefined"
                :class="[
                    'border px-4 py-2 text-[10px] tracking-[.2em] uppercase transition',
                    category === c
                        ? 'border-gold bg-gold font-bold text-dark'
                        : 'border-white/15 text-white/65 hover:border-gold',
                ]"
            >
                {{ c || 'Semua' }}
            </Link>
        </nav>

        <p
            v-if="!items.data.length"
            class="mt-12 text-center text-sm text-white/50"
        >
            Belum ada foto.
        </p>

        <ul class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
            <li
                v-for="(item, i) in items.data"
                :key="item.id"
                v-reveal="{ delay: (i % 4) * 80, variant: 'scale' }"
            >
                <button
                    type="button"
                    class="group block w-full cursor-pointer border border-white/10 text-left transition hover:border-gold/60"
                    @click="selectedIndex = i"
                >
                    <img
                        :src="thumbUrl(item.image_url)"
                        @error="useOriginal($event, item.image_url)"
                        :alt="item.title"
                        loading="lazy"
                        class="aspect-[4/3] w-full object-cover transition group-hover:opacity-85"
                    />
                    <span class="block px-3 py-2.5">
                        <span class="block truncate text-sm text-cream">{{
                            item.title
                        }}</span>
                        <span
                            class="mt-0.5 block truncate text-[10px] tracking-wider text-white/45 uppercase"
                        >
                            {{ caption(item) }}
                        </span>
                    </span>
                </button>
            </li>
        </ul>

        <nav
            v-if="items.last_page > 1"
            aria-label="Halaman galeri"
            class="mt-10 flex items-center justify-center gap-4 text-[11px] tracking-[.2em] uppercase"
        >
            <Link
                v-if="items.prev_page_url"
                :href="items.prev_page_url"
                class="border border-gold/60 px-5 py-2.5 text-gold transition hover:bg-gold hover:text-dark"
            >
                Sebelumnya
            </Link>
            <span class="text-white/45">
                {{ items.current_page }} / {{ items.last_page }}
            </span>
            <Link
                v-if="items.next_page_url"
                :href="items.next_page_url"
                class="border border-gold/60 px-5 py-2.5 text-gold transition hover:bg-gold hover:text-dark"
            >
                Berikutnya
            </Link>
        </nav>

        <UiDialog
            :open="selected !== null"
            :title="selected?.title"
            :description="selected ? caption(selected) : ''"
            max-width-class="max-w-5xl"
            @update:open="(open) => !open && (selectedIndex = null)"
        >
            <template v-if="selected && selectedIndex !== null">
                <img
                    :src="selected.image_url"
                    :alt="selected.title"
                    class="max-h-[75vh] w-full object-contain"
                />
                <div class="mt-4 flex items-center justify-between gap-3">
                    <UiButton
                        variant="outline"
                        :disabled="selectedIndex === 0"
                        @click="step(-1)"
                    >
                        <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                        <span>Sebelumnya</span>
                    </UiButton>
                    <span class="text-[11px] tracking-widest text-white/45">
                        {{ selectedIndex + 1 }} / {{ items.data.length }}
                    </span>
                    <UiButton
                        variant="outline"
                        :disabled="selectedIndex === items.data.length - 1"
                        @click="step(1)"
                    >
                        <span>Berikutnya</span>
                        <ChevronRight class="h-4 w-4" aria-hidden="true" />
                    </UiButton>
                </div>
            </template>
        </UiDialog>
    </main>
</template>
