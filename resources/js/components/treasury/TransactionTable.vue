<script setup lang="ts">
import UiBadge from '@/components/ui/UiBadge.vue';
import type { TreasuryTransaction } from '@/types/treasury';
import { formatDate } from '@/utils/date';
import { formatAmount } from '@/utils/treasury';

defineProps<{ transactions: TreasuryTransaction[]; showItem: boolean }>();
defineSlots<{ actions?: (props: { row: TreasuryTransaction }) => unknown }>();
</script>

<template>
    <div class="relative overflow-x-auto border border-white/10">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead
                class="bg-surface2 text-[10px] tracking-[.15em] text-white/60 uppercase"
            >
                <tr>
                    <th scope="col" class="px-4 py-3">Tanggal</th>
                    <th scope="col" class="px-4 py-3">Tipe</th>
                    <th v-if="showItem" scope="col" class="px-4 py-3">
                        Barang
                    </th>
                    <th scope="col" class="px-4 py-3">Keterangan</th>
                    <th scope="col" class="px-4 py-3 text-right">Jumlah</th>
                    <th scope="col" class="px-4 py-3">Pencatat</th>
                    <th v-if="$slots.actions" scope="col" class="px-4 py-3">
                        <span class="sr-only">Aksi</span>
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5">
                <tr v-for="row in transactions" :key="row.id">
                    <td class="px-4 py-3 whitespace-nowrap text-white/70">
                        {{ formatDate(row.happened_on) }}
                    </td>
                    <td class="px-4 py-3">
                        <UiBadge
                            :variant="
                                row.direction === 'in' ? 'success' : 'gold'
                            "
                        >
                            {{ row.direction === 'in' ? 'Masuk' : 'Keluar' }}
                        </UiBadge>
                    </td>
                    <td v-if="showItem" class="px-4 py-3">{{ row.item }}</td>
                    <td class="px-4 py-3">
                        <span class="block break-words">{{
                            row.description
                        }}</span>
                        <span class="block text-xs break-words text-white/45">
                            {{
                                [row.category, row.note]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}
                        </span>
                    </td>
                    <td
                        class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums"
                        :class="
                            row.direction === 'in'
                                ? 'text-emerald-300'
                                : 'text-red-300'
                        "
                    >
                        {{ row.direction === 'in' ? '+' : '−'
                        }}{{ formatAmount(row.amount, row.kind) }}
                    </td>
                    <td class="px-4 py-3 text-white/60">
                        {{ row.recorded_by }}
                        <span
                            v-if="row.edited_by"
                            class="block text-[10px] text-white/40"
                            >diubah oleh {{ row.edited_by }}</span
                        >
                    </td>
                    <td v-if="$slots.actions" class="px-4 py-3">
                        <slot name="actions" :row="row" />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
