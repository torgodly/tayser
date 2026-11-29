// @vitest-environment jsdom
import { cleanup, fireEvent, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { FileDropzone } from '@/components/file-dropzone';
import { describedText } from '@/test/described-text';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(cleanup);

const MAX = 5 * 1024 * 1024;

function fileOf(name: string, type: string, size: number): File {
    const file = new File(['x'], name, { type });
    Object.defineProperty(file, 'size', { value: size });

    return file;
}

type DropzoneOptions = {
    error?: string;
    accept?: string[];
    disabled?: boolean;
};

function renderDropzone({
    error,
    accept = ['image/jpeg', 'image/png'],
    disabled = false,
}: DropzoneOptions = {}) {
    const onFilesAccepted = vi.fn();
    const onFilesRejected = vi.fn();
    renderWithProviders(
        <FileDropzone
            action="Upload your ID"
            hint="JPG or PNG up to 5 MB"
            accept={accept}
            maxSizeBytes={MAX}
            disabled={disabled}
            error={error}
            onFilesAccepted={onFilesAccepted}
            onFilesRejected={onFilesRejected}
        />,
    );

    return { onFilesAccepted, onFilesRejected };
}

function fileInput(): HTMLInputElement {
    return screen.getByLabelText<HTMLInputElement>(/Upload your ID/);
}

function drop(files: File[]): Event {
    const zone = document.querySelector('[data-slot=file-dropzone]');
    const event = new Event('drop', { bubbles: true, cancelable: true });
    Object.defineProperty(event, 'dataTransfer', { value: { files } });
    fireEvent(zone as Element, event);

    return event;
}

describe('FileDropzone', () => {
    it('accepts a picked file of an allowed type and size', async () => {
        const { onFilesAccepted, onFilesRejected } = renderDropzone();
        const photo = fileOf('id.jpg', 'image/jpeg', 1024);

        await userEvent.upload(fileInput(), photo);

        expect(onFilesAccepted).toHaveBeenCalledWith([photo]);
        expect(onFilesRejected).not.toHaveBeenCalled();
    });

    it('rejects a dropped file that is too large and says so', () => {
        const { onFilesAccepted, onFilesRejected } = renderDropzone();
        const huge = fileOf('id.png', 'image/png', MAX + 1);

        drop([huge]);

        expect(onFilesRejected).toHaveBeenCalledWith([
            { file: huge, reason: 'size' },
        ]);
        expect(onFilesAccepted).not.toHaveBeenCalled();
        expect(describedText(fileInput())).toBe(
            'The file is larger than 5 MB.',
        );
        expect(fileInput().getAttribute('aria-invalid')).toBe('true');
    });

    it('shows a type error for a file of another type', () => {
        renderDropzone();

        drop([fileOf('notes.txt', 'text/plain', 10)]);

        expect(describedText(fileInput())).toBe(
            "This file type isn't supported.",
        );
    });

    it('matches wildcard types and extensions in accept', () => {
        const { onFilesAccepted, onFilesRejected } = renderDropzone({
            accept: ['image/*', '.pdf'],
        });
        const scan = fileOf('scan.PDF', '', 10);
        const photo = fileOf('id.webp', 'image/webp', 10);

        drop([scan]);
        drop([photo]);

        expect(onFilesAccepted).toHaveBeenNthCalledWith(1, [scan]);
        expect(onFilesAccepted).toHaveBeenNthCalledWith(2, [photo]);
        expect(onFilesRejected).not.toHaveBeenCalled();
    });

    it('opens the file picker with Space', async () => {
        renderDropzone();
        const input = fileInput();
        const click = vi.spyOn(input, 'click');

        input.focus();
        await userEvent.keyboard(' ');

        expect(click).toHaveBeenCalled();
    });

    it('swallows a drop while disabled instead of opening the file', () => {
        const { onFilesAccepted } = renderDropzone({ disabled: true });

        const event = drop([fileOf('id.png', 'image/png', 10)]);

        expect(event.defaultPrevented).toBe(true);
        expect(onFilesAccepted).not.toHaveBeenCalled();
    });

    it('marks the drop target while a file is dragged over it', () => {
        renderDropzone();
        const zone = document.querySelector('[data-slot=file-dropzone]');

        fireEvent.dragOver(zone as Element, {
            dataTransfer: { dropEffect: 'none' },
        });

        expect(zone?.hasAttribute('data-dragging')).toBe(true);
    });

    it('shows a given error instead of the hint', () => {
        renderDropzone({ error: 'The server could not read the file.' });

        expect(describedText(fileInput())).toBe(
            'The server could not read the file.',
        );
        expect(screen.queryByText('JPG or PNG up to 5 MB')).toBeNull();
    });
});
