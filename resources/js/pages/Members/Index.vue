<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    Search,
    Shield,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { index as membersIndex } from '@/actions/App/Http/Controllers/MemberDirectoryController';
import SeoHead from '@/components/common/SeoHead.vue';
import MemberDetailModal from '@/components/members/MemberDetailModal.vue';
import UiSelect, { type SelectOption } from '@/components/ui/UiSelect.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Member, PaginatedData, SeoMetaPayload } from '@/types/content';
import { thumbUrl, useOriginal } from '@/utils/thumb';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    members: PaginatedData<Member>;
    divisions: string[];
    filters: {
        search: string;
        division: string;
        status: string;
    };
    seo: SeoMetaPayload;
}>();

const page = usePage();
const brandName = computed(() => page.props.site.brand.name);

const search = ref(props.filters.search ?? '');
const selectedDivision = ref(props.filters.division || 'ALL');
const selectedStatus = ref(props.filters.status || 'ALL');
const loading = ref(false);
const selectedMember = ref<Member | null>(null);

let debounceTimer: ReturnType<typeof setTimeout> | undefined;
let syncingFromProps = false;

watch(
    () => props.filters,
    (next) => {
        syncingFromProps = true;
        search.value = next.search ?? '';
        selectedDivision.value = next.division || 'ALL';
        selectedStatus.value = next.status || 'ALL';
        syncingFromProps = false;
    },
    { deep: true },
);

function visitMembers(targetPage = 1, scrollTop = false) {
    const query: Record<string, string | number> = {};
    if (search.value.trim()) query.search = search.value.trim();
    if (selectedDivision.value && selectedDivision.value !== 'ALL')
        query.division = selectedDivision.value;
    if (selectedStatus.value && selectedStatus.value !== 'ALL')
        query.status = selectedStatus.value;
    if (targetPage > 1) query.page = targetPage;

    loading.value = true;
    router.get(membersIndex.url(), query, {
        preserveState: true,
        preserveScroll: !scrollTop,
        replace: true,
        only: ['members', 'filters'],
        onFinish: () => {
            loading.value = false;
            if (scrollTop) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },
    });
}

watch(search, () => {
    if (syncingFromProps) return;
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        visitMembers(1);
    }, 300);
});

watch([selectedDivision, selectedStatus], () => {
    if (syncingFromProps) return;
    visitMembers(1);
});

function goToPage(target: number) {
    if (
        target < 1 ||
        target > props.members.last_page ||
        target === props.members.current_page
    )
        return;
    visitMembers(target, true);
}

function resetFilters() {
    clearTimeout(debounceTimer);
    syncingFromProps = true;
    search.value = '';
    selectedDivision.value = 'ALL';
    selectedStatus.value = 'ALL';
    syncingFromProps = false;
    visitMembers(1);
}

const divisionOptions = computed<SelectOption[]>(() => [
    { value: 'ALL', label: 'Semua Divisi' },
    ...props.divisions.map((d) => ({ value: d, label: d })),
]);

const statusOptions: SelectOption[] = [
    { value: 'ALL', label: 'Semua Status' },
    { value: 'Active', label: 'Active' },
    { value: 'Inactive', label: 'Inactive' },
    { value: 'Retired', label: 'Retired' },
];

const pageNumbers = computed(() => {
    const nums: number[] = [];
    const current = props.members.current_page;
    const last = props.members.last_page;
    const start = Math.max(1, current - 2);
    const end = Math.min(last, current + 2);
    for (let i = start; i <= end; i++) nums.push(i);
    return nums;
});
</script>

<template>
    <div>
        <SeoHead :seo="seo" />

        <main class="flex-1 bg-dark px-6 py-16 sm:py-24 lg:px-10">
            <div class="mx-auto max-w-7xl">
                <!-- Page Header -->
                <div
                    class="flex flex-col justify-between gap-6 border-b border-white/10 pb-10 md:flex-row md:items-end"
                >
                    <div>
                        <p
                            class="mb-4 flex items-center gap-2 text-[10px] tracking-[.35em] text-gold uppercase"
                        >
                            <Users class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Roster &amp; Hierarchy</span>
                        </p>
                        <h1
                            class="font-heading text-5xl leading-none font-black uppercase sm:text-7xl"
                        >
                            ALL <span class="text-gold">MEMBERS.</span>
                        </h1>
                    </div>

                    <p class="max-w-md text-sm leading-7 text-white/55">
                        Daftar lengkap personel
                        {{ brandName }}. Klik kartu anggota untuk membaca
                        jabatan, divisi, dan biografi karakter In-Game.
                    </p>
                </div>

                <!-- Search & Filter Toolbar -->
                <section
                    aria-label="Pencarian dan filter anggota"
                    class="grid gap-4 py-8 sm:grid-cols-12"
                >
                    <div class="relative sm:col-span-6">
                        <label for="member-search" class="sr-only"
                            >Cari nama IC, jabatan, atau divisi</label
                        >
                        <Search
                            class="pointer-events-none absolute top-1/2 left-4 h-4 w-4 -translate-y-1/2 text-white/40"
                            aria-hidden="true"
                        />
                        <input
                            id="member-search"
                            v-model="search"
                            type="search"
                            placeholder="Cari nama IC, jabatan, atau divisi..."
                            class="w-full border border-white/10 bg-surface py-3.5 pr-10 pl-11 text-sm text-cream transition placeholder:text-white/35 focus:border-gold"
                        />
                        <button
                            v-if="search"
                            type="button"
                            class="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer p-1 text-white/40 hover:text-gold"
                            aria-label="Hapus kata kunci pencarian"
                            @click="search = ''"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <div class="sm:col-span-3">
                        <label for="division-filter" class="sr-only"
                            >Filter divisi</label
                        >
                        <UiSelect
                            id="division-filter"
                            v-model="selectedDivision"
                            :options="divisionOptions"
                            placeholder="Semua Divisi"
                            class="h-[50px] rounded-none border-white/10 bg-surface"
                        />
                    </div>

                    <div class="sm:col-span-3">
                        <label for="status-filter" class="sr-only"
                            >Filter status</label
                        >
                        <UiSelect
                            id="status-filter"
                            v-model="selectedStatus"
                            :options="statusOptions"
                            placeholder="Semua Status"
                            class="h-[50px] rounded-none border-white/10 bg-surface"
                        />
                    </div>
                </section>

                <!-- Live Result Counter -->
                <div
                    class="mb-6 flex items-center justify-between text-xs text-white/45"
                    aria-live="polite"
                >
                    <p>
                        Menampilkan
                        <span class="font-semibold text-gold">{{
                            members.data.length
                        }}</span>
                        dari
                        <span class="font-semibold text-cream">{{
                            members.total
                        }}</span>
                        anggota
                    </p>

                    <button
                        v-if="
                            search ||
                            selectedDivision !== 'ALL' ||
                            selectedStatus !== 'ALL'
                        "
                        type="button"
                        class="cursor-pointer text-gold hover:underline"
                        @click="resetFilters"
                    >
                        Reset Filter
                    </button>
                </div>

                <!-- Skeleton Loading Grid -->
                <div
                    v-if="loading"
                    class="grid grid-cols-2 gap-4 sm:gap-6 md:grid-cols-3 lg:grid-cols-4"
                >
                    <div v-for="n in 8" :key="n" class="animate-pulse">
                        <div
                            class="aspect-[3/4] border border-white/5 bg-surface"
                        />
                        <div class="mt-3 h-4 w-2/3 bg-surface" />
                    </div>
                </div>

                <!-- Empty State -->
                <div
                    v-else-if="members.data.length === 0"
                    class="border border-white/10 bg-surface p-12 text-center"
                >
                    <p class="font-heading text-3xl text-gold uppercase">
                        Tidak Ada Anggota Ditemukan
                    </p>
                    <p class="mt-2 text-sm text-white/50">
                        Coba ubah kata kunci pencarian atau filter
                        divisi/status.
                    </p>
                    <button
                        type="button"
                        class="mt-6 cursor-pointer border border-gold/60 px-6 py-2.5 text-xs tracking-widest text-gold uppercase transition hover:bg-gold hover:text-dark"
                        @click="resetFilters"
                    >
                        Tampilkan Semua
                    </button>
                </div>

                <!-- Members Grid -->
                <div
                    v-else
                    class="grid grid-cols-2 gap-4 sm:gap-6 md:grid-cols-3 lg:grid-cols-4"
                >
                    <article
                        v-for="member in members.data"
                        :key="member.id"
                        class="group"
                    >
                        <button
                            type="button"
                            class="w-full cursor-pointer text-left focus-visible:outline-gold"
                            :aria-label="`Buka profil ${member.ic_name} — ${member.rank}`"
                            @click="selectedMember = member"
                        >
                            <div
                                class="relative aspect-[3/4] overflow-hidden border border-white/10 bg-surface transition group-hover:border-gold/60"
                            >
                                <img
                                    :src="thumbUrl(member.avatar_url)"
                                    @error="
                                        useOriginal($event, member.avatar_url)
                                    "
                                    :alt="`Foto karakter ${member.ic_name}`"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-full w-full object-cover object-top grayscale transition duration-700 group-hover:scale-105 group-hover:grayscale-0"
                                />
                                <div class="image-overlay absolute inset-0" />

                                <div
                                    class="absolute top-2.5 right-2.5 left-2.5 flex items-center justify-between gap-2 sm:top-3 sm:right-3 sm:left-3"
                                >
                                    <span
                                        v-if="member.is_high_command"
                                        class="inline-flex items-center gap-1 bg-gold px-2 py-0.5 text-[8px] font-bold tracking-[.15em] text-dark uppercase sm:text-[9px]"
                                    >
                                        <Shield
                                            class="h-2.5 w-2.5"
                                            aria-hidden="true"
                                        />
                                        HC
                                    </span>
                                    <span v-else />

                                    <span
                                        :class="[
                                            'border px-2 py-0.5 text-[8px] tracking-[.15em] uppercase backdrop-blur-sm sm:text-[9px]',
                                            member.status === 'Active'
                                                ? 'border-emerald-400/40 bg-emerald-950/60 text-emerald-300'
                                                : member.status === 'Inactive'
                                                  ? 'border-amber-400/40 bg-amber-950/60 text-amber-300'
                                                  : 'border-white/25 bg-black/50 text-white/60',
                                        ]"
                                    >
                                        {{ member.status }}
                                    </span>
                                </div>

                                <div
                                    class="absolute inset-x-3 bottom-3 sm:inset-x-4 sm:bottom-4"
                                >
                                    <p
                                        class="truncate text-[8px] tracking-[.12em] text-gold uppercase sm:text-[9px] sm:tracking-[.2em]"
                                    >
                                        {{ member.division }}
                                    </p>
                                    <h2
                                        class="mt-0.5 truncate font-heading text-lg leading-tight font-bold text-cream uppercase sm:text-2xl"
                                    >
                                        {{ member.ic_name }}
                                    </h2>
                                    <p
                                        class="truncate text-[10px] text-white/65 sm:text-[11px]"
                                    >
                                        {{ member.rank }}
                                    </p>
                                </div>
                            </div>
                        </button>
                    </article>
                </div>

                <!-- Pagination -->
                <nav
                    v-if="members.last_page > 1"
                    aria-label="Pagination daftar anggota"
                    class="mt-12 flex items-center justify-center gap-2 border-t border-white/10 pt-8"
                >
                    <button
                        type="button"
                        :disabled="members.current_page <= 1"
                        class="inline-flex cursor-pointer items-center gap-1 border border-white/15 px-3.5 py-2 text-xs tracking-wider text-cream uppercase transition hover:border-gold hover:text-gold disabled:pointer-events-none disabled:opacity-35"
                        aria-label="Halaman sebelumnya"
                        @click="goToPage(members.current_page - 1)"
                    >
                        <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                        <span class="hidden sm:inline">Prev</span>
                    </button>

                    <button
                        v-for="num in pageNumbers"
                        :key="num"
                        type="button"
                        :aria-current="
                            num === members.current_page ? 'page' : undefined
                        "
                        :class="[
                            'min-w-9 cursor-pointer border px-3 py-2 text-xs font-semibold transition',
                            num === members.current_page
                                ? 'border-gold bg-gold text-dark'
                                : 'border-white/15 text-white/70 hover:border-gold hover:text-gold',
                        ]"
                        @click="goToPage(num)"
                    >
                        {{ num }}
                    </button>

                    <button
                        type="button"
                        :disabled="members.current_page >= members.last_page"
                        class="inline-flex cursor-pointer items-center gap-1 border border-white/15 px-3.5 py-2 text-xs tracking-wider text-cream uppercase transition hover:border-gold hover:text-gold disabled:pointer-events-none disabled:opacity-35"
                        aria-label="Halaman berikutnya"
                        @click="goToPage(members.current_page + 1)"
                    >
                        <span class="hidden sm:inline">Next</span>
                        <ChevronRight class="h-4 w-4" aria-hidden="true" />
                    </button>
                </nav>
            </div>

            <MemberDetailModal
                :member="selectedMember"
                :open="Boolean(selectedMember)"
                @close="selectedMember = null"
            />
        </main>
    </div>
</template>
