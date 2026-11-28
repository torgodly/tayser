/**
 * Tests for frontend-lint.js (kit-owned; do not edit in a project).
 * Run from the project root: npm run lint:plugin-test
 *   (= node --test .ai/skills/react-components/scripts/frontend-lint.selftest.mjs)
 * The verify command runs it every time: oxlint JS plugins are alpha and not semver.
 * The .selftest.mjs name keeps it out of Vitest's default *.test.* / *.spec.* globs.
 */
import { describe, it } from 'node:test';
import { RuleTester } from 'vite-plus/lint/plugins-dev';

import plugin from './frontend-lint.js';

RuleTester.describe = describe;
RuleTester.it = it;

const tester = new RuleTester();
const file = (relative) => `/project/resources/js/${relative}`;

tester.run('layer-boundaries', plugin.rules['layer-boundaries'], {
    valid: [
        { filename: file('components/data-table.tsx'), code: "import { Button } from '@/components/ui/button';" },
        { filename: file('components/data-table.tsx'), code: "import { useMediaQuery } from '@/hooks/use-media-query';" },
        { filename: file('features/billing/components/invoice-card.tsx'), code: "import { useInvoices } from '../hooks/use-invoices';" },
        { filename: file('features/billing/components/invoice-card.tsx'), code: "import type { Invoice } from '@/features/billing/types';" },
        { filename: file('features/billing/components/invoice-card.tsx'), code: "import { store } from '@/routes/invoices';" },
        { filename: file('pages/billing/index.tsx'), code: "import { InvoiceCard } from '@/features/billing/components/invoice-card';" },
        { filename: '/project/vite.config.ts', code: "import { x } from './resources/js/pages/a';" },
    ],
    invalid: [
        { filename: file('components/ui/button.tsx'), code: "import { x } from '@/features/billing/hooks/use-invoices';", errors: 1 },
        { filename: file('components/data-table.tsx'), code: "import { index } from '@/routes';", errors: 1 },
        { filename: file('lib/format.ts'), code: "import { useMobile } from '@/hooks/use-mobile';", errors: 1 },
        { filename: file('features/billing/components/invoice-card.tsx'), code: "import { useOrders } from '../../orders/hooks/use-orders';", errors: [{ message: /Cross-feature/ }] },
        { filename: file('features/billing/components/invoice-card.tsx'), code: "import Page from '@/pages/orders/index';", errors: 1 },
        { filename: file('pages/billing/index.tsx'), code: "const Orders = () => import('@/pages/orders/index');", errors: 1 },
        { filename: file('features/billing/index.ts'), code: "export * from './components/invoice-card';", errors: [{ message: /barrel/ }] },
    ],
});

tester.run('logical-tailwind', plugin.rules['logical-tailwind'], {
    valid: [
        { filename: file('components/a.tsx'), code: 'const a = <div className="ms-2 pe-4 inset-s-0 text-start rounded-s-md border-e" />;' },
        { filename: file('components/a.tsx'), code: 'const a = <input name="start-date" id="left-panel" data-testid="end-of-list" />;' },
    ],
    invalid: [
        { filename: file('components/a.tsx'), code: 'const a = <div className="pl-2" />;', errors: [{ message: /ps-\*/ }] },
        { filename: file('components/a.tsx'), code: "const a = cn('flex', on && 'md:-left-3');", errors: [{ message: /inset-s-\*/ }] },
        { filename: file('components/a.tsx'), code: "const a = cn({ 'rounded-tl-lg': on });", errors: [{ message: /rounded-ss-\*/ }] },
        { filename: file('components/a.tsx'), code: "const v = cva('flex', { variants: { tone: { info: 'start-0' } } });", errors: 1 },
        { filename: file('components/a.tsx'), code: 'const a = <div className={`text-left ${x}`} />;', errors: [{ message: /text-start/ }] },
    ],
});

tester.run('no-arbitrary-colors', plugin.rules['no-arbitrary-colors'], {
    valid: [{ filename: file('components/a.tsx'), code: 'const a = <div className="bg-primary text-[13px]" />;' }],
    invalid: [
        { filename: file('components/a.tsx'), code: 'const a = <div className="dark:bg-[#0a0a0a]" />;', errors: 1 },
        { filename: file('components/a.tsx'), code: "const v = cva('flex', { variants: { tone: { info: 'text-[oklch(0.5_0.1_20)]' } } });", errors: 1 },
    ],
});
