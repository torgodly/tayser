/**
 * frontend-lint: kit-owned oxlint JS plugin (engineering kit, inertia-react pack), v1.0.0.
 *
 * DO NOT EDIT in a project. The kit installer overwrites this file; change it upstream.
 * Wiring (vite.config.ts):
 *   lint.jsPlugins: ['./.ai/skills/react-components/scripts/frontend-lint.js']
 *   rules: 'frontend/layer-boundaries', 'frontend/logical-tailwind', 'frontend/no-arbitrary-colors'
 * Requirements: vite-plus pinned to an exact version (oxlint JS plugins are alpha, not semver);
 * Tailwind >= 4.2 (the suggested inset-s-* / inset-e-* utilities).
 * Downgrade path if an upgrade breaks it: drop it from jsPlugins and apply the zero-plugin
 * fallback in feature-workflow/references/setup-inertia-react.md.
 * Verified with oxlint 1.89.0 + vite-plus 1.4.0 (2026-11); tests: frontend-lint.selftest.mjs.
 */
import path from 'node:path';
import { definePlugin, defineRule } from 'vite-plus/lint/plugins';

const DEFAULT_ROOT = 'resources/js';
/** Lower rank = more foundational. A file may import from its own rank or lower. */
const RANKS = { types: 0, lib: 0, hooks: 1, ui: 2, components: 3, features: 4, layouts: 5, pages: 6 };
/** Wayfinder output is backend-coupled: only app-level layers may import it. */
const BACKEND_BOUND = new Set(['actions', 'routes', 'wayfinder']);
const MAY_USE_BACKEND = new Set(['features', 'layouts', 'pages']);
const NO_BARRELS = new Set(['components', 'ui', 'features', 'hooks', 'lib']);
const CLASS_FUNCTIONS = new Set(['cn', 'cva', 'clsx']);

function sourceRoot(context) {
    const root = context.options?.[0]?.root ?? DEFAULT_ROOT;
    return `/${root.replace(/^\/+|\/+$/g, '')}/`;
}

function locate(absolutePath, root) {
    const index = absolutePath.lastIndexOf(root);
    if (index === -1) {
        return null;
    }
    const [first, second] = absolutePath.slice(index + root.length).split('/');
    if (first === 'components' && second === 'ui') {
        return { layer: 'ui', unit: 'ui' };
    }
    return { layer: first, unit: first === 'features' ? `features/${second}` : first };
}

function resolveTarget(filename, specifier, root) {
    if (specifier.startsWith('@/')) {
        const base = filename.slice(0, filename.lastIndexOf(root) + root.length);
        return base + specifier.slice(2);
    }
    return specifier.startsWith('.') ? path.resolve(path.dirname(filename), specifier) : null;
}

function findViolation(from, to) {
    if (BACKEND_BOUND.has(to.layer)) {
        return MAY_USE_BACKEND.has(from.layer)
            ? null
            : `"${from.layer}" must not import Wayfinder "${to.layer}"; accept URLs or handlers as props.`;
    }
    const fromRank = RANKS[from.layer];
    const toRank = RANKS[to.layer];
    if (fromRank === undefined || toRank === undefined) {
        return null;
    }
    if (from.layer === 'features' && to.layer === 'features' && from.unit !== to.unit) {
        return `Cross-feature import (${from.unit} -> ${to.unit}). Compose both in a page, or move the shared part to components/, hooks/ or lib/.`;
    }
    if (from.layer === 'pages' && to.layer === 'pages') {
        return 'Pages must not import other pages; move the shared part to features/ or components/.';
    }
    if (toRank > fromRank) {
        return `"${from.layer}" must not import from higher layer "${to.layer}" (pages > layouts > features > components > ui > hooks > lib/types).`;
    }
    return null;
}

const layerBoundaries = defineRule({
    meta: {
        type: 'problem',
        docs: { description: 'Enforce frontend layer, feature, and barrel-file boundaries.' },
    },
    create(context) {
        const root = sourceRoot(context);
        const from = locate(context.filename, root);
        if (!from) {
            return {};
        }
        const check = (node) => {
            const specifier = node.source?.value;
            const target = typeof specifier === 'string' && resolveTarget(context.filename, specifier, root);
            const to = target && locate(target, root);
            const message = to && findViolation(from, to);
            if (message) {
                context.report({ node, message });
            }
        };
        return {
            ImportDeclaration: check,
            ImportExpression: check,
            ExportNamedDeclaration: check,
            ExportAllDeclaration: check,
            Program(node) {
                const isIndex = /^index\.tsx?$/.test(path.basename(context.filename));
                const onlyReExports = node.body.length > 0 && node.body.every((statement) => statement.source);
                if (isIndex && onlyReExports && NO_BARRELS.has(from.layer)) {
                    context.report({ node, message: 'No barrel index files: import from the module file directly.' });
                }
            },
        };
    },
});

/** Physical Tailwind utilities that break RTL (or are deprecated since v4.2) → logical ones. */
const PHYSICAL = [
    [/^-?m([lr])-/, (m) => (m[1] === 'l' ? 'ms-*' : 'me-*')],
    [/^p([lr])-/, (m) => (m[1] === 'l' ? 'ps-*' : 'pe-*')],
    [/^-?(left|right|start|end)-/, (m) => (['left', 'start'].includes(m[1]) ? 'inset-s-*' : 'inset-e-*')],
    [/^rounded-([lr])(-|$)/, (m) => (m[1] === 'l' ? 'rounded-s-*' : 'rounded-e-*')],
    [
        /^rounded-(tl|tr|bl|br)(-|$)/,
        (m) => ({ tl: 'rounded-ss-*', tr: 'rounded-se-*', bl: 'rounded-es-*', br: 'rounded-ee-*' })[m[1]],
    ],
    [/^border-([lr])(-|$)/, (m) => (m[1] === 'l' ? 'border-s-*' : 'border-e-*')],
    [/^(text|float|clear)-(left|right)$/, (m) => `${m[1]}-${m[2] === 'left' ? 'start' : 'end'}`],
    [/^-?scroll-([mp])([lr])-/, (m) => `scroll-${m[1]}${m[2] === 'l' ? 's' : 'e'}-*`],
];
const ARBITRARY_COLOR =
    /^(bg|text|border|ring|outline|fill|stroke|from|via|to|shadow|decoration|accent|caret|divide|placeholder)-\[(#|rgb|hsl|oklch|color)/;

/** True when the string sits in a className/class attribute or inside cn()/cva()/clsx() arguments. */
function isClassContext(node) {
    for (let current = node.parent; current; current = current.parent) {
        if (current.type === 'JSXAttribute') {
            return ['className', 'class'].includes(current.name?.name);
        }
        if (current.type === 'CallExpression' && CLASS_FUNCTIONS.has(current.callee?.name)) {
            return true;
        }
        if (current.type.includes('Function') || current.type === 'Program') {
            return false;
        }
    }
    return false;
}

function utilities(value) {
    return value.split(/\s+/).map((token) => ({
        token,
        utility: token.slice(token.lastIndexOf(':') + 1).replace(/^!/, ''),
    }));
}

function classLiteralRule(description, inspect) {
    return defineRule({
        meta: { type: 'problem', docs: { description } },
        create(context) {
            const check = (node, value) => {
                if (typeof value !== 'string' || !isClassContext(node)) {
                    return;
                }
                const message = utilities(value).map(inspect).find(Boolean);
                if (message) {
                    context.report({ node, message });
                }
            };
            return {
                Literal: (node) => check(node, node.value),
                TemplateElement: (node) => check(node, node.value.cooked),
            };
        },
    });
}

const logicalTailwind = classLiteralRule('Require logical (RTL-safe) Tailwind utilities.', ({ token, utility }) => {
    for (const [pattern, replacement] of PHYSICAL) {
        const match = utility.match(pattern);
        if (match) {
            return `"${token}" breaks RTL or is deprecated; use ${replacement(match)}.`;
        }
    }
    return null;
});

const noArbitraryColors = classLiteralRule('Use design-token colors, not arbitrary color values.', ({ token, utility }) =>
    ARBITRARY_COLOR.test(utility) ? `"${token}" hardcodes a color; add a token to the @theme and use it.` : null,
);

export default definePlugin({
    meta: { name: 'frontend' },
    rules: {
        'layer-boundaries': layerBoundaries,
        'logical-tailwind': logicalTailwind,
        'no-arbitrary-colors': noArbitraryColors,
    },
});
