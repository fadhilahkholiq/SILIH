import { FormEvent, useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Badge } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { Input } from '@/Components/Input';
import { Modal } from '@/Components/Modal';
import { Select } from '@/Components/Select';
import { Table, TableColumn } from '@/Components/Table';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { AdminUserDto, UserRole } from '@/types';

interface UsersIndexProps {
    users: AdminUserDto[];
    roles: UserRole[];
}

export default function UsersIndex({ users, roles }: UsersIndexProps) {
    const { t } = useTranslation();
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<AdminUserDto | null>(null);

    const form = useForm({
        name: '',
        email: '',
        phone: '',
        password: '',
        is_active: true,
        role: 'operator' as UserRole,
    });

    const openCreate = () => {
        setEditing(null);
        form.setData({
            name: '',
            email: '',
            phone: '',
            password: '',
            is_active: true,
            role: 'operator',
        });
        setModalOpen(true);
    };

    const openEdit = (user: AdminUserDto) => {
        setEditing(user);
        form.setData({
            name: user.name,
            email: user.email,
            phone: user.phone ?? '',
            password: '',
            is_active: user.is_active,
            role: user.roles[0] ?? 'member',
        });
        setModalOpen(true);
    };

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (editing) {
            router.patch(`/admin/users/${editing.id}`, form.data, {
                onSuccess: () => setModalOpen(false),
            });
        } else {
            router.post('/admin/users', form.data, {
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const columns: TableColumn<AdminUserDto>[] = [
        {
            key: 'name',
            header: t('settings.user_name'),
            render: (row) => (
                <div>
                    <p className="font-semibold text-ink">{row.name}</p>
                    <p className="text-caption text-mute">{row.email}</p>
                </div>
            ),
        },
        {
            key: 'role',
            header: t('settings.user_role'),
            render: (row) => (
                <Badge variant="positive">
                    {row.roles[0] ? t(`enums.user_role.${row.roles[0]}`) : '—'}
                </Badge>
            ),
        },
        {
            key: 'status',
            header: t('catalog.status'),
            render: (row) => (
                <Badge variant={row.is_active ? 'positive' : 'negative'}>
                    {row.is_active ? t('common.enabled') : t('common.disabled')}
                </Badge>
            ),
        },
        {
            key: 'actions',
            header: t('catalog.actions'),
            align: 'right',
            render: (row) => (
                <Button variant="secondary" size="sm" onClick={() => openEdit(row)}>
                    {t('catalog.edit')}
                </Button>
            ),
        },
    ];

    return (
        <AppLayout title={t('settings.users_title')}>
            <Head title={t('settings.users_title')} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <p className="text-body-md text-body">{t('settings.users_subtitle')}</p>
                <Button variant="primary" onClick={openCreate}>
                    {t('settings.add_user')}
                </Button>
            </div>

            <Card tone="content">
                <Table columns={columns} rows={users} keyExtractor={(row) => row.id} />
            </Card>

            <Modal
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                title={editing ? t('settings.edit_user') : t('settings.add_user')}
            >
                <form onSubmit={handleSubmit} className="flex flex-col gap-4">
                    <Input
                        label={t('settings.user_name')}
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                        required
                    />
                    <Input
                        label={t('auth.email_label')}
                        type="email"
                        value={form.data.email}
                        onChange={(e) => form.setData('email', e.target.value)}
                        required
                    />
                    <Input
                        label={t('loans.borrower_phone')}
                        value={form.data.phone}
                        onChange={(e) => form.setData('phone', e.target.value)}
                    />
                    <Select
                        label={t('settings.user_role')}
                        value={form.data.role}
                        onChange={(e) => form.setData('role', e.target.value as UserRole)}
                        options={roles.map((r) => ({ value: r, label: t(`enums.user_role.${r}`) }))}
                    />
                    <Input
                        label={t('auth.password_label')}
                        type="password"
                        value={form.data.password}
                        onChange={(e) => form.setData('password', e.target.value)}
                        required={!editing}
                    />
                    <label className="inline-flex items-center gap-2 text-body-sm font-semibold text-ink">
                        <input
                            type="checkbox"
                            checked={form.data.is_active}
                            onChange={(e) => form.setData('is_active', e.target.checked)}
                            className="h-4 w-4 accent-ink"
                        />
                        <span>{t('common.enabled')}</span>
                    </label>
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
