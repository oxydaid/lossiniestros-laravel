<script setup lang="ts">
import {
    cash,
    inventory,
} from '@/actions/App/Http/Controllers/TreasuryController';
import SeoHead from '@/components/common/SeoHead.vue';
import LedgerView from '@/components/treasury/LedgerView.vue';
import TreasuryHeader from '@/components/treasury/TreasuryHeader.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { PaginatedData, SeoMetaPayload } from '@/types/content';
import type {
    LedgerFilters,
    LedgerKind,
    TreasuryBalances,
    TreasuryTransaction,
} from '@/types/treasury';

defineOptions({ layout: AppLayout });

defineProps<{
    kind: LedgerKind;
    balances: TreasuryBalances;
    transactions: PaginatedData<TreasuryTransaction>;
    filters: LedgerFilters;
    seo: SeoMetaPayload;
}>();
</script>

<template>
    <SeoHead :seo="seo" />

    <main class="mx-auto w-full max-w-7xl px-6 py-14 lg:px-10">
        <TreasuryHeader
            title="Arus"
            :accent="kind === 'cash' ? 'Kas.' : 'Inventaris.'"
        />
        <LedgerView
            :key="kind"
            class="mt-8"
            :kind="kind"
            :balances="balances"
            :transactions="transactions"
            :filters="filters"
            :base-url="kind === 'cash' ? cash.url() : inventory.url()"
        />
    </main>
</template>
