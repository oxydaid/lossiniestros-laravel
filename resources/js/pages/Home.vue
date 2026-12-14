<script setup lang="ts">
import { defineAsyncComponent, onMounted } from 'vue';
import SeoHead from '@/components/common/SeoHead.vue';
import HeroSection from '@/components/home/HeroSection.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Member, SeoMetaPayload, SiteContent } from '@/types/content';

defineOptions({ layout: AppLayout });

defineProps<{
    content: SiteContent;
    highCommand?: Member[];
    seo: SeoMetaPayload;
}>();

const IdentitySection = defineAsyncComponent(
    () => import('@/components/home/IdentitySection.vue'),
);
const StorySection = defineAsyncComponent(
    () => import('@/components/home/StorySection.vue'),
);
const HighCommandSection = defineAsyncComponent(
    () => import('@/components/home/HighCommandSection.vue'),
);
const TerritorySection = defineAsyncComponent(
    () => import('@/components/home/TerritorySection.vue'),
);
const RecruitmentSection = defineAsyncComponent(
    () => import('@/components/home/RecruitmentSection.vue'),
);

onMounted(() => {
    const hashId = window.location.hash.replace(/^#/, '');
    if (!hashId) {
        return;
    }

    const scrollHash = (attempt = 0) => {
        const el = document.getElementById(hashId);
        if (el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }
        if (attempt < 20) {
            window.setTimeout(() => scrollHash(attempt + 1), 60);
        }
    };

    if (document.documentElement.dataset.lstReady === 'true') {
        window.setTimeout(() => scrollHash(), 50);
    } else {
        window.addEventListener('lst:preloader-done', () => scrollHash(), {
            once: true,
        });
    }
});
</script>

<template>
    <div>
        <SeoHead :seo="seo" />

        <main class="bg-dark">
            <HeroSection :hero="content.hero" :brand="content.brand" />

            <Suspense>
                <IdentitySection :identity="content.identity" />
                <template #fallback>
                    <section
                        id="identity"
                        class="mx-auto max-w-7xl px-6 py-28 lg:px-10"
                    >
                        <div class="h-64 animate-pulse rounded bg-surface/50" />
                    </section>
                </template>
            </Suspense>

            <Suspense>
                <StorySection :story="content.story" />
                <template #fallback>
                    <section
                        id="story"
                        class="border-y border-white/5 bg-surface py-24"
                    >
                        <div class="mx-auto max-w-7xl px-6 lg:px-10">
                            <div
                                class="h-96 animate-pulse rounded bg-dark/60"
                            />
                        </div>
                    </section>
                </template>
            </Suspense>

            <Suspense>
                <HighCommandSection
                    :command="content.command"
                    :members="highCommand"
                />
                <template #fallback>
                    <section
                        id="command"
                        class="mx-auto max-w-7xl px-6 py-28 lg:px-10"
                    >
                        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                            <div
                                v-for="n in 4"
                                :key="n"
                                class="aspect-[3/4] animate-pulse bg-surface"
                            />
                        </div>
                    </section>
                </template>
            </Suspense>

            <Suspense>
                <TerritorySection :territory="content.territory" />
                <template #fallback>
                    <section
                        id="territory"
                        class="min-h-[480px] animate-pulse bg-surface/40"
                    />
                </template>
            </Suspense>

            <Suspense>
                <RecruitmentSection
                    :recruitment="content.recruitment"
                    :brand="content.brand"
                />
                <template #fallback>
                    <section
                        id="join"
                        class="border-y border-gold/20 bg-surface py-28"
                    >
                        <div
                            class="mx-auto h-48 max-w-3xl animate-pulse bg-dark/40"
                        />
                    </section>
                </template>
            </Suspense>
        </main>
    </div>
</template>
