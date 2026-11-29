import { LockKeyIcon, ViewIcon, ViewOffIcon } from '@hugeicons/core-free-icons';
import { useState, type ChangeEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Icon } from '@/components/ui/icon';
import {
    InputGroup,
    InputGroupAddon,
    InputGroupButton,
    InputGroupInput,
} from '@/components/ui/input-group';

type PasswordInputFieldProps = {
    label: string;
    name: string;
    autoComplete: 'current-password' | 'new-password';
    /** md (36, sign-in) shows the lock icon at the start; lg (44) is the new-password field. */
    size?: 'default' | 'lg';
    error?: string;
    onChange?: (value: string) => void;
    describedBy?: string;
};

/**
 * A password (Input with the Password add-on, 305:749): the lock-key icon at the start on sign-in, and the view-off
 * toggle at the end that shows or hides what was typed.
 */
export function PasswordInputField({
    label,
    name,
    autoComplete,
    size = 'default',
    error,
    onChange,
    describedBy,
}: PasswordInputFieldProps) {
    const { t } = useTranslation('auth');
    const [visible, setVisible] = useState(false);

    return (
        <Field invalid={error !== undefined}>
            <FieldLabel htmlFor={name}>{label}</FieldLabel>
            <InputGroup size={size}>
                {size === 'default' && (
                    <InputGroupAddon>
                        <Icon icon={LockKeyIcon} />
                    </InputGroupAddon>
                )}
                <InputGroupInput
                    id={name}
                    name={name}
                    type={visible ? 'text' : 'password'}
                    autoComplete={autoComplete}
                    aria-describedby={describedBy}
                    required
                    onChange={(event: ChangeEvent<HTMLInputElement>) =>
                        onChange?.(event.target.value)
                    }
                />
                <InputGroupAddon align="inline-end">
                    <InputGroupButton
                        aria-label={t(
                            visible
                                ? 'fields.hide_password'
                                : 'fields.show_password',
                        )}
                        aria-pressed={visible}
                        onClick={() => setVisible(!visible)}
                    >
                        <Icon
                            icon={visible ? ViewIcon : ViewOffIcon}
                            size={size === 'lg' ? 'md' : 'sm'}
                        />
                    </InputGroupButton>
                </InputGroupAddon>
            </InputGroup>
            {error !== undefined && <FieldError>{error}</FieldError>}
        </Field>
    );
}
