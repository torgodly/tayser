import {
    ArrowUpRight01Icon,
    Calendar03Icon,
    DashboardSquare01Icon,
    MoreHorizontalIcon,
    Notification01Icon,
    Share08Icon,
} from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { IconButton } from '@/components/icon-button';
import { PageHeader } from '@/components/page-header';
import { PageTitle } from '@/components/page-title';
import { Button } from '@/components/ui/button';
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import { Icon } from '@/components/ui/icon';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

/** Panel Header · Shell (470:279) with actions, count and breadcrumbs, and Page Title · Shell (470:322). */
export function HeadersPreview() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="page-header"
            title={t('sections.page_header')}
            figmaNode="470:279"
        >
            <PreviewRow label="panel header · actions · count">
                <div
                    data-kit-sample="page-header"
                    className="w-full rounded-xl border border-shell-card-border bg-shell-panel"
                >
                    <PageHeader
                        title={t('sample.header_title')}
                        count="18"
                        icon={DashboardSquare01Icon}
                        description={t('sample.header_sub')}
                        actions={
                            <>
                                <Button variant="outline">
                                    <Icon icon={Share08Icon} />
                                    {t('sample.export')}
                                </Button>
                                <IconButton
                                    icon={Notification01Icon}
                                    label={t('sample.notify')}
                                    variant="outline"
                                    size="sm"
                                />
                            </>
                        }
                    />
                </div>
            </PreviewRow>
            <PreviewRow label="panel header · breadcrumbs">
                <div className="w-full rounded-xl border border-shell-card-border bg-shell-panel">
                    <PageHeader
                        title="TS-10482"
                        description={t('sample.header_order_sub')}
                        breadcrumbs={
                            <Breadcrumb>
                                <BreadcrumbList>
                                    <BreadcrumbItem>
                                        <BreadcrumbLink href="#orders">
                                            {t('sample.crumb_orders')}
                                        </BreadcrumbLink>
                                    </BreadcrumbItem>
                                    <BreadcrumbSeparator />
                                    <BreadcrumbItem>
                                        <BreadcrumbPage>
                                            TS-10482
                                        </BreadcrumbPage>
                                    </BreadcrumbItem>
                                </BreadcrumbList>
                            </Breadcrumb>
                        }
                    />
                </div>
            </PreviewRow>
            <PreviewRow label="page title · period · tools">
                <PageTitle
                    className="w-full"
                    title={t('sample.overview')}
                    period={t('sample.period')}
                    tools={
                        <>
                            <IconButton
                                icon={ArrowUpRight01Icon}
                                label={t('sample.open')}
                                size="sm"
                            />
                            <IconButton
                                icon={MoreHorizontalIcon}
                                label={t('sample.more')}
                                size="sm"
                            />
                            <IconButton
                                icon={Calendar03Icon}
                                label={t('sample.period')}
                                variant="outline"
                                size="sm"
                            />
                        </>
                    }
                />
            </PreviewRow>
        </PreviewSection>
    );
}
