import { useTranslation } from 'react-i18next';

import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';
import { Progress } from '@/components/ui/progress';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const tones = ['brand', 'warning', 'danger'] as const;
const values = [100, 60, 25] as const;
const spinnerTones = ['brand', 'neutral', 'inverse'] as const;
const spinnerSizes = ['sm', 'md', 'lg'] as const;
const emptyKinds = ['empty', 'no_results', 'error', 'offline'] as const;
const emptySizes = ['page', 'section'] as const;

/** Progress Bar (317:41), Spinner (317:69), Skeleton (317:87) and Empty State (317:253). */
export function ProgressPreview() {
    const { t } = useTranslation('kit');

    return (
        <>
            <PreviewSection
                id="progress"
                title={t('sections.progress')}
                figmaNode="317:41"
            >
                {tones.map((tone) => (
                    <PreviewRow key={tone} label={tone}>
                        {values.map((value) => (
                            <div
                                key={value}
                                className="flex w-60 flex-col gap-3"
                            >
                                <Progress
                                    tone={tone}
                                    value={value}
                                    aria-label={t('sections.progress')}
                                />
                                <Progress
                                    tone={tone}
                                    size="sm"
                                    value={value}
                                    aria-label={t('sections.progress')}
                                />
                            </div>
                        ))}
                    </PreviewRow>
                ))}
            </PreviewSection>
            <PreviewSection
                id="spinner"
                title={t('sections.spinner')}
                figmaNode="317:69"
            >
                <PreviewRow label="brand · neutral · inverse">
                    {spinnerTones.map((tone) =>
                        spinnerSizes.map((size) => (
                            <span
                                key={`${tone}-${size}`}
                                className={
                                    tone === 'inverse'
                                        ? 'flex rounded-md bg-inverse p-1'
                                        : 'flex p-1'
                                }
                            >
                                <Spinner tone={tone} size={size} />
                            </span>
                        )),
                    )}
                </PreviewRow>
            </PreviewSection>
            <PreviewSection
                id="skeleton"
                title={t('sections.skeleton')}
                figmaNode="317:87"
            >
                <PreviewRow label="line · circle · block · list row · card">
                    <Skeleton className="h-3 w-60" />
                    <Skeleton className="size-10 rounded-full" />
                    <Skeleton className="h-30 w-60 rounded-lg" />
                    <div className="flex h-14 w-89.5 items-center gap-3 py-2">
                        <Skeleton className="size-10 rounded-full" />
                        <div className="flex min-w-0 flex-1 flex-col gap-2">
                            <Skeleton className="h-3 w-40" />
                            <Skeleton className="h-2.5 w-25" />
                        </div>
                        <Skeleton className="h-3 w-14" />
                    </div>
                    <div className="flex w-60 flex-col gap-3 rounded-lg border border-border bg-surface p-4">
                        <Skeleton className="h-30 rounded-md" />
                        <Skeleton className="h-3.5 w-40" />
                        <Skeleton className="h-3 w-25" />
                        <Skeleton className="h-5 w-30" />
                    </div>
                </PreviewRow>
            </PreviewSection>
            <PreviewSection
                id="empty"
                title={t('sections.empty')}
                figmaNode="317:253"
            >
                {emptySizes.map((size) => (
                    <PreviewRow key={size} label={size}>
                        {emptyKinds.map((kind) => (
                            <EmptyState
                                key={kind}
                                kind={kind}
                                size={size}
                                className={size === 'page' ? 'w-100' : 'w-80'}
                                title={t(`sample.empty.${kind}_title`)}
                                description={t(
                                    `sample.empty.${kind}_description`,
                                )}
                                action={
                                    <Button
                                        variant={
                                            kind === 'empty'
                                                ? 'default'
                                                : 'outline'
                                        }
                                    >
                                        {t(`sample.empty.${kind}_action`)}
                                    </Button>
                                }
                            />
                        ))}
                    </PreviewRow>
                ))}
            </PreviewSection>
        </>
    );
}
