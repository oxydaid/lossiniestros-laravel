import type { LedgerKind, TreasuryDeposit } from '@/types/treasury';

/** The goods and money weekly dues are paid in, with their columns. */
export const DUES = [
    { paid: 'cash', target: 'target_cash', label: 'Kas', kind: 'cash' },
    {
        paid: 'material',
        target: 'target_material',
        label: 'Material',
        kind: 'inventory',
    },
    {
        paid: 'leather',
        target: 'target_leather',
        label: 'Kulit',
        kind: 'inventory',
    },
] as const;

/** 15000 to "$15.000" for money, "15.000" for goods. */
export function formatAmount(value: number, kind: LedgerKind): string {
    const digits = Math.abs(value).toLocaleString('id-ID');
    return `${value < 0 ? '-' : ''}${kind === 'cash' ? '$' : ''}${digits}`;
}

/** Same rule as TreasuryDeposit::isPaid on the server, for rows that are not saved yet. */
export function isPaid(row: Omit<TreasuryDeposit, 'is_paid'>): boolean {
    return DUES.every(
        (due) => Number(row[due.paid]) >= Number(row[due.target]),
    );
}
