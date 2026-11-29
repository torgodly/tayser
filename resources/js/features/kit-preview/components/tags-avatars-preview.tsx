import { useTranslation } from 'react-i18next';

import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { RemovableTag, Tag } from '@/components/ui/tag';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const tagSizes = ['sm', 'default', 'lg'] as const;
const avatarSizes = ['xl', 'lg', 'md', 'sm', 'xs'] as const;

/** Tag (312:355): sizes × default, selected, disabled, removable; Avatar (312:406): person, icon, merchant × xs–xl. */
export function TagsAvatarsPreview() {
    const { t } = useTranslation('kit');

    return (
        <>
            <PreviewSection
                id="tags"
                title={t('sections.tags')}
                figmaNode="312:355"
            >
                {tagSizes.map((size) => (
                    <PreviewRow key={size} label={`tag · ${size}`}>
                        <Tag size={size}>{t('sample.tag')}</Tag>
                        <Tag size={size} defaultPressed>
                            {t('sample.tag')}
                        </Tag>
                        <Tag size={size} disabled>
                            {t('sample.tag')}
                        </Tag>
                        <RemovableTag size={size} onRemove={() => undefined}>
                            {t('sample.tag')}
                        </RemovableTag>
                    </PreviewRow>
                ))}
            </PreviewSection>
            <PreviewSection
                id="avatars"
                title={t('sections.avatars')}
                figmaNode="312:406"
            >
                <PreviewRow label="person">
                    {avatarSizes.map((size) => (
                        <Avatar key={size} size={size} online={size === 'md'}>
                            <AvatarFallback>
                                {t('sample.initials')}
                            </AvatarFallback>
                        </Avatar>
                    ))}
                </PreviewRow>
                <PreviewRow label="icon">
                    {avatarSizes.map((size) => (
                        <Avatar key={size} size={size} type="icon" />
                    ))}
                </PreviewRow>
                <PreviewRow label="merchant">
                    {avatarSizes.map((size) => (
                        <Avatar key={size} size={size} type="merchant">
                            <AvatarFallback>
                                {t('sample.merchant_initial')}
                            </AvatarFallback>
                        </Avatar>
                    ))}
                </PreviewRow>
            </PreviewSection>
        </>
    );
}
