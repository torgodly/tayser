// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vite-plus/test';

import { StepRail } from '@/components/step-rail';
import { Stepper } from '@/components/stepper';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(cleanup);

const steps = ['Personal data', 'ID photo', 'Income', 'Signature'];

describe('Stepper', () => {
    it('marks earlier steps done, the current step, and numbers the rest', () => {
        renderWithProviders(<Stepper steps={steps} current={2} />);
        const items = screen
            .getAllByRole('listitem')
            .filter((item) => item.getAttribute('aria-hidden') !== 'true');

        expect(items).toHaveLength(4);
        expect(items[0]?.textContent).toContain('Personal data');
        expect(items[0]?.textContent).toContain('done');
        expect(items[2]?.getAttribute('aria-current')).toBe('step');
        expect(items[2]?.textContent).toBe('3Income');
        expect(items[3]?.textContent).toBe('4Signature');
        expect(
            screen
                .getAllByRole('listitem')
                .filter((item) => item.getAttribute('aria-current') === 'step'),
        ).toHaveLength(1);
    });

    it('colours the connectors up to the current step', () => {
        const { container } = renderWithProviders(
            <Stepper steps={steps} current={1} />,
        );
        const connectors = Array.from(
            container.querySelectorAll('li[aria-hidden="true"]'),
        );

        expect(
            connectors.map((line) => line.classList.contains('bg-primary')),
        ).toEqual([true, false, false]);
    });
});

describe('StepRail', () => {
    it('announces each step state and marks the current one', () => {
        renderWithProviders(
            <StepRail
                steps={[
                    { title: 'Capacity', state: 'done' },
                    {
                        title: 'Pricing',
                        meta: 'Waiting for you',
                        state: 'current',
                    },
                    { title: 'Documents', state: 'attention' },
                    { title: 'Bank', state: 'waiting' },
                    { title: 'Signature', state: 'upcoming' },
                ]}
            />,
        );
        const items = screen.getAllByRole('listitem');

        expect(items[1]?.getAttribute('aria-current')).toBe('step');
        expect(items[2]?.textContent).toContain('needs your attention');
        expect(items[4]?.textContent).toContain('5');
    });
});
