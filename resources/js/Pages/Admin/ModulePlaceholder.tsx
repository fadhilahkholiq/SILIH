import { Head } from '@inertiajs/react';
import { EmptyState } from '@/Components/EmptyState';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';

interface ModulePlaceholderProps {
    moduleKey: 'reservations' | 'maintenance';
}

export default function ModulePlaceholder({ moduleKey }: ModulePlaceholderProps) {
    const { t } = useTranslation();

    const title = t(`dashboard.module_${moduleKey}_title`);
    const description = t(`dashboard.module_${moduleKey}_desc`);

    return (
        <AppLayout title={title}>
            <Head title={title} />
            <EmptyState title={title} description={description} />
        </AppLayout>
    );
}
