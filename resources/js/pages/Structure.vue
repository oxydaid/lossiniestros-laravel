<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, Award, Layers, Shield, Users } from 'lucide-vue-next';
import { computed } from 'vue';
import { index as membersIndex } from '@/actions/App/Http/Controllers/MemberDirectoryController';
import SeoHead from '@/components/common/SeoHead.vue';
import { useJoinModal } from '@/composables/useJoinModal';
import AppLayout from '@/layouts/AppLayout.vue';
import type { DivisionItem, RankItem, SeoMetaPayload } from '@/types/content';

defineOptions({ layout: AppLayout });

defineProps<{
    divisions: DivisionItem[];
    ranks: RankItem[];
    divisionCounts: Record<string, number>;
    rankCounts: Record<string, number>;
    seo: SeoMetaPayload;
}>();

const page = usePage();
const brand = computed(() => page.props.site.brand);
const { openJoinModal } = useJoinModal();
</script>

<template>
    <SeoHead :seo="seo" />

    <main class="flex-1 bg-dark px-6 py-16 sm:py-24 lg:px-10">
        <div class="mx-auto max-w-7xl">
            <div
                v-reveal
                class="flex flex-col justify-between gap-6 border-b border-white/10 pb-10 md:flex-row md:items-end"
            >
                <div>
                    <p
                        class="mb-4 flex items-center gap-2 text-[10px] tracking-[.35em] text-gold uppercase"
                    >
                        <Shield class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Organization &amp; Chain of Command</span>
                    </p>
                    <h1
                        class="font-heading text-5xl leading-none font-black uppercase sm:text-7xl"
                    >
                        DIVISIONS &amp; <span class="text-gold">RANKS.</span>
                    </h1>
                </div>

                <div class="flex flex-col gap-4 md:items-end">
                    <p
                        class="max-w-md text-sm leading-7 text-white/55 md:text-right"
                    >
                        Panduan resmi pembagian divisi operasional serta
                        hierarki kepangkatan di dalam {{ brand.name }}.
                    </p>
                    <Link
                        :href="membersIndex.url()"
                        prefetch
                        class="inline-flex w-fit items-center gap-2 border border-gold/60 px-5 py-2.5 text-[10px] tracking-[.2em] text-gold uppercase transition hover:bg-gold hover:text-dark"
                    >
                        <Users class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Lihat Daftar Anggota</span>
                    </Link>
                </div>
            </div>

            <section
                aria-labelledby="divisions-heading"
                class="border-b border-white/10 py-14 sm:py-16"
            >
                <div
                    v-reveal
                    class="mb-10 flex flex-col justify-between gap-4 sm:flex-row sm:items-end"
                >
                    <div>
                        <p
                            class="mb-3 flex items-center gap-2 text-[10px] tracking-[.35em] text-gold uppercase"
                        >
                            <Layers class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>01 / Operational Units</span>
                        </p>
                        <h2
                            id="divisions-heading"
                            class="font-heading text-4xl leading-none font-bold uppercase sm:text-5xl"
                        >
                            DIVISI <span class="text-gold">ORGANISASI</span>
                        </h2>
                    </div>
                    <p class="text-xs tracking-wider text-white/45 uppercase">
                        Total {{ divisions.length }} Divisi
                    </p>
                </div>

                <p
                    v-if="!divisions.length"
                    class="border border-white/10 bg-surface p-10 text-center text-sm text-white/50"
                >
                    Belum ada data divisi yang dipublikasikan.
                </p>

                <div v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="(division, idx) in divisions"
                        :key="division.id"
                        v-reveal="(idx % 3) * 90"
                        class="group flex flex-col justify-between gap-6 border border-white/10 bg-surface p-6 transition hover:border-gold/50 sm:p-7"
                    >
                        <div>
                            <div
                                class="mb-5 flex items-center justify-between gap-3"
                            >
                                <span
                                    class="border border-gold/30 bg-dark px-2 py-0.5 text-[10px] font-semibold tracking-[.2em] text-gold"
                                >
                                    {{ String(idx + 1).padStart(2, '0') }}
                                </span>
                                <span
                                    class="text-[10px] tracking-[.2em] text-white/45 uppercase"
                                >
                                    {{ divisionCounts[division.name] ?? 0 }}
                                    anggota aktif
                                </span>
                            </div>
                            <h3
                                class="font-heading text-2xl font-bold text-cream uppercase transition group-hover:text-gold sm:text-3xl"
                            >
                                {{ division.name }}
                            </h3>
                            <p class="mt-3 text-sm leading-7 text-white/65">
                                {{
                                    division.description ||
                                    'Unit operasional dalam struktur organisasi.'
                                }}
                            </p>
                        </div>

                        <div class="border-t border-white/5 pt-4">
                            <Link
                                :href="
                                    membersIndex.url({
                                        query: { division: division.name },
                                    })
                                "
                                class="inline-flex items-center gap-2 text-[10px] tracking-[.22em] text-gold/85 uppercase transition hover:text-gold"
                            >
                                <span>Lihat Anggota Divisi</span>
                                <ArrowRight
                                    class="h-3.5 w-3.5 transition-transform group-hover:translate-x-1"
                                    aria-hidden="true"
                                />
                            </Link>
                        </div>
                    </article>
                </div>
            </section>

            <section aria-labelledby="ranks-heading" class="py-14 sm:py-16">
                <div
                    v-reveal
                    class="mb-10 flex flex-col justify-between gap-4 sm:flex-row sm:items-end"
                >
                    <div>
                        <p
                            class="mb-3 flex items-center gap-2 text-[10px] tracking-[.35em] text-gold uppercase"
                        >
                            <Award class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>02 / Chain of Command</span>
                        </p>
                        <h2
                            id="ranks-heading"
                            class="font-heading text-4xl leading-none font-bold uppercase sm:text-5xl"
                        >
                            HIERARKI <span class="text-gold">JABATAN</span>
                        </h2>
                    </div>
                    <p class="text-xs tracking-wider text-white/45 uppercase">
                        Diurutkan dari otoritas tertinggi
                    </p>
                </div>

                <p
                    v-if="!ranks.length"
                    class="border border-white/10 bg-surface p-10 text-center text-sm text-white/50"
                >
                    Belum ada data jabatan yang dipublikasikan.
                </p>

                <ol v-else class="space-y-4">
                    <li
                        v-for="(rank, idx) in ranks"
                        :key="rank.id"
                        v-reveal="{
                            variant: 'left',
                            delay: Math.min(idx, 6) * 60,
                        }"
                        :class="[
                            'flex flex-col justify-between gap-4 border bg-surface p-5 transition sm:flex-row sm:items-center sm:gap-8 sm:p-7',
                            idx === 0
                                ? 'border-gold/50 bg-gradient-to-r from-gold/[0.07] to-surface'
                                : 'border-white/10 hover:border-gold/35',
                        ]"
                    >
                        <div class="flex items-start gap-5 sm:items-center">
                            <div
                                :class="[
                                    'flex h-16 w-16 shrink-0 flex-col items-center justify-center border',
                                    idx === 0
                                        ? 'border-gold bg-gold text-dark'
                                        : 'border-gold/30 bg-dark text-gold',
                                ]"
                            >
                                <span
                                    class="text-[8px] tracking-[.22em] uppercase opacity-80"
                                    >Level</span
                                >
                                <span
                                    class="mt-0.5 font-heading text-2xl leading-none font-black"
                                >
                                    {{
                                        String(rank.hierarchy_level).padStart(
                                            2,
                                            '0',
                                        )
                                    }}
                                </span>
                            </div>
                            <div>
                                <h3
                                    class="font-heading text-2xl font-bold text-cream uppercase sm:text-3xl"
                                >
                                    {{ rank.name }}
                                </h3>
                                <p
                                    class="mt-1 max-w-2xl text-sm leading-relaxed text-white/65"
                                >
                                    {{
                                        rank.description ||
                                        'Jabatan resmi dalam hierarki organisasi.'
                                    }}
                                </p>
                            </div>
                        </div>
                        <span
                            class="shrink-0 self-end text-[10px] tracking-[.25em] text-white/35 uppercase sm:self-center"
                        >
                            {{ rankCounts[rank.name] ?? 0 }} anggota
                        </span>
                    </li>
                </ol>
            </section>

            <section
                v-reveal
                class="mt-4 flex flex-col justify-between gap-6 border border-gold/25 bg-surface p-8 sm:p-10 md:flex-row md:items-center"
            >
                <div>
                    <p
                        class="mb-2 text-[10px] tracking-[.3em] text-gold uppercase"
                    >
                        Recruitment &amp; Roster
                    </p>
                    <h3
                        class="font-heading text-3xl font-bold text-cream uppercase sm:text-4xl"
                    >
                        Siap Menjadi Bagian Dari
                        <span class="text-gold">{{ brand.name }}</span>?
                    </h3>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-3">
                    <Link
                        :href="membersIndex.url()"
                        class="border border-white/20 px-6 py-3 text-[11px] tracking-[.2em] text-cream uppercase transition hover:border-gold hover:text-gold"
                    >
                        All Members
                    </Link>
                    <button
                        type="button"
                        class="cursor-pointer bg-gold px-6 py-3 text-[11px] font-bold tracking-[.2em] text-dark uppercase transition hover:bg-cream"
                        @click="openJoinModal"
                    >
                        {{ brand.navJoinText }} ↗
                    </button>
                </div>
            </section>
        </div>
    </main>
</template>
