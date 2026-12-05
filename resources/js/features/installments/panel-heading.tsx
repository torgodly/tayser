import { MoneyText } from '@/components/money-text';
import { Badge } from '@/components/ui/badge';

/**
 * The panels' heading (MW-6.2 4176:82911, MW-6.3 4176:84321; gap 6): the state tag (h22, radius 8, ps12 pe10), the
 * amount (36/48 bold) and a Body/XS secondary line.
 */
export function PanelHeading({
    tone,
    tag,
    dirham,
    meta,
}: {
    tone: 'neutral' | 'success' | 'warning' | 'danger' | 'info';
    tag: string;
    dirham: number;
    meta: string;
}) {
    return (
        <div className="flex flex-col items-start gap-1.5">
            <Badge tone={tone} className="h-5.5 rounded-md ps-3 pe-2.5">
                {tag}
            </Badge>
            <MoneyText
                dirham={dirham}
                className="text-4xl leading-12 font-bold text-foreground"
            />
            <p className="text-xs text-foreground-secondary">{meta}</p>
        </div>
    );
}
