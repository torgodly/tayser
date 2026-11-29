import { Alert02Icon, InformationCircleIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Badge, BadgeDot } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogMedia,
    DialogText,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Icon } from '@/components/ui/icon';
import {
    Sheet,
    SheetBody,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { PreviewSection } from '@/features/kit-preview/components/preview-section';

const drawerRows = ['product', 'merchant', 'term'] as const;

function DialogSection() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="dialog"
            title={t('sections.dialog')}
            figmaNode="319:346"
        >
            <div className="flex gap-4">
                <Dialog>
                    <DialogTrigger render={<Button variant="outline" />}>
                        {t('sample.dialog.open_confirm')}
                    </DialogTrigger>
                    <DialogContent>
                        <DialogHeader>
                            <DialogMedia tone="info">
                                <Icon icon={InformationCircleIcon} />
                            </DialogMedia>
                            <DialogText>
                                <DialogTitle>
                                    {t('sample.dialog.confirm_title')}
                                </DialogTitle>
                                <DialogDescription>
                                    {t('sample.dialog.confirm_description')}
                                </DialogDescription>
                            </DialogText>
                        </DialogHeader>
                        <DialogFooter>
                            <DialogClose render={<Button />}>
                                {t('sample.dialog.confirm_primary')}
                            </DialogClose>
                            <DialogClose
                                render={<Button variant="secondary" />}
                            >
                                {t('sample.dialog.confirm_secondary')}
                            </DialogClose>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
                <Dialog>
                    <DialogTrigger render={<Button variant="destructive" />}>
                        {t('sample.dialog.open_destructive')}
                    </DialogTrigger>
                    <DialogContent>
                        <DialogHeader>
                            <DialogMedia tone="danger">
                                <Icon icon={Alert02Icon} />
                            </DialogMedia>
                            <DialogText>
                                <DialogTitle>
                                    {t('sample.dialog.destructive_title')}
                                </DialogTitle>
                                <DialogDescription>
                                    {t('sample.dialog.destructive_description')}
                                </DialogDescription>
                            </DialogText>
                        </DialogHeader>
                        <DialogFooter>
                            <DialogClose
                                render={<Button variant="destructive" />}
                            >
                                {t('sample.dialog.destructive_primary')}
                            </DialogClose>
                            <DialogClose
                                render={<Button variant="secondary" />}
                            >
                                {t('sample.dialog.destructive_secondary')}
                            </DialogClose>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            </div>
        </PreviewSection>
    );
}

function DrawerSection() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="drawer"
            title={t('sections.drawer')}
            figmaNode="319:347"
        >
            <Sheet>
                <SheetTrigger
                    render={<Button variant="outline" className="w-fit" />}
                >
                    {t('sample.drawer.open')}
                </SheetTrigger>
                <SheetContent>
                    <SheetHeader>
                        <SheetTitle>{t('sample.drawer.title')}</SheetTitle>
                        <SheetDescription>
                            {t('sample.drawer.subtitle')}
                        </SheetDescription>
                    </SheetHeader>
                    <SheetBody>
                        <Badge tone="warning">
                            <BadgeDot />
                            {t('sample.menu.review')}
                        </Badge>
                        <dl className="flex flex-col gap-4">
                            {drawerRows.map((row) => (
                                <div
                                    key={row}
                                    className="flex items-center justify-between gap-4 border-b border-border-subtle py-2.5 text-sm"
                                >
                                    <dt className="text-foreground-secondary">
                                        {t(`sample.drawer.${row}`)}
                                    </dt>
                                    <dd className="font-medium text-foreground">
                                        {t(`sample.drawer.${row}_value`)}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </SheetBody>
                    <SheetFooter>
                        <Button>{t('sample.drawer.accept')}</Button>
                        <Button variant="secondary">
                            {t('sample.drawer.documents')}
                        </Button>
                        <Button variant="destructive">
                            {t('sample.drawer.reject')}
                        </Button>
                    </SheetFooter>
                </SheetContent>
            </Sheet>
        </PreviewSection>
    );
}

/** Dialog (319:346: Confirm, Destructive) and Drawer (319:347). */
export function OverlaysPreview() {
    return (
        <>
            <DialogSection />
            <DrawerSection />
        </>
    );
}
