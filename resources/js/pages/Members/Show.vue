<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Award, Layers, Share2, Shield } from 'lucide-vue-next';
import { computed } from 'vue';
import {
    index,
    show,
} from '@/actions/App/Http/Controllers/MemberDirectoryController';
import SeoHead from '@/components/common/SeoHead.vue';
import { useToast } from '@/composables/useToast';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Member, SeoMetaPayload } from '@/types/content';
import { renderSafeMarkdown } from '@/utils/markdown';
import { thumbUrl, useOriginal } from '@/utils/thumb';

defineOptions({ layout: AppLayout });

type Colleague = Pick<Member, 'id' | 'ic_name' | 'avatar_url' | 'rank'>;

const props = defineProps<{
    member: Member;
    colleagues: Colleague[];
    seo: SeoMetaPayload;
}>();

const toast = useToast();
const bioHtml = computed(() => renderSafeMarkdown(props.member.bio ?? ''));

const statusClass: Record<Member['status'], string> = {
    Active: 'border-emerald-500/40 bg-emerald-500/10 text-emerald-300',
    Inactive: 'border-amber-500/40 bg-amber-500/10 text-amber-300',
    Retired: 'border-white/20 bg-white/5 text-white/60',
};

async function copyShareLink() {
    try {
        await navigator.clipboard.writeText(window.location.href);
        toast.success('Link profil disalin!');
    } catch {
        toast.error('Tidak dapat menyalin link dari browser ini.');
    }
}
</script>

<template>
    <SeoHead :seo="seo" />

    <main class="mx-auto w-full max-w-6xl px-4 py-12 sm:px-6">
        <div class="flex items-center justify-between gap-3">
            <Link
                :href="index.url()"
                prefetch
                class="inline-flex items-center gap-2 text-[11px] tracking-[.2em] text-white/50 uppercase transition hover:text-gold"
            >
                <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
                Semua anggota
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

        <article :key="member.id" class="mt-8 grid gap-8 md:grid-cols-12">
            <div v-reveal="{ variant: 'left' }" class="md:col-span-5">
                <div
                    class="relative border border-gold/20 bg-dark md:sticky md:top-24"
                >
                    <img
                        :src="member.avatar_url"
                        :alt="`Foto karakter ${member.ic_name}`"
                        class="aspect-[4/5] w-full object-cover"
                    />
                    <div class="image-overlay absolute inset-0" />
                    <div class="absolute top-4 left-4 flex flex-wrap gap-2">
                        <span
                            v-if="member.is_high_command"
                            class="inline-flex items-center gap-1 bg-gold px-2.5 py-1 text-[9px] font-bold tracking-[.2em] text-dark uppercase"
                        >
                            <Shield class="h-3 w-3" aria-hidden="true" />
                            High Command
                        </span>
                        <span
                            :class="[
                                'inline-flex items-center border px-2.5 py-1 text-[9px] tracking-[.2em] uppercase',
                                statusClass[member.status],
                            ]"
                        >
                            {{ member.status }}
                        </span>
                    </div>
                </div>
            </div>

            <div
                v-reveal="{ variant: 'right', delay: 80 }"
                class="md:col-span-7"
            >
                <p class="text-[10px] tracking-[.3em] text-gold uppercase">
                    Dossier / In-Game Character
                </p>
                <h1
                    class="mt-1 font-heading text-4xl font-bold tracking-wide text-cream uppercase sm:text-6xl"
                >
                    {{ member.ic_name }}
                </h1>

                <div class="mt-6 grid grid-cols-2 gap-4">
                    <div class="border border-white/5 bg-dark/50 p-4">
                        <p
                            class="flex items-center gap-1.5 text-[9px] tracking-[.25em] text-white/45 uppercase"
                        >
                            <Award
                                class="h-3.5 w-3.5 text-gold"
                                aria-hidden="true"
                            />
                            Jabatan
                        </p>
                        <p
                            class="mt-1 font-heading text-xl text-gold uppercase"
                        >
                            {{ member.rank }}
                        </p>
                    </div>
                    <div class="border border-white/5 bg-dark/50 p-4">
                        <p
                            class="flex items-center gap-1.5 text-[9px] tracking-[.25em] text-white/45 uppercase"
                        >
                            <Layers
                                class="h-3.5 w-3.5 text-gold"
                                aria-hidden="true"
                            />
                            Divisi
                        </p>
                        <p
                            class="mt-1 font-heading text-xl text-cream uppercase"
                        >
                            {{ member.division }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="bioHtml"
                    class="prose-cartel prose prose-sm mt-8 max-w-none leading-relaxed prose-invert sm:prose-base"
                    v-html="bioHtml"
                />
                <p v-else class="mt-8 text-sm text-white/45">
                    Biografi belum ditulis.
                </p>
            </div>
        </article>

        <section
            v-if="colleagues.length"
            class="mt-16 border-t border-white/10 pt-10"
        >
            <h2 class="font-heading text-2xl text-cream uppercase">
                Rekan di {{ member.division }}
            </h2>
            <ul class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
                <li
                    v-for="(colleague, i) in colleagues"
                    :key="colleague.id"
                    v-reveal="i * 80"
                >
                    <Link
                        :href="show.url(colleague.id)"
                        prefetch
                        class="group block border border-white/10 bg-dark/40 transition hover:border-gold/50"
                    >
                        <img
                            :src="thumbUrl(colleague.avatar_url)"
                            :alt="colleague.ic_name"
                            loading="lazy"
                            class="aspect-square w-full object-cover grayscale transition group-hover:grayscale-0"
                            @error="useOriginal($event, colleague.avatar_url)"
                        />
                        <div class="p-3">
                            <p class="truncate text-sm text-cream">
                                {{ colleague.ic_name }}
                            </p>
                            <p
                                class="truncate text-[10px] tracking-wider text-gold uppercase"
                            >
                                {{ colleague.rank }}
                            </p>
                        </div>
                    </Link>
                </li>
            </ul>
        </section>
    </main>
</template>
