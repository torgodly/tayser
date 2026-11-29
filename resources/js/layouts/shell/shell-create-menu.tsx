import { cloneElement, useState, type ReactElement } from 'react';

import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Icon } from '@/components/ui/icon';

import { useShell } from './shell-context';

type ShellCreateMenuProps = {
    /** The «+» or the dashed «إنشاء جديد» button, without its own click handler. */
    trigger: ReactElement<{ onClick?: () => void }>;
    /** The tree's dashed button also opens on the N key. */
    opensOnKey?: boolean;
};

/**
 * «إنشاء جديد» (Sidebar · Tree «+» and dashed button): the portal's create menu when it has one (merchants: «بيع جديد»,
 * «سلّم برمز الاستلام»), else the shell's «قريباً» notice. With `opensOnKey`, the N key opens this menu.
 */
export function ShellCreateMenu({
    trigger,
    opensOnKey = false,
}: ShellCreateMenuProps) {
    const { createActions = [], createNew, createRequest } = useShell();
    const [open, setOpen] = useState(false);
    const [seenRequest, setSeenRequest] = useState(createRequest);

    if (opensOnKey && seenRequest !== createRequest) {
        setSeenRequest(createRequest);
        setOpen(true);
    }

    if (createActions.length === 0) {
        return cloneElement(trigger, { onClick: createNew });
    }

    return (
        <DropdownMenu open={open} onOpenChange={setOpen}>
            <DropdownMenuTrigger render={trigger} />
            <DropdownMenuContent align="start" className="min-w-52">
                {createActions.map((action) => (
                    <DropdownMenuItem
                        key={action.key}
                        onClick={action.onSelect}
                    >
                        <Icon icon={action.icon} />
                        {action.label}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
