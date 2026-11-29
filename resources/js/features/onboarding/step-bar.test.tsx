// @vitest-environment jsdom
import { cleanup, screen } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vite-plus/test';

import { StepBar } from '@/features/onboarding/step-bar';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(cleanup);

describe('StepBar', () => {
    it('names the step, says where it is of 8 and fills the segments up to it', () => {
        renderWithProviders(<StepBar step={3} />);
        const bar = screen.getByRole('progressbar', { name: 'Owner passport' });

        expect(bar.getAttribute('aria-valuenow')).toBe('3');
        expect(bar.getAttribute('aria-valuemax')).toBe('8');
        expect(screen.getByText('3 of 8')).toBeTruthy();
        expect(bar.querySelectorAll('.bg-primary')).toHaveLength(3);
        expect(bar.querySelectorAll('.bg-muted')).toHaveLength(5);
    });
});
