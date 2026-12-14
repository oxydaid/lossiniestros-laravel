<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Check, Shield, UserPlus } from 'lucide-vue-next';
import { computed } from 'vue';
import SeoHead from '@/components/common/SeoHead.vue';
import { useJoinModal } from '@/composables/useJoinModal';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SeoMetaPayload, SiteContent } from '@/types/content';

defineOptions({ layout: AppLayout });

defineProps<{
    rules: SiteContent['rules'];
    seo: SeoMetaPayload;
}>();

const page = usePage();
const brand = computed(() => page.props.site.brand);
const { openJoinModal } = useJoinModal();
</script>

<template>
    <SeoHead :seo="seo" />

    <main class="flex-1 bg-dark px-6 py-16 sm:py-24 lg:px-10">
        <div class="mx-auto max-w-5xl">
            <div
                v-reveal
                class="flex flex-col justify-between gap-6 border-b border-white/10 pb-10 md:flex-row md:items-end"
            >
                <div>
                    <p
                        class="mb-4 flex items-center gap-2 text-[10px] tracking-[.35em] text-gold uppercase"
                    >
                        <Shield class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>{{ rules.eyebrow }}</span>
                    </p>
                    <h1
                        class="font-heading text-5xl leading-none font-black uppercase sm:text-7xl"
                    >
                        {{ rules.titleTop }}
                        <span class="text-gold">{{ rules.titleAccent }}</span>
                    </h1>
                </div>

                <div class="flex flex-col gap-4 md:items-end">
                    <p
                        class="max-w-md text-sm leading-7 text-white/60 md:text-right"
                    >
                        {{ rules.subtitle }}
                    </p>
                    <button
                        type="button"
                        class="inline-flex w-fit cursor-pointer items-center gap-2 border border-gold/60 px-5 py-2.5 text-[10px] tracking-[.2em] text-gold uppercase transition hover:bg-gold hover:text-dark"
                        @click="openJoinModal"
                    >
                        <UserPlus class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>{{ brand.navJoinText }}</span>
                    </button>
                </div>
            </div>

            <div class="mt-10 grid gap-6 md:grid-cols-2">
                <section
                    v-for="(group, idx) in rules.groups"
                    :key="idx"
                    v-reveal="{ variant: idx % 2 ? 'right' : 'left' }"
                    class="space-y-5 border border-white/10 bg-surface p-6 sm:p-7"
                >
                    <div
                        class="flex items-start justify-between gap-3 border-b border-white/10 pb-4"
                    >
                        <h2
                            class="font-heading text-2xl font-bold text-cream uppercase sm:text-3xl"
                        >
                            {{ group.title }}
                        </h2>
                        <span
                            v-if="group.tag"
                            class="shrink-0 border border-gold/40 bg-gold/10 px-2.5 py-1 text-[10px] tracking-[.2em] text-gold uppercase"
                        >
                            {{ group.tag }}
                        </span>
                    </div>
                    <ul class="space-y-3">
                        <li
                            v-for="(item, iIdx) in group.items"
                            :key="iIdx"
                            class="flex items-start gap-3 text-sm leading-relaxed text-cream/85"
                        >
                            <Check
                                class="mt-1 h-4 w-4 shrink-0 text-gold"
                                aria-hidden="true"
                            />
                            <span>{{ item }}</span>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </main>
</template>
