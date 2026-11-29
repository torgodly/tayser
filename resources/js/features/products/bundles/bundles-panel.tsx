import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

import type { BundleRow, BundlesPanel as Panel } from '../types';
import { BundleFormSheet } from './bundle-form-sheet';
import { BundleStateDialog } from './bundle-state-dialog';
import { BundlesSheet } from './bundles-sheet';

type View =
    | { name: 'list' }
    | { name: 'form'; bundle: BundleRow | null }
    | { name: 'limit' };

/**
 * «الباقات» (MW-2.4): loads the store's bundles when opened, then shows the empty window (4119:26914), the list panel
 * (4133:42701) or a bundle's form (new 4119:27082, edit 4133:44307); a fourth active bundle is refused up front with
 * «بلغت الحد» (4119:27269).
 */
export function BundlesPanel({
    bundles,
    onClose,
}: {
    bundles: Panel | undefined;
    onClose: () => void;
}) {
    const [view, setView] = useState<View>({ name: 'list' });

    const missing = bundles === undefined;

    useEffect(() => {
        if (missing) {
            router.reload({ only: ['bundles'] });
        }
    }, [missing]);

    if (bundles === undefined) {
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
            bundles.active >= bundles.max
                ? { name: 'limit' }
                : { name: 'form', bundle: null },
        );

    if (view.name === 'form') {
        return (
            <BundleFormSheet
                key={view.bundle?.public_id ?? 'new'}
                bundle={view.bundle}
                panel={bundles}
                onClose={() => setView({ name: 'list' })}
            />
        );
    }

    if (bundles.list.length === 0 || view.name === 'limit') {
        return (
            <BundleStateDialog
                state={view.name === 'limit' ? 'limit' : 'empty'}
                active={bundles.active}
                max={bundles.max}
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
            bundles={bundles}
            onClose={onClose}
            onOpen={(bundle) => setView({ name: 'form', bundle })}
            onNew={create}
        />
    );
}
