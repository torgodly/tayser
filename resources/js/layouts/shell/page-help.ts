import {
    createContext,
    use,
    useEffect,
    type Dispatch,
    type SetStateAction,
} from 'react';

/** The current page's «شرح الصفحة». */
export type PageHelp = { open: () => void };

/** The portal layout's slot for the current page's «شرح الصفحة» (its state setter, stable); the rail's «؟» opens it. */
export const PageHelpContext = createContext<
    Dispatch<SetStateAction<PageHelp | null>>
>(() => undefined);

/**
 * Registers the page's «شرح الصفحة» (MW-1.0 4103:43547) while the page is shown: the rail's «؟» calls `open` instead
 * of switching to the help tree. Unregisters when the page leaves.
 */
export function usePageHelp(open: () => void): void {
    const register = use(PageHelpContext);

    useEffect(() => {
        register({ open });

        return () => register(null);
    }, [register, open]);
}
