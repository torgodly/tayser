import { render, type RenderResult } from '@testing-library/react';
import type { ReactElement } from 'react';
import { I18nextProvider } from 'react-i18next';

import { DirectionProvider } from '@/components/ui/direction';
import { TooltipProvider } from '@/components/ui/tooltip';
import { createI18n } from '@/lib/i18n';

import ui from '../../../lang/frontend/en/ui.json';

/**
 * Renders a component inside the app's providers (English `ui` strings plus any feature namespaces given, LTR) for
 * component tests.
 */
export function renderWithProviders(
    element: ReactElement,
    namespaces: Record<string, object> = {},
): RenderResult {
    const i18n = createI18n('en', { ui, ...namespaces });

    return render(
        <I18nextProvider i18n={i18n}>
            <DirectionProvider direction="ltr">
                <TooltipProvider>{element}</TooltipProvider>
            </DirectionProvider>
        </I18nextProvider>,
    );
}
