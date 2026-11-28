import { createInertiaApp } from '@inertiajs/react';
import { I18nextProvider } from 'react-i18next';

import { DirectionProvider } from '@/components/ui/direction';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { createI18n } from '@/lib/i18n';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    progress: {
        color: 'var(--primary)',
    },
    withApp: (app, { page }) => (
        <I18nextProvider
            i18n={createI18n(page.props.locale, page.props.translations)}
        >
            <DirectionProvider direction={page.props.dir}>
                <TooltipProvider>
                    {app}
                    <Toaster />
                </TooltipProvider>
            </DirectionProvider>
        </I18nextProvider>
    ),
});
