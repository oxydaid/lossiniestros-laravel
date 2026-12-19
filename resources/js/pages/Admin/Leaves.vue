<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    destroy,
    index,
} from '@/actions/App/Http/Controllers/Admin/LeaveController';
import DeleteConfirmDialog from '@/components/common/DeleteConfirmDialog.vue';
import PagerNav from '@/components/common/PagerNav.vue';
import SearchBox from '@/components/common/SearchBox.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import UiButton from '@/components/ui/UiButton.vue';
import { useDebouncedSearch } from '@/composables/useDebouncedSearch';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type {
    LeaveRecord,
    PaginatedData,
    SeoMetaPayload,
} from '@/types/content';
import { formatDate } from '@/utils/date';
import { thumbUrl, useOriginal } from '@/utils/thumb';

defineOptions({ layout: AdminLayout });

type Filters = { q: string; when: string };

const props = defineProps<{
    leaves: PaginatedData<LeaveRecord>;
    filters: Filters;
    seo: SeoMetaPayload;
}>();

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');

const whenOptions = [
    { value: '', label: 'Semua' },
    { value: 'upcoming', label: 'Akan datang' },
] as const;

const deleteTarget = ref<LeaveRecord | null>(null);
const deleting = ref(false);

function href(change: Partial<Filters> & { page?: number } = {}): string {
    const { q, when, page = 1 } = { ...props.filters, ...change };
    const query: Record<string, string | number> = {};
    if (q) query.q = q;
    if (when) query.when = when;
    if (page > 1) query.page = page;
    return index.url({ query });
}

const visit = (change: Partial<Filters>) =>
    router.get(
        href(change),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['leaves', 'filters'],
        },
    );

const search = useDebouncedSearch(
    () => props.filters.q,
    (q) => visit({ q }),
);

const period = (leave: LeaveRecord) =>
    leave.starts_on === leave.ends_on
        ? formatDate(leave.starts_on)
        : `${formatDate(leave.starts_on)} – ${formatDate(leave.ends_on)}`;

const sentAt = (value: string) =>
    new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.visit(destroy(deleteTarget.value.id), {
        preserveScroll: true,
        onStart: () => (deleting.value = true),
        onSuccess: () => (deleteTarget.value = null),
        onFinish: () => (deleting.value = false),
    });
}
</script>

<template>
    <SeoHead :seo="seo" />

    <div class="min-w-0">
        <div
            class="mb-4 flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <SearchBox
                v-model="search"
                label="Cari izin"
                placeholder="Cari nama atau alasan..."
            />
            <div class="flex gap-2" role="group" aria-label="Filter waktu">
                <button
                    v-for="option in whenOptions"
                    :key="option.value"
                    type="button"
                    :aria-pressed="filters.when === option.value"
                    :class="[
                        'cursor-pointer border px-3.5 py-2 text-[10px] tracking-[.2em] uppercase transition',
                        filters.when === option.value
                            ? 'border-gold bg-gold font-bold text-dark'
                            : 'border-white/15 text-white/65 hover:border-gold',
                    ]"
                    @click="visit({ when: option.value })"
                >
                    {{ option.label }}
                </button>
            </div>
        </div>

        <p
            v-if="!leaves.data.length"
            class="border border-white/10 p-10 text-center text-sm text-white/50"
        >
            {{
                filters.q || filters.when
                    ? 'Tidak ada izin yang cocok.'
                    : 'Belum ada izin yang dikirim.'
            }}
        </p>

        <div v-else class="overflow-x-auto border border-white/10">
            <table class="w-full min-w-[44rem] text-left text-sm">
                <thead
                    class="bg-surface2 text-[10px] tracking-[.2em] text-white/60 uppercase"
                >
                    <tr>
                        <th class="px-4 py-3 font-semibold">Nama</th>
                        <th class="px-4 py-3 font-semibold">Waktu izin</th>
                        <th class="px-4 py-3 font-semibold">Alasan</th>
                        <th class="px-4 py-3 font-semibold">Bukti</th>
                        <th v-if="isAdmin" class="w-12 px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10">
                    <tr v-for="leave in leaves.data" :key="leave.id">
                        <td class="px-4 py-3 align-top">
                            <p class="font-medium">{{ leave.member_name }}</p>
                            <p class="text-[11px] text-white/45">
                                Dikirim {{ sentAt(leave.created_at) }}
                            </p>
                        </td>
                        <td class="px-4 py-3 align-top whitespace-nowrap">
                            {{ period(leave) }}
                        </td>
                        <td
                            class="max-w-xs px-4 py-3 align-top break-words whitespace-pre-line text-white/80"
                        >
                            {{ leave.reason }}
                        </td>
                        <td class="px-4 py-3 align-top">
                            <a
                                v-if="leave.proof_url"
                                :href="leave.proof_url"
                                target="_blank"
                                rel="noopener"
                                aria-label="Buka bukti"
                            >
                                <img
                                    :src="thumbUrl(leave.proof_url)"
                                    alt="Bukti izin"
                                    class="h-14 w-20 border border-white/10 object-cover"
                                    loading="lazy"
                                    @error="
                                        useOriginal($event, leave.proof_url)
                                    "
                                />
                            </a>
                            <span v-else class="text-white/30">-</span>
                        </td>
                        <td v-if="isAdmin" class="px-4 py-3 align-top">
                            <UiButton
                                variant="outline"
                                size="icon"
                                class="border-red-500/40 text-red-300"
                                :aria-label="`Hapus izin ${leave.member_name}`"
                                @click="deleteTarget = leave"
                            >
                                <Trash2
                                    class="h-3.5 w-3.5"
                                    aria-hidden="true"
                                />
                            </UiButton>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <PagerNav
            label="Halaman izin"
            :current="leaves.current_page"
            :last="leaves.last_page"
            :href="(page) => href({ page })"
        />

        <DeleteConfirmDialog
            :open="deleteTarget !== null"
            :message="`Hapus izin ${deleteTarget?.member_name} dari riwayat? Pesan di Discord tidak ikut terhapus.`"
            :loading="deleting"
            @update:open="(v) => !v && (deleteTarget = null)"
            @confirm="confirmDelete"
        />
    </div>
</template>
