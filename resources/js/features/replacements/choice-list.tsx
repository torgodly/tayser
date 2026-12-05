import { Tick02Icon } from '@hugeicons/core-free-icons';

import { Icon } from '@/components/ui/icon';

/**
 * The list of one-step choices of MW-5.2 («كيف يصل المنتج للفحص؟», «لماذا ترفض الاستبدال؟»): 48 px rows, the chosen one
 * Brand/Subtle with a check; picking a row is the decision's next step.
 */
export function ChoiceList<T extends string>({
    choices,
    chosen,
    disabled = false,
    onPick,
}: {
    choices: { value: T; label: string }[];
    chosen: T | null;
    disabled?: boolean;
    onPick: (value: T) => void;
}) {
    return (
        <ul className="flex min-h-40 flex-col gap-0.5">
            {choices.map((choice) => (
                <li key={choice.value}>
                    <button
                        type="button"
                        aria-pressed={chosen === choice.value}
                        disabled={disabled}
                        onClick={() => onPick(choice.value)}
                        className="flex h-12 w-full items-center gap-3 rounded-lg px-4 text-start text-sm font-medium text-foreground outline-none hover:bg-hover focus-visible:shadow-focus disabled:opacity-60 aria-pressed:bg-brand-subtle aria-pressed:text-brand-subtle-foreground aria-pressed:hover:bg-brand-subtle"
                    >
                        <span className="flex-1">{choice.label}</span>
                        {chosen === choice.value && (
                            <Icon icon={Tick02Icon} size="sm" />
                        )}
                    </button>
                </li>
            ))}
        </ul>
    );
}
