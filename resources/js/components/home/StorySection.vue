<script setup lang="ts">
import { ref } from 'vue';
import type { SiteContent } from '@/types/content';
import { isImageReady } from '@/utils/image';

defineProps<{
    story: SiteContent['story'];
}>();

const ch1Loaded = ref(false);
const ch2Loaded = ref(false);
</script>

<template>
    <section id="story" class="border-y border-white/5 bg-surface py-24">
        <div class="mx-auto max-w-7xl px-6 lg:px-10">
            <div
                class="mb-14 flex flex-col justify-between gap-8 md:flex-row md:items-end"
            >
                <div v-reveal>
                    <p
                        class="mb-5 text-[10px] tracking-[.35em] text-gold uppercase"
                    >
                        {{ story.eyebrow }}
                    </p>
                    <h2
                        class="font-heading text-6xl leading-none font-bold uppercase sm:text-7xl"
                    >
                        {{ story.titlePrefix }}
                        <span class="text-gold">{{ story.titleAccent }}</span>
                    </h2>
                </div>

                <p
                    v-reveal="100"
                    class="max-w-sm text-sm leading-7 text-white/50"
                >
                    {{ story.subtitle }}
                </p>
            </div>

            <!-- CHAPTER 01 -->
            <div class="mb-20 grid items-center gap-8 md:grid-cols-2 lg:gap-16">
                <div
                    v-reveal="{ variant: 'left' }"
                    class="relative min-h-[300px] overflow-hidden bg-dark sm:min-h-[400px]"
                >
                    <div
                        v-if="!ch1Loaded"
                        class="absolute inset-0 animate-pulse bg-surface2"
                        aria-hidden="true"
                    />
                    <img
                        :src="story.chapter1.imageUrl"
                        :alt="`${story.chapter1.titleTop} ${story.chapter1.titleAccent}`"
                        loading="lazy"
                        decoding="async"
                        :class="[
                            'absolute inset-0 h-full w-full object-cover transition-opacity duration-500',
                            ch1Loaded ? 'opacity-100' : 'opacity-0',
                        ]"
                        :ref="(el) => isImageReady(el) && (ch1Loaded = true)"
                        @load="ch1Loaded = true"
                    />
                    <div
                        class="absolute inset-0"
                        style="
                            background: linear-gradient(
                                0deg,
                                color-mix(
                                    in srgb,
                                    var(--color-dark) 72%,
                                    transparent
                                ),
                                transparent 75%
                            );
                        "
                    />

                    <div class="absolute bottom-7 left-7 z-10">
                        <span
                            class="font-heading text-7xl font-bold text-white/25"
                            >{{ story.chapter1.number }}</span
                        >
                        <p class="text-xs tracking-[.25em] text-gold uppercase">
                            {{ story.chapter1.badge }}
                        </p>
                    </div>
                </div>

                <div v-reveal="{ variant: 'right', delay: 100 }">
                    <p
                        class="mb-5 text-[10px] tracking-[.3em] text-gold uppercase"
                    >
                        {{ story.chapter1.eyebrow }}
                    </p>
                    <h3
                        class="mb-7 font-heading text-4xl leading-none font-bold uppercase sm:text-5xl"
                    >
                        {{ story.chapter1.titleTop }}<br />
                        <span class="text-gold">{{
                            story.chapter1.titleAccent
                        }}</span>
                    </h3>

                    <p
                        v-for="(p, idx) in story.chapter1.paragraphs"
                        :key="idx"
                        :class="[
                            'text-sm leading-8',
                            idx === 0 ? 'text-white/65' : 'mt-5 text-white/50',
                        ]"
                    >
                        {{ p }}
                    </p>
                </div>
            </div>

            <!-- CHAPTER 02 -->
            <div class="mb-20 grid items-center gap-8 md:grid-cols-2 lg:gap-16">
                <div
                    v-reveal="{ variant: 'right' }"
                    class="relative min-h-[300px] overflow-hidden bg-dark sm:min-h-[400px] md:order-2"
                >
                    <div
                        v-if="!ch2Loaded"
                        class="absolute inset-0 animate-pulse bg-surface2"
                        aria-hidden="true"
                    />
                    <img
                        :src="story.chapter2.imageUrl"
                        :alt="`${story.chapter2.titleTop} ${story.chapter2.titleAccent}`"
                        loading="lazy"
                        decoding="async"
                        :class="[
                            'absolute inset-0 h-full w-full object-cover transition-opacity duration-500',
                            ch2Loaded ? 'opacity-100' : 'opacity-0',
                        ]"
                        :ref="(el) => isImageReady(el) && (ch2Loaded = true)"
                        @load="ch2Loaded = true"
                    />
                    <div
                        class="absolute inset-0"
                        style="
                            background: linear-gradient(
                                0deg,
                                color-mix(
                                    in srgb,
                                    var(--color-dark) 78%,
                                    transparent
                                ),
                                color-mix(
                                    in srgb,
                                    var(--color-dark) 8%,
                                    transparent
                                )
                            );
                        "
                    />

                    <div class="absolute bottom-7 left-7 z-10">
                        <span
                            class="font-heading text-7xl font-bold text-white/25"
                            >{{ story.chapter2.number }}</span
                        >
                        <p class="text-xs tracking-[.25em] text-gold uppercase">
                            {{ story.chapter2.badge }}
                        </p>
                    </div>
                </div>

                <div
                    v-reveal="{ variant: 'left', delay: 100 }"
                    class="md:order-1"
                >
                    <p
                        class="mb-5 text-[10px] tracking-[.3em] text-gold uppercase"
                    >
                        {{ story.chapter2.eyebrow }}
                    </p>
                    <h3
                        class="mb-7 font-heading text-4xl leading-none font-bold uppercase sm:text-5xl"
                    >
                        {{ story.chapter2.titleTop }}<br />
                        <span class="text-gold">{{
                            story.chapter2.titleAccent
                        }}</span>
                    </h3>

                    <p
                        v-for="(p, idx) in story.chapter2.paragraphs"
                        :key="idx"
                        :class="[
                            'text-sm leading-8',
                            idx === 0 ? 'text-white/65' : 'mt-5 text-white/50',
                        ]"
                    >
                        {{ p }}
                    </p>
                </div>
            </div>

            <!-- CHAPTER 03 -->
            <div class="border-t border-white/10 pt-16">
                <div class="grid gap-10 md:grid-cols-2 lg:gap-20">
                    <div v-reveal="{ variant: 'left' }">
                        <p
                            class="mb-5 text-[10px] tracking-[.3em] text-gold uppercase"
                        >
                            {{ story.chapter3.eyebrow }}
                        </p>
                        <h3
                            class="font-heading text-4xl leading-none font-bold uppercase sm:text-5xl"
                        >
                            {{ story.chapter3.titleTop }}<br />
                            <span class="text-gold">{{
                                story.chapter3.titleAccent
                            }}</span>
                        </h3>
                    </div>

                    <div v-reveal="{ variant: 'right', delay: 100 }">
                        <p
                            v-for="(p, idx) in story.chapter3.paragraphs"
                            :key="idx"
                            :class="[
                                'text-sm leading-8',
                                idx === 0
                                    ? 'text-white/65'
                                    : 'mt-5 text-white/50',
                            ]"
                        >
                            {{ p }}
                        </p>

                        <blockquote class="mt-8 border-l-2 border-gold pl-6">
                            <p
                                class="font-heading text-2xl text-cream uppercase italic sm:text-3xl"
                            >
                                {{ story.chapter3.quote }}
                            </p>
                        </blockquote>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
