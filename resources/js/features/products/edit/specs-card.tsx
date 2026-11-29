import { Cancel01Icon, PlusSignIcon } from '@hugeicons/core-free-icons';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Icon } from '@/components/ui/icon';
import { Input } from '@/components/ui/input';

type Spec = { label: string; value: string };

/**
 * «المواصفات» (MW-2.1 4119:25967): Background/Subtle card of label → value rows; a row can be removed and a new one
 * added under the list.
 */
export function SpecsCard({
    specs,
    onChange,
}: {
    specs: Spec[];
    onChange: (specs: Spec[]) => void;
}) {
    const { t } = useTranslation('products');
    const [draft, setDraft] = useState<Spec>({ label: '', value: '' });
    const add = () => {
        if (draft.label.trim() !== '' && draft.value.trim() !== '') {
            onChange([
                ...specs,
                { label: draft.label.trim(), value: draft.value.trim() },
            ]);
            setDraft({ label: '', value: '' });
        }
    };

    return (
        <section
            aria-labelledby="specs-heading"
            className="flex flex-col gap-3 rounded-2xl bg-subtle p-4"
        >
            <h3
                id="specs-heading"
                className="text-base font-bold text-foreground"
            >
                {t('options.specs')}
            </h3>
            <dl className="flex flex-col gap-3 text-sm">
                {specs.map((spec, index) => (
                    <div key={spec.label} className="flex items-center gap-2">
                        <dt className="flex-1 text-foreground-secondary">
                            {spec.label}
                        </dt>
                        <dd className="font-medium text-foreground">
                            <bdi>{spec.value}</bdi>
                        </dd>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            aria-label={t('options.remove_spec', {
                                label: spec.label,
                            })}
                            onClick={() =>
                                onChange(specs.filter((_, at) => at !== index))
                            }
                        >
                            <Icon icon={Cancel01Icon} />
                        </Button>
                    </div>
                ))}
            </dl>
            <div className="flex items-center gap-2">
                <Input
                    className="h-9 flex-1"
                    placeholder={t('options.spec_label')}
                    aria-label={t('options.spec_label')}
                    value={draft.label}
                    onChange={(event) =>
                        setDraft({ ...draft, label: event.currentTarget.value })
                    }
                />
                <Input
                    className="h-9 flex-1"
                    placeholder={t('options.spec_value')}
                    aria-label={t('options.spec_value')}
                    value={draft.value}
                    onChange={(event) =>
                        setDraft({ ...draft, value: event.currentTarget.value })
                    }
                />
                <Button
                    variant="outline"
                    size="icon"
                    aria-label={t('options.add_spec')}
                    onClick={add}
                >
                    <Icon icon={PlusSignIcon} />
                </Button>
            </div>
        </section>
    );
}
