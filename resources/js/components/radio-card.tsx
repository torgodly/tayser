import { RadioGroupItem } from '@/components/ui/radio-group';

type RadioCardProps = {
    value: string;
    title: string;
    description: string;
};

/**
 * Radio Card (308:219, «اختيار واحد بين خيارات مهمة»): Background/Surface, px16 py14, radius 16, gap 12; the radio
 * at the start, the title (Body/MD/Bold) over the description (Body/SM/Regular, Text/Secondary). Selected: a 2 px
 * Border/Brand stroke instead of the 1 px Border/Default. Use inside a kit RadioGroup.
 */
export function RadioCard({ value, title, description }: RadioCardProps) {
    return (
        <label className="flex w-full cursor-pointer items-start gap-3 rounded-xl bg-surface px-4 py-3.5 inset-ring inset-ring-border has-focus-visible:shadow-focus has-data-checked:inset-ring-2 has-data-checked:inset-ring-border-brand">
            <RadioGroupItem value={value} />
            <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                <span className="text-sm font-bold text-foreground">
                    {title}
                </span>
                <span className="text-xs text-foreground-secondary">
                    {description}
                </span>
            </span>
        </label>
    );
}
