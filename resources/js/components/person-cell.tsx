import { Avatar, AvatarFallback } from '@/components/ui/avatar';

/**
 * A person in a Data Table cell (MW-3.0 «الزبون» 4147:60974, MW-4.0 4158:67056): the 32 px avatar with the first letter,
 * then the name (Body/MD/Medium) over a Body/SM tertiary line, a masked phone kept left to right.
 */
export function PersonCell({ name, phone }: { name: string; phone: string }) {
    return (
        <span className="flex min-w-0 items-center gap-2.5">
            <Avatar size="sm">
                <AvatarFallback>{name.slice(0, 1)}</AvatarFallback>
            </Avatar>
            <span className="flex min-w-0 flex-col items-start gap-0.5">
                <span title={name} className="max-w-full truncate font-medium">
                    {name}
                </span>
                <bdi dir="ltr" className="text-xs text-muted-foreground">
                    {phone}
                </bdi>
            </span>
        </span>
    );
}
