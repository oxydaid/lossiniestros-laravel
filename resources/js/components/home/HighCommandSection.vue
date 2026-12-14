<script setup lang="ts">
import { Deferred, Link } from '@inertiajs/vue3';
import { Users } from 'lucide-vue-next';
import { ref } from 'vue';
import { index as membersIndex } from '@/actions/App/Http/Controllers/MemberDirectoryController';
import MemberDetailModal from '@/components/members/MemberDetailModal.vue';
import type { Member, SiteContent } from '@/types/content';
import { thumbUrl, useOriginal } from '@/utils/thumb';

defineProps<{
    command: SiteContent['command'];
    members?: Member[];
}>();

const selectedMember = ref<Member | null>(null);
</script>

<template>
    <section id="command" class="px-6 py-28 lg:px-10 lg:py-36">
        <div class="mx-auto max-w-7xl">
            <div
                class="mb-16 flex flex-col justify-between gap-8 md:flex-row md:items-end"
            >
                <div v-reveal>
                    <p
                        class="mb-5 text-[10px] tracking-[.35em] text-gold uppercase"
                    >
                        {{ command.eyebrow }}
                    </p>
                    <h2
                        class="font-heading text-6xl leading-none font-bold uppercase sm:text-7xl"
                    >
                        {{ command.titlePrefix }}
                        <span class="text-gold">{{ command.titleAccent }}</span>
                    </h2>
                </div>

                <div v-reveal="100" class="flex flex-col gap-4 sm:items-end">
                    <p
                        class="max-w-sm text-sm leading-7 text-white/50 md:text-right"
                    >
                        {{ command.subtitle }}
                    </p>
                    <Link
                        :href="membersIndex.url()"
                        prefetch
                        class="inline-flex w-fit items-center gap-2 border border-gold/60 px-5 py-2.5 text-[10px] tracking-[.2em] text-gold uppercase transition hover:bg-gold hover:text-dark"
                    >
                        <Users class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>{{ command.viewAllBtnText }}</span>
                    </Link>
                </div>
            </div>

            <Deferred data="highCommand">
                <template #fallback>
                    <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                        <div v-for="n in 4" :key="n" class="animate-pulse">
                            <div
                                class="aspect-[3/4] border border-white/5 bg-surface"
                            />
                            <div class="mt-3 h-3.5 w-2/3 bg-surface" />
                        </div>
                    </div>
                </template>

                <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                    <article
                        v-for="(member, index) in members ?? []"
                        :key="member.id"
                        v-reveal="index * 90"
                        class="group"
                    >
                        <button
                            type="button"
                            class="w-full cursor-pointer text-left focus-visible:outline-gold"
                            :aria-label="`Lihat detail ${member.ic_name} (${member.rank})`"
                            @click="selectedMember = member"
                        >
                            <div
                                class="relative aspect-[3/4] overflow-hidden border border-white/5 bg-surface transition group-hover:border-gold/50"
                            >
                                <img
                                    :src="thumbUrl(member.avatar_url)"
                                    @error="
                                        useOriginal($event, member.avatar_url)
                                    "
                                    :alt="`Portrait ${member.ic_name}`"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-full w-full object-cover object-top grayscale transition duration-700 group-hover:scale-105 group-hover:grayscale-0"
                                />
                                <div class="image-overlay absolute inset-0" />

                                <span
                                    class="absolute top-3 left-3 text-[9px] tracking-widest text-gold sm:top-4 sm:left-4"
                                >
                                    {{ String(index + 1).padStart(2, '0') }}
                                </span>

                                <div
                                    class="absolute inset-x-3 bottom-3 sm:inset-x-4 sm:bottom-5"
                                >
                                    <p
                                        class="truncate text-[8px] tracking-[.12em] text-gold uppercase sm:text-[9px] sm:tracking-[.2em]"
                                    >
                                        {{ member.division }}
                                    </p>
                                    <h3
                                        class="mt-1 truncate font-heading text-lg leading-none font-bold text-cream uppercase sm:text-3xl sm:leading-tight"
                                    >
                                        {{ member.rank }}
                                    </h3>
                                    <p
                                        class="mt-1 truncate text-[10px] text-white/70 sm:text-[11px]"
                                    >
                                        {{ member.ic_name }}
                                    </p>
                                </div>
                            </div>
                        </button>

                        <p
                            class="mt-2.5 truncate text-[10px] leading-5 text-white/45 sm:mt-3 sm:text-xs"
                        >
                            {{ member.ic_name }} — {{ member.rank }}
                        </p>
                    </article>
                </div>
            </Deferred>

            <p class="mt-8 text-[10px] tracking-wider text-white/30">
                {{ command.footnote }}
            </p>
        </div>

        <MemberDetailModal
            :member="selectedMember"
            :open="Boolean(selectedMember)"
            @close="selectedMember = null"
        />
    </section>
</template>
