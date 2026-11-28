/**
 * design-system-kit: read-only inventory of a Figma file's variables and styles.
 *
 * Not a Node script. Load the `figma-use` skill, then pass this whole file as the `code` of ONE
 * `use_figma` call (skillNames: "figma-use"). It only reads and returns data; never edit it to
 * write. Run it on the file that OWNS the variables (the library file when the design file only
 * consumes a library). Set COLLECTIONS to limit the output on large files.
 *
 * Fallback only: the default reads are get_variable_defs and search_design_system. Use this when
 * modes, aliases, or scopes can't be read from frames. Returns collections, variables (alias and
 * resolved value per mode), text, effect, paint and grid styles, and warnings.
 */
const COLLECTIONS = []; // e.g. ['Primitives', 'Color']; empty = every local collection

const warnings = [];
const allCollections = await figma.variables.getLocalVariableCollectionsAsync();
const collections = allCollections.filter((c) => COLLECTIONS.length === 0 || COLLECTIONS.includes(c.name));
const collectionById = new Map(allCollections.map((c) => [c.id, c]));
const variableCache = new Map();

async function variableById(id) {
    if (!variableCache.has(id)) {
        variableCache.set(id, await figma.variables.getVariableByIdAsync(id));
    }
    return variableCache.get(id);
}

function hex(color, opacity = 1) {
    const channel = (value) => Math.round(value * 255).toString(16).padStart(2, '0');
    const alpha = (color.a ?? 1) * opacity;
    return `#${channel(color.r)}${channel(color.g)}${channel(color.b)}${alpha < 1 ? channel(alpha) : ''}`;
}

function isAlias(value) {
    return typeof value === 'object' && value !== null && value.type === 'VARIABLE_ALIAS';
}

function plain(value) {
    return typeof value === 'object' && value !== null && 'r' in value ? hex(value) : value;
}

/** Follows aliases, using the same-named mode in each collection, else that collection's default. */
async function resolve(variable, modeName, depth = 0) {
    if (depth > 10) {
        return { error: 'alias chain deeper than 10' };
    }
    const collection = collectionById.get(variable.variableCollectionId);
    const mode = collection ? collection.modes.find((m) => m.name === modeName) : undefined;
    const modeId = mode ? mode.modeId : collection ? collection.defaultModeId : Object.keys(variable.valuesByMode)[0];
    const value = variable.valuesByMode[modeId];
    if (!isAlias(value)) {
        return plain(value);
    }
    const target = await variableById(value.id);
    return target ? resolve(target, modeName, depth + 1) : { error: `unreadable alias ${value.id}` };
}

async function boundNames(bound) {
    const names = {};
    for (const [field, alias] of Object.entries(bound ?? {})) {
        const first = Array.isArray(alias) ? alias[0] : alias;
        const target = first && first.id ? await variableById(first.id) : null;
        names[field] = target ? target.name : first && first.id;
    }
    return Object.keys(names).length > 0 ? names : undefined;
}

const variables = [];
for (const collection of collections) {
    await Promise.all(collection.variableIds.map(variableById));
    for (const id of collection.variableIds) {
        const variable = await variableById(id);
        if (!variable) {
            warnings.push(`unreadable variable ${id} in ${collection.name}`);
            continue;
        }
        const modes = {};
        for (const mode of collection.modes) {
            const raw = variable.valuesByMode[mode.modeId];
            const entry = { resolved: await resolve(variable, mode.name) };
            if (isAlias(raw)) {
                const target = await variableById(raw.id);
                entry.alias = target ? target.name : raw.id;
                const targetCollection = target ? collectionById.get(target.variableCollectionId) : undefined;
                if (!targetCollection || targetCollection.id !== collection.id) {
                    entry.aliasCollection = targetCollection ? targetCollection.name : 'library';
                }
            }
            modes[mode.name] = entry;
        }
        if (variable.scopes.includes('ALL_SCOPES')) {
            warnings.push(`${collection.name}/${variable.name}: ALL_SCOPES (role unclear)`);
        }
        variables.push({
            collection: collection.name,
            name: variable.name,
            type: variable.resolvedType,
            description: variable.description || undefined,
            scopes: variable.scopes,
            codeSyntax: Object.keys(variable.codeSyntax).length > 0 ? variable.codeSyntax : undefined,
            hidden: variable.hiddenFromPublishing || undefined,
            modes,
        });
    }
}

const round = (n) => Math.round(n * 100) / 100;
const measure = (m) => (m.unit === 'AUTO' ? 'auto' : `${round(m.value)}${m.unit === 'PIXELS' ? 'px' : '%'}`);

const textStyles = [];
for (const style of await figma.getLocalTextStylesAsync()) {
    textStyles.push({
        name: style.name,
        description: style.description || undefined,
        fontFamily: style.fontName.family,
        fontStyle: style.fontName.style,
        fontSize: style.fontSize,
        lineHeight: measure(style.lineHeight),
        letterSpacing: measure(style.letterSpacing),
        textCase: style.textCase !== 'ORIGINAL' ? style.textCase : undefined,
        boundVariables: await boundNames(style.boundVariables),
    });
}

/** Shadows and blurs map to CSS; noise, texture, glass, shader, and progressive blur do not (gap rows). */
function effectEntry(effect) {
    if (effect.type === 'DROP_SHADOW' || effect.type === 'INNER_SHADOW') {
        const inset = effect.type === 'INNER_SHADOW' ? 'inset ' : '';
        return { boxShadow: `${inset}${effect.offset.x}px ${effect.offset.y}px ${effect.radius}px ${effect.spread ?? 0}px ${hex(effect.color)}` };
    }
    if ((effect.type === 'LAYER_BLUR' || effect.type === 'BACKGROUND_BLUR') && effect.blurType !== 'PROGRESSIVE') {
        return effect.type === 'LAYER_BLUR' ? { filter: `blur(${effect.radius}px)` } : { backdropFilter: `blur(${effect.radius}px)` };
    }
    return { unsupported: effect.blurType === 'PROGRESSIVE' ? `${effect.type} (progressive)` : effect.type };
}

const effectStyles = (await figma.getLocalEffectStylesAsync()).map((style) => {
    const entries = style.effects.filter((e) => e.visible !== false).map(effectEntry);
    const pick = (key) => entries.map((entry) => entry[key]).filter(Boolean);
    return {
        name: style.name,
        description: style.description || undefined,
        boxShadow: pick('boxShadow').join(', ') || undefined,
        filter: pick('filter').join(' ') || undefined,
        backdropFilter: pick('backdropFilter').join(' ') || undefined,
        unsupported: pick('unsupported').length > 0 ? pick('unsupported') : undefined,
    };
});

const paintStyles = [];
for (const style of await figma.getLocalPaintStylesAsync()) {
    const paints = [];
    for (const paint of style.paints.filter((p) => p.visible !== false)) {
        const bound = paint.boundVariables && paint.boundVariables.color ? await variableById(paint.boundVariables.color.id) : null;
        paints.push(paint.type === 'SOLID' ? { value: hex(paint.color, paint.opacity ?? 1), variable: bound ? bound.name : undefined } : { type: paint.type });
    }
    paintStyles.push({ name: style.name, description: style.description || undefined, paints });
}

const gridStyles = (await figma.getLocalGridStylesAsync()).map((style) => ({
    name: style.name,
    grids: style.layoutGrids.map((g) => ({
        pattern: g.pattern,
        count: g.count,
        gutter: g.gutterSize,
        offset: g.offset,
        alignment: g.alignment,
        size: g.sectionSize,
    })),
}));

return {
    collections: collections.map((c) => ({
        name: c.name,
        modes: c.modes.map((m) => m.name),
        defaultMode: (c.modes.find((m) => m.modeId === c.defaultModeId) || {}).name,
        variables: c.variableIds.length,
        hidden: c.hiddenFromPublishing || undefined,
    })),
    variables,
    textStyles,
    effectStyles,
    paintStyles,
    gridStyles,
    warnings,
};
