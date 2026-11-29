import { Component, type ErrorInfo, type ReactNode } from 'react';

import { PageErrorPanel } from '@/components/page-error-panel';

type PageErrorBoundaryProps = {
    /** A new key (the page URL) clears a caught error, so leaving the broken page shows the next one. */
    resetKey: string;
    children: ReactNode;
};

type PageErrorBoundaryState = {
    error: Error | null;
    resetKey: string;
};

/**
 * Catches a render error in the page content and shows the translated «حدث خطأ غير متوقع» panel with Retry inside the
 * shell, instead of React unmounting the whole app to a blank page. The error is logged to the console.
 */
export class PageErrorBoundary extends Component<
    PageErrorBoundaryProps,
    PageErrorBoundaryState
> {
    state: PageErrorBoundaryState = {
        error: null,
        resetKey: this.props.resetKey,
    };

    static getDerivedStateFromError(
        error: unknown,
    ): Partial<PageErrorBoundaryState> {
        return {
            error: error instanceof Error ? error : new Error(String(error)),
        };
    }

    static getDerivedStateFromProps(
        props: PageErrorBoundaryProps,
        state: PageErrorBoundaryState,
    ): Partial<PageErrorBoundaryState> | null {
        if (props.resetKey === state.resetKey) {
            return null;
        }

        return { error: null, resetKey: props.resetKey };
    }

    componentDidCatch(error: unknown, info: ErrorInfo): void {
        console.error(error, info.componentStack);
    }

    render(): ReactNode {
        if (this.state.error !== null) {
            return <PageErrorPanel onRetry={this.retry} />;
        }

        return this.props.children;
    }

    private retry = (): void => {
        this.setState({ error: null });
    };
}
