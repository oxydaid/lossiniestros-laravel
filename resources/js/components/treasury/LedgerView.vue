<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import PagerNav from '@/components/common/PagerNav.vue';
import SearchBox from '@/components/common/SearchBox.vue';
import BalanceTile from '@/components/treasury/BalanceTile.vue';
import TransactionTable from '@/components/treasury/TransactionTable.vue';
import { useDebouncedSearch } from '@/composables/useDebouncedSearch';
import type { PaginatedData } from '@/types/content';
import type {
    LedgerFilters,
    LedgerKind,
    TreasuryBalances,
    TreasuryTransaction,
} from '@/types/treasury';

const props = defineProps<{
    kind: LedgerKind;
    balances: TreasuryBalances;
    transactions: PaginatedData<TreasuryTransaction>;
    filters: LedgerFilters;
    /** URL of this page without a query: the public and the admin ledger differ only here. */
    baseUrl: string;
}>();
defineSlots<{ actions?: (props: { row: TreasuryTransaction }) => unknown }>();

const directions = [
    { value: '', label: 'Semua' },
    { value: 'in', label: 'Masuk' },
    { value: 'out', label: 'Keluar' },
] as const;

function href(change: Partial<LedgerFilters> & { page?: number } = {}): string {
    const { q, direction, page = 1 } = { ...props.filters, ...change };
    const query = new URLSearchParams();
    if (q) query.set('q', q);
    if (direction) query.set('direction', direction);
    if (page > 1) query.set('page', String(page));
    return query.size ? `${props.baseUrl}?${query}` : props.baseUrl;
}

const visit = (change: Partial<LedgerFilters>) =>
    router.get(
        href(change),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['transactions', 'filters'],
        },
    );

const search = useDebouncedSearch(
    () => props.filters.q,
    (q) => visit({ q }),
);
</script>

<template>
    <div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <BalanceTile
                v-if="kind === 'cash'"
                :total="balances.cash"
                kind="cash"
            />
            <template v-else>
                <BalanceTile
                    v-for="total in balances.inventory"
                    :key="total.item"
                    :total="total"
                    kind="inventory"
                />
            </template>
        </div>

        <div
            class="mt-8 mb-4 flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <SearchBox
                v-model="search"
                label="Cari transaksi"
                placeholder="Cari keterangan, kategori, pencatat..."
            />
            <div class="flex gap-2" role="group" aria-label="Filter tipe">
                <button
                    v-for="option in directions"
                    :key="option.value"
                    type="button"
                    :aria-pressed="filters.direction === option.value"
                    :class="[
                        'cursor-pointer border px-3.5 py-2 text-[10px] tracking-[.2em] uppercase transition',
                        filters.direction === option.value
                            ? 'border-gold bg-gold font-bold text-dark'
                            : 'border-white/15 text-white/65 hover:border-gold',
                    ]"
                    @click="visit({ direction: option.value })"
                >
                    {{ option.label }}
                </button>
            </div>
        </div>

        <p
            v-if="!transactions.data.length"
            class="border border-white/10 p-10 text-center text-sm text-white/50"
        >
            {{
                filters.q || filters.direction
                    ? 'Tidak ada transaksi yang cocok.'
                    : 'Belum ada transaksi.'
            }}
        </p>
        <TransactionTable
            v-else
            :transactions="transactions.data"
            :show-item="kind === 'inventory'"
        >
            <template v-if="$slots.actions" #actions="{ row }">
                <slot name="actions" :row="row" />
            </template>
        </TransactionTable>

        <PagerNav
            label="Halaman transaksi"
            :current="transactions.current_page"
            :last="transactions.last_page"
            :href="(page) => href({ page })"
        />
    </div>
</template>
