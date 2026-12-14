<script setup lang="ts">
import { MapPin } from 'lucide-vue-next';
import { ref } from 'vue';
import type { SiteContent } from '@/types/content';
import { isImageReady } from '@/utils/image';

defineProps<{
    territory: SiteContent['territory'];
}>();

const bgLoaded = ref(false);
</script>

<template>
    <section
        id="territory"
        class="relative flex min-h-[480px] items-center overflow-hidden bg-dark sm:min-h-[550px]"
    >
        <div
            v-if="!bgLoaded"
            class="absolute inset-0 animate-pulse bg-surface"
            aria-hidden="true"
        />
        <img
            :src="territory.bgImageUrl"
            alt=""
            aria-hidden="true"
            loading="lazy"
            decoding="async"
            :class="[
                'absolute inset-0 h-full w-full object-cover transition-opacity duration-500',
                bgLoaded ? 'opacity-100' : 'opacity-0',
            ]"
            :ref="(el) => isImageReady(el) && (bgLoaded = true)"
            @load="bgLoaded = true"
        />
        <div
            class="absolute inset-0"
            style="
                background: linear-gradient(
                    90deg,
                    color-mix(in srgb, var(--color-dark) 78%, transparent),
                    color-mix(in srgb, var(--color-dark) 25%, transparent)
                );
            "
        />

        <div
            class="relative z-10 mx-auto w-full max-w-7xl px-6 py-20 sm:py-24 lg:px-10"
        >
            <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-12">
                <div class="lg:col-span-6">
                    <p
                        v-reveal
                        class="mb-6 text-[10px] tracking-[.35em] text-gold uppercase"
                    >
                        {{ territory.eyebrow }}
                    </p>

                    <h2
                        v-reveal="80"
                        class="font-heading text-7xl leading-[.85] font-black uppercase sm:text-8xl lg:text-9xl"
                    >
                        {{ territory.titleTop }}<br />
                        <span class="text-gold">{{
                            territory.titleAccent
                        }}</span>
                    </h2>

                    <div
                        v-reveal="140"
                        class="mt-9 mb-8 h-px w-20 bg-gold"
                    ></div>

                    <p
                        v-reveal="180"
                        class="max-w-md text-sm leading-8 text-white/75 sm:text-base"
                    >
                        {{ territory.description }}
                    </p>

                    <div v-reveal="240" class="mt-9 flex items-center gap-4">
                        <span
                            class="h-2 w-2 rounded-full bg-gold"
                            aria-hidden="true"
                        ></span>
                        <span
                            class="text-[10px] tracking-[.3em] text-white/65 uppercase"
                        >
                            {{ territory.badgeText }}
                        </span>
                    </div>
                </div>

                <div
                    v-if="territory.zones?.length"
                    class="space-y-3 lg:col-span-6"
                >
                    <div
                        v-for="(zone, idx) in territory.zones"
                        :key="idx"
                        v-reveal="{ variant: 'right', delay: 120 + idx * 90 }"
                        class="border border-white/15 bg-dark/80 p-4 backdrop-blur-sm transition hover:border-gold/50 sm:p-5"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <h3
                                class="flex items-center gap-2 font-heading text-xl font-bold text-cream uppercase sm:text-2xl"
                            >
                                <MapPin
                                    class="h-4 w-4 shrink-0 text-gold"
                                    aria-hidden="true"
                                />
                                <span>{{ zone.name }}</span>
                            </h3>
                            <span
                                v-if="zone.tag"
                                class="shrink-0 border border-gold/40 bg-gold/10 px-2 py-0.5 text-[9px] tracking-[.2em] text-gold uppercase"
                            >
                                {{ zone.tag }}
                            </span>
                        </div>
                        <p
                            v-if="zone.description"
                            class="mt-2 text-xs leading-relaxed text-white/65 sm:text-sm"
                        >
                            {{ zone.description }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-reveal="{ variant: 'scale', delay: 200 }"
            class="pointer-events-none absolute right-6 bottom-6 z-0 hidden opacity-45 select-none sm:block lg:right-10"
        >
            <span
                class="outline-text font-heading text-7xl font-bold sm:text-9xl"
            >
                {{ territory.watermark }}
            </span>
        </div>
    </section>
</template>
