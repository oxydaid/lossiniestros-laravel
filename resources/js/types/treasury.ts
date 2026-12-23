export type LedgerKind = 'cash' | 'inventory';
export type Direction = 'in' | 'out';

export interface TreasuryBalance {
    item: string;
    in: number;
    deposits: number;
    out: number;
    balance: number;
}

export interface TreasuryBalances {
    cash: TreasuryBalance;
    inventory: TreasuryBalance[];
}

export interface TreasuryTargets {
    target_cash: number;
    target_material: number;
    target_leather: number;
}

export interface TreasuryWeek extends TreasuryTargets {
    id: number;
    name: string;
    recap_on: string;
}

export interface TreasuryDeposit extends TreasuryTargets {
    id: number;
    member_name: string;
    member_rank: string;
    cash: number;
    material: number;
    leather: number;
    note: string;
    is_paid: boolean;
}

export interface TreasuryTransaction {
    id: number;
    kind: LedgerKind;
    item: string;
    direction: Direction;
    amount: number;
    happened_on: string;
    category: string;
    description: string;
    note: string;
    recorded_by: string;
    edited_by: string | null;
}

export interface LedgerFilters {
    q: string;
    direction: Direction | '';
}
