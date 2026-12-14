<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useJoinModal } from '@/composables/useJoinModal';
import type { SiteContent } from '@/types/content';
import { isImageReady } from '@/utils/image';

const props = defineProps<{
    hero: SiteContent['hero'];
    brand: SiteContent['brand'];
}>();

const { openJoinModal } = useJoinModal();
const bgLoaded = ref(false);
const charLoaded = ref(false);
const heroRevealed = ref(
    typeof document !== 'undefined' &&
        document.documentElement.dataset.lstReady === 'true',
);

const isAnchorLink = computed(() => props.hero.primaryBtnHref.startsWith('#'));

function revealHero() {
    heroRevealed.value = true;
}

onMounted(() => {
    if (document.documentElement.dataset.lstReady === 'true') {
        heroRevealed.value = true;
        return;
    }
    window.addEventListener('lst:preloader-done', revealHero, { once: true });
    window.setTimeout(revealHero, 3600);
});

onBeforeUnmount(() => {
    window.removeEventListener('lst:preloader-done', revealHero);
});
</script>

<template>
    <section
        class="relative flex min-h-[100svh] min-h-[700px] items-center overflow-hidden bg-dark py-28 md:py-32"
    >
        <!-- Background Image -->
        <img
            v-if="hero.bgImageUrl"
            :src="hero.bgImageUrl"
            alt=""
            aria-hidden="true"
            decoding="async"
            :class="[
                'pointer-events-none absolute inset-0 h-full w-full object-cover object-center transition-opacity duration-500 select-none',
                bgLoaded ? 'opacity-45' : 'opacity-0',
            ]"
            :ref="(el) => isImageReady(el) && (bgLoaded = true)"
            @load="bgLoaded = true"
        />

        <!-- Responsive Contrast Gradients -->
        <div
            class="pointer-events-none absolute inset-0 hidden md:block"
            style="
                background:
                    linear-gradient(
                        180deg,
                        color-mix(in srgb, var(--color-dark) 85%, transparent)
                            0%,
                        color-mix(in srgb, var(--color-dark) 55%, transparent)
                            45%,
                        var(--color-dark) 100%
                    ),
                    linear-gradient(
                        90deg,
                        color-mix(in srgb, var(--color-dark) 55%, transparent)
                            0%,
                        color-mix(in srgb, var(--color-dark) 78%, transparent)
                            55%,
                        color-mix(in srgb, var(--color-dark) 94%, transparent)
                            100%
                    );
            "
        />
        <div
            class="pointer-events-none absolute inset-0 md:hidden"
            style="
                background: linear-gradient(
                    180deg,
                    color-mix(in srgb, var(--color-dark) 72%, transparent) 0%,
                    color-mix(in srgb, var(--color-dark) 85%, transparent) 55%,
                    var(--color-dark) 100%
                );
            "
        />

        <div
            class="relative z-10 mx-auto w-full max-w-7xl px-6 pt-14 pb-8 md:pt-10 lg:px-10"
        >
            <div
                class="grid grid-cols-1 items-center gap-10 md:grid-cols-12 lg:gap-12"
            >
                <!-- LEFT (Desktop): Hero Character & SUV Artwork -->
                <div
                    v-if="hero.characterImageUrl"
                    class="relative order-2 flex items-center justify-center md:order-1 md:col-span-6 lg:col-span-6"
                >
                    <div
                        class="pointer-events-none absolute inset-6 rounded-full opacity-30 blur-3xl"
                        style="
                            background: radial-gradient(
                                circle,
                                color-mix(
                                        in srgb,
                                        var(--color-gold) 55%,
                                        transparent
                                    )
                                    0%,
                                color-mix(
                                        in srgb,
                                        var(--color-accent) 30%,
                                        transparent
                                    )
                                    55%,
                                transparent 75%
                            );
                        "
                        aria-hidden="true"
                    />
                    <div
                        v-if="!charLoaded"
                        class="aspect-square w-full max-w-[340px] animate-pulse rounded-full bg-surface/40 sm:max-w-[440px]"
                        aria-hidden="true"
                    />
                    <img
                        :src="hero.characterImageUrl"
                        :alt="`${brand.name} Artwork`"
                        fetchpriority="high"
                        decoding="async"
                        :class="[
                            'relative z-10 h-auto w-full max-w-[340px] object-contain drop-shadow-[0_24px_48px_rgba(0,0,0,0.85)] transition-all duration-700 ease-out select-none sm:max-w-[440px] md:max-w-full',
                            charLoaded && heroRevealed
                                ? 'scale-100 opacity-100'
                                : charLoaded
                                  ? 'scale-95 opacity-0'
                                  : 'absolute scale-95 opacity-0',
                        ]"
                        :ref="(el) => isImageReady(el) && (charLoaded = true)"
                        @load="charLoaded = true"
                    />
                </div>

                <!-- RIGHT (Desktop): Hero Copy & CTA -->
                <div
                    :class="[
                        'order-1 text-center md:order-2 md:text-left',
                        hero.characterImageUrl
                            ? 'md:col-span-6 lg:col-span-6'
                            : 'max-w-4xl md:col-span-12',
                    ]"
                >
                    <div
                        :class="[
                            'mb-7 flex items-center justify-center gap-3 transition-all duration-500 ease-out md:justify-start',
                            heroRevealed
                                ? 'translate-y-0 opacity-100'
                                : 'translate-y-2.5 opacity-0',
                        ]"
                    >
                        <span class="h-px w-8 bg-gold"></span>
                        <span
                            class="text-[10px] tracking-[.35em] text-gold uppercase sm:text-xs"
                        >
                            {{ hero.eyebrow }}
                        </span>
                        <span class="h-px w-8 bg-gold md:hidden"></span>
                    </div>

                    <h1
                        :class="[
                            'font-heading text-[clamp(3.75rem,7.2vw,7rem)] leading-[.84] font-black tracking-tight uppercase transition-all delay-75 duration-700 ease-out',
                            heroRevealed
                                ? 'translate-y-0 opacity-100'
                                : 'translate-y-3 opacity-0',
                        ]"
                    >
                        {{ hero.titleTop }}
                        <span class="block text-gold">{{
                            hero.titleAccent
                        }}</span>
                    </h1>

                    <p
                        :class="[
                            'mx-auto mt-7 max-w-lg text-sm leading-7 text-white/70 transition-all delay-150 duration-700 ease-out sm:text-base md:mx-0',
                            heroRevealed
                                ? 'translate-y-0 opacity-100'
                                : 'translate-y-3 opacity-0',
                        ]"
                    >
                        {{ hero.subtitle }}
                    </p>

                    <div
                        :class="[
                            'mt-9 flex flex-nowrap items-center justify-center gap-2 transition-all delay-200 duration-700 ease-out sm:gap-4 md:justify-start',
                            heroRevealed
                                ? 'translate-y-0 opacity-100'
                                : 'translate-y-3 opacity-0',
                        ]"
                    >
                        <a
                            v-if="isAnchorLink"
                            :href="hero.primaryBtnHref"
                            class="bg-accent px-5 py-4 text-[10px] font-bold tracking-wider whitespace-nowrap text-dark uppercase transition hover:bg-gold sm:px-8 sm:text-xs sm:tracking-widest"
                        >
                            {{ hero.primaryBtnText }}
                        </a>
                        <Link
                            v-else
                            :href="hero.primaryBtnHref"
                            class="bg-accent px-5 py-4 text-[10px] font-bold tracking-wider whitespace-nowrap text-dark uppercase transition hover:bg-gold sm:px-8 sm:text-xs sm:tracking-widest"
                        >
                            {{ hero.primaryBtnText }}
                        </Link>

                        <button
                            type="button"
                            class="cursor-pointer border border-white/25 px-5 py-4 text-[10px] tracking-wider whitespace-nowrap uppercase transition hover:border-gold hover:text-gold sm:px-8 sm:text-xs sm:tracking-widest"
                            @click="openJoinModal"
                        >
                            {{ hero.secondaryBtnText }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div
            :class="[
                'absolute inset-x-0 bottom-8 z-10 px-6 transition-opacity delay-300 duration-700 lg:px-10',
                heroRevealed ? 'opacity-100' : 'opacity-0',
            ]"
        >
            <div class="mx-auto flex max-w-7xl items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="h-px w-10 bg-gold"></span>
                    <span
                        class="text-[9px] tracking-[.3em] text-white/45 uppercase sm:text-[10px]"
                    >
                        {{ hero.bottomMotif }}
                    </span>
                </div>

                <div class="text-[10px] tracking-widest text-white/35">
                    {{ hero.codeLabel }}
                </div>
            </div>
        </div>
    </section>
</template>
