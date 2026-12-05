import {
    Download04Icon,
    Invoice03Icon,
    ShoppingCart01Icon,
} from '@hugeicons/core-free-icons';
import { createColumnHelper } from '@tanstack/react-table';
import type { TFunction } from 'i18next';

import type { DataTableFeatures } from '@/components/data-table';
import { MoneyText } from '@/components/money-text';
import { RowActions } from '@/components/row-actions';
import { Badge, BadgeDot } from '@/components/ui/badge';
import { Icon } from '@/components/ui/icon';
import merchant from '@/routes/merchant';

import {
    arrivalLines,
    transferName,
    transferSub,
    transferTones,
    type TransferView,
} from './transfer-rows';
import type { TransfersPayload } from './types';

const helper = createColumnHelper<DataTableFeatures, TransferView>();

function Lines({ first, second }: { first: string; second: string | null }) {
    return (
        <span className="flex flex-col items-start gap-0.5">
            <span className="font-medium text-foreground">{first}</span>
            {second !== null && (
                <span className="text-xs text-muted-foreground">{second}</span>
            )}
        </span>
    );
}

/**
 * The transfers table in Figma's reading order (4176:81962, widths as drawn): «التحويل» with the cart glyph (the
 * name opens the transfer), «المبلغ» 150, «الوصول» 130, «الحالة» 150 and the ⋯ menu 64 (the details, the statement).
 */
export function transferColumns(
    t: TFunction,
    locale: string,
    payload: TransfersPayload,
    onOpen: (row: TransferView) => void,
) {
    return helper.columns([
        helper.display({
            id: 'transfer',
            header: () => (
                <span className="flex items-center gap-2">
                    <Icon
                        icon={ShoppingCart01Icon}
                        size={18}
                        className="text-icon-secondary"
                    />
                    {t('transfers.table.transfer')}
                </span>
            ),
            cell: (info) => {
                const row = info.row.original;
                const name = transferName(t, row.due_on, locale);

                return (
                    <span className="flex flex-col items-start gap-0.5">
                        {row.transfer === null ? (
                            <span className="font-medium text-foreground">
                                {name}
                            </span>
                        ) : (
                            <button
                                type="button"
                                onClick={() => onOpen(row)}
                                data-transfer-trigger={row.id}
                                aria-label={t('transfers.table.open', {
                                    month: name,
                                })}
                                className="rounded-xs font-medium text-foreground outline-none hover:underline focus-visible:shadow-focus"
                            >
                                {name}
                            </button>
                        )}
                        <span className="text-xs text-muted-foreground">
                            {transferSub(t, row, locale)}
                        </span>
                    </span>
                );
            },
        }),
        helper.accessor('amount', {
            enableSorting: false,
            header: t('transfers.table.amount'),
            meta: { className: 'w-37.5' },
            cell: (info) => (
                <MoneyText dirham={info.getValue()} className="font-medium" />
            ),
        }),
        helper.display({
            id: 'arrival',
            header: t('transfers.table.arrival'),
            meta: { className: 'hidden w-32.5 lg:table-cell' },
            cell: (info) => {
                const [first, second] = arrivalLines(
                    t,
                    info.row.original,
                    payload.late,
                    payload.account?.bank ?? null,
                    locale,
                );

                return <Lines first={first} second={second} />;
            },
        }),
        helper.accessor('state', {
            enableSorting: false,
            header: t('transfers.table.state'),
            meta: { className: 'w-37.5' },
            cell: (info) => (
                <Badge tone={transferTones[info.getValue()]}>
                    <BadgeDot />
                    {t(`transfers.state.${info.getValue()}`)}
                </Badge>
            ),
        }),
        helper.display({
            id: 'actions',
            header: () => (
                <span className="sr-only">{t('transfers.table.actions')}</span>
            ),
            meta: { className: 'w-16' },
            cell: (info) => {
                const row = info.row.original;
                const transfer = row.transfer;

                return transfer === null ? null : (
                    <RowActions
                        rowLabel={transferName(t, row.due_on, locale)}
                        actions={[
                            {
                                label: t('transfers.row_menu.open'),
                                icon: Invoice03Icon,
                                onSelect: () => onOpen(row),
                            },
                            {
                                label: t('transfers.row_menu.statement'),
                                icon: Download04Icon,
                                onSelect: () =>
                                    window.location.assign(
                                        merchant.installments.transfers.statement.url(
                                            transfer.public_id,
                                        ),
                                    ),
                            },
                        ]}
                    />
                );
            },
        }),
    ]);
}
