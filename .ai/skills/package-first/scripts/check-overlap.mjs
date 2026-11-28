#!/usr/bin/env node
// Kit-owned (package-first). Projects never edit this file: change the kit instead.
// One package per concern: fails when the project depends on more packages of one
// concern than allowed. Concern groups come from every overlap-*.json next to this
// script (packs add their own). Zero dependencies, Node >= 20.
//
// Usage: node .ai/skills/package-first/scripts/check-overlap.mjs [project-root]
// Group file shape: { "<concern>": { "max": 1, "packages": ["a", "b"] } } (max defaults to 1)
import { existsSync, readdirSync, readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const scriptDir = dirname(fileURLToPath(import.meta.url));
const projectRoot = process.argv[2] ?? process.cwd();

function readJson(file) {
    return JSON.parse(readFileSync(file, 'utf8'));
}

function dependencyNames(manifestPath, sections) {
    if (!existsSync(manifestPath)) {
        return [];
    }
    const manifest = readJson(manifestPath);
    return sections.flatMap((section) => Object.keys(manifest[section] ?? {}));
}

const installed = new Set([
    ...dependencyNames(join(projectRoot, 'package.json'), ['dependencies', 'devDependencies']),
    ...dependencyNames(join(projectRoot, 'composer.json'), ['require', 'require-dev']),
]);

const groups = readdirSync(scriptDir)
    .filter((file) => /^overlap-.+\.json$/.test(file))
    .flatMap((file) => Object.entries(readJson(join(scriptDir, file))));

const problems = groups.flatMap(([concern, { max = 1, packages }]) => {
    const found = packages.filter((name) => installed.has(name));
    return found.length > max ? [`${concern}: ${found.join(', ')} (allowed: ${max})`] : [];
});

if (problems.length > 0) {
    console.error('Overlapping dependencies (one package per concern, see package-first):');
    console.error(problems.map((line) => `  - ${line}`).join('\n'));
    process.exit(1);
}
console.log(`OK: ${groups.length} concern groups checked, no overlaps.`);
