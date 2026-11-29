/**
 * Arabic-first person-name helpers for greetings and avatar initials. Libyan names often start with a compound
 * given name («عبد الرحمن», «عبد الله», «أبو بكر», «نور الدين»), which must never be cut after its first word.
 */

/** First words that always join the next word into one given name («عبد الله», «أبو بكر», "Abdul Rahman"). */
const COMPOUND_FIRST = new Set([
    'عبد',
    'أبو',
    'ابو',
    'أبي',
    'ابي',
    'أبا',
    'abd',
    'abdul',
    'abdel',
    'abu',
    'abou',
]);

/** Second words that complete a compound given name («نور الدين», «سيف الإسلام», «فتح الله»). */
const COMPOUND_SECOND = new Set(['الدين', 'الإسلام', 'الاسلام', 'الله']);

/** Lineage words skipped when picking the family-name initial («محمد بن علي» → «م ع»). */
const LINEAGE = new Set(['بن', 'ابن', 'bin', 'ibn', 'ben']);

const ARABIC = /[؀-ۿ]/;

function words(name: string): string[] {
    return name
        .trim()
        .split(/\s+/)
        .filter((word) => word !== '');
}

/** How many leading words form the given name (1 or 2). */
function givenNameLength(parts: string[]): number {
    const [first = '', second] = parts;

    if (second === undefined) {
        return 1;
    }

    return COMPOUND_FIRST.has(first.toLowerCase()) ||
        COMPOUND_SECOND.has(second)
        ? 2
        : 1;
}

/** The first letter of a word, skipping the article («الحاسي» → «ح», "Al-Haasi" → "H"). */
function initialOf(word: string): string {
    const bare = word.replace(/^ال(?=.)/, '').replace(/^(al|el)-(?=.)/i, '');

    return (Array.from(bare)[0] ?? '').toLocaleUpperCase();
}

/** The given name to greet a person by: «عبد الرحمن الورفلي» → «عبد الرحمن», «هدى القماطي» → «هدى». */
export function givenName(name: string): string {
    const parts = words(name);

    return parts.slice(0, givenNameLength(parts)).join(' ');
}

/**
 * Two-letter avatar initials: the given name's first letter and the family name's, skipping «ال» and lineage
 * words. Arabic letters are spaced so they never join («هدى القماطي» → «ه ق», «عبد الله الحاسي» → «ع ح»);
 * Latin letters are not ("Huda Qamati" → "HQ").
 */
export function initialsOf(name: string): string {
    const parts = words(name);
    const family = parts
        .slice(givenNameLength(parts))
        .find((word) => !LINEAGE.has(word.toLowerCase()));
    const letters = [parts[0], family]
        .filter((word): word is string => word !== undefined)
        .map(initialOf);

    return letters.join(ARABIC.test(name) ? ' ' : '');
}
