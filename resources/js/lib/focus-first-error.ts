/**
 * After a refused submit, moves focus to the first invalid control, or else to the first error message, so keyboard
 * and screen-reader users land on what to fix (QA MW0-17). Waits two frames, so React has rendered the errors even
 * when the response settles outside an event (a `useForm` visit).
 */
export function focusFirstError(root: ParentNode = document): void {
    requestAnimationFrame(() =>
        requestAnimationFrame(() => {
            const control = root.querySelector<HTMLElement>(
                '[aria-invalid="true"]:not([disabled])',
            );

            if (control !== null) {
                control.focus();

                return;
            }

            const message = root.querySelector<HTMLElement>('[role="alert"]');

            if (message !== null) {
                message.tabIndex = -1;
                message.focus();
            }
        }),
    );
}
