#!/usr/bin/env node
// Kit-owned (engineering-kit · feature-workflow). Run it in place from
// `.ai/skills/feature-workflow/scripts/`. Never copy or edit it in a project: pass extra
// exclusions as arguments instead. Zero dependencies, Node >= 18.
//
// Enforces the file-size rule: every hand-written file is at most 300 physical lines
// (blank and comment lines count). Lines are counted like `count(file())` in PHP and
// ESLint/oxlint `max-lines`: a trailing newline does not open a new line.
//
// Usage (run from the project root):
//   node .ai/skills/feature-workflow/scripts/check-file-sizes.mjs              all tracked + untracked files
//   node .ai/skills/feature-workflow/scripts/check-file-sizes.mjs a.tsx b.php  only these files
//   ... --exclude 'config/media-library.php' --exclude 'legacy/**'             extra exclusions (repeatable)
//   ... --hook                                                                 Claude Code PostToolUse hook:
//                                                                              reads the hook JSON on stdin
// Exit codes: 0 = OK · 1 = violations · 2 = violations in --hook mode (stderr goes to the agent)
// Lint configs can mirror the list: import { EXCLUDE_GLOBS } from this file.

import { execFileSync } from 'node:child_process';
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { isAbsolute, join, relative, resolve, sep } from 'node:path';
import { pathToFileURL } from 'node:url';

export const MAX_LINES = 300;

/** Hand-written file types the limit applies to. */
export const CHECKED_EXTENSIONS = [
    'php', 'js', 'jsx', 'mjs', 'cjs', 'ts', 'tsx', 'mts', 'cts', 'vue', 'svelte', 'astro',
    'css', 'scss', 'sass', 'less', 'html', 'py', 'rb', 'go', 'rs', 'java', 'kt', 'kts',
    'swift', 'cs', 'sh', 'bash', 'yml', 'yaml',
];

/**
 * The ONE exclusion list (repo-relative globs). Each entry is a category the rule exempts:
 * not hand-written, CLI-owned, immutable history, or data rather than code.
 */
export const EXCLUDE_GLOBS = [
    // Dependencies, VCS, and installed agent/kit copies (the kit validates its own files)
    '**/node_modules/**', '**/vendor/**', '.git/**',
    '.ai/**', '.agents/**', '.claude/**', '.cursor/**', '.junie/**',
    // Build output and caches
    'public/**', 'dist/**', 'build/**', 'coverage/**', 'storage/**',
    'bootstrap/cache/**', 'bootstrap/ssr/**',
    // Generated code (e.g. Laravel Wayfinder output, IDE helpers, codegen clients)
    '**/generated/**', '**/*.generated.*', '**/_ide_helper*.php',
    'resources/js/actions/**', 'resources/js/routes/**', 'resources/js/wayfinder/**',
    // Registry-vendored UI primitives (e.g. shadcn): CLI-owned, wrap them instead of editing
    'resources/js/components/ui/**',
    // Migrations: immutable history
    '**/migrations/**',
    // Data, not code: fixtures, snapshots, translations, minified assets
    '**/fixtures/**', '**/__fixtures__/**', '**/__snapshots__/**', '**/*.snap',
    'lang/**', 'resources/lang/**', '**/locales/**', '**/*.min.*',
];

/** Converts a glob (`**`, `*`, `?`) to an anchored RegExp over `/`-separated paths. */
export function globToRegExp(glob) {
    let source = '';
    for (let i = 0; i < glob.length; i++) {
        const char = glob[i];
        if (char === '*' && glob[i + 1] === '*') {
            const directoryPrefix = glob[i + 2] === '/';
            source += directoryPrefix ? '(?:.*/)?' : '.*';
            i += directoryPrefix ? 2 : 1;
        } else if (char === '*') {
            source += '[^/]*';
        } else if (char === '?') {
            source += '[^/]';
        } else {
            source += char.replace(/[.+^${}()|[\]\\]/g, '\\$&');
        }
    }
    return new RegExp(`^${source}$`);
}

/** Physical lines: newline count, plus one when the last line has no trailing newline. */
export function countPhysicalLines(text) {
    if (text.length === 0) {
        return 0;
    }
    const newlines = text.split('\n').length - 1;
    return text.endsWith('\n') ? newlines : newlines + 1;
}

function listProjectFiles(root) {
    try {
        const output = execFileSync('git', ['ls-files', '-z', '--cached', '--others', '--exclude-standard'], {
            cwd: root,
            encoding: 'utf8',
            maxBuffer: 256 * 1024 * 1024,
            stdio: ['ignore', 'pipe', 'ignore'],
        });
        return output.split('\0').filter(Boolean);
    } catch {
        return walk(root, root);
    }
}

function walk(root, directory) {
    const skipped = new Set(['.git', 'node_modules', 'vendor']);
    const files = [];
    for (const entry of readdirSync(directory, { withFileTypes: true })) {
        const absolute = join(directory, entry.name);
        if (entry.isDirectory() && !skipped.has(entry.name)) {
            files.push(...walk(root, absolute));
        } else if (entry.isFile()) {
            files.push(relative(root, absolute).split(sep).join('/'));
        }
    }
    return files;
}

function parseArguments(argv) {
    const options = { hook: false, excludes: [], files: [] };
    for (let i = 0; i < argv.length; i++) {
        if (argv[i] === '--hook') {
            options.hook = true;
        } else if (argv[i] === '--exclude' && argv[i + 1]) {
            options.excludes.push(argv[++i]);
        } else if (argv[i].startsWith('--exclude=')) {
            options.excludes.push(argv[i].slice('--exclude='.length));
        } else {
            options.files.push(argv[i]);
        }
    }
    return options;
}

function filePathFromHookInput() {
    try {
        const input = JSON.parse(readFileSync(0, 'utf8'));
        return input?.tool_input?.file_path ?? null;
    } catch {
        return null;
    }
}

export function findViolations(root, candidates, extraExcludes = []) {
    const excluded = [...EXCLUDE_GLOBS, ...extraExcludes].map(globToRegExp);
    const extension = /\.([A-Za-z0-9]+)$/;
    const violations = [];
    for (const candidate of candidates) {
        const absolute = isAbsolute(candidate) ? candidate : resolve(root, candidate);
        const path = relative(root, absolute).split(sep).join('/');
        const type = path.match(extension)?.[1]?.toLowerCase();
        if (path.startsWith('../') || !type || !CHECKED_EXTENSIONS.includes(type)) {
            continue;
        }
        if (excluded.some((pattern) => pattern.test(path))) {
            continue;
        }
        let lines;
        try {
            if (!statSync(absolute).isFile()) {
                continue;
            }
            lines = countPhysicalLines(readFileSync(absolute, 'utf8'));
        } catch {
            continue;
        }
        if (lines > MAX_LINES) {
            violations.push({ path, lines });
        }
    }
    return violations;
}

function main() {
    const options = parseArguments(process.argv.slice(2));
    const root = process.env.CLAUDE_PROJECT_DIR || process.cwd();
    let candidates = options.files;
    if (options.hook) {
        const hookPath = filePathFromHookInput();
        candidates = hookPath ? [hookPath] : [];
    } else if (candidates.length === 0) {
        candidates = listProjectFiles(root);
    }
    const violations = findViolations(root, candidates, options.excludes);
    if (violations.length === 0) {
        if (!options.hook) {
            console.log(`file sizes OK (max ${MAX_LINES} physical lines)`);
        }
        return 0;
    }
    const report = violations
        .map(({ path, lines }) => `${path}: ${lines} lines (max ${MAX_LINES})`)
        .join('\n');
    console.error(
        `${report}\nSplit each file by responsibility (engineering-principles, File size). ` +
            'Never cut into part files or cram formatting.',
    );
    return options.hook ? 2 : 1;
}

if (process.argv[1] && import.meta.url === pathToFileURL(resolve(process.argv[1])).href) {
    process.exitCode = main();
}
