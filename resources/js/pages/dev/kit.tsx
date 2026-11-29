import { Head, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { DirectionProvider } from '@/components/ui/direction';
import { BadgesPreview } from '@/features/kit-preview/components/badges-preview';
import { ButtonsPreview } from '@/features/kit-preview/components/buttons-preview';
import { CardsPreview } from '@/features/kit-preview/components/cards-preview';
import { DataTablePreview } from '@/features/kit-preview/components/data-table-preview';
import { FeedbackPreview } from '@/features/kit-preview/components/feedback-preview';
import { FloatingPreview } from '@/features/kit-preview/components/floating-preview';
import { InputAddonsPreview } from '@/features/kit-preview/components/input-addons-preview';
import { InputsPreview } from '@/features/kit-preview/components/inputs-preview';
import {
    KitToolbar,
    type KitDirection,
    type KitTheme,
} from '@/features/kit-preview/components/kit-toolbar';
import { NavigationPreview } from '@/features/kit-preview/components/navigation-preview';
import { OtpPreview } from '@/features/kit-preview/components/otp-preview';
import { OverlaysPreview } from '@/features/kit-preview/components/overlays-preview';
import { ProgressPreview } from '@/features/kit-preview/components/progress-preview';
import { SelectMenuPreview } from '@/features/kit-preview/components/select-menu-preview';
import { SelectionPreview } from '@/features/kit-preview/components/selection-preview';
import { TablePreview } from '@/features/kit-preview/components/table-preview';
import { TagsAvatarsPreview } from '@/features/kit-preview/components/tags-avatars-preview';
import { UploadDatePreview } from '@/features/kit-preview/components/upload-date-preview';
import { ChartsPreview } from '@/features/kit-preview/components/charts-preview';
import { DecisionsPreview } from '@/features/kit-preview/components/decisions-preview';
import { FormsStatesPreview } from '@/features/kit-preview/components/forms-states-preview';
import { HeadersPreview } from '@/features/kit-preview/components/headers-preview';
import { InstallmentsPreview } from '@/features/kit-preview/components/installments-preview';
import { ListPreview } from '@/features/kit-preview/components/list-preview';
import { MessagesPreview } from '@/features/kit-preview/components/messages-preview';
import { ProgressFlowsPreview } from '@/features/kit-preview/components/progress-flows-preview';
import { ShellsPreview } from '@/features/kit-preview/components/shells-preview';
import { StatusDomainsPreview } from '@/features/kit-preview/components/status-domains-preview';
import { AppShell } from '@/layouts/shell/app-shell';

/** Local-only UI kit preview: every kit component in every variant, with light/dark and RTL/LTR switches. */
export default function KitPreview() {
    const { t } = useTranslation('kit');
    const { dir } = usePage().props;
    const [theme, setTheme] = useState<KitTheme>('light');
    const [direction, setDirection] = useState<KitDirection>(dir);

    useEffect(() => {
        const root = document.documentElement;
        const initialDirection = root.dir;
        const initiallyDark = root.classList.contains('dark');
        // Only the direction changes: the sample copy stays in the page language, so `lang` stays too.
        root.dir = direction;
        root.classList.toggle('dark', theme === 'dark');

        return () => {
            root.dir = initialDirection;
            root.classList.toggle('dark', initiallyDark);
        };
    }, [theme, direction]);

    return (
        <DirectionProvider direction={direction}>
            <Head title={t('title')} />
            <KitToolbar
                theme={theme}
                direction={direction}
                onThemeChange={setTheme}
                onDirectionChange={setDirection}
            />
            <main className="mx-auto flex max-w-360 flex-col px-8 pb-24">
                <header className="flex flex-col gap-1 pt-8">
                    <h1 className="text-3xl font-bold text-foreground">
                        {t('title')}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {t('description')}
                    </p>
                </header>
                <ButtonsPreview />
                <InputsPreview />
                <InputAddonsPreview />
                <OtpPreview />
                <SelectMenuPreview />
                <SelectionPreview />
                <BadgesPreview />
                <TagsAvatarsPreview />
                <FeedbackPreview />
                <NavigationPreview />
                <ProgressPreview />
                <OverlaysPreview />
                <FloatingPreview />
                <TablePreview />
                <DataTablePreview />
                <CardsPreview />
                <UploadDatePreview />
                <ShellsPreview
                    renderShell={({ children, ...shell }) => (
                        <AppShell
                            {...shell}
                            homeUrl="#home"
                            logoutUrl="#logout"
                            className="[--shell-h:1024px]"
                        >
                            {children}
                        </AppShell>
                    )}
                />
                <HeadersPreview />
                <ListPreview />
                <StatusDomainsPreview />
                <ProgressFlowsPreview />
                <DecisionsPreview />
                <InstallmentsPreview />
                <MessagesPreview />
                <ChartsPreview />
                <FormsStatesPreview />
            </main>
        </DirectionProvider>
    );
}
