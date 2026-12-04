import { FormEvent, useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Badge } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { EmptyState } from '@/Components/EmptyState';
import { Input } from '@/Components/Input';
import { Modal } from '@/Components/Modal';
import { Select } from '@/Components/Select';
import { Table, TableColumn } from '@/Components/Table';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { CategoryDto, LendingPolicyDto } from '@/types';

interface PoliciesIndexProps {
    policies: LendingPolicyDto[];
    categories: Pick<CategoryDto, 'id' | 'name'>[];
    canManage: boolean;
}

export default function PoliciesIndex({ policies, categories, canManage }: PoliciesIndexProps) {
    const { t } = useTranslation();
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<LendingPolicyDto | null>(null);

    const form = useForm({
        category_id: '',
        max_active_items: '5',
        max_loan_days: '7',
        max_renewals: '1',
        grace_period_days: '1',
        auto_suspend_overdue_days: '',
        require_bast: false,
        require_deposit: false,
    });

    const openCreate = () => {
        setEditing(null);
        form.reset();
        setModalOpen(true);
    };

    const openEdit = (p: LendingPolicyDto) => {
        setEditing(p);
        form.setData({
            category_id: p.category_id ? String(p.category_id) : '',
            max_active_items: String(p.max_active_items),
            max_loan_days: String(p.max_loan_days),
            max_renewals: String(p.max_renewals),
            grace_period_days: String(p.grace_period_days),
            auto_suspend_overdue_days: p.auto_suspend_overdue_days ? String(p.auto_suspend_overdue_days) : '',
            require_bast: p.require_bast,
            require_deposit: p.require_deposit,
        });
        setModalOpen(true);
    };

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        const payload = {
            category_id: form.data.category_id ? Number(form.data.category_id) : null,
            max_active_items: Number(form.data.max_active_items),
            max_loan_days: Number(form.data.max_loan_days),
            max_renewals: Number(form.data.max_renewals),
            grace_period_days: Number(form.data.grace_period_days),
            auto_suspend_overdue_days: form.data.auto_suspend_overdue_days
                ? Number(form.data.auto_suspend_overdue_days)
                : null,
            require_bast: form.data.require_bast,
            require_deposit: form.data.require_deposit,
        };

        if (editing) {
            router.patch(`/admin/policies/${editing.id}`, payload, {
                onSuccess: () => setModalOpen(false),
            });
        } else {
            router.post('/admin/policies', payload, {
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const columns: TableColumn<LendingPolicyDto>[] = [
        {
            key: 'scope',
            header: t('policies.scope'),
            render: (row) => (
                <Badge variant={row.category_id ? 'neutral' : 'positive'}>
                    {row.category?.name ?? t('policies.global_default')}
                </Badge>
            ),
        },
        {
            key: 'quota',
            header: t('policies.max_active_items'),
            align: 'right',
            render: (row) => row.max_active_items,
        },
        {
            key: 'days',
            header: t('policies.max_loan_days'),
            align: 'right',
            render: (row) => row.max_loan_days,
        },
        {
            key: 'renewals',
            header: t('policies.max_renewals'),
            align: 'right',
            render: (row) => row.max_renewals,
        },
        {
            key: 'suspend',
            header: t('policies.auto_suspend_overdue_days'),
            align: 'right',
            render: (row) => row.auto_suspend_overdue_days ?? '—',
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
                        {row.category_id !== null && (
                            <Button
                                variant="tertiary"
                                size="sm"
                                onClick={() => router.delete(`/admin/policies/${row.id}`)}
                            >
                                {t('catalog.delete')}
                            </Button>
                        )}
                    </div>
                ) : (
                    <Badge variant="neutral">{t('common.read_only')}</Badge>
                ),
        },
    ];

    return (
        <AppLayout title={t('policies.title')}>
            <Head title={t('policies.title')} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <p className="text-body-md text-body">{t('policies.subtitle')}</p>
                {canManage && (
                    <Button variant="primary" onClick={openCreate}>
                        {t('policies.add_policy')}
                    </Button>
                )}
            </div>

            <Card tone="content">
                <Table
                    columns={columns}
                    rows={policies}
                    keyExtractor={(row) => row.id}
                    emptyState={
                        <EmptyState
                            title={t('common.empty_title')}
                            description={t('policies.empty')}
                        />
                    }
                />
            </Card>

            <Modal
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                title={editing ? t('policies.edit_policy') : t('policies.add_policy')}
            >
                <form onSubmit={handleSubmit} className="flex flex-col gap-4">
                    <Select
                        label={t('policies.scope')}
                        value={form.data.category_id}
                        disabled={editing?.category_id === null}
                        onChange={(e) => form.setData('category_id', e.target.value)}
                    >
                        <option value="">{t('policies.global_default')}</option>
                        {categories.map((c) => (
                            <option key={c.id} value={c.id}>
                                {c.name}
                            </option>
                        ))}
                    </Select>
                    <div className="grid grid-cols-2 gap-4">
                        <Input
                            label={t('policies.max_active_items')}
                            type="number"
                            min={1}
                            value={form.data.max_active_items}
                            onChange={(e) => form.setData('max_active_items', e.target.value)}
                            required
                        />
                        <Input
                            label={t('policies.max_loan_days')}
                            type="number"
                            min={1}
                            value={form.data.max_loan_days}
                            onChange={(e) => form.setData('max_loan_days', e.target.value)}
                            required
                        />
                        <Input
                            label={t('policies.max_renewals')}
                            type="number"
                            min={0}
                            value={form.data.max_renewals}
                            onChange={(e) => form.setData('max_renewals', e.target.value)}
                            required
                        />
                        <Input
                            label={t('policies.grace_period_days')}
                            type="number"
                            min={0}
                            value={form.data.grace_period_days}
                            onChange={(e) => form.setData('grace_period_days', e.target.value)}
                            required
                        />
                    </div>
                    <Input
                        label={t('policies.auto_suspend_overdue_days')}
                        type="number"
                        min={1}
                        value={form.data.auto_suspend_overdue_days}
                        onChange={(e) => form.setData('auto_suspend_overdue_days', e.target.value)}
                    />
                    <div className="flex flex-wrap gap-4">
                        <label className="inline-flex items-center gap-2 text-body-sm font-semibold text-ink">
                            <input
                                type="checkbox"
                                checked={form.data.require_bast}
                                onChange={(e) => form.setData('require_bast', e.target.checked)}
                                className="h-4 w-4 accent-ink"
                            />
                            <span>{t('policies.require_bast')}</span>
                        </label>
                        <label className="inline-flex items-center gap-2 text-body-sm font-semibold text-ink">
                            <input
                                type="checkbox"
                                checked={form.data.require_deposit}
                                onChange={(e) => form.setData('require_deposit', e.target.checked)}
                                className="h-4 w-4 accent-ink"
                            />
                            <span>{t('policies.require_deposit')}</span>
                        </label>
                    </div>
                    <div className="flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setModalOpen(false)}>
                            {t('common.cancel')}
                        </Button>
                        <Button type="submit" variant="primary">
                            {t('common.save')}
                        </Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
