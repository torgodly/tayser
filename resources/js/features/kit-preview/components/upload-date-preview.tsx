import { useState } from 'react';
import type { DateRange } from 'react-day-picker';
import { useTranslation } from 'react-i18next';

import { DateRangePicker } from '@/components/date-range-picker';
import { FileDropzone } from '@/components/file-dropzone';
import { FileItem } from '@/components/file-item';
import { Button } from '@/components/ui/button';
import { Calendar, CalendarFooter } from '@/components/ui/calendar';
import { Field, FieldLabel } from '@/components/ui/field';
import {
    PreviewRow,
    PreviewSection,
} from '@/features/kit-preview/components/preview-section';

const MAX_BYTES = 5 * 1024 * 1024;
const ACCEPTED = ['image/jpeg', 'image/png', 'application/pdf'];
const calendarMonth = new Date(2026, 9, 1);
const disabledDays: DateRange = {
    from: new Date(2026, 9, 1),
    to: new Date(2026, 9, 4),
};
const sampleRange: DateRange = {
    from: new Date(2026, 9, 10),
    to: new Date(2026, 9, 17),
};

/** File upload (327:108 Dropzone, 327:139 File Item), Calendar (337:24) and Date Range Field (337:188). */
export function UploadDatePreview() {
    const { t } = useTranslation('kit');
    const [range, setRange] = useState<DateRange | undefined>(sampleRange);

    return (
        <>
            <PreviewSection
                id="upload"
                title={t('sections.upload')}
                figmaNode="327:108 · 327:139"
            >
                <PreviewRow label="dropzone · default · hover · error">
                    <FileDropzone
                        className="w-100"
                        action={t('sample.upload_action')}
                        hint={t('sample.upload_hint')}
                        accept={ACCEPTED}
                        maxSizeBytes={MAX_BYTES}
                        onFilesAccepted={() => undefined}
                    />
                    <FileDropzone
                        className="w-100 bg-brand-subtle [&>svg]:text-border-brand"
                        action={t('sample.upload_action')}
                        hint={t('sample.upload_hint')}
                        accept={ACCEPTED}
                        maxSizeBytes={MAX_BYTES}
                        onFilesAccepted={() => undefined}
                    />
                    <FileDropzone
                        className="w-100"
                        action={t('sample.upload_action')}
                        hint={t('sample.upload_hint')}
                        error={t('sample.upload_error')}
                        onFilesAccepted={() => undefined}
                    />
                </PreviewRow>
                <PreviewRow label="file item · uploading · done · error">
                    <FileItem
                        className="w-100"
                        name={t('sample.file_name')}
                        state="uploading"
                        progress={64}
                        onCancel={() => undefined}
                    />
                    <FileItem
                        className="w-100"
                        name={t('sample.file_name')}
                        state="done"
                        meta={t('sample.file_done')}
                        onRemove={() => undefined}
                    />
                    <FileItem
                        className="w-100"
                        name={t('sample.file_name')}
                        state="error"
                        meta={t('sample.file_error')}
                        onRetry={() => undefined}
                    />
                </PreviewRow>
            </PreviewSection>
            <PreviewSection
                id="calendar"
                title={t('sections.calendar')}
                figmaNode="337:24 · 337:23"
            >
                <div className="w-fit rounded-lg border border-border bg-popover p-4 shadow-lg">
                    <Calendar
                        mode="range"
                        defaultMonth={calendarMonth}
                        selected={sampleRange}
                        disabled={disabledDays}
                        today={new Date(2026, 9, 19)}
                    />
                    <CalendarFooter>
                        <Button size="sm">
                            {t('date_picker.apply', { ns: 'ui' })}
                        </Button>
                        <Button size="sm" variant="ghost">
                            {t('date_picker.clear', { ns: 'ui' })}
                        </Button>
                    </CalendarFooter>
                </div>
            </PreviewSection>
            <PreviewSection
                id="date-picker"
                title={t('sections.date_picker')}
                figmaNode="337:188"
            >
                <Field className="w-75">
                    <FieldLabel htmlFor="kit-date-range">
                        {t('sections.date_picker')}
                    </FieldLabel>
                    <DateRangePicker
                        id="kit-date-range"
                        value={range}
                        onChange={setRange}
                        placeholder={t('sample.date_placeholder')}
                    />
                </Field>
            </PreviewSection>
        </>
    );
}
