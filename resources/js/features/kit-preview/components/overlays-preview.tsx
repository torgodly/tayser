import { Alert02Icon, InformationCircleIcon } from '@hugeicons/core-free-icons';
import { useTranslation } from 'react-i18next';

import { Badge, BadgeDot } from '@/components/ui/badge';
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogClose,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogBody,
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

const dialogRows = ['product', 'term', 'installment'] as const;

function ConfirmDialog() {
    const { t } = useTranslation('kit');

    return (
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
                <DialogBody className="gap-2 py-4">
                    {dialogRows.map((row) => (
                        <div
                            key={row}
                            className="flex items-center justify-between gap-4 text-sm"
                        >
                            <span className="text-foreground-secondary">
                                {t(`sample.dialog.rows.${row}`)}
                            </span>
                            <span className="font-medium text-foreground">
                                {t(`sample.dialog.rows.${row}_value`)}
                            </span>
                        </div>
                    ))}
                </DialogBody>
                <DialogFooter bordered className="mt-0">
                    <DialogClose render={<Button />}>
                        {t('sample.dialog.confirm_primary')}
                    </DialogClose>
                    <DialogClose render={<Button variant="secondary" />}>
                        {t('sample.dialog.confirm_secondary')}
                    </DialogClose>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function DestructiveDialog() {
    const { t } = useTranslation('kit');

    return (
        <AlertDialog>
            <AlertDialogTrigger render={<Button variant="destructive" />}>
                {t('sample.dialog.open_destructive')}
            </AlertDialogTrigger>
            <AlertDialogContent>
                <DialogHeader className="pe-6">
                    <DialogMedia tone="danger">
                        <Icon icon={Alert02Icon} />
                    </DialogMedia>
                    <DialogText>
                        <AlertDialogTitle>
                            {t('sample.dialog.destructive_title')}
                        </AlertDialogTitle>
                        <AlertDialogDescription>
                            {t('sample.dialog.destructive_description')}
                        </AlertDialogDescription>
                    </DialogText>
                </DialogHeader>
                <DialogFooter>
                    <AlertDialogClose render={<Button variant="destructive" />}>
                        {t('sample.dialog.destructive_primary')}
                    </AlertDialogClose>
                    <AlertDialogCancel variant="secondary">
                        {t('sample.dialog.destructive_secondary')}
                    </AlertDialogCancel>
                </DialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}

function DialogSection() {
    const { t } = useTranslation('kit');

    return (
        <PreviewSection
            id="dialog"
            title={t('sections.dialog')}
            figmaNode="319:346"
        >
            <div className="flex gap-4">
                <ConfirmDialog />
                <DestructiveDialog />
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
