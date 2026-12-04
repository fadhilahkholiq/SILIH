import { FormEvent, useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Badge } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { EmptyState } from '@/Components/EmptyState';
import { Input } from '@/Components/Input';
import { Modal } from '@/Components/Modal';
import { Table, TableColumn } from '@/Components/Table';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { BorrowerDto, Paginated } from '@/types';

interface BorrowersIndexProps {
    borrowers: Paginated<BorrowerDto>;
    filters: { search: string };
    canManage: boolean;
}

export default function BorrowersIndex({ borrowers, filters, canManage }: BorrowersIndexProps) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<BorrowerDto | null>(null);

    const form = useForm({
        name: '',
        phone: '',
        email: '',
        member_code: '',
        organization_unit: '',
        address: '',
        identity_type: '',
        identity_number: '',
        is_suspended: false,
        suspension_reason: '',
    });

    const handleSearch = (event: FormEvent) => {
        event.preventDefault();
        router.get('/admin/borrowers', { search: search || undefined }, { preserveState: true });
    };

    const openCreate = () => {
        setEditing(null);
        form.reset();
        setModalOpen(true);
    };

    const openEdit = (borrower: BorrowerDto) => {
        setEditing(borrower);
        form.setData({
            name: borrower.name,
            phone: borrower.phone,
            email: borrower.email ?? '',
            member_code: borrower.member_code ?? '',
            organization_unit: borrower.organization_unit ?? '',
            address: borrower.address ?? '',
            identity_type: borrower.identity_type ?? '',
            identity_number: borrower.identity_number ?? '',
            is_suspended: borrower.is_suspended,
            suspension_reason: borrower.suspension_reason ?? '',
        });
        setModalOpen(true);
    };

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        if (editing) {
            form.patch(`/admin/borrowers/${editing.id}`, {
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post('/admin/borrowers', {
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const handleDelete = (borrower: BorrowerDto) => {
        if (!window.confirm(t('loans.confirm_delete_borrower', { name: borrower.name }))) {
            return;
        }
        router.delete(`/admin/borrowers/${borrower.id}`);
    };

    const columns: TableColumn<BorrowerDto>[] = [
        {
            key: 'name',
            header: t('loans.borrower_name'),
            render: (row) => (
                <div>
                    <p className="font-semibold text-ink">{row.name}</p>
                    <p className="text-caption text-mute">
                        {row.member_code ?? t('loans.walk_in_guest')}
                        {row.organization_unit ? ` · ${row.organization_unit}` : ''}
                    </p>
                </div>
            ),
        },
        {
            key: 'phone',
            header: t('loans.borrower_phone'),
            render: (row) => <code>{row.phone}</code>,
        },
        {
            key: 'status',
            header: t('catalog.status'),
            render: (row) => (
                <Badge variant={row.is_suspended ? 'negative' : 'positive'}>
                    {row.is_suspended ? t('loans.suspended') : t('enums.asset_status.active')}
                </Badge>
            ),
        },
        {
            key: 'loans_count',
            header: t('nav.loans'),
            align: 'right',
            render: (row) => row.loans_count ?? 0,
        },
        {
            key: 'actions',
            header: t('catalog.actions'),
            align: 'right',
            render: (row) =>
                canManage ? (
                    <div className="flex justify-end gap-1.5">
                        <Button variant="secondary" size="sm" onClick={() => openEdit(row)}>
                            {t('catalog.edit')}
                        </Button>
                        <Button variant="tertiary" size="sm" onClick={() => handleDelete(row)}>
                            {t('catalog.delete')}
                        </Button>
                    </div>
                ) : (
                    <Badge variant="neutral">{t('common.read_only')}</Badge>
                ),
        },
    ];

    return (
        <AppLayout title={t('loans.borrowers_title')}>
            <Head title={t('loans.borrowers_title')} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <p className="text-body-md text-body">{t('loans.borrowers_subtitle')}</p>
                {canManage && (
                    <Button variant="primary" onClick={openCreate}>
                        {t('loans.add_borrower')}
                    </Button>
                )}
            </div>

            <Card tone="content" className="mb-6">
                <form onSubmit={handleSearch} className="flex flex-col gap-3 sm:flex-row">
                    <div className="flex-1">
                        <Input
                            placeholder={t('loans.search_borrower_placeholder')}
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                        />
                    </div>
                    <Button type="submit" variant="secondary">
                        {t('common.search')}
                    </Button>
                </form>
            </Card>

            <Card tone="content">
                <Table
                    columns={columns}
                    rows={borrowers.data}
                    keyExtractor={(row) => row.id}
                    emptyState={
                        <EmptyState
                            title={t('common.empty_title')}
                            description={t('loans.borrowers_empty')}
                        />
                    }
                />
            </Card>

            <Modal
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                title={editing ? t('loans.edit_borrower') : t('loans.add_borrower')}
                maxWidthClass="max-w-xl"
            >
                <form onSubmit={handleSubmit} className="flex flex-col gap-4">
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Input
                            label={t('loans.borrower_name')}
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            error={form.errors.name}
                            required
                        />
                        <Input
                            label={t('loans.borrower_phone')}
                            value={form.data.phone}
                            onChange={(e) => form.setData('phone', e.target.value)}
                            error={form.errors.phone}
                            placeholder={t('loans.phone_placeholder')}
                            required
                        />
                        <Input
                            label={t('auth.email_label')}
                            type="email"
                            value={form.data.email}
                            onChange={(e) => form.setData('email', e.target.value)}
                            error={form.errors.email}
                        />
                        <Input
                            label={t('loans.organization_unit')}
                            value={form.data.organization_unit}
                            onChange={(e) => form.setData('organization_unit', e.target.value)}
                        />
                        <Input
                            label={t('loans.identity_type')}
                            value={form.data.identity_type}
                            onChange={(e) => form.setData('identity_type', e.target.value)}
                            placeholder={t('loans.identity_type_placeholder')}
                        />
                        <Input
                            label={t('loans.identity_number')}
                            value={form.data.identity_number}
                            onChange={(e) => form.setData('identity_number', e.target.value)}
                        />
                    </div>

                    <Input
                        label={t('catalog.address')}
                        value={form.data.address}
                        onChange={(e) => form.setData('address', e.target.value)}
                    />

                    {editing && (
                        <div className="rounded-md bg-canvas-soft p-3">
                            <label className="inline-flex items-center gap-2 text-body-sm font-semibold text-ink">
                                <input
                                    type="checkbox"
                                    checked={form.data.is_suspended}
                                    onChange={(e) => form.setData('is_suspended', e.target.checked)}
                                    className="h-4 w-4 accent-ink"
                                />
                                <span>{t('loans.suspend_borrower')}</span>
                            </label>
                            {form.data.is_suspended && (
                                <div className="mt-3">
                                    <Input
                                        label={t('loans.suspension_reason')}
                                        value={form.data.suspension_reason}
                                        onChange={(e) => form.setData('suspension_reason', e.target.value)}
                                    />
                                </div>
                            )}
                        </div>
                    )}

                    <div className="flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setModalOpen(false)}>
                            {t('common.cancel')}
                        </Button>
                        <Button type="submit" variant="primary" loading={form.processing}>
                            {t('common.save')}
                        </Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
