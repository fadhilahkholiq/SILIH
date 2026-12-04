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
import { AssetType, LocationDto, LocationMovementDto } from '@/types';

interface SimpleAsset {
    id: number;
    name: string;
    sku: string;
    asset_type: AssetType;
    location_id: number | null;
    units: Array<{ id: number; unit_code: string; location_id: number | null }>;
}

interface LocationsIndexProps {
    locations: LocationDto[];
    assets: SimpleAsset[];
    movements: LocationMovementDto[];
    canManage: boolean;
}

export default function LocationsIndex({
    locations,
    assets,
    movements,
    canManage,
}: LocationsIndexProps) {
    const { t } = useTranslation();
    const [modalOpen, setModalOpen] = useState(false);
    const [moveModalOpen, setMoveModalOpen] = useState(false);
    const [editing, setEditing] = useState<LocationDto | null>(null);

    const form = useForm({
        parent_id: '',
        code: '',
        name: '',
        address: '',
        notes: '',
    });

    const moveForm = useForm({
        asset_id: '',
        asset_unit_id: '',
        to_location_id: '',
        quantity: '1',
        notes: '',
    });

    const selectedAsset = assets.find((a) => String(a.id) === moveForm.data.asset_id);

    const openCreate = () => {
        setEditing(null);
        form.reset();
        setModalOpen(true);
    };

    const openEdit = (loc: LocationDto) => {
        setEditing(loc);
        form.setData({
            parent_id: loc.parent_id ? String(loc.parent_id) : '',
            code: loc.code,
            name: loc.name,
            address: loc.address ?? '',
            notes: loc.notes ?? '',
        });
        setModalOpen(true);
    };

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        const payload = {
            parent_id: form.data.parent_id ? Number(form.data.parent_id) : null,
            code: form.data.code,
            name: form.data.name,
            address: form.data.address || null,
            notes: form.data.notes || null,
        };

        if (editing) {
            router.patch(`/admin/locations/${editing.id}`, payload, {
                onSuccess: () => setModalOpen(false),
            });
        } else {
            router.post('/admin/locations', payload, {
                onSuccess: () => setModalOpen(false),
            });
        }
    };

    const handleMoveSubmit = (event: FormEvent) => {
        event.preventDefault();
        router.post(
            '/admin/locations/move',
            {
                asset_id: Number(moveForm.data.asset_id),
                asset_unit_id: moveForm.data.asset_unit_id ? Number(moveForm.data.asset_unit_id) : null,
                to_location_id: Number(moveForm.data.to_location_id),
                quantity: Number(moveForm.data.quantity) || 1,
                notes: moveForm.data.notes || null,
            },
            {
                onSuccess: () => {
                    moveForm.reset();
                    setMoveModalOpen(false);
                },
            },
        );
    };

    const handleDelete = (loc: LocationDto) => {
        if (!window.confirm(t('catalog.confirm_delete_location', { name: loc.name }))) {
            return;
        }
        router.delete(`/admin/locations/${loc.id}`);
    };

    const columns: TableColumn<LocationDto>[] = [
        {
            key: 'code',
            header: t('catalog.location_code'),
            render: (row) => <code className="font-semibold text-ink">{row.code}</code>,
        },
        {
            key: 'name',
            header: t('catalog.location_name'),
            render: (row) => row.name,
        },
        {
            key: 'parent',
            header: t('catalog.parent_location'),
            render: (row) => (row.parent ? `${row.parent.code} — ${row.parent.name}` : '—'),
        },
        {
            key: 'counts',
            header: t('catalog.assets_count'),
            align: 'right',
            render: (row) => (row.assets_count ?? 0) + (row.asset_units_count ?? 0),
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

    const movementColumns: TableColumn<LocationMovementDto>[] = [
        {
            key: 'asset',
            header: t('catalog.asset_name'),
            render: (row) => (
                <div>
                    <p className="font-semibold text-ink">{row.asset?.name}</p>
                    {row.asset_unit && <p className="text-caption text-mute">{row.asset_unit.unit_code}</p>}
                </div>
            ),
        },
        {
            key: 'from',
            header: t('catalog.from_location'),
            render: (row) => row.from_location?.code ?? '—',
        },
        {
            key: 'to',
            header: t('catalog.to_location'),
            render: (row) => row.to_location?.code ?? '—',
        },
        {
            key: 'moved_by',
            header: t('catalog.moved_by'),
            render: (row) => row.moved_by?.name ?? '—',
        },
        {
            key: 'moved_at',
            header: t('catalog.moved_at'),
            render: (row) => new Date(row.moved_at).toLocaleString(),
        },
    ];

    return (
        <AppLayout title={t('catalog.locations_title')}>
            <Head title={t('catalog.locations_title')} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <p className="text-body-md text-body">{t('catalog.locations_subtitle')}</p>
                {canManage && (
                    <div className="flex flex-wrap gap-3">
                        <Button variant="tertiary" onClick={() => setMoveModalOpen(true)}>
                            {t('catalog.move_location')}
                        </Button>
                        <Button variant="primary" onClick={openCreate}>
                            {t('catalog.add_location')}
                        </Button>
                    </div>
                )}
            </div>

            <Card tone="content">
                <Table
                    columns={columns}
                    rows={locations}
                    keyExtractor={(row) => row.id}
                    emptyState={
                        <EmptyState
                            title={t('common.empty_title')}
                            description={t('catalog.locations_empty')}
                        />
                    }
                />
            </Card>

            <Card tone="content" className="mt-6">
                <h2 className="mb-4 text-display-xs font-semibold text-ink">
                    {t('catalog.movement_history')}
                </h2>
                <Table
                    columns={movementColumns}
                    rows={movements}
                    keyExtractor={(row) => row.id}
                    emptyState={
                        <EmptyState
                            title={t('common.empty_title')}
                            description={t('catalog.movements_empty')}
                        />
                    }
                />
            </Card>

            <Modal
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                title={editing ? t('catalog.edit_location') : t('catalog.add_location')}
            >
                <form onSubmit={handleSubmit} className="flex flex-col gap-4">
                    <Input
                        label={t('catalog.location_code')}
                        value={form.data.code}
                        onChange={(e) => form.setData('code', e.target.value)}
                        required
                    />
                    <Input
                        label={t('catalog.location_name')}
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                        required
                    />
                    <Select
                        label={t('catalog.parent_location')}
                        value={form.data.parent_id}
                        onChange={(e) => form.setData('parent_id', e.target.value)}
                    >
                        <option value="">{t('catalog.no_parent')}</option>
                        {locations
                            .filter((l) => l.id !== editing?.id)
                            .map((l) => (
                                <option key={l.id} value={l.id}>
                                    {l.code} — {l.name}
                                </option>
                            ))}
                    </Select>
                    <Input
                        label={t('catalog.address')}
                        value={form.data.address}
                        onChange={(e) => form.setData('address', e.target.value)}
                    />
                    <Input
                        label={t('catalog.notes')}
                        value={form.data.notes}
                        onChange={(e) => form.setData('notes', e.target.value)}
                    />

                    <div className="mt-2 flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setModalOpen(false)}>
                            {t('common.cancel')}
                        </Button>
                        <Button type="submit" variant="primary">
                            {t('common.save')}
                        </Button>
                    </div>
                </form>
            </Modal>

            <Modal
                open={moveModalOpen}
                onClose={() => setMoveModalOpen(false)}
                title={t('catalog.move_location')}
            >
                <form onSubmit={handleMoveSubmit} className="flex flex-col gap-4">
                    <Select
                        label={t('catalog.asset_name')}
                        value={moveForm.data.asset_id}
                        onChange={(e) =>
                            moveForm.setData({ ...moveForm.data, asset_id: e.target.value, asset_unit_id: '' })
                        }
                        required
                    >
                        <option value="">{t('catalog.select_option')}</option>
                        {assets.map((asset) => (
                            <option key={asset.id} value={asset.id}>
                                {asset.sku} — {asset.name}
                            </option>
                        ))}
                    </Select>

                    {selectedAsset && selectedAsset.units.length > 0 && (
                        <Select
                            label={t('catalog.unit_optional')}
                            value={moveForm.data.asset_unit_id}
                            onChange={(e) => moveForm.setData('asset_unit_id', e.target.value)}
                        >
                            <option value="">{t('catalog.entire_asset')}</option>
                            {selectedAsset.units.map((u) => (
                                <option key={u.id} value={u.id}>
                                    {u.unit_code}
                                </option>
                            ))}
                        </Select>
                    )}

                    <Select
                        label={t('catalog.to_location')}
                        value={moveForm.data.to_location_id}
                        onChange={(e) => moveForm.setData('to_location_id', e.target.value)}
                        required
                    >
                        <option value="">{t('catalog.select_option')}</option>
                        {locations.map((l) => (
                            <option key={l.id} value={l.id}>
                                {l.code} — {l.name}
                            </option>
                        ))}
                    </Select>

                    <Input
                        label={t('catalog.notes')}
                        value={moveForm.data.notes}
                        onChange={(e) => moveForm.setData('notes', e.target.value)}
                    />

                    <div className="mt-2 flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setMoveModalOpen(false)}>
                            {t('common.cancel')}
                        </Button>
                        <Button type="submit" variant="primary">
                            {t('common.confirm')}
                        </Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
