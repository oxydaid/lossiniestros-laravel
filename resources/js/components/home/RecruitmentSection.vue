<script setup lang="ts">
import { useJoinModal } from '@/composables/useJoinModal';
import type { SiteContent } from '@/types/content';

defineProps<{
    recruitment: SiteContent['recruitment'];
    brand: SiteContent['brand'];
}>();

const { openJoinModal } = useJoinModal();
</script>

<template>
    <section
        id="join"
        class="relative overflow-hidden border-y border-gold/20 bg-surface py-28 sm:py-36"
    >
        <div
            class="pointer-events-none absolute -top-20 -right-16 font-heading text-[300px] font-black text-white/[.015] select-none"
            aria-hidden="true"
        >
            {{ brand.shortName }}
        </div>

        <div class="relative z-10 mx-auto max-w-5xl px-6 text-center">
            <p
                v-reveal
                class="mb-7 text-[10px] tracking-[.4em] text-gold uppercase"
            >
                {{ recruitment.eyebrow }}
            </p>

            <h2
                v-reveal="80"
                class="font-heading text-6xl leading-[.85] font-black uppercase sm:text-8xl lg:text-9xl"
            >
                {{ recruitment.titleTop }}<br />
                <span class="text-gold">{{ recruitment.titleAccent }}</span>
            </h2>

            <p
                v-reveal="150"
                class="mx-auto mt-8 max-w-md text-sm leading-8 text-white/55 sm:text-base"
            >
                {{ recruitment.description }}
            </p>

            <div v-reveal="220">
                <button
                    type="button"
                    class="mt-11 inline-flex cursor-pointer items-center gap-4 bg-gold px-9 py-5 text-[10px] font-bold tracking-[.2em] text-dark uppercase transition hover:bg-cream sm:px-12 sm:text-xs"
                    @click="openJoinModal"
                >
                    <span>{{ recruitment.ctaText }}</span>
                    <span class="text-lg" aria-hidden="true">↗</span>
                </button>
            </div>

            <p
                v-reveal="280"
                class="mt-7 text-[9px] tracking-[.2em] text-white/35 uppercase"
            >
                {{ recruitment.helperText }}
            </p>
        </div>
    </section>
</template>
