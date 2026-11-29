import { PlusSignIcon } from '@hugeicons/core-free-icons';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { Input } from '@/components/ui/input';
import { Tag } from '@/components/ui/tag';

/**
 * One option of «الخيارات والمخزون» (MW-2.1 4119:25967, e.g. اللون): its values as tags, pressed when the product
 * sells them. Values that already have a variant stay on (orders and stock refer to them); a new value is typed in.
 */
export function OptionGroup({
    name,
    values,
    selected,
    locked,
    onChange,
}: {
    name: string;
    values: string[];
    selected: string[];
    locked: string[];
    onChange: (values: string[], selected: string[]) => void;
}) {
    const { t } = useTranslation('products');
    const id = useId();
    const [draft, setDraft] = useState('');
    const add = () => {
        const value = draft.trim();

        if (value !== '' && !values.includes(value)) {
            onChange([...values, value], [...selected, value]);
        }

        setDraft('');
    };

    return (
        <fieldset className="flex flex-col gap-2.5">
            <legend className="pb-2.5 text-sm font-medium text-foreground">
                {name}
            </legend>
            <div className="flex flex-wrap items-center gap-2">
                {values.map((value) => (
                    <Tag
                        key={value}
                        pressed={selected.includes(value)}
                        aria-disabled={locked.includes(value) || undefined}
                        onPressedChange={(pressed) =>
                            !locked.includes(value) &&
                            onChange(
                                values,
                                pressed
                                    ? [...selected, value]
                                    : selected.filter((each) => each !== value),
                            )
                        }
                    >
                        <bdi>{value}</bdi>
                    </Tag>
                ))}
                <span className="flex items-center gap-1">
                    <Input
                        id={id}
                        className="h-8 w-28"
                        value={draft}
                        aria-label={t('options.add_value', { name })}
                        placeholder={t('options.value_placeholder')}
                        onChange={(event) =>
                            setDraft(event.currentTarget.value)
                        }
                        onKeyDown={(event) => {
                            if (event.key === 'Enter') {
                                event.preventDefault();
                                add();
                            }
                        }}
                    />
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label={t('options.add_value', { name })}
                        onClick={add}
                    >
                        <Icon icon={PlusSignIcon} />
                    </Button>
                </span>
            </div>
        </fieldset>
    );
}
