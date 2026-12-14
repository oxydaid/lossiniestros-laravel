<script setup lang="ts">
import type { SiteContent } from '@/types/content';

defineProps<{
    identity: SiteContent['identity'];
}>();
</script>

<template>
    <section id="identity" class="relative px-6 py-28 lg:px-10 lg:py-36">
        <div class="mx-auto max-w-7xl">
            <div class="grid items-center gap-16 md:grid-cols-2 lg:gap-24">
                <div v-reveal="{ variant: 'left' }">
                    <p
                        class="mb-6 text-[10px] tracking-[.35em] text-gold uppercase"
                    >
                        {{ identity.eyebrow }}
                    </p>

                    <h2
                        class="font-heading text-6xl leading-[.9] font-bold uppercase sm:text-7xl lg:text-8xl"
                    >
                        {{ identity.titleLine1 }}<br />
                        {{ identity.titleLine2 }}<br />
                        <span class="text-gold">{{
                            identity.titleAccent
                        }}</span>
                    </h2>

                    <div class="gold-line mt-9 h-px w-20"></div>
                </div>

                <div>
                    <p
                        v-reveal="{ variant: 'right', delay: 80 }"
                        class="text-sm leading-8 text-white/70 sm:text-base"
                    >
                        {{ identity.paragraph1 }}
                    </p>

                    <p
                        v-reveal="{ variant: 'right', delay: 160 }"
                        class="mt-5 text-sm leading-8 text-white/55"
                    >
                        {{ identity.paragraph2 }}
                    </p>

                    <div
                        class="mt-10 grid grid-cols-2 gap-6 border-t border-white/10 pt-8"
                    >
                        <div
                            v-for="(stat, idx) in identity.stats"
                            :key="idx"
                            v-reveal="200 + idx * 80"
                        >
                            <p
                                class="text-[9px] tracking-[.25em] text-white/40 uppercase"
                            >
                                {{ stat.label }}
                            </p>
                            <p
                                :class="[
                                    'mt-2 font-heading text-2xl uppercase sm:text-3xl',
                                    stat.accent ? 'text-gold' : 'text-cream',
                                ]"
                            >
                                {{ stat.value }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
