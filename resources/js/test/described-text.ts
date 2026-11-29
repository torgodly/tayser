/** The text a screen reader reads as the element's description: its `aria-describedby` targets, joined. */
export function describedText(element: Element): string {
    const ids = element.getAttribute('aria-describedby')?.split(' ') ?? [];

    return ids
        .map((id) => document.getElementById(id)?.textContent?.trim() ?? '')
        .filter((text) => text !== '')
        .join(' ');
}
