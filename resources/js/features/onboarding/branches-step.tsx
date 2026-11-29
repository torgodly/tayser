import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { FormMessage } from '@/components/form-message';
import { BranchCard } from '@/features/onboarding/branch-card';
import { BranchDialog } from '@/features/onboarding/branch-dialog';
import { StepActions, StepScreen } from '@/features/onboarding/step-screen';
import type { Branch, StepPageProps } from '@/features/onboarding/types';
import merchant from '@/routes/merchant';
import { focusFirstError } from '@/lib/focus-first-error';

/**
 * MW-0.4 step 4 «الفروع» (4106:18759): the store's branches (at least one; the first is the main branch) and
 * «إضافة فرع» (Tinted lg). Each branch opens to edit or remove it; the list is saved with «التالي». «أضف فرعاً واحداً
 * على الأقل» shows only after «التالي» with no branch, never on arrival.
 */
export function BranchesStep({ application }: StepPageProps) {
    const { t } = useTranslation('onboarding');
    const [branches, setBranches] = useState<Branch[]>(application.branches);
    const [editing, setEditing] = useState<number | 'new' | null>(null);
    const current = typeof editing === 'number' ? branches[editing] : undefined;

    function save(branch: Branch) {
        setBranches(
            editing === 'new'
                ? [...branches, branch]
                : branches.map((item, index) =>
                      index === editing ? branch : item,
                  ),
        );
        setEditing(null);
    }

    return (
        <StepScreen step={4}>
            <Form
                onError={() => focusFirstError()}
                noValidate
                {...merchant.application.branches.form()}
                transform={() => ({ branches })}
                className="flex w-full flex-col gap-4"
            >
                {({ errors, processing }) => (
                    <>
                        <div className="flex w-full flex-col gap-2.5">
                            {branches.map((branch, index) => (
                                <BranchCard
                                    key={`${branch.name}-${index}`}
                                    branch={branch}
                                    main={index === 0}
                                    onEdit={() => setEditing(index)}
                                />
                            ))}
                            <Button
                                type="button"
                                variant="tinted"
                                size="lg"
                                className="w-full"
                                onClick={() => setEditing('new')}
                            >
                                {t('branches.add')}
                            </Button>
                            {errors.branches !== undefined &&
                                branches.length === 0 && (
                                    <FormMessage>{errors.branches}</FormMessage>
                                )}
                            {Object.entries(errors)
                                .filter(([key]) => key.startsWith('branches.'))
                                .map(([key, message]) => (
                                    <FormMessage key={key}>
                                        {message}
                                    </FormMessage>
                                ))}
                        </div>
                        <StepActions step={4} processing={processing} />
                    </>
                )}
            </Form>
            <BranchDialog
                key={String(editing)}
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
                branch={current ?? null}
                onSave={save}
                onRemove={
                    typeof editing === 'number'
                        ? () => {
                              setBranches(
                                  branches.filter(
                                      (_, index) => index !== editing,
                                  ),
                              );
                              setEditing(null);
                          }
                        : undefined
                }
            />
        </StepScreen>
    );
}
