<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Check, Plus, Save, Target, Trash2, UserPlus } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import {
    addMembers,
    destroy,
    destroyDeposit,
    index,
    store,
    update,
    updateDeposits,
} from '@/actions/App/Http/Controllers/Admin/TreasuryWeekController';
import DeleteConfirmDialog from '@/components/common/DeleteConfirmDialog.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import DuesProgress from '@/components/treasury/DuesProgress.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCard from '@/components/ui/UiCard.vue';
import UiDateInput from '@/components/ui/UiDateInput.vue';
import UiDialog from '@/components/ui/UiDialog.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import { useToast } from '@/composables/useToast';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { SeoMetaPayload } from '@/types/content';
import type { TreasuryDeposit, TreasuryWeek } from '@/types/treasury';
import { formatDate, toDateInput } from '@/utils/date';
import { DUES, isPaid } from '@/utils/treasury';

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    weeks: TreasuryWeek[];
    week: TreasuryWeek | null;
    deposits: TreasuryDeposit[];
    seo: SeoMetaPayload;
}>();

const page = usePage();
const toast = useToast();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');

// ---- The week's table, edited in place and saved in one go.
const rows = ref<TreasuryDeposit[]>([]);
watch(
    () => props.deposits,
    (deposits) => (rows.value = deposits.map((deposit) => ({ ...deposit }))),
    { immediate: true },
);

const changed = computed(() =>
    rows.value.filter(
        (row, i) => JSON.stringify(row) !== JSON.stringify(props.deposits[i]),
    ),
);
const dirty = computed(() => changed.value.length > 0);
const paid = computed(() => rows.value.filter(isPaid).length);
const saving = ref(false);

function settle(row: TreasuryDeposit) {
    for (const due of DUES) {
        row[due.paid] = Math.max(Number(row[due.paid]), row[due.target]);
    }
}

function saveRows() {
    if (!props.week) return;
    const sent = changed.value.map(
        ({ member_name: _name, member_rank: _rank, is_paid: _paid, ...row }) =>
            row,
    );
    const names = changed.value.map((row) => row.member_name);
    router.put(
        updateDeposits.url(props.week.id),
        { rows: sent },
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (saving.value = true),
            onFinish: () => (saving.value = false),
            onError: (errors) => {
                const [key, message] = Object.entries(errors)[0];
                const name = names[Number(key.split('.')[1])];
                toast.error(name ? `${name}: ${message}` : message);
            },
        },
    );
}

const leaveQuestion = 'Perubahan setoran belum disimpan. Tinggalkan halaman?';
const warnUnload = (event: BeforeUnloadEvent) => {
    if (dirty.value) event.preventDefault();
};
let stopGuard: (() => void) | undefined;
onMounted(() => {
    window.addEventListener('beforeunload', warnUnload);
    stopGuard = router.on('before', ({ detail: { visit } }) => {
        if (dirty.value && visit.method === 'get' && !visit.prefetch) {
            return window.confirm(leaveQuestion);
        }
    });
});
onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', warnUnload);
    stopGuard?.();
});

// ---- Weeks and their general targets.
const weekOptions = computed(() =>
    props.weeks.map((week) => ({
        value: String(week.id),
        label: week.name,
        description: formatDate(week.recap_on),
    })),
);
const openWeek = (id: string) => router.get(index.url({ query: { week: id } }));

const editorOpen = ref(false);
const editingId = ref<number | null>(null);
const form = useForm({
    name: '',
    recap_on: '',
    target_cash: 0 as string | number,
    target_material: 0 as string | number,
    target_leather: 0 as string | number,
});

function openEditor(week: TreasuryWeek | null) {
    // A new week starts from the last one: same targets, seven days later.
    const source = week ?? props.weeks[0];
    const recap = source ? new Date(`${source.recap_on}T00:00:00`) : new Date();
    if (!week && source) recap.setDate(recap.getDate() + 7);

    form.clearErrors();
    editingId.value = week?.id ?? null;
    form.name = week?.name ?? `Minggu ${props.weeks.length + 1}`;
    form.recap_on = toDateInput(recap);
    for (const due of DUES) form[due.target] = source?.[due.target] ?? 0;
    editorOpen.value = true;
}

function saveWeek() {
    form.submit(editingId.value ? update(editingId.value) : store(), {
        preserveScroll: true,
        onSuccess: () => (editorOpen.value = false),
    });
}

// ---- Deleting, admins only.
const deleteTarget = ref<{ message: string; url: string } | null>(null);
const deleting = ref(false);

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.delete(deleteTarget.value.url, {
        preserveScroll: true,
        onStart: () => (deleting.value = true),
        onSuccess: () => (deleteTarget.value = null),
        onFinish: () => (deleting.value = false),
    });
}

const cell =
    'h-8 border border-white/15 bg-dark/90 px-2 text-right text-xs text-cream tabular-nums outline-none focus:border-gold';
</script>

<template>
    <SeoHead :seo="seo" />

    <div class="min-w-0 space-y-6">
        <UiCard class="space-y-5 p-5">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div v-if="week" class="w-full sm:w-64">
                    <UiLabel for="week">Minggu</UiLabel>
                    <UiSelect
                        id="week"
                        :model-value="String(week.id)"
                        :options="weekOptions"
                        @update:model-value="openWeek"
                    />
                </div>
                <p v-else class="text-sm text-white/55">
                    Belum ada minggu. Buat yang pertama, semua anggota aktif
                    masuk otomatis.
                </p>
                <div class="flex flex-wrap gap-2">
                    <UiButton :disabled="dirty" @click="openEditor(null)">
                        <Plus class="h-4 w-4" aria-hidden="true" />
                        <span>Minggu Baru</span>
                    </UiButton>
                    <template v-if="week">
                        <UiButton
                            variant="outline"
                            :disabled="dirty"
                            @click="openEditor(week)"
                        >
                            <Target class="h-4 w-4" aria-hidden="true" />
                            <span>Atur Target</span>
                        </UiButton>
                        <UiButton
                            variant="outline"
                            :disabled="dirty"
                            title="Masukkan anggota aktif yang belum ada di minggu ini"
                            @click="
                                router.post(
                                    addMembers.url(week.id),
                                    {},
                                    { preserveScroll: true },
                                )
                            "
                        >
                            <UserPlus class="h-4 w-4" aria-hidden="true" />
                            <span>Tambah Anggota Baru</span>
                        </UiButton>
                        <UiButton
                            v-if="isAdmin"
                            variant="outline"
                            size="icon"
                            class="h-10 border-red-500/40 text-red-300"
                            :disabled="dirty"
                            :aria-label="`Hapus ${week.name}`"
                            @click="
                                deleteTarget = {
                                    message: `Hapus ${week.name} beserta semua setorannya? Saldo kas akan ikut berkurang.`,
                                    url: destroy.url(week.id),
                                }
                            "
                        >
                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                        </UiButton>
                    </template>
                </div>
            </div>
            <DuesProgress v-if="week" :paid="paid" :total="rows.length" />
        </UiCard>

        <div v-if="week" class="relative overflow-x-auto border border-white/10">
            <table class="w-full min-w-[980px] text-left text-sm">
                <thead
                    class="bg-surface2 text-[10px] tracking-[.15em] text-white/60 uppercase"
                >
                    <tr>
                        <th
                            scope="col"
                            class="sticky left-0 bg-surface2 px-3 py-3"
                        >
                            Anggota
                        </th>
                        <th
                            v-for="due in DUES"
                            :key="due.paid"
                            scope="col"
                            class="px-3 py-3"
                        >
                            {{ due.label }}
                            <span class="block text-white/40 normal-case">
                                disetor / target
                            </span>
                        </th>
                        <th scope="col" class="px-3 py-3">Catatan</th>
                        <th scope="col" class="px-3 py-3">Status</th>
                        <th scope="col" class="px-3 py-3">
                            <span class="sr-only">Aksi</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    <tr v-for="row in rows" :key="row.id">
                        <th
                            scope="row"
                            class="sticky left-0 bg-dark px-3 py-2 font-normal"
                        >
                            {{ row.member_name }}
                            <span class="block text-[11px] text-white/45">{{
                                row.member_rank
                            }}</span>
                        </th>
                        <td
                            v-for="due in DUES"
                            :key="due.paid"
                            class="px-3 py-2 whitespace-nowrap"
                        >
                            <input
                                v-model.number="row[due.paid]"
                                type="number"
                                min="0"
                                step="1"
                                :aria-label="`${due.label} disetor ${row.member_name}`"
                                :class="[cell, 'w-20']"
                            />
                            <span class="px-1 text-white/40">/</span>
                            <input
                                v-model.number="row[due.target]"
                                type="number"
                                min="0"
                                step="1"
                                :aria-label="`Target ${due.label} ${row.member_name}`"
                                :class="[cell, 'w-20 text-white/55']"
                            />
                        </td>
                        <td class="px-3 py-2">
                            <input
                                v-model="row.note"
                                type="text"
                                maxlength="255"
                                :aria-label="`Catatan ${row.member_name}`"
                                :class="[cell, 'w-full min-w-32 text-left']"
                            />
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap">
                            <UiBadge
                                :variant="isPaid(row) ? 'success' : 'warning'"
                            >
                                {{ isPaid(row) ? 'Lunas' : 'Belum lunas' }}
                            </UiBadge>
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex justify-end gap-1.5">
                                <UiButton
                                    variant="outline"
                                    size="sm"
                                    :disabled="isPaid(row)"
                                    title="Tandai lunas"
                                    :aria-label="`Tandai lunas ${row.member_name}`"
                                    @click="settle(row)"
                                >
                                    <Check
                                        class="h-3.5 w-3.5"
                                        aria-hidden="true"
                                    />
                                </UiButton>
                                <UiButton
                                    v-if="isAdmin"
                                    variant="outline"
                                    size="sm"
                                    class="border-red-500/40 text-red-300"
                                    :disabled="dirty"
                                    :aria-label="`Keluarkan ${row.member_name} dari ${week.name}`"
                                    @click="
                                        deleteTarget = {
                                            message: `Keluarkan ${row.member_name} dari ${week.name}? Setorannya ikut terhapus.`,
                                            url: destroyDeposit.url({
                                                week: week.id,
                                                deposit: row.id,
                                            }),
                                        }
                                    "
                                >
                                    <Trash2
                                        class="h-3.5 w-3.5"
                                        aria-hidden="true"
                                    />
                                </UiButton>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            v-if="dirty"
            class="sticky bottom-4 z-20 flex flex-wrap items-center justify-between gap-3 border border-gold/50 bg-surface p-4 shadow-2xl"
            role="status"
        >
            <p class="text-sm">{{ changed.length }} anggota diubah</p>
            <div class="flex gap-2">
                <UiButton
                    variant="outline"
                    :disabled="saving"
                    @click="rows = deposits.map((deposit) => ({ ...deposit }))"
                >
                    Batalkan
                </UiButton>
                <UiButton :disabled="saving" @click="saveRows">
                    <Save class="h-4 w-4" aria-hidden="true" />
                    <span>{{ saving ? 'Menyimpan...' : 'Simpan' }}</span>
                </UiButton>
            </div>
        </div>

        <UiDialog
            :open="editorOpen"
            :title="editingId ? 'Atur Target' : 'Minggu Baru'"
            :description="
                editingId
                    ? 'Target baru berlaku untuk semua anggota, kecuali yang targetnya diatur sendiri.'
                    : 'Semua anggota aktif masuk otomatis dengan target ini.'
            "
            max-width-class="max-w-xl"
            @update:open="(open) => (editorOpen = open)"
        >
            <form class="space-y-4" @submit.prevent="saveWeek">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <UiLabel for="week-name">Nama *</UiLabel>
                        <UiInput
                            id="week-name"
                            v-model="form.name"
                            required
                            maxlength="60"
                        />
                        <p
                            v-if="form.errors.name"
                            class="mt-1 text-xs text-red-300"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>
                    <div>
                        <UiLabel for="week-recap">Tanggal Rekap *</UiLabel>
                        <UiDateInput id="week-recap" v-model="form.recap_on" />
                        <p
                            v-if="form.errors.recap_on"
                            class="mt-1 text-xs text-red-300"
                        >
                            {{ form.errors.recap_on }}
                        </p>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div v-for="due in DUES" :key="due.target">
                        <UiLabel :for="due.target">
                            Target {{ due.label }}
                        </UiLabel>
                        <UiInput
                            :id="due.target"
                            v-model="form[due.target]"
                            type="number"
                            min="0"
                            step="1"
                            required
                        />
                        <p
                            v-if="form.errors[due.target]"
                            class="mt-1 text-xs text-red-300"
                        >
                            {{ form.errors[due.target] }}
                        </p>
                    </div>
                </div>
                <p class="text-xs text-white/50">
                    Isi 0 jika tidak diwajibkan minggu ini.
                </p>
                <div class="flex justify-end gap-2 pt-2">
                    <UiButton variant="outline" @click="editorOpen = false">
                        Batal
                    </UiButton>
                    <UiButton type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </UiButton>
                </div>
            </form>
        </UiDialog>

        <DeleteConfirmDialog
            :open="deleteTarget !== null"
            :message="deleteTarget?.message ?? ''"
            :loading="deleting"
            @update:open="deleteTarget = null"
            @confirm="confirmDelete"
        />
    </div>
</template>
