<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Share2 } from 'lucide-vue-next';
import { computed } from 'vue';
import { index, show } from '@/actions/App/Http/Controllers/StoryController';
import ChatLineText from '@/components/common/ChatLineText.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SeoMetaPayload, Story } from '@/types/content';
import { parseChatlog } from '@/utils/chatlog';
import { formatDate } from '@/utils/date';
import { renderSafeMarkdown } from '@/utils/markdown';

defineOptions({ layout: AppLayout });

type StoryLink = Pick<Story, 'id' | 'title'>;

const props = defineProps<{
    story: Story;
    previous?: StoryLink | null;
    next?: StoryLink | null;
    seo: SeoMetaPayload;
}>();

const toast = useToast();

const narrativeHtml = computed(() =>
    props.story.narrative ? renderSafeMarkdown(props.story.narrative) : '',
);

async function copyShareLink() {
    try {
        await navigator.clipboard.writeText(window.location.href);
        toast.success('Link cerita disalin! Siap dibagikan ke Discord.');
    } catch {
        toast.error('Tidak dapat menyalin link dari browser ini.');
    }
}
</script>

<template>
    <SeoHead :seo="seo" />

    <main class="mx-auto w-full max-w-3xl px-4 py-12 sm:px-6">
        <div class="flex items-center justify-between gap-3">
            <Link
                :href="index.url()"
                prefetch
                class="inline-flex items-center gap-2 text-[11px] tracking-[.2em] text-white/50 uppercase transition hover:text-gold"
            >
                <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
                Semua cerita
            </Link>

            <button
                type="button"
                class="inline-flex cursor-pointer items-center gap-2 border border-white/15 px-3.5 py-1.5 text-[10px] tracking-[.18em] text-white/70 uppercase transition hover:border-gold hover:text-gold"
                @click="copyShareLink"
            >
                <Share2 class="h-3.5 w-3.5" aria-hidden="true" />
                <span>Salin Link</span>
            </button>
        </div>

        <article :key="story.id" class="mt-6">
            <div v-reveal>
                <p
                    v-if="story.chapter"
                    class="mb-2 text-[10px] tracking-[.3em] text-white/50 uppercase"
                >
                    Chapter {{ story.chapter }}
                </p>
                <h1
                    class="font-heading text-4xl font-bold text-gold uppercase sm:text-6xl"
                >
                    {{ story.title }}
                </h1>
                <p class="mt-2 text-xs text-white/50">
                    {{
                        [formatDate(story.story_date ?? ''), story.participants]
                            .filter(Boolean)
                            .join(' · ')
                    }}
                </p>
            </div>

            <div
                v-if="narrativeHtml"
                class="prose-cartel prose prose-sm mt-6 max-w-none leading-relaxed prose-invert sm:prose-base"
                v-html="narrativeHtml"
            />

            <!-- Reveal threshold is relative to element height, so animate each panel, not the article. -->
            <figure
                v-for="(panel, i) in story.panels"
                :key="i"
                v-reveal
                class="@container relative mt-8 border border-white/10 bg-surface"
            >
                <img
                    :src="panel.image_url"
                    :alt="`${story.title}, panel ${i + 1}`"
                    :loading="i ? 'lazy' : 'eager'"
                    class="h-auto w-full"
                />
                <!-- In-game chat look: left-aligned over the screenshot, sized to the image width, outlined for any background. -->
                <figcaption
                    v-for="(text, place) in {
                        top: panel.text,
                        bottom: panel.text_bottom,
                    }"
                    v-show="text"
                    :key="place"
                    :class="[
                        'absolute inset-x-0 px-[1.5cqw] text-[clamp(9px,1.9cqw,17px)] leading-snug font-semibold break-words [text-shadow:0_0_2px_#000,1px_1px_1px_#000,-1px_-1px_1px_#000,1px_-1px_1px_#000,-1px_1px_1px_#000]',
                        place === 'top'
                            ? 'top-0 pt-[1.2cqw]'
                            : 'bottom-0 pb-[1.2cqw]',
                    ]"
                >
                    <ChatLineText
                        v-for="(line, j) in parseChatlog(text ?? '')"
                        :key="j"
                        :line="line"
                    />
                </figcaption>
            </figure>
        </article>

        <nav
            v-if="previous || next"
            aria-label="Navigasi Episode SSRP"
            class="mt-12 grid gap-4 border-t border-white/10 pt-8 sm:grid-cols-2"
        >
            <Link
                v-if="previous"
                :href="show.url(previous.id)"
                class="group min-w-0 border border-white/10 bg-surface p-4 text-left transition hover:border-gold/60"
            >
                <span
                    class="inline-flex items-center gap-1.5 text-[10px] tracking-[.2em] text-white/45 uppercase group-hover:text-gold"
                >
                    <ArrowLeft class="h-3 w-3" aria-hidden="true" />
                    <span>Cerita Sebelumnya</span>
                </span>
                <span
                    class="mt-1 block truncate font-heading text-xl text-cream uppercase group-hover:text-gold"
                >
                    {{ previous.title }}
                </span>
            </Link>
            <div v-else class="hidden sm:block" />

            <Link
                v-if="next"
                :href="show.url(next.id)"
                class="group min-w-0 border border-white/10 bg-surface p-4 text-right transition hover:border-gold/60"
            >
                <span
                    class="inline-flex items-center justify-end gap-1.5 text-[10px] tracking-[.2em] text-white/45 uppercase group-hover:text-gold"
                >
                    <span>Cerita Berikutnya</span>
                    <ArrowRight class="h-3 w-3" aria-hidden="true" />
                </span>
                <span
                    class="mt-1 block truncate font-heading text-xl text-cream uppercase group-hover:text-gold"
                >
                    {{ next.title }}
                </span>
            </Link>
        </nav>
    </main>
</template>
