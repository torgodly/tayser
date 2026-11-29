/** Requests outside Inertia give up after this long, so a hung connection never blocks the page. */
const TIMEOUT_MILLISECONDS = 10_000;

function xsrfToken(): string {
    const match = /(?:^|; )XSRF-TOKEN=([^;]*)/.exec(document.cookie);

    return match === null ? '' : decodeURIComponent(match[1] ?? '');
}

/**
 * A same-origin POST outside Inertia with the XSRF header Laravel expects. Redirects are not followed (the caller
 * reloads or ignores the result). Rejects on a network failure or timeout.
 */
export function postForm(
    url: string,
    fields: Record<string, string> = {},
): Promise<Response> {
    const body = new FormData();
    Object.entries(fields).forEach(([name, value]) => body.append(name, value));

    return fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        redirect: 'manual',
        body,
        signal: AbortSignal.timeout(TIMEOUT_MILLISECONDS),
        headers: {
            'X-XSRF-TOKEN': xsrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
    });
}
