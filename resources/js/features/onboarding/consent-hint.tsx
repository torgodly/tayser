import legal from '@/routes/legal';
import type { RouteDefinition } from '@/wayfinder';

/** The full texts behind two of the consents, opened in a new tab (QA MW0-6). */
const LINKS: Record<string, RouteDefinition<'get'>> = {
    terms: legal.terms(),
    data_processing: legal.privacy(),
};

/**
 * A consent's line under its label (MW-0.4 8.2, 4107:16966): a Text/Brand link to the full terms or privacy policy
 * where there is one, plain Body/SM otherwise.
 */
export function ConsentHint({
    consent,
    text,
}: {
    consent: string;
    text: string;
}) {
    const href = LINKS[consent];

    if (href === undefined) {
        return text;
    }

    return (
        <a
            href={href.url}
            target="_blank"
            rel="noopener"
            className="rounded-sm font-medium text-brand-subtle-foreground underline-offset-4 outline-none hover:underline focus-visible:shadow-focus"
        >
            {text}
        </a>
    );
}
