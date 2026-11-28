/**
 * design-system-kit: read-only inventory of ONE Figma page.
 *
 * Not a Node script. Load the `figma-use` skill, set PAGE_ID (from `get_metadata` without a
 * nodeId), then pass this whole file as the `code` of one `use_figma` call (skillNames:
 * "figma-use"). For several pages, send one call per page in a single message: each call
 * switches page once. It only reads and returns data; never edit it to write.
 *
 * Fallback only: the default reads are get_metadata, search_design_system, and
 * get_context_for_code_connect. Use this when you need usage counts, unbound values, or
 * interaction states. Returns, per page: components (properties, published status, interaction
 * states, unbound values), instance usage, detached instances, and annotations.
 */
const PAGE_ID = 'REPLACE_WITH_PAGE_ID'; // e.g. '12:0'
const MAX_NODES = 5000;
const STATE_TRIGGERS = new Set(['ON_HOVER', 'ON_PRESS', 'MOUSE_ENTER', 'MOUSE_LEAVE', 'MOUSE_DOWN', 'MOUSE_UP']);
const SPACING_FIELDS = ['itemSpacing', 'paddingLeft', 'paddingRight', 'paddingTop', 'paddingBottom'];

const page = await figma.getNodeByIdAsync(PAGE_ID);
if (!page || page.type !== 'PAGE') {
    return { error: `Not a page id: ${PAGE_ID}. List pages with get_metadata (no nodeId).` };
}
await figma.setCurrentPageAsync(page);

function hex(color, opacity = 1) {
    const channel = (value) => Math.round(value * 255).toString(16).padStart(2, '0');
    const alpha = (color.a ?? 1) * opacity;
    return `#${channel(color.r)}${channel(color.g)}${channel(color.b)}${alpha < 1 ? channel(alpha) : ''}`;
}

/** Raw values a component uses without a variable or style: drift candidates for the gap list. */
function unboundValues(root) {
    const colors = new Set();
    const spacing = new Set();
    const radii = new Set();
    const nodes = [root, ...root.findAll(() => true)];
    for (const node of nodes.slice(0, MAX_NODES)) {
        const bound = node.boundVariables || {};
        for (const [key, styleKey] of [['fills', 'fillStyleId'], ['strokes', 'strokeStyleId']]) {
            if (!(key in node) || !Array.isArray(node[key])) {
                continue;
            }
            if (typeof node[styleKey] === 'string' && node[styleKey] !== '') {
                continue;
            }
            for (const paint of node[key]) {
                if (paint.type === 'SOLID' && paint.visible !== false && !(paint.boundVariables && paint.boundVariables.color)) {
                    colors.add(hex(paint.color, paint.opacity ?? 1));
                }
            }
        }
        if ('layoutMode' in node && node.layoutMode !== 'NONE') {
            for (const field of SPACING_FIELDS) {
                if (typeof node[field] === 'number' && node[field] > 0 && !bound[field]) {
                    spacing.add(node[field]);
                }
            }
        }
        if ('cornerRadius' in node && typeof node.cornerRadius === 'number' && node.cornerRadius > 0 && !bound.topLeftRadius) {
            radii.add(node.cornerRadius);
        }
    }
    return { colors: [...colors], spacing: [...spacing].sort((a, b) => a - b), radii: [...radii].sort((a, b) => a - b), truncated: nodes.length > MAX_NODES };
}

/** Which variant axes change on hover or press: { variant, trigger, to, changes: ['State: Default → Hover'] }. */
function interactionStates(variants) {
    const nameById = new Map(variants.map((variant) => [variant.id, variant.name]));
    const parse = (name) =>
        Object.fromEntries(name.split(',').map((part) => part.split('=').map((s) => s.trim())).filter((pair) => pair.length === 2));
    const states = [];
    for (const variant of variants) {
        const reactions = 'reactions' in variant ? variant.reactions : [];
        for (const reaction of reactions) {
            if (!reaction.trigger || !STATE_TRIGGERS.has(reaction.trigger.type)) {
                continue;
            }
            const actions = reaction.actions || (reaction.action ? [reaction.action] : []);
            for (const action of actions.filter((a) => a && a.type === 'NODE' && a.destinationId)) {
                const to = nameById.get(action.destinationId) || action.destinationId;
                const from = parse(variant.name);
                const target = parse(to);
                const changes = Object.keys(target)
                    .filter((key) => from[key] !== target[key])
                    .map((key) => `${key}: ${from[key]} → ${target[key]}`);
                states.push({ variant: variant.name, trigger: reaction.trigger.type, to, changes });
            }
        }
    }
    return states;
}

const owners = page
    .findAllWithCriteria({ types: ['COMPONENT_SET', 'COMPONENT'] })
    .filter((node) => node.type === 'COMPONENT_SET' || !node.parent || node.parent.type !== 'COMPONENT_SET');

const components = [];
for (const node of owners) {
    let publishStatus = 'unavailable';
    try {
        publishStatus = await node.getPublishStatusAsync();
    } catch (error) {
        publishStatus = `unavailable: ${error.message}`;
    }
    const variants = node.type === 'COMPONENT_SET' ? node.children : [node];
    components.push({
        id: node.id,
        name: node.name,
        type: node.type,
        publishStatus,
        description: node.description || undefined,
        links: node.documentationLinks.map((link) => link.uri),
        variantCount: variants.length,
        properties: Object.entries(node.componentPropertyDefinitions).map(([name, definition]) => ({
            name,
            type: definition.type,
            options: definition.variantOptions,
            default: definition.defaultValue,
            description: definition.description || undefined,
        })),
        interactionStates: interactionStates(variants),
        unbound: unboundValues(node),
    });
}

const usage = {};
const instances = page.findAllWithCriteria({ types: ['INSTANCE'] });
for (const instance of instances.slice(0, MAX_NODES)) {
    const main = await instance.getMainComponentAsync();
    if (!main) {
        continue;
    }
    const owner = main.parent && main.parent.type === 'COMPONENT_SET' ? main.parent : main;
    const label = main.remote ? `${owner.name} (library)` : owner.name;
    usage[label] = (usage[label] || 0) + 1;
}

const detached = page.findAllWithCriteria({ types: ['FRAME'] }).filter((frame) => frame.detachedInfo);

let categories = new Map();
try {
    categories = new Map((await figma.annotations.getAnnotationCategoriesAsync()).map((c) => [c.id, c.label]));
} catch (error) {
    categories = new Map([['error', error.message]]);
}
const annotations = page
    .findAll((node) => 'annotations' in node && node.annotations.length > 0)
    .slice(0, 200)
    .flatMap((node) =>
        node.annotations.map((a) => ({
            nodeId: node.id,
            node: node.name,
            text: a.labelMarkdown || a.label,
            category: a.categoryId ? categories.get(a.categoryId) : undefined,
            properties: a.properties ? a.properties.map((p) => p.type) : undefined,
        })),
    );

return {
    page: page.name,
    components,
    usage,
    usageTruncated: instances.length > MAX_NODES,
    detached: { count: detached.length, sample: detached.slice(0, 30).map((f) => ({ id: f.id, name: f.name })) },
    annotations,
};
