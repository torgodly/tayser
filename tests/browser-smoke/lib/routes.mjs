import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';

/** Route names that end the session or are not pages; never visited. */
const SKIPPED_NAME = /(logout|keep-?alive|session\.)/i;

/**
 * The app's GET routes, from `SMOKE_ROUTES_JSON` (a saved `php artisan route:list --json --method=GET`) or by asking
 * artisan in the project root. Each route gets a path pattern so links found on pages can fill its parameters.
 */
export function loadRoutes(projectRoot) {
    const json =
        process.env.SMOKE_ROUTES_JSON !== undefined
            ? readFileSync(process.env.SMOKE_ROUTES_JSON, 'utf8')
            : execFileSync(
                  'php',
                  ['artisan', 'route:list', '--json', '--method=GET'],
                  { cwd: projectRoot, encoding: 'utf8' },
              );

    return JSON.parse(json)
        .filter((route) => route.method.includes('GET'))
        .filter((route) => !SKIPPED_NAME.test(route.name ?? ''))
        .map((route) => ({
            name: route.name ?? route.uri,
            uri: route.uri,
            middleware: route.middleware ?? [],
            hasParameters: route.uri.includes('{'),
            pattern: patternFor(route.uri),
        }));
}

function patternFor(uri) {
    const path = uri === '/' ? '' : uri;
    const source = path
        .split('/')
        .map((segment) =>
            segment.startsWith('{')
                ? segment.endsWith('?}')
                    ? '[^/]*'
                    : '[^/]+'
                : segment.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'),
        )
        .join('/');

    return new RegExp(`^/${source}$`);
}

function inPortal(route, portal) {
    return route.uri === portal || route.uri.startsWith(`${portal}/`);
}

/** The signed-in pages of a portal: its routes behind `auth`. */
export function portalRoutes(routes, portal) {
    return routes.filter(
        (route) => inPortal(route, portal) && route.middleware.includes('auth'),
    );
}

/**
 * The public pages of a portal (sign-in, forgot password, the store application): its parameterless routes outside
 * `auth`, plus the legal pages every portal links to.
 */
export function publicRoutes(routes, portal) {
    return routes.filter(
        (route) =>
            !route.hasParameters &&
            route.middleware.includes('web') &&
            !route.middleware.includes('auth') &&
            (inPortal(route, portal) || route.name.startsWith('legal.')),
    );
}

/** The route a path belongs to, if any; a literal route wins over a parameterised one. */
export function routeFor(routes, path) {
    return (
        routes.find(
            (route) => !route.hasParameters && route.pattern.test(path),
        ) ??
        routes.find((route) => route.pattern.test(path)) ??
        null
    );
}
