import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { BrandLogo } from '@/components/brand-logo';
import { FormMessage } from '@/components/form-message';
import { cn } from '@/lib/utils';

export type AuthBrand = {
    title: string;
    description: string;
    lines?: string[];
};

type AuthShellProps = {
    /** The browser tab title. */
    title: string;
    brand: AuthBrand;
    /** Column width: 420 for sign-in forms, 480 for codes, results and the application. */
    width?: 'narrow' | 'wide';
    children: ReactNode;
};

/**
 * The public screens' frame (MW-0.1…0.6, B-0.x, A-0.x): Component/Shell/Bg with the ambient brand glow, the form
 * column (logo 120 × 42, gap 16) 124 from the top, and the 640-wide Brand panel (Background/Brand, radius 24, px56
 * py64, gap 20, content at the bottom) at the inline end. The column is centred in the white area at every width, as
 * at 1440 in Figma (420 at x 838, 182 on each side): the area runs from the panel to the window edge (`lg:-ms-4`
 * takes back the page gutter), and the 480 column keeps the 420 column's inline-start edge (778) by hanging 60 px
 * past the centred box (`xl:-me-15`). 1024–1279: the panel takes 40 %; below 1024 it is hidden and the column is
 * centred at 520 (merchant-web.md §0 «Size»). A throttled request's message («محاولات كثيرة…») shows under the logo.
 */
export function AuthShell({
    title,
    brand,
    width = 'narrow',
    children,
}: AuthShellProps) {
    const { t } = useTranslation('auth');
    const throttled = usePage().props.errors.throttle;

    return (
        <div className="relative isolate flex min-h-dvh overflow-x-clip bg-shell p-4 text-foreground">
            <Head title={title} />
            <div
                aria-hidden="true"
                className="pointer-events-none absolute -start-35 -top-65 -z-10 h-105 w-175 rounded-full bg-shell-ambient blur-[70px]"
            />
            <main className="flex min-w-0 flex-1 justify-center pt-8 pb-12 md:pt-27 lg:-ms-4">
                <div
                    className={cn(
                        'flex w-full max-w-130 flex-col items-start gap-4',
                        width === 'narrow'
                            ? 'xl:max-w-105'
                            : 'xl:-me-15 xl:max-w-120',
                    )}
                >
                    <BrandLogo label={t('logo')} className="h-[42.33px] w-30" />
                    {throttled !== undefined && (
                        <FormMessage>{throttled}</FormMessage>
                    )}
                    {children}
                </div>
            </main>
            <aside className="sticky top-4 hidden h-[calc(100dvh-2rem)] min-h-120 w-2/5 shrink-0 flex-col justify-end gap-5 overflow-clip rounded-3xl bg-primary px-14 py-16 text-primary-foreground lg:flex xl:w-160">
                <p className="text-4xl font-bold">{brand.title}</p>
                <p className="text-base">{brand.description}</p>
                {brand.lines?.map((line) => (
                    <p
                        key={line}
                        className="text-sm font-medium whitespace-pre-wrap"
                    >
                        {line}
                    </p>
                ))}
            </aside>
        </div>
    );
}
