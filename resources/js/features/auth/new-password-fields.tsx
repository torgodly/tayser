import { CheckmarkCircle02Icon, Clock01Icon } from '@hugeicons/core-free-icons';
import { useId, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { PasswordInputField } from '@/components/password-input-field';
import { Icon } from '@/components/ui/icon';
import { cn } from '@/lib/utils';

/** The server's rule (Password::defaults, no composition rules, owner decision D9): at least 6 characters. */
const MIN_LENGTH = 6;

type NewPasswordFieldsProps = {
    passwordLabel: string;
    confirmationLabel: string;
    error?: string;
};

/**
 * A new password with its confirmation (MW-0.2 «كلمة مرور جديدة»): Input lg with the view toggle, the live rules checklist (gap 8;
 * met: Text/Success + checkmark-circle-02, pending: Text/Tertiary + clock-01, Body/SM/Medium) and the confirmation.
 */
export function NewPasswordFields({
    passwordLabel,
    confirmationLabel,
    error,
}: NewPasswordFieldsProps) {
    const { t } = useTranslation('auth');
    const rulesId = useId();
    const [password, setPassword] = useState('');
    const [confirmation, setConfirmation] = useState('');
    const rules = [
        { key: 'rule_length', met: password.length >= MIN_LENGTH },
        {
            key: 'rule_match',
            met: password !== '' && password === confirmation,
        },
    ];

    return (
        <>
            <PasswordInputField
                label={passwordLabel}
                name="password"
                autoComplete="new-password"
                size="lg"
                error={error}
                onChange={setPassword}
                describedBy={rulesId}
            />
            <ul
                id={rulesId}
                aria-label={t('reset.rules_label')}
                className="flex w-full flex-col gap-2"
            >
                {rules.map((rule) => (
                    <li
                        key={rule.key}
                        className={cn(
                            'flex items-center gap-2 text-xs font-medium',
                            rule.met
                                ? 'text-success-subtle-foreground'
                                : 'text-muted-foreground',
                        )}
                    >
                        <Icon
                            icon={
                                rule.met ? CheckmarkCircle02Icon : Clock01Icon
                            }
                            size="sm"
                        />
                        {t(`reset.${rule.key}`)}
                        <span className="sr-only">
                            {t(
                                rule.met
                                    ? 'reset.rule_met'
                                    : 'reset.rule_pending',
                            )}
                        </span>
                    </li>
                ))}
            </ul>
            <PasswordInputField
                label={confirmationLabel}
                name="password_confirmation"
                autoComplete="new-password"
                size="lg"
                onChange={setConfirmation}
            />
        </>
    );
}
