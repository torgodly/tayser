import { Cancel01Icon, PlusSignIcon } from '@hugeicons/core-free-icons';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { FieldError } from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';

const ACCEPT = 'image/jpeg,image/png,image/webp';

/**
 * «الصور» of a new product (MW-2.2 4103:42271): 110 px previews of the chosen files and a dashed «أضف صورة» tile;
 * at least one image is needed to publish, a white background preferred. Files upload with the form.
 */
export function CreateImages({
    error,
    onChange,
}: {
    error?: string;
    onChange: (files: File[]) => void;
}) {
    const { t } = useTranslation('products');
    const inputId = useId();
    const [items, setItems] = useState<{ file: File; url: string }[]>([]);
    const update = (next: { file: File; url: string }[]) => {
        setItems(next);
        onChange(next.map((item) => item.file));
    };

    return (
        <section
            aria-labelledby={`${inputId}-title`}
            className="flex flex-col gap-3"
        >
            <div className="flex flex-col gap-0.5">
                <h3
                    id={`${inputId}-title`}
                    className="text-base font-bold text-foreground"
                >
                    {t('create.images')}
                </h3>
                <p className="text-xs text-muted-foreground">
                    {t('create.images_hint')}
                </p>
            </div>
            <ul className="flex flex-wrap gap-3">
                {items.map(({ url }, index) => (
                    <li key={url} className="relative">
                        <img
                            src={url}
                            alt={t('create.image_alt', { number: index + 1 })}
                            className="size-27.5 rounded-xl object-cover"
                        />
                        <Button
                            variant="secondary"
                            size="icon-sm"
                            className="absolute end-1 top-1"
                            aria-label={t('create.image_remove', {
                                number: index + 1,
                            })}
                            onClick={() => {
                                URL.revokeObjectURL(url);
                                update(items.filter((_, at) => at !== index));
                            }}
                        >
                            <Icon icon={Cancel01Icon} />
                        </Button>
                    </li>
                ))}
                <li>
                    <label
                        htmlFor={inputId}
                        className="flex size-27.5 cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-border-strong text-xs font-medium text-brand-subtle-foreground outline-none focus-within:shadow-focus hover:bg-hover"
                    >
                        <Icon
                            icon={PlusSignIcon}
                            size="md"
                            className="text-icon-brand"
                        />
                        {t('create.image_add')}
                    </label>
                    <input
                        id={inputId}
                        type="file"
                        multiple
                        accept={ACCEPT}
                        className="sr-only"
                        onChange={(event) => {
                            const added = Array.from(
                                event.currentTarget.files ?? [],
                            ).map((file) => ({
                                file,
                                url: URL.createObjectURL(file),
                            }));
                            update([...items, ...added].slice(0, 8));
                            event.currentTarget.value = '';
                        }}
                    />
                </li>
            </ul>
            {error !== undefined && <FieldError>{error}</FieldError>}
        </section>
    );
}
