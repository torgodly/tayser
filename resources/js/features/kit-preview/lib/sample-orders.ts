import type { DomainStatus } from '@/components/status-badge';

/** A fake order row for the kit preview tables (no real data). */
export type SampleOrder = {
    id: string;
    customerKey: 'r1' | 'r2' | 'r3' | 'r4';
    amountDirham: number;
    status: DomainStatus;
    placedAt: string;
};

export const sampleOrders: SampleOrder[] = [
    {
        id: 'TS-10482',
        customerKey: 'r1',
        amountDirham: 4_500_000,
        status: 'pending_approval',
        placedAt: '2026-10-19T08:24:00Z',
    },
    {
        id: 'TS-10481',
        customerKey: 'r2',
        amountDirham: 6_850_000,
        status: 'approved',
        placedAt: '2026-10-18T08:24:00Z',
    },
    {
        id: 'TS-10479',
        customerKey: 'r3',
        amountDirham: 3_200_000,
        status: 'rejected',
        placedAt: '2026-10-18T08:24:00Z',
    },
    {
        id: 'TS-10476',
        customerKey: 'r4',
        amountDirham: 2_950_000,
        status: 'new',
        placedAt: '2026-10-17T08:24:00Z',
    },
];
