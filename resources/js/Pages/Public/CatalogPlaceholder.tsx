import { Head } from '@inertiajs/react';
import { EmptyState } from '@/Components/EmptyState';
import { useTranslation } from '@/hooks/useTranslation';
import { PublicLayout } from '@/Layouts/PublicLayout';

export default function CatalogPlaceholder() {
    const { t } = useTranslation();

    return (
        <PublicLayout>
            <Head title={t('dashboard.catalog_placeholder_title')} />
            <div className="mx-auto max-w-[1200px] px-6 py-12">
                <EmptyState
                    title={t('dashboard.catalog_placeholder_title')}
                    description={t('dashboard.catalog_placeholder_desc')}
                />
            </div>
        </PublicLayout>
    );
}
