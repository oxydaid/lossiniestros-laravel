<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { deposits as depositsPage } from '@/actions/App/Http/Controllers/TreasuryController';
import SeoHead from '@/components/common/SeoHead.vue';
import DuesProgress from '@/components/treasury/DuesProgress.vue';
import TreasuryHeader from '@/components/treasury/TreasuryHeader.vue';
import UiBadge from '@/components/ui/UiBadge.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import UiSelect from '@/components/ui/UiSelect.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SeoMetaPayload } from '@/types/content';
import type { TreasuryDeposit, TreasuryWeek } from '@/types/treasury';
import { formatDate } from '@/utils/date';
import { DUES, formatAmount } from '@/utils/treasury';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    weeks: TreasuryWeek[];
    week: TreasuryWeek | null;
    deposits: TreasuryDeposit[];
    seo: SeoMetaPayload;
}>();

const paid = computed(() => props.deposits.filter((d) => d.is_paid).length);
const weekOptions = computed(() =>
    props.weeks.map((week) => ({
        value: String(week.id),
        label: week.name,
        description: formatDate(week.recap_on),
    })),
);

const openWeek = (id: string) =>
    router.get(
        depositsPage.url({ query: { week: id } }),
        {},
        { preserveScroll: true },
    );
</script>

<template>
    <SeoHead :seo="seo" />

    <main class="mx-auto w-full max-w-7xl px-6 py-14 lg:px-10">
        <TreasuryHeader title="Setoran" accent="Mingguan." />

        <p
            v-if="!week"
            class="mt-8 border border-white/10 p-10 text-center text-sm text-white/50"
        >
            Belum ada setoran mingguan.
        </p>
        <template v-else>
            <div class="mt-8 grid items-end gap-6 md:grid-cols-[16rem_1fr]">
                <div>
                    <UiLabel for="week">Minggu</UiLabel>
                    <UiSelect
                        id="week"
                        :model-value="String(week.id)"
                        :options="weekOptions"
                        @update:model-value="openWeek"
                    />
                </div>
                <DuesProgress :paid="paid" :total="deposits.length" />
            </div>
            <p class="mt-4 text-xs text-white/50">
                Rekap {{ formatDate(week.recap_on) }}. Angka dibaca: disetor /
                target.
            </p>

            <div class="mt-4 overflow-x-auto border border-white/10">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead
                        class="bg-surface2 text-[10px] tracking-[.15em] text-white/60 uppercase"
                    >
                        <tr>
                            <th scope="col" class="px-4 py-3">No</th>
                            <th scope="col" class="px-4 py-3">Nama IC</th>
                            <th
                                v-for="due in DUES"
                                :key="due.paid"
                                scope="col"
                                class="px-4 py-3 text-right"
                            >
                                {{ due.label }}
                            </th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <tr v-for="(row, i) in deposits" :key="row.id">
                            <td class="px-4 py-3 text-white/45">{{ i + 1 }}</td>
                            <th scope="row" class="px-4 py-3 font-normal">
                                {{ row.member_name }}
                                <span class="block text-xs text-white/45">{{
                                    row.member_rank
                                }}</span>
                            </th>
                            <td
                                v-for="due in DUES"
                                :key="due.paid"
                                class="px-4 py-3 text-right whitespace-nowrap tabular-nums"
                            >
                                {{ formatAmount(row[due.paid], due.kind) }}
                                <span class="text-white/45">
                                    /
                                    {{
                                        formatAmount(row[due.target], due.kind)
                                    }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <UiBadge
                                    :variant="
                                        row.is_paid ? 'success' : 'warning'
                                    "
                                >
                                    {{ row.is_paid ? 'Lunas' : 'Belum lunas' }}
                                </UiBadge>
                            </td>
                            <td class="px-4 py-3 break-words text-white/60">
                                {{ row.note }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </main>
</template>
