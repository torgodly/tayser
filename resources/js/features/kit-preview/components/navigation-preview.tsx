import { useTranslation } from 'react-i18next';

import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import {
    Pagination,
    PaginationContent,
    PaginationEllipsis,
    PaginationItem,
    PaginationLink,
    PaginationNext,
    PaginationPrevious,
    PaginationSummary,
} from '@/components/ui/pagination';
import {
    SegmentedControl,
    SegmentedControlItem,
} from '@/components/ui/segmented-control';
import { Tabs, TabsCount, TabsList, TabsTrigger } from '@/components/ui/tabs';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const tabs = [
    ['all', 48],
    ['review', 12],
    ['accepted', 30],
    ['rejected', 6],
] as const;
const tabStyles = ['underline', 'pill'] as const;
const segmentSets = [
    ['upcoming', 'paid'],
    ['all', 'active', 'ended'],
    ['m3', 'm6', 'm12', 'm18'],
] as const;

const tabSizes = ['default', 'sm'] as const;

function TabsSection() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="tabs"
            title={t('sections.tabs')}
            figmaNode="316:132"
        >
            {tabStyles.flatMap((variant) =>
                tabSizes.map((size) => (
                    <PreviewRow
                        key={`${variant}-${size}`}
                        label={`${variant} · ${size}`}
                    >
                        <Tabs defaultValue="all" className="w-full max-w-190">
                            <TabsList variant={variant} size={size}>
                                {tabs.map(([key, count]) => (
                                    <TabsTrigger key={key} value={key}>
                                        {t(`sample.tabs.${key}`)}
                                        <TabsCount>{count}</TabsCount>
                                    </TabsTrigger>
                                ))}
                            </TabsList>
                        </Tabs>
                    </PreviewRow>
                )),
            )}
        </PreviewSection>
    );
}

function SegmentedSection() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="segmented"
            title={t('sections.segmented')}
            figmaNode="316:175"
        >
            {segmentSets.map((segments) => (
                <PreviewRow
                    key={segments.length}
                    label={`segments · ${segments.length}`}
                >
                    <SegmentedControl
                        defaultValue={[segments[0]]}
                        className="w-75"
                        aria-label={t('sections.segmented')}
                    >
                        {segments.map((key) => (
                            <SegmentedControlItem key={key} value={key}>
                                {t(`sample.segments.${key}`)}
                            </SegmentedControlItem>
                        ))}
                    </SegmentedControl>
                    <SegmentedControl
                        size="lg"
                        defaultValue={[segments[0]]}
                        className="w-89.5"
                        aria-label={t('sections.segmented')}
                    >
                        {segments.map((key) => (
                            <SegmentedControlItem key={key} value={key}>
                                {t(`sample.segments.${key}`)}
                            </SegmentedControlItem>
                        ))}
                    </SegmentedControl>
                </PreviewRow>
            ))}
        </PreviewSection>
    );
}

function BreadcrumbsSection() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="breadcrumbs"
            title={t('sections.breadcrumbs')}
            figmaNode="324:492"
        >
            <Breadcrumb>
                <BreadcrumbList>
                    <BreadcrumbItem>
                        <BreadcrumbLink href="#kit-breadcrumbs">
                            {t('sample.crumbs.home')}
                        </BreadcrumbLink>
                    </BreadcrumbItem>
                    <BreadcrumbSeparator />
                    <BreadcrumbItem>
                        <BreadcrumbLink href="#kit-breadcrumbs">
                            {t('sample.crumbs.orders')}
                        </BreadcrumbLink>
                    </BreadcrumbItem>
                    <BreadcrumbSeparator />
                    <BreadcrumbItem>
                        <BreadcrumbPage>
                            {t('sample.crumbs.order')}
                        </BreadcrumbPage>
                    </BreadcrumbItem>
                </BreadcrumbList>
            </Breadcrumb>
        </PreviewSection>
    );
}

function PaginationSection() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="pagination"
            title={t('sections.pagination')}
            figmaNode="320:439"
        >
            <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                <PaginationSummary>
                    {t('sample.pagination_summary')}
                </PaginationSummary>
                <Pagination>
                    <PaginationContent>
                        <PaginationItem>
                            <PaginationPrevious aria-disabled="true" />
                        </PaginationItem>
                        {[1, 2, 3].map((page) => (
                            <PaginationItem key={page}>
                                <PaginationLink
                                    href="#kit-pagination"
                                    isActive={page === 1}
                                    page={String(page)}
                                >
                                    {page}
                                </PaginationLink>
                            </PaginationItem>
                        ))}
                        <PaginationItem>
                            <PaginationEllipsis />
                        </PaginationItem>
                        {[10, 11, 12].map((page) => (
                            <PaginationItem key={page}>
                                <PaginationLink
                                    href="#kit-pagination"
                                    page={String(page)}
                                >
                                    {page}
                                </PaginationLink>
                            </PaginationItem>
                        ))}
                        <PaginationItem>
                            <PaginationNext href="#kit-pagination" />
                        </PaginationItem>
                    </PaginationContent>
                </Pagination>
            </div>
        </PreviewSection>
    );
}

/** Tabs (316:132), Segmented Control (316:175), Breadcrumbs (324:492) and Pagination (320:439). */
export function NavigationPreview() {
    return (
        <>
            <TabsSection />
            <SegmentedSection />
            <BreadcrumbsSection />
            <PaginationSection />
        </>
    );
}
