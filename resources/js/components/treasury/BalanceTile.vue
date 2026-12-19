<script setup lang="ts">
import type { LedgerKind, TreasuryBalance } from '@/types/treasury';
import { formatAmount } from '@/utils/treasury';

defineProps<{ total: TreasuryBalance; kind: LedgerKind }>();
</script>

<template>
    <div class="border border-white/10 bg-surface p-5">
        <p class="text-[10px] tracking-[.2em] text-white/55 uppercase">
            {{ kind === 'cash' ? 'Saldo kas' : `Stok ${total.item}` }}
        </p>
        <p
            class="mt-2 font-heading text-4xl font-bold"
            :class="total.balance < 0 ? 'text-red-400' : 'text-cream'"
        >
            {{ formatAmount(total.balance, kind) }}
        </p>
        <dl class="mt-4 space-y-1 text-xs tabular-nums">
            <div class="flex justify-between gap-3">
                <dt class="text-white/55">Masuk</dt>
                <dd class="text-emerald-300">
                    {{ formatAmount(total.in, kind) }}
                </dd>
            </div>
            <div class="flex justify-between gap-3">
                <dt class="text-white/55">Setoran mingguan</dt>
                <dd class="text-emerald-300">
                    {{ formatAmount(total.deposits, kind) }}
                </dd>
            </div>
            <div class="flex justify-between gap-3">
                <dt class="text-white/55">Keluar</dt>
                <dd class="text-red-300">
                    {{ formatAmount(total.out, kind) }}
                </dd>
            </div>
        </dl>
    </div>
</template>
