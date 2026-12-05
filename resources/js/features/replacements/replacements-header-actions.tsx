import { File01Icon, Share08Icon } from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ResultDialog } from '@/components/result-dialog';
import { Button, buttonVariants } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import type { UrlQuery } from '@/hooks/use-url-query';
import merchant from '@/routes/merchant';

const RULES = [
    'rule_window',
    'rule_reply',
    'rule_same',
    'rule_plan',
    'rule_dispute',
] as const;

/**
 * The MW-5.0 header actions, outline with the icon after the label: «سياسة الاستبدال» (the rules the store answers
 * by; no Figma frame, so a plain window) and «تصدير» (an Excel file of the list as filtered now).
 */
export function ReplacementsHeaderActions({ query }: { query: UrlQuery }) {
    const { t } = useTranslation('replacements');
    const [policy, setPolicy] = useState(false);
    const exported = Object.fromEntries(
        Object.entries(query).filter(
            (entry): entry is [string, string] =>
                entry[1] !== undefined && entry[0] !== 'page',
        ),
    );

    return (
        <div className="flex flex-wrap items-center gap-2">
            <Button variant="outline" onClick={() => setPolicy(true)}>
                {t('actions.policy')}
                <Icon icon={File01Icon} />
            </Button>
            <a
                href={merchant.exchanges.export.url({ query: exported })}
                download
                className={buttonVariants({ variant: 'outline' })}
            >
                {t('actions.export')}
                <Icon icon={Share08Icon} />
            </a>
            <ResultDialog
                title={t('policy.title')}
                open={policy}
                onOpenChange={setPolicy}
                focusStep
                actions={
                    <Button size="xl" onClick={() => setPolicy(false)}>
                        {t('policy.close')}
                    </Button>
                }
            >
                <ul className="flex list-disc flex-col gap-2 ps-5 text-sm text-foreground">
                    {RULES.map((rule) => (
                        <li key={rule}>{t(`policy.${rule}`)}</li>
                    ))}
                </ul>
            </ResultDialog>
        </div>
    );
}
