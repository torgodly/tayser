import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

import type { BundlesPanel as Panel } from '../types';
import { BundleFormSheet } from './bundle-form-sheet';
import { BundleStateDialog } from './bundle-state-dialog';
import { BundlesSheet } from './bundles-sheet';

type View =
    | { name: 'list' }
    | { name: 'form'; bundle: string | null }
    | { name: 'limit' };

/**
 * «الباقات» (MW-2.4): loads the store's bundles when opened, then shows the empty window (4119:26914), the list panel
 * (4133:42701) or a bundle's form (new 4119:27082, edit 4133:44307); a fourth active bundle is refused up front with
 * «بلغت الحد» (4119:27269). The last loaded panel is kept while a save reloads it, so a refused save keeps the form
 * and what the merchant typed, with its errors.
 */
export function BundlesPanel({
    bundles,
    onClose,
}: {
    bundles: Panel | undefined;
    onClose: () => void;
}) {
    const [view, setView] = useState<View>({ name: 'list' });
    const [last, setLast] = useState<Panel | undefined>(bundles);
    const missing = bundles === undefined;

    if (bundles !== undefined && bundles !== last) {
        setLast(bundles);
    }

    useEffect(() => {
        if (missing) {
            router.reload({ only: ['bundles'] });
        }
    }, [missing]);

    const panel = bundles ?? last;

    if (panel === undefined) {
        return (
            <BundlesSheet
                bundles={undefined}
                onClose={onClose}
                onOpen={() => undefined}
                onNew={() => undefined}
            />
        );
    }

    const create = () =>
        setView(
            panel.active >= panel.max
                ? { name: 'limit' }
                : { name: 'form', bundle: null },
        );

    if (view.name === 'form') {
        return (
            <BundleFormSheet
                key={view.bundle ?? 'new'}
                bundle={
                    panel.list.find((each) => each.public_id === view.bundle) ??
                    null
                }
                panel={panel}
                onClose={() => setView({ name: 'list' })}
            />
        );
    }

    if (panel.list.length === 0 || view.name === 'limit') {
        return (
            <BundleStateDialog
                state={view.name === 'limit' ? 'limit' : 'empty'}
                active={panel.active}
                max={panel.max}
                onNew={create}
                onClose={
                    view.name === 'limit'
                        ? () => setView({ name: 'list' })
                        : onClose
                }
            />
        );
    }

    return (
        <BundlesSheet
            bundles={panel}
            onClose={onClose}
            onOpen={(bundle) =>
                setView({ name: 'form', bundle: bundle.public_id })
            }
            onNew={create}
        />
    );
}
