import { Form } from '@inertiajs/react';
import type { RouteFormDefinition } from '@/wayfinder';

import { FieldGroup } from '@/components/ui/field';
import { PasswordField } from '@/features/auth/password-field';
import { SubmitButton } from '@/features/auth/submit-button';

type NewPasswordFormProps = {
    action: RouteFormDefinition<'post'>;
    submitLabel: string;
};

/** A new password with confirmation, for a reset or an invitation. */
export function NewPasswordForm({ action, submitLabel }: NewPasswordFormProps) {
    return (
        <Form {...action} resetOnError className="flex flex-col gap-6">
            {({ errors, processing }) => (
                <>
                    <FieldGroup>
                        <PasswordField
                            name="password"
                            autoComplete="new-password"
                            error={errors.password}
                        />
                        <PasswordField
                            name="password_confirmation"
                            autoComplete="new-password"
                        />
                    </FieldGroup>
                    {errors.token !== undefined && (
                        <p role="alert" className="text-sm text-destructive">
                            {errors.token}
                        </p>
                    )}
                    <SubmitButton processing={processing}>
                        {submitLabel}
                    </SubmitButton>
                </>
            )}
        </Form>
    );
}
