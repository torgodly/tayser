// @vitest-environment jsdom
import { cleanup, fireEvent, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import { FileDropzone } from '@/components/file-dropzone';
import { renderWithProviders } from '@/test/render-with-providers';

afterEach(cleanup);

const MAX = 5 * 1024 * 1024;

function fileOf(name: string, type: string, size: number): File {
    const file = new File(['x'], name, { type });
    Object.defineProperty(file, 'size', { value: size });

    return file;
}

function renderDropzone(props: { error?: string } = {}) {
    const onFilesAccepted = vi.fn();
    const onFilesRejected = vi.fn();
    renderWithProviders(
        <FileDropzone
            action="Upload your ID"
            hint="JPG or PNG up to 5 MB"
            accept={['image/jpeg', 'image/png']}
            maxSizeBytes={MAX}
            onFilesAccepted={onFilesAccepted}
            onFilesRejected={onFilesRejected}
            {...props}
        />,
    );

    return { onFilesAccepted, onFilesRejected };
}

describe('FileDropzone', () => {
    it('accepts a picked file of an allowed type and size', async () => {
        const { onFilesAccepted, onFilesRejected } = renderDropzone();
        const photo = fileOf('id.jpg', 'image/jpeg', 1024);

        await userEvent.upload(screen.getByLabelText(/Upload your ID/), photo);

        expect(onFilesAccepted).toHaveBeenCalledWith([photo]);
        expect(onFilesRejected).not.toHaveBeenCalled();
    });

    it('rejects a dropped file that is too large', () => {
        const { onFilesAccepted, onFilesRejected } = renderDropzone();
        const huge = fileOf('id.png', 'image/png', MAX + 1);
        const zone = document.querySelector('[data-slot=file-dropzone]');

        fireEvent.drop(zone as Element, { dataTransfer: { files: [huge] } });

        expect(onFilesRejected).toHaveBeenCalledWith([
            { file: huge, reason: 'size' },
        ]);
        expect(onFilesAccepted).not.toHaveBeenCalled();
    });

    it('marks the drop target while a file is dragged over it', () => {
        renderDropzone();
        const zone = document.querySelector('[data-slot=file-dropzone]');

        fireEvent.dragOver(zone as Element);

        expect(zone?.hasAttribute('data-dragging')).toBe(true);
    });

    it('shows the error instead of the hint', () => {
        renderDropzone({ error: 'The file is over 5 MB.' });

        expect(screen.getByRole('alert').textContent).toBe(
            'The file is over 5 MB.',
        );
        expect(screen.queryByText('JPG or PNG up to 5 MB')).toBeNull();
    });
});
