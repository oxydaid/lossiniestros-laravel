<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { deposits as depositsPage } from '@/actions/App/Http/Controllers/TreasuryController';
import SeoHead from '@/components/common/SeoHead.vue';
import BalanceTile from '@/components/treasury/BalanceTile.vue';
import DuesProgress from '@/components/treasury/DuesProgress.vue';
import TransactionTable from '@/components/treasury/TransactionTable.vue';
import TreasuryHeader from '@/components/treasury/TreasuryHeader.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SeoMetaPayload } from '@/types/content';
import type {
    TreasuryBalances,
    TreasuryDeposit,
    TreasuryTransaction,
    TreasuryWeek,
} from '@/types/treasury';
import { formatDate } from '@/utils/date';
import { DUES, formatAmount } from '@/utils/treasury';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    balances: TreasuryBalances;
    week: TreasuryWeek | null;
    deposits: TreasuryDeposit[];
    latest: TreasuryTransaction[];
    seo: SeoMetaPayload;
}>();

const paid = computed(() => props.deposits.filter((d) => d.is_paid).length);

const targets = computed(() =>
    DUES.map((due) => ({
        ...due,
        perMember: props.week?.[due.target] ?? 0,
        total: props.deposits.reduce((sum, d) => sum + d[due.target], 0),
        collected: props.deposits.reduce((sum, d) => sum + d[due.paid], 0),
    })),
);
</script>

<template>
    <SeoHead :seo="seo" />

    <main class="mx-auto w-full max-w-7xl px-6 py-14 lg:px-10">
        <TreasuryHeader title="Dashboard" accent="Kas." />

        <section class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <BalanceTile :total="balances.cash" kind="cash" />
            <BalanceTile
                v-for="total in balances.inventory"
                :key="total.item"
                :total="total"
                kind="inventory"
            />
        </section>

        <section class="mt-12">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <h2 class="font-heading text-3xl font-bold uppercase">
                    Setoran {{ week?.name }}
                </h2>
                <Link
                    v-if="week"
                    :href="depositsPage.url()"
                    class="text-[11px] tracking-wider text-gold uppercase hover:underline"
                >
                    Lihat per anggota
                </Link>
            </div>

            <p
                v-if="!week"
                class="mt-4 border border-white/10 p-10 text-center text-sm text-white/50"
            >
                Belum ada setoran mingguan.
            </p>
            <template v-else>
                <p class="mt-1 text-xs text-white/50">
                    Rekap {{ formatDate(week.recap_on) }}
                </p>
                <DuesProgress
                    class="mt-5"
                    :paid="paid"
                    :total="deposits.length"
                />
                <div class="mt-6 overflow-x-auto border border-white/10">
                    <table class="w-full min-w-[520px] text-left text-sm">
                        <thead
                            class="bg-surface2 text-[10px] tracking-[.15em] text-white/60 uppercase"
                        >
                            <tr>
                                <th scope="col" class="px-4 py-3">Komponen</th>
                                <th scope="col" class="px-4 py-3 text-right">
                                    Target / anggota
                                </th>
                                <th scope="col" class="px-4 py-3 text-right">
                                    Total target
                                </th>
                                <th scope="col" class="px-4 py-3 text-right">
                                    Terkumpul
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5 tabular-nums">
                            <tr v-for="row in targets" :key="row.paid">
                                <th scope="row" class="px-4 py-3 font-normal">
                                    {{ row.label }}
                                </th>
                                <td class="px-4 py-3 text-right">
                                    <template v-if="row.perMember">
                                        {{
                                            formatAmount(
                                                row.perMember,
                                                row.kind,
                                            )
                                        }}
                                    </template>
                                    <span v-else class="text-white/45">
                                        Tidak wajib
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    {{ formatAmount(row.total, row.kind) }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right font-semibold text-emerald-300"
                                >
                                    {{ formatAmount(row.collected, row.kind) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
        </section>

        <section class="mt-12">
            <h2 class="font-heading text-3xl font-bold uppercase">
                Transaksi terbaru
            </h2>
            <p
                v-if="!latest.length"
                class="mt-4 border border-white/10 p-10 text-center text-sm text-white/50"
            >
                Belum ada transaksi.
            </p>
            <TransactionTable
                v-else
                class="mt-4"
                :transactions="latest"
                show-item
            />
        </section>
    </main>
</template>
