<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowDownLeft, ArrowUpRight, Edit3, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    cash,
    destroy,
    inventory,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/TreasuryTransactionController';
import DeleteConfirmDialog from '@/components/common/DeleteConfirmDialog.vue';
import SeoHead from '@/components/common/SeoHead.vue';
import LedgerView from '@/components/treasury/LedgerView.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiDateInput from '@/components/ui/UiDateInput.vue';
import UiDialog from '@/components/ui/UiDialog.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { PaginatedData, SeoMetaPayload } from '@/types/content';
import type {
    Direction,
    LedgerFilters,
    LedgerKind,
    TreasuryBalances,
    TreasuryTransaction,
} from '@/types/treasury';
import { toDateInput } from '@/utils/date';
import { formatAmount } from '@/utils/treasury';

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    kind: LedgerKind;
    balances: TreasuryBalances;
    transactions: PaginatedData<TreasuryTransaction>;
    categories: string[];
    filters: LedgerFilters;
    seo: SeoMetaPayload;
}>();

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');

const editorOpen = ref(false);
const editing = ref<TreasuryTransaction | null>(null);
const deleteTarget = ref<TreasuryTransaction | null>(null);
const deleting = ref(false);

const form = useForm({
    kind: 'cash' as LedgerKind,
    item: '',
    direction: 'in' as string,
    amount: '' as string | number,
    happened_on: '',
    category: '',
    description: '',
    note: '',
});

const directionOptions = [
    { value: 'in', label: 'Masuk' },
    { value: 'out', label: 'Keluar' },
];

function openCreate(direction: Direction) {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.kind = props.kind;
    form.direction = direction;
    form.happened_on = toDateInput(new Date());
    editorOpen.value = true;
}

function openEdit(row: TreasuryTransaction) {
    editing.value = row;
    form.clearErrors();
    form.kind = row.kind;
    form.item = row.item;
    form.direction = row.direction;
    form.amount = row.amount;
    form.happened_on = row.happened_on;
    form.category = row.category;
    form.description = row.description;
    form.note = row.note;
    editorOpen.value = true;
}

function save() {
    form.submit(editing.value ? update(editing.value.id) : store(), {
        preserveScroll: true,
        onSuccess: () => (editorOpen.value = false),
    });
}

function confirmDelete() {
    if (!deleteTarget.value) return;
    router.visit(destroy(deleteTarget.value.id), {
        preserveScroll: true,
        onStart: () => (deleting.value = true),
        onSuccess: () => (deleteTarget.value = null),
        onFinish: () => (deleting.value = false),
    });
}

/** Only a warning: books are sometimes filled in out of order. */
const overdrawn = computed(() => {
    if (editing.value || form.direction !== 'out') return null;
    const name = form.item.trim().toLowerCase();
    const balance =
        props.kind === 'cash'
            ? props.balances.cash.balance
            : (props.balances.inventory.find(
                  (total) => total.item.toLowerCase() === name,
              )?.balance ?? 0);
    return Number(form.amount) > balance
        ? formatAmount(balance, props.kind)
        : null;
});
</script>

<template>
    <SeoHead :seo="seo" />

    <div class="min-w-0 space-y-6">
        <div class="flex flex-wrap gap-2">
            <UiButton @click="openCreate('in')">
                <ArrowDownLeft class="h-4 w-4" aria-hidden="true" />
                <span>Catat Masuk</span>
            </UiButton>
            <UiButton variant="outline" @click="openCreate('out')">
                <ArrowUpRight class="h-4 w-4" aria-hidden="true" />
                <span>Catat Keluar</span>
            </UiButton>
        </div>

        <LedgerView
            :key="kind"
            :kind="kind"
            :balances="balances"
            :transactions="transactions"
            :filters="filters"
            :base-url="kind === 'cash' ? cash.url() : inventory.url()"
        >
            <template #actions="{ row }">
                <div class="flex justify-end gap-1.5">
                    <UiButton
                        variant="outline"
                        size="icon"
                        :aria-label="`Edit ${row.description}`"
                        @click="openEdit(row)"
                    >
                        <Edit3 class="h-3.5 w-3.5" aria-hidden="true" />
                    </UiButton>
                    <UiButton
                        v-if="isAdmin"
                        variant="outline"
                        size="icon"
                        class="border-red-500/40 text-red-300"
                        :aria-label="`Hapus ${row.description}`"
                        @click="deleteTarget = row"
                    >
                        <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                    </UiButton>
                </div>
            </template>
        </LedgerView>

        <UiDialog
            :open="editorOpen"
            :title="editing ? 'Edit Transaksi' : 'Catat Transaksi'"
            description="Semua isian tampil di halaman publik."
            max-width-class="max-w-2xl"
            @update:open="(open) => (editorOpen = open)"
        >
            <form class="space-y-4" @submit.prevent="save">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <UiLabel for="tx-direction">Tipe *</UiLabel>
                        <UiSelect
                            id="tx-direction"
                            v-model="form.direction"
                            :options="directionOptions"
                        />
                    </div>
                    <div>
                        <UiLabel for="tx-date">Tanggal *</UiLabel>
                        <UiDateInput id="tx-date" v-model="form.happened_on" />
                        <p
                            v-if="form.errors.happened_on"
                            class="mt-1 text-xs text-red-300"
                        >
                            {{ form.errors.happened_on }}
                        </p>
                    </div>
                    <div v-if="kind === 'inventory'">
                        <UiLabel for="tx-item">Barang *</UiLabel>
                        <UiInput
                            id="tx-item"
                            v-model="form.item"
                            list="tx-items"
                            required
                            maxlength="60"
                            placeholder="Material, Kulit, atau barang lain"
                        />
                        <datalist id="tx-items">
                            <option
                                v-for="total in balances.inventory"
                                :key="total.item"
                                :value="total.item"
                            />
                        </datalist>
                        <p
                            v-if="form.errors.item"
                            class="mt-1 text-xs text-red-300"
                        >
                            {{ form.errors.item }}
                        </p>
                    </div>
                    <div>
                        <UiLabel for="tx-amount">
                            Jumlah {{ kind === 'cash' ? '($)' : '' }} *
                        </UiLabel>
                        <UiInput
                            id="tx-amount"
                            v-model="form.amount"
                            type="number"
                            min="1"
                            step="1"
                            required
                        />
                        <p
                            v-if="form.errors.amount"
                            class="mt-1 text-xs text-red-300"
                        >
                            {{ form.errors.amount }}
                        </p>
                        <p
                            v-else-if="overdrawn !== null"
                            class="mt-1 text-xs text-amber-300"
                        >
                            Melebihi saldo saat ini ({{ overdrawn }}).
                        </p>
                    </div>
                    <div>
                        <UiLabel for="tx-category">Kategori *</UiLabel>
                        <UiInput
                            id="tx-category"
                            v-model="form.category"
                            list="tx-categories"
                            required
                            maxlength="60"
                            placeholder="Iuran, Donasi, Operasional..."
                        />
                        <datalist id="tx-categories">
                            <option
                                v-for="category in categories"
                                :key="category"
                                :value="category"
                            />
                        </datalist>
                        <p
                            v-if="form.errors.category"
                            class="mt-1 text-xs text-red-300"
                        >
                            {{ form.errors.category }}
                        </p>
                    </div>
                </div>
                <div>
                    <UiLabel for="tx-description">
                        Nama Member / Keterangan *
                    </UiLabel>
                    <UiInput
                        id="tx-description"
                        v-model="form.description"
                        required
                        maxlength="255"
                    />
                    <p
                        v-if="form.errors.description"
                        class="mt-1 text-xs text-red-300"
                    >
                        {{ form.errors.description }}
                    </p>
                </div>
                <div>
                    <UiLabel for="tx-note">Bukti / Catatan</UiLabel>
                    <UiInput id="tx-note" v-model="form.note" maxlength="255" />
                </div>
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
            :message="`Hapus transaksi &quot;${deleteTarget?.description}&quot;? Saldo akan ikut berubah.`"
            :loading="deleting"
            @update:open="deleteTarget = null"
            @confirm="confirmDelete"
        />
    </div>
</template>
