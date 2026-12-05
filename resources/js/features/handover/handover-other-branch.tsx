import { HourglassIcon } from '@hugeicons/core-free-icons';
import { usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { ResultDialogActions } from '@/components/result-dialog';
import { ResultPanel } from '@/components/result-panel';
import { SummaryList } from '@/components/summary-list';
import { Button } from '@/components/ui/button';

import type { HandoverRefusal } from './use-handover';

/** «فرع قرجي» → «قرجي» in «حوّل الطلب إلى قرجي». */
const BRANCH_WORD = /^(فرع\s+)/u;

/**
 * «الطلب لفرع آخر» (MW-1.4 4113:20696): the code is right but the order is registered at another branch. The window
 * names it (الطلب / المنتج / الفرع) and offers «حوّل الطلب إلى قرجي»: the order moves to this branch, then the window
 * previews it for the handover. Once entries look like a sweep the branch is not named, and only «حسناً» is offered.
 */
export function HandoverOtherBranch({
    refusal,
    processing,
    onTransfer,
    onClose,
}: {
    refusal: HandoverRefusal;
    processing: boolean;
    onTransfer: () => void;
    onClose: () => void;
}) {
    const { t } = useTranslation('handover');
    const here = usePage().props.shell?.context.branch ?? null;
    const { branch, reference, product } = refusal.details;
    const named = branch !== undefined && reference !== undefined;

    return (
        <ResultPanel
            icon={HourglassIcon}
            tone="warning"
            title={t('other_branch.title')}
            description={
                named
                    ? t('other_branch.description', { branch })
                    : t('other_branch.description_unnamed')
            }
            className="pt-14"
        >
            {named && (
                <SummaryList
                    entries={[
                        {
                            id: 'order',
                            label: t('rows.order'),
                            value: <bdi>{reference}</bdi>,
                        },
                        {
                            id: 'product',
                            label: t('rows.product'),
                            value: <bdi>{product}</bdi>,
                        },
                        {
                            id: 'branch',
                            label: t('rows.branch'),
                            value: branch,
                            emphasis: true,
                        },
                    ]}
                />
            )}
            <ResultDialogActions>
                {named && here !== null ? (
                    <Button size="xl" onClick={onTransfer} loading={processing}>
                        {t('other_branch.transfer', {
                            branch: here.replace(BRANCH_WORD, ''),
                        })}
                    </Button>
                ) : (
                    <Button size="xl" onClick={onClose}>
                        {t('other_branch.ok')}
                    </Button>
                )}
            </ResultDialogActions>
        </ResultPanel>
    );
}
