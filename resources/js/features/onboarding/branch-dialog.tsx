import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { StackedSelectField } from '@/components/stacked-select-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogBody,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { StepField } from '@/features/onboarding/step-field';
import type { Branch } from '@/features/onboarding/types';
import { useChoiceOptions } from '@/features/onboarding/use-choice-options';

type BranchDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** The branch being edited; null adds one. */
    branch: Branch | null;
    onSave: (branch: Branch) => void;
    onRemove?: () => void;
};

/** Add or edit one branch of the application (Dialog · Form): its name, address and city. */
export function BranchDialog({
    open,
    onOpenChange,
    branch,
    onSave,
    onRemove,
}: BranchDialogProps) {
    const { t } = useTranslation('onboarding');
    const cities = useChoiceOptions('cities', branch?.city);
    const [missing, setMissing] = useState<string[]>([]);

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const data = new FormData(event.currentTarget);
        const value = (key: string) => {
            const raw = data.get(key);

            return typeof raw === 'string' ? raw.trim() : '';
        };
        const next = {
            name: value('name'),
            address: value('address'),
            city: value('city'),
        };
        const empty = Object.entries(next)
            .filter(([, field]) => field === '')
            .map(([key]) => key);

        setMissing(empty);

        if (empty.length === 0) {
            onSave(next);
        }
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <form onSubmit={submit} noValidate>
                    <DialogHeader>
                        <DialogTitle>
                            {t(
                                branch === null
                                    ? 'branches.add'
                                    : 'branches.edit',
                            )}
                        </DialogTitle>
                    </DialogHeader>
                    <DialogBody>
                        <StepField
                            name="name"
                            label={t('branches.name')}
                            defaultValue={branch?.name ?? ''}
                            required
                            error={
                                missing.includes('name')
                                    ? t('branches.required')
                                    : undefined
                            }
                        />
                        <StepField
                            name="address"
                            label={t('branches.address')}
                            defaultValue={branch?.address ?? ''}
                            required
                            error={
                                missing.includes('address')
                                    ? t('branches.required')
                                    : undefined
                            }
                        />
                        <StackedSelectField
                            name="city"
                            label={t('branches.city')}
                            options={cities}
                            defaultValue={
                                branch?.city ?? cities[0]?.value ?? null
                            }
                        />
                    </DialogBody>
                    <DialogFooter>
                        <Button type="submit">{t('branches.save')}</Button>
                        {onRemove !== undefined && (
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={onRemove}
                            >
                                {t('branches.remove')}
                            </Button>
                        )}
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
