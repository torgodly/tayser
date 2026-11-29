import { PrinterIcon } from '@hugeicons/core-free-icons';
import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { BrandLogo } from '@/components/brand-logo';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';

export type LegalSection = { heading: string; body: string };

type LegalDocumentProps = {
    title: string;
    sections: LegalSection[];
    /** A line under the title (the agreement's parties). */
    intro?: string;
    /** Extra content before the sections (the agreement's basic terms). */
    children?: ReactNode;
};

/**
 * A readable, printable legal page (terms, privacy, the merchant agreement), right to left in Arabic: the logo, the
 * title, a placeholder notice until the owner supplies the approved text, and numbered sections. «طباعة» prints it.
 */
export function LegalDocument({
    title,
    sections,
    intro,
    children,
}: LegalDocumentProps) {
    const { t } = useTranslation('legal');
    const { t: auth } = useTranslation('auth');

    return (
        <div className="min-h-dvh bg-shell px-4 py-10 text-foreground print:bg-surface print:p-0">
            <Head title={title} />
            <main className="mx-auto flex w-full max-w-180 flex-col gap-6 rounded-3xl bg-surface p-6 shadow-sm md:p-10 print:max-w-none print:rounded-none print:shadow-none">
                <div className="flex items-center justify-between gap-4">
                    <BrandLogo
                        label={auth('logo')}
                        className="h-[42.33px] w-30"
                    />
                    <Button
                        variant="outline"
                        size="sm"
                        className="print:hidden"
                        onClick={() => window.print()}
                    >
                        <Icon icon={PrinterIcon} size="sm" />
                        {t('print')}
                    </Button>
                </div>
                <header className="flex flex-col gap-2">
                    <h1 className="text-2xl font-bold">{title}</h1>
                    {intro !== undefined && (
                        <p className="text-sm text-foreground-secondary">
                            {intro}
                        </p>
                    )}
                </header>
                <Alert tone="warning" className="print:hidden">
                    <AlertDescription>{t('placeholder')}</AlertDescription>
                </Alert>
                {children}
                {sections.map((section) => (
                    <section
                        key={section.heading}
                        className="flex flex-col gap-2"
                    >
                        <h2 className="text-base font-bold">
                            {section.heading}
                        </h2>
                        <p className="text-sm leading-relaxed text-foreground-secondary">
                            {section.body}
                        </p>
                    </section>
                ))}
            </main>
        </div>
    );
}
