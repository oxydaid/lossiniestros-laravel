<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight, Award, Layers, Shield, X } from 'lucide-vue-next';
import { computed } from 'vue';
import { show } from '@/actions/App/Http/Controllers/MemberDirectoryController';
import UiDialog from '@/components/ui/UiDialog.vue';
import type { Member } from '@/types/content';
import { renderSafeMarkdown } from '@/utils/markdown';

const props = defineProps<{
    member: Member | null;
    open: boolean;
}>();

const emit = defineEmits<{
    close: [];
}>();

const renderedBio = computed(() => renderSafeMarkdown(props.member?.bio ?? ''));

const statusBadgeClass = computed(() => {
    switch (props.member?.status) {
        case 'Active':
            return 'border-emerald-500/40 bg-emerald-500/10 text-emerald-300';
        case 'Inactive':
            return 'border-amber-500/40 bg-amber-500/10 text-amber-300';
        case 'Retired':
            return 'border-white/20 bg-white/5 text-white/60';
        default:
            return 'border-gold/40 bg-gold/10 text-gold';
    }
});
</script>

<template>
    <UiDialog
        :open="open && Boolean(member)"
        hide-header
        max-width-class="max-w-3xl"
        panel-class="border-gold/25"
        content-class="p-0 overflow-hidden rounded-none"
        @update:open="
            (v) => {
                if (!v) emit('close');
            }
        "
    >
        <div v-if="member" class="grid md:grid-cols-12">
            <!-- Portrait -->
            <div
                class="relative min-h-[280px] bg-dark sm:min-h-[340px] md:col-span-5"
            >
                <img
                    :src="member.avatar_url"
                    :alt="`Foto karakter ${member.ic_name}`"
                    class="h-full w-full object-cover"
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
                            statusBadgeClass,
                        ]"
                    >
                        {{ member.status }}
                    </span>
                </div>
            </div>

            <!-- Details & Biography -->
            <div
                class="flex max-h-[80vh] flex-col overflow-y-auto p-6 sm:p-8 md:col-span-7"
            >
                <div
                    class="flex items-start justify-between gap-4 border-b border-white/10 pb-5"
                >
                    <div>
                        <p
                            class="text-[10px] tracking-[.3em] text-gold uppercase"
                        >
                            Dossier / In-Game Character
                        </p>
                        <h2
                            class="mt-1 font-heading text-3xl font-bold tracking-wide text-cream uppercase sm:text-4xl"
                        >
                            {{ member.ic_name }}
                        </h2>
                    </div>

                    <button
                        type="button"
                        class="shrink-0 cursor-pointer border border-white/10 p-2 text-white/50 transition hover:border-gold/50 hover:text-gold"
                        aria-label="Tutup detail anggota"
                        @click="emit('close')"
                    >
                        <X class="h-5 w-5" aria-hidden="true" />
                    </button>
                </div>

                <!-- Rank & Division Metadata -->
                <div
                    class="grid grid-cols-2 gap-4 border-b border-white/10 py-5"
                >
                    <div class="border border-white/5 bg-dark/50 p-3.5">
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

                    <div class="border border-white/5 bg-dark/50 p-3.5">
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

                <!-- Biography -->
                <div class="pt-5">
                    <p
                        class="mb-3 text-[10px] tracking-[.25em] text-white/45 uppercase"
                    >
                        Keterangan &amp; Biografi IC
                    </p>
                    <div
                        class="prose-cartel prose prose-sm max-w-none leading-relaxed prose-invert"
                        v-html="renderedBio"
                    />
                </div>

                <Link
                    :href="show.url(member.id)"
                    class="mt-6 inline-flex items-center gap-2 self-start border border-gold/40 px-4 py-2 text-[10px] tracking-[.2em] text-gold uppercase transition hover:bg-gold hover:text-dark"
                    @click="emit('close')"
                >
                    Profil lengkap
                    <ArrowUpRight class="h-3.5 w-3.5" aria-hidden="true" />
                </Link>
            </div>
        </div>
    </UiDialog>
</template>
