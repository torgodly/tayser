// @vitest-environment jsdom
import { cleanup, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useRef } from 'react';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { useRovingFocus } from './use-roving-focus';

afterEach(cleanup);

type GroupProps = {
    dir: 'rtl' | 'ltr';
    onInlineEnd?: () => void;
    onInlineStart?: () => void;
    onOpen?: () => void;
};

function Group({ dir, onInlineEnd, onInlineStart, onOpen }: GroupProps) {
    const ref = useRef<HTMLElement>(null);
    const roving = useRovingFocus(ref, { onInlineEnd, onInlineStart });

    return (
        <>
            <button type="button">{'Before'}</button>
            <nav ref={ref} {...roving} style={{ direction: dir }}>
                <button type="button" data-roving-item="">
                    {'Home'}
                </button>
                <button type="button" data-roving-item="" data-roving-active="">
                    {'Customers'}
                </button>
                <a
                    href="#collection"
                    data-roving-item=""
                    onClick={(event) => {
                        event.preventDefault();
                        onOpen?.();
                    }}
                >
                    {'Collection'}
                </a>
            </nav>
            <button type="button">{'After'}</button>
        </>
    );
}

describe('useRovingFocus', () => {
    it('is one Tab stop that starts on the active item', async () => {
        const user = userEvent.setup();
        render(<Group dir="rtl" />);

        await user.tab();
        await user.tab();
        expect(document.activeElement).toBe(
            screen.getByRole('button', { name: 'Customers' }),
        );

        await user.tab();
        expect(document.activeElement).toBe(
            screen.getByRole('button', { name: 'After' }),
        );
    });

    it('moves with ↑/↓ (wrapping) and Home/End, and keeps the Tab stop where it moved', async () => {
        const user = userEvent.setup();
        render(<Group dir="rtl" />);
        screen.getByRole('button', { name: 'Customers' }).focus();

        await user.keyboard('{ArrowDown}');
        expect(document.activeElement?.textContent).toBe('Collection');
        await user.keyboard('{ArrowDown}');
        expect(document.activeElement?.textContent).toBe('Home');
        await user.keyboard('{ArrowUp}');
        expect(document.activeElement?.textContent).toBe('Collection');
        await user.keyboard('{Home}');
        expect(document.activeElement?.textContent).toBe('Home');
        await user.keyboard('{End}');
        expect(document.activeElement?.textContent).toBe('Collection');

        await user.tab({ shift: true });
        await user.tab();
        expect(document.activeElement?.textContent).toBe('Collection');
    });

    it('maps the horizontal arrows to the inline direction (RTL: ← enters, → returns)', async () => {
        const user = userEvent.setup();
        const onInlineEnd = vi.fn();
        const onInlineStart = vi.fn();
        render(
            <Group
                dir="rtl"
                onInlineEnd={onInlineEnd}
                onInlineStart={onInlineStart}
            />,
        );
        screen.getByRole('button', { name: 'Customers' }).focus();

        await user.keyboard('{ArrowLeft}');
        expect(onInlineEnd).toHaveBeenCalledTimes(1);
        await user.keyboard('{ArrowRight}');
        expect(onInlineStart).toHaveBeenCalledTimes(1);
    });

    it('maps them the other way in LTR', async () => {
        const user = userEvent.setup();
        const onInlineEnd = vi.fn();
        render(<Group dir="ltr" onInlineEnd={onInlineEnd} />);
        screen.getByRole('button', { name: 'Customers' }).focus();

        await user.keyboard('{ArrowRight}');
        expect(onInlineEnd).toHaveBeenCalledTimes(1);
    });

    it('opens a link with Space as with Enter', async () => {
        const user = userEvent.setup();
        const onOpen = vi.fn();
        render(<Group dir="rtl" onOpen={onOpen} />);
        screen.getByRole('link', { name: 'Collection' }).focus();

        await user.keyboard(' ');
        await user.keyboard('{Enter}');
        expect(onOpen).toHaveBeenCalledTimes(2);
    });
});
