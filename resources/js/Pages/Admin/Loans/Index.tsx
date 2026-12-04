import { FormEvent, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { Badge, BadgeVariant } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { EmptyState } from '@/Components/EmptyState';
import { Input } from '@/Components/Input';
import { Select } from '@/Components/Select';
import { Table, TableColumn } from '@/Components/Table';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { LoanDto, LoanStatus, Paginated } from '@/types';

interface LoansIndexProps {
    loans: Paginated<LoanDto>;
    filters: { search: string; status: string };
    canProcess: boolean;
}

const statusBadgeVariant: Record<LoanStatus, BadgeVariant> = {
    active: 'info',
    partially_returned: 'warning',
    returned: 'positive',
    overdue: 'negative',
    cancelled: 'neutral',
};

export default function LoansIndex({ loans, filters, canProcess }: LoansIndexProps) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);

    const handleFilter = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            '/admin/loans',
            {
                search: search || undefined,
                status: status || undefined,
            },
            { preserveState: true },
        );
    };

    const columns: TableColumn<LoanDto>[] = [
        {
            key: 'loan_code',
            header: t('loans.loan_code'),
            render: (row) => (
                <Link href={`/admin/loans/${row.id}`} className="font-bold text-ink hover:underline">
                    <code>{row.loan_code}</code>
                </Link>
            ),
        },
        {
            key: 'borrower',
            header: t('loans.borrower_name'),
            render: (row) => (
                <div>
                    <p className="font-semibold text-ink">{row.borrower?.name}</p>
                    <p className="text-caption text-mute">{row.borrower?.phone}</p>
                </div>
            ),
        },
        {
            key: 'due_at',
            header: t('loans.due_at'),
            render: (row) => new Date(row.due_at).toLocaleString(),
        },
        {
            key: 'items',
            header: t('loans.items_count'),
            align: 'right',
            render: (row) => row.items_count ?? 0,
        },
        {
            key: 'status',
            header: t('catalog.status'),
            render: (row) => (
                <Badge variant={statusBadgeVariant[row.status]}>
                    {t(`enums.loan_status.${row.status}`)}
                </Badge>
            ),
        },
        {
            key: 'actions',
            header: t('catalog.actions'),
            align: 'right',
            render: (row) => (
                <div className="flex justify-end gap-1.5">
                    {row.whatsapp_url && (
                        <a
                            href={row.whatsapp_url}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center whitespace-nowrap rounded-sm border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 transition hover:bg-emerald-100"
                        >
                            WhatsApp
                        </a>
                    )}
                    <Link
                        href={`/admin/loans/${row.id}`}
                        className="inline-flex items-center whitespace-nowrap rounded-sm border border-zinc-200 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 shadow-xs transition hover:border-zinc-300 hover:bg-zinc-50"
                    >
                        {t('catalog.view')}
                    </Link>
                </div>
            ),
        },
    ];

    return (
        <AppLayout title={t('loans.loans_title')}>
            <Head title={t('loans.loans_title')} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <p className="text-body-md text-body">{t('loans.loans_subtitle')}</p>
                {canProcess && (
                    <Link
                        href="/admin/loans/checkout"
                        className="inline-flex items-center rounded-sm bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-xs transition hover:bg-primary-active"
                    >
                        {t('loans.new_checkout')}
                    </Link>
                )}
            </div>

            <Card tone="content" className="mb-6">
                <form onSubmit={handleFilter} className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <Input
                        placeholder={t('loans.search_loan_placeholder')}
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                    />
                    <Select value={status} onChange={(e) => setStatus(e.target.value)}>
                        <option value="">{t('loans.all_statuses')}</option>
                        <option value="active">{t('enums.loan_status.active')}</option>
                        <option value="partially_returned">{t('enums.loan_status.partially_returned')}</option>
                        <option value="overdue">{t('enums.loan_status.overdue')}</option>
                        <option value="returned">{t('enums.loan_status.returned')}</option>
                    </Select>
                    <Button type="submit" variant="secondary">
                        {t('common.filter')}
                    </Button>
                </form>
            </Card>

            <Card tone="content">
                <Table
                    columns={columns}
                    rows={loans.data}
                    keyExtractor={(row) => row.id}
                    emptyState={
                        <EmptyState
                            title={t('common.empty_title')}
                            description={t('loans.loans_empty')}
                        />
                    }
                />
            </Card>
        </AppLayout>
    );
}
