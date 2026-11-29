import { useTranslation } from 'react-i18next';

import { cn } from '@/lib/utils';

import type { ProductImport } from '../types';

const STEPS = ['upload', 'rows', 'check', 'import'] as const;

const bars = {
    done: 'bg-primary',
    current: 'bg-warning',
    upcoming: 'bg-muted',
} as const;

/**
 * The import's progress (MW-2.3 4103:41515): four 6 px bars with their names and a Body/SM line: the file uploaded,
 * the rows read, the check, and the import, done (Brand), running (Warning) or still to come (Muted).
 */
export function ImportSteps({ status }: { status: ProductImport['status'] }) {
    const { t } = useTranslation('products');
    const reached = status === 'processing' ? 2 : 4;

    return (
        <ol className="grid grid-cols-2 gap-x-3 gap-y-4 md:grid-cols-4">
            {STEPS.map((step, index) => {
                const state =
                    index < reached
                        ? 'done'
                        : index === reached
                          ? 'current'
                          : 'upcoming';

                return (
                    <li key={step} className="flex flex-col gap-2">
                        <span
                            aria-hidden="true"
                            className={cn('h-1.5 rounded-full', bars[state])}
                        />
                        <span className="text-sm font-bold text-foreground">
                            {t(`import.steps.${step}`)}
                        </span>
                        <span className="text-xs text-muted-foreground">
                            {t(`import.steps.${state}`)}
                        </span>
                    </li>
                );
            })}
        </ol>
    );
}
