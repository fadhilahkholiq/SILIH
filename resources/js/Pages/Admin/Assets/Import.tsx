import { FormEvent, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import { Badge } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { FileUpload } from '@/Components/FileUpload';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { SharedPageProps } from '@/types';

interface ImportPageProps {
    headers: string[];
    categories: Array<{ id: number; name: string; slug: string }>;
    locations: Array<{ id: number; code: string; name: string }>;
}

export default function AssetImport({ headers, categories, locations }: ImportPageProps) {
    const { t } = useTranslation();
    const { errors } = usePage<SharedPageProps & { errors: Record<string, string | string[]> }>().props;
    const [file, setFile] = useState<File | null>(null);
    const [submitting, setSubmitting] = useState(false);

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        if (!file) {
            return;
        }
        setSubmitting(true);
        router.post(
            '/admin/assets/import',
            { file },
            {
                forceFormData: true,
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const importErrors = Array.isArray(errors.import_errors)
        ? errors.import_errors
        : typeof errors.import_errors === 'string'
          ? [errors.import_errors]
          : [];

    const fileError = typeof errors.file === 'string' ? errors.file : undefined;

    return (
        <AppLayout title={t('catalog.import_title')}>
            <Head title={t('catalog.import_title')} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <p className="text-body-md text-body">{t('catalog.import_subtitle')}</p>
                <a
                    href="/admin/assets/import/template"
                    className="inline-flex items-center rounded-sm border border-zinc-200 bg-white px-4 py-2 text-sm font-medium text-zinc-700 shadow-xs transition hover:border-zinc-300 hover:bg-zinc-50"
                >
                    {t('catalog.download_template')}
                </a>
            </div>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <Card tone="content" className="lg:col-span-2">
                    <form onSubmit={handleSubmit} className="flex flex-col gap-4">
                        <FileUpload
                            label={t('catalog.csv_file_label')}
                            accept=".csv,text/csv"
                            onChange={(e) => setFile(e.target.files?.[0] ?? null)}
                            selectedText={file?.name}
                            error={fileError}
                            required
                        />

                        {importErrors.length > 0 && (
                            <div className="rounded-xl border border-negative bg-negative-bg p-4 text-body-sm text-canvas">
                                <ul className="list-disc pl-5">
                                    {importErrors.map((msg, i) => (
                                        <li key={i}>{msg}</li>
                                    ))}
                                </ul>
                            </div>
                        )}

                        <div className="flex justify-end">
                            <Button type="submit" variant="primary" loading={submitting} disabled={!file}>
                                {submitting ? t('common.loading') : t('catalog.import_submit')}
                            </Button>
                        </div>
                    </form>
                </Card>

                <Card tone="sage">
                    <h2 className="text-body-md font-bold text-ink">{t('catalog.import_columns_title')}</h2>
                    <div className="mt-3 flex flex-wrap gap-1.5">
                        {headers.map((header) => (
                            <Badge key={header} variant="neutral">
                                <code>{header}</code>
                            </Badge>
                        ))}
                    </div>

                    <h3 className="mt-6 text-body-sm font-semibold text-ink">{t('catalog.categories_title')}</h3>
                    <ul className="mt-2 flex flex-col gap-1 text-caption text-body">
                        {categories.map((c) => (
                            <li key={c.id}>
                                <code>{c.slug}</code> — {c.name}
                            </li>
                        ))}
                    </ul>

                    <h3 className="mt-4 text-body-sm font-semibold text-ink">{t('catalog.locations_title')}</h3>
                    <ul className="mt-2 flex flex-col gap-1 text-caption text-body">
                        {locations.map((l) => (
                            <li key={l.id}>
                                <code>{l.code}</code> — {l.name}
                            </li>
                        ))}
                    </ul>
                </Card>
            </div>
        </AppLayout>
    );
}
