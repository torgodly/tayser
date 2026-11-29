import { MoreVerticalIcon } from '@hugeicons/core-free-icons';
import type { VariantProps } from 'class-variance-authority';
import { useTranslation } from 'react-i18next';

import { IconButton } from '@/components/icon-button';
import { Button, type buttonVariants } from '@/components/ui/button';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

type ButtonVariant = NonNullable<
    VariantProps<typeof buttonVariants>['variant']
>;
type ButtonSize = NonNullable<VariantProps<typeof buttonVariants>['size']>;

const variants = [
    'default',
    'secondary',
    'tinted',
    'outline',
    'ghost',
    'destructive',
    'link',
] satisfies ButtonVariant[];

const sizes = ['xl', 'lg', 'default', 'sm'] satisfies ButtonSize[];

const iconVariants = [
    'default',
    'secondary',
    'outline',
    'ghost',
] satisfies ButtonVariant[];

const iconSizes = ['lg', 'md', 'sm'] as const;

/** Button (303:869) and Icon Button (303:64130) in every style, size and static state. */
export function ButtonsPreview() {
    const { t } = useTranslation('kit');

    return (
        <>
            <PreviewSection
                id="buttons"
                title={t('sections.buttons')}
                figmaNode="303:869"
            >
                {variants.map((variant) =>
                    sizes.map((size) => (
                        <PreviewRow
                            key={`${variant}-${size}`}
                            label={`${variant} · ${size}`}
                        >
                            <Button variant={variant} size={size}>
                                {t('sample.continue')}
                            </Button>
                            <Button variant={variant} size={size} disabled>
                                {t('sample.continue')}
                            </Button>
                            <Button variant={variant} size={size} loading>
                                {t('sample.continue')}
                            </Button>
                        </PreviewRow>
                    )),
                )}
            </PreviewSection>
            <PreviewSection
                id="icon-buttons"
                title={t('sections.icon_buttons')}
                figmaNode="303:64130"
            >
                {iconVariants.map((variant) => (
                    <PreviewRow key={variant} label={variant}>
                        {iconSizes.map((size) => (
                            <IconButton
                                key={size}
                                icon={MoreVerticalIcon}
                                label={t('sample.more')}
                                variant={variant}
                                size={size}
                            />
                        ))}
                        {iconSizes.map((size) => (
                            <IconButton
                                key={`${size}-disabled`}
                                icon={MoreVerticalIcon}
                                label={t('sample.more')}
                                variant={variant}
                                size={size}
                                disabled
                            />
                        ))}
                    </PreviewRow>
                ))}
            </PreviewSection>
        </>
    );
}
