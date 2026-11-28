#!/usr/bin/env node
// Kit-owned (engineering-kit · design-implementation). Run it in place from
// `.ai/skills/design-implementation/scripts/`. Never copy or edit it in a project.
// Zero dependencies, Node >= 18.
//
// Finds residue of a design export (Figma MCP reference code) in UI source files: layer ids,
// temporary asset URLs, raw colors, Figma font strings, arbitrary pixel values, export-only
// utilities, spacer elements, inline pixel styles, and files dominated by absolute positioning
// or bare wrappers. Comment prose is ignored. Raw colors count inside class lists (className,
// class, cn/cva/clsx), style attributes, and color-named properties or attributes (color, fill,
// stroke, background, border, shadow, outline); elsewhere only a 6- or 8-digit hex inside a
// string literal counts, so "Order #1024" and '#add' pass. `absolute` counts only in class lists
// and `position: absolute`. Theme stylesheets (*.css) are skipped. Registry primitives
// (`components/ui/`) get only the raw-color and Figma checks.
//
// Usage (run from the project root):
//   node .ai/skills/design-implementation/scripts/scan-design-residue.mjs          changed + untracked files (git)
//   node .ai/skills/design-implementation/scripts/scan-design-residue.mjs <paths>  these files or folders
//   ... --json                                                                      machine-readable findings
// Exit codes: 0 = no errors (warnings allowed) · 1 = at least one error · 2 = usage problem
// Escape hatch (when the scan is a CI gate): a comment `design-residue-ignore -- <reason>` on the
// line or the line above. A marker without a reason silences nothing. File-level findings
// (wrapper-heavy) are reported on line 1, so their marker goes on line 1; absolute-density is
// reported on the first counted `absolute`.

import { execFileSync } from 'node:child_process';
import { existsSync, readdirSync, readFileSync, statSync } from 'node:fs';
import { join, relative, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';

export const EXTENSIONS = /\.(tsx|jsx|ts|js|mjs|vue|svelte|astro|html|blade\.php)$/;
export const SKIP = [
    /(^|\/)(node_modules|vendor|\.git|\.ai|\.agents|\.claude|\.cursor|\.junie|public|dist|build|coverage|storage)\//,
    /(^|\/)resources\/js\/(actions|routes|wayfinder)\//,
    /\.(test|spec|config|d)\.[a-z]+$/,
];
/** Registry-owned primitives: only these rules run there. */
const PRIMITIVES = /(^|\/)components\/ui\//;
const PRIMITIVE_RULES = new Set(['figma-trace', 'figma-asset-url', 'figma-font', 'raw-color']);

/** Pattern rules, run on the text with comments blanked: every match is one finding. */
export const RULES = [
    { id: 'figma-trace', level: 'error', pattern: /\bdata-(?:node-id|name)=/g,
        message: 'Figma layer trace attribute. Remove it.' },
    { id: 'figma-asset-url', level: 'error', pattern: /(?:localhost|127\.0\.0\.1):3845\/assets|figma\.com\/api\/mcp\/asset/g,
        message: 'Temporary Figma asset URL. Save the asset in the project asset folder and import it.' },
    { id: 'figma-font', level: 'error', pattern: /font-\['[^'\]]*:[^'\]]*'/g,
        message: 'Figma font string. Use the typography token; the family comes from the theme.' },
    { id: 'arbitrary-size', level: 'warning', pattern: /(?<![\w-])-?[a-z][\w-]*-\[-?\d*\.?\d+(?:px|rem|em)\]/g,
        message: 'Arbitrary size or offset. Use a spacing, size, or typography token, or justify it.' },
    { id: 'export-utility', level: 'warning', pattern: /(?<![\w:-])(?:content-stretch|box-border)(?![\w-])/g,
        message: 'Figma export utility with no effect. Remove it.' },
    { id: 'spacer-element', level: 'warning',
        pattern: /<div\s+(?:className|class)=["'`]\s*(?:(?:min-)?[hw]-[\w.[\]-]+\s*|shrink-0\s*)+["'`]\s*(?:\/>|><\/div>)/g,
        message: 'Spacer element. Let the parent own spacing with gap or padding.' },
    { id: 'inline-pixels', level: 'warning', pattern: /style=\{\{[^}]*?\d+(?:\.\d+)?px/g,
        message: 'Inline style with pixel values. Use tokens through classes.' },
];
const RAW_COLOR_MESSAGE = 'Raw color value. Use a color token by role (in JavaScript config, a CSS variable).';
/** Any color literal; used inside class, style, and color-named contexts. */
const ANY_COLOR = /(?<![\w&/=]|=['"]|url\()#(?:[0-9a-fA-F]{8}|[0-9a-fA-F]{6}|[0-9a-fA-F]{3,4})(?![\w-])|(?<![A-Za-z-])(?:rgba?|hsla?|oklch|oklab|lab|lch)\(\s*[\d.]/g;
/** Outside those contexts: only a long hex inside a string literal. */
const LONG_HEX = /(?<![\w&/])#(?:[0-9a-fA-F]{8}|[0-9a-fA-F]{6})(?![\w-])/g;
const CLASS_ATTRIBUTE = /(?<![\w-])(?::?class|className)\s*=\s*/g;
const CLASS_CALL = /(?<![\w.])(?:cn|cva|clsx|twMerge|tv|classNames)\s*\(/g;
const STYLE_ATTRIBUTE = /(?<![\w-]):?style\s*=\s*/g;
const COLOR_NAMED = /(?<![\w-])[\w-]*(?:color|colour|fill|stroke|background|shadow|border|outline)[\w-]*['"]?\s*[:=]\s*/gi;
const ABSOLUTE_UTILITY = /(?<![\w-])absolute(?![\w-])/g;
const ABSOLUTE_STYLE = /position\s*:\s*['"]?absolute/g;
const MAX_ABSOLUTE = 3;
const OPENING_TAG = /<([A-Za-z][\w.:-]*)[\s>/]/g;
const WRAPPER_TAGS = new Set(['div', 'span']);
const MIN_TAGS_FOR_RATIO = 12;
const MAX_WRAPPER_RATIO = 0.6;
/** Escape hatch: `design-residue-ignore -- <reason>` silences findings on its own line and the next. */
const IGNORE = /design-residue-ignore\s+--\s+[\p{L}\d]/u;

/** Blanks comments (keeping offsets and newlines) and records string-literal ranges. */
export function lex(text) {
    const out = text.split('');
    const strings = [];
    const blank = (from, to) => {
        for (let k = from; k < to; k++) {
            if (out[k] !== '\n') {
                out[k] = ' ';
            }
        }
        return to;
    };
    const until = (from, token) => {
        const end = text.indexOf(token, from);
        return end === -1 ? text.length : end + token.length;
    };
    let i = 0;
    while (i < text.length) {
        const char = text[i];
        if (text.startsWith('//', i)) {
            const end = text.indexOf('\n', i);
            i = blank(i, end === -1 ? text.length : end);
        } else if (text.startsWith('/*', i)) {
            i = blank(i, until(i + 2, '*/'));
        } else if (text.startsWith('<!--', i)) {
            i = blank(i, until(i + 4, '-->'));
        } else if (text.startsWith('{{--', i)) {
            i = blank(i, until(i + 4, '--}}'));
        } else if (char === '"' || char === "'" || char === '`') {
            let j = i + 1;
            while (j < text.length && text[j] !== char && (char === '`' || text[j] !== '\n')) {
                j += text[j] === '\\' ? 2 : 1;
            }
            strings.push([i + 1, j]);
            i = j + 1;
        } else {
            i++;
        }
    }
    return { masked: out.join(''), strings };
}

/** End index (exclusive) of a quoted, braced, or bare value starting at `start`, or -1. */
function valueEnd(text, start) {
    const open = text[start];
    if (open === '"' || open === "'" || open === '`') {
        return text.indexOf(open, start + 1);
    }
    const close = { '{': '}', '(': ')' }[open];
    if (!close) {
        const end = text.slice(start).search(/[;,}\n]/);
        return end === -1 ? text.length : start + end;
    }
    let depth = 0;
    for (let k = start; k < text.length; k++) {
        const char = text[k];
        if (char === '"' || char === "'" || char === '`') {
            const end = text.indexOf(char, k + 1);
            k = end === -1 ? text.length : end;
        } else if (char === open) {
            depth++;
        } else if (char === close && --depth === 0) {
            return k + 1;
        }
    }
    return -1;
}

/** Value ranges after each match; `fromParen` starts at the match's last character (a call's `(`). */
function ranges(masked, pattern, fromParen = false) {
    const found = [];
    for (const match of masked.matchAll(pattern)) {
        const start = match.index + match[0].length - (fromParen ? 1 : 0);
        const end = valueEnd(masked, start);
        if (end > start) {
            found.push([start, end]);
        }
    }
    return found;
}

const inside = (index, list) => list.some(([start, end]) => index >= start && index < end);

function matchesIn(masked, list, pattern) {
    return list.flatMap(([start, end]) => [...masked.slice(start, end).matchAll(pattern)]
        .map((match) => ({ index: start + match.index, text: match[0] })));
}

function lineAndColumn(text, index) {
    const before = text.slice(0, index);
    const line = before.split('\n').length;
    return { line, column: index - before.lastIndexOf('\n') };
}

/** Scans one file's text. Returns findings without the file name. */
export function scanText(text, { primitive = false } = {}) {
    const { masked, strings } = lex(text);
    const findings = [];
    const add = (index, level, rule, message, excerpt) =>
        findings.push({ ...lineAndColumn(text, index), level, rule, message, excerpt: excerpt.trim().slice(0, 60) });
    for (const rule of RULES.filter((candidate) => !primitive || PRIMITIVE_RULES.has(candidate.id))) {
        for (const match of masked.matchAll(rule.pattern)) {
            add(match.index, rule.level, rule.id, rule.message, match[0]);
        }
    }
    const classes = [...ranges(masked, CLASS_ATTRIBUTE), ...ranges(masked, CLASS_CALL, true)];
    const colorNamed = ranges(masked, COLOR_NAMED).filter(([start]) => !inside(start, classes));
    const colorContexts = [...classes, ...ranges(masked, STYLE_ATTRIBUTE), ...colorNamed];
    const outside = strings.filter(([start]) => !inside(start, colorContexts));
    const colors = new Map();
    for (const hit of [...matchesIn(masked, colorContexts, ANY_COLOR), ...matchesIn(masked, outside, LONG_HEX)]) {
        colors.set(hit.index, hit.text);
    }
    for (const [index, excerpt] of colors) {
        add(index, 'error', 'raw-color', RAW_COLOR_MESSAGE, excerpt);
    }
    if (!primitive) {
        const absolutes = [...matchesIn(masked, classes, ABSOLUTE_UTILITY),
            ...[...masked.matchAll(ABSOLUTE_STYLE)].map((match) => ({ index: match.index }))]
            .sort((a, b) => a.index - b.index);
        if (absolutes.length > MAX_ABSOLUTE) {
            add(absolutes[0].index, 'warning', 'absolute-density',
                `${absolutes.length} absolute-positioned elements. Only true overlays (badge, caption, floating action) may be absolute; the rest belong in normal flow.`,
                'absolute');
        }
        const tags = [...masked.matchAll(OPENING_TAG)].map((match) => match[1]);
        const wrappers = tags.filter((tag) => WRAPPER_TAGS.has(tag)).length;
        if (tags.length >= MIN_TAGS_FOR_RATIO && wrappers / tags.length > MAX_WRAPPER_RATIO) {
            add(0, 'warning', 'wrapper-heavy',
                `${wrappers} of ${tags.length} elements are div or span. Check for layer transcription: one element per meaning, layout, or box.`,
                '');
        }
    }
    const ignored = new Set();
    text.split('\n').forEach((line, index) => {
        if (IGNORE.test(line)) {
            ignored.add(index + 1).add(index + 2);
        }
    });
    return findings.filter((finding) => !ignored.has(finding.line))
        .sort((a, b) => a.line - b.line || a.column - b.column);
}

const normalize = (path) => path.replaceAll('\\', '/');

function isCandidate(path) {
    return EXTENSIONS.test(path) && !SKIP.some((pattern) => pattern.test(normalize(path)));
}

function walk(path, files) {
    if (statSync(path).isDirectory()) {
        for (const entry of readdirSync(path)) {
            const child = join(path, entry);
            if (!SKIP.some((pattern) => pattern.test(`${normalize(child)}/`))) {
                walk(child, files);
            }
        }
    } else if (isCandidate(path)) {
        files.push(path);
    }
}

function changedFiles() {
    const git = (args) => execFileSync('git', args, { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] });
    const changed = git(['diff', '--name-only', '--diff-filter=ACMR', 'HEAD']);
    const untracked = git(['ls-files', '--others', '--exclude-standard']);
    return [...new Set(`${changed}\n${untracked}`.split('\n').filter(Boolean))]
        .filter((path) => existsSync(path) && isCandidate(path));
}

function main(argv) {
    const json = argv.includes('--json');
    const paths = argv.filter((arg) => arg !== '--json');
    let files = [];
    if (paths.length === 0) {
        try {
            files = changedFiles();
        } catch {
            console.error('No paths given and git is unavailable (or there is no commit yet). Pass files or folders.');
            return 2;
        }
    } else {
        for (const path of paths) {
            if (!existsSync(path)) {
                console.error(`Not found: ${path}`);
                return 2;
            }
            walk(path, files);
        }
    }
    const results = files.map((file) => ({
        file: relative(process.cwd(), file) || file,
        findings: scanText(readFileSync(file, 'utf8'), { primitive: PRIMITIVES.test(normalize(file)) }),
    })).filter((result) => result.findings.length > 0);
    const all = results.flatMap((result) => result.findings);
    const errors = all.filter((finding) => finding.level === 'error').length;
    if (json) {
        console.log(JSON.stringify({ scanned: files.length, errors, warnings: all.length - errors, results }, null, 2));
        return errors > 0 ? 1 : 0;
    }
    for (const { file, findings } of results) {
        console.log(file);
        for (const finding of findings) {
            const where = `${finding.line}:${finding.column}`.padEnd(8);
            const excerpt = finding.excerpt ? `  [${finding.excerpt}]` : '';
            console.log(`  ${where} ${finding.level.padEnd(8)} ${finding.rule.padEnd(17)} ${finding.message}${excerpt}`);
        }
    }
    console.log(all.length === 0
        ? `No design residue in ${files.length} file(s).`
        : `${errors} error(s), ${all.length - errors} warning(s) in ${results.length} of ${files.length} file(s). Fix each one or justify it in the report.`);
    return errors > 0 ? 1 : 0;
}

if (process.argv[1] && import.meta.url === pathToFileURL(resolve(process.argv[1])).href) {
    process.exitCode = main(process.argv.slice(2));
}
