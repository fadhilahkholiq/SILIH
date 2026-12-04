import { FormEvent, useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Badge } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { CustomFieldsEditor } from '@/Components/CustomFieldsEditor';
import { EmptyState } from '@/Components/EmptyState';
import { Input } from '@/Components/Input';
import { Modal } from '@/Components/Modal';
import { Select } from '@/Components/Select';
import { Table, TableColumn } from '@/Components/Table';
import { QrCodeSvg } from '@/Features/PrintLabels/QrCodeSvg';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { AssetDto, AssetUnitDto, LocationDto, UnitCondition, UnitStatus } from '@/types';

interface AssetShowProps {
    asset: AssetDto;
    locations: Pick<LocationDto, 'id' | 'code' | 'name'>[];
    canManage: boolean;
}

export default function AssetShow({ asset, locations, canManage }: AssetShowProps) {
    const { t } = useTranslation();
    const [unitModalOpen, setUnitModalOpen] = useState(false);
    const [editingUnit, setEditingUnit] = useState<AssetUnitDto | null>(null);
    const [stockModalOpen, setStockModalOpen] = useState(false);

    const unitForm = useForm({
        unit_code: '',
        serial_number: '',
        location_id: asset.location_id ? String(asset.location_id) : '',
        condition: 'good' as UnitCondition,
        status: 'available' as UnitStatus,
        acquired_at: '',
        notes: '',
        custom_attributes: {} as Record<string, string | number | boolean | null>,
    });

    const stockForm = useForm({
        delta: '1',
        reason: '',
    });

    const openCreateUnit = () => {
        setEditingUnit(null);
        unitForm.setData({
            unit_code: '',
            serial_number: '',
            location_id: asset.location_id ? String(asset.location_id) : '',
            condition: 'good',
            status: 'available',
            acquired_at: '',
            notes: '',
            custom_attributes: {},
        });
        setUnitModalOpen(true);
    };

    const openEditUnit = (unit: AssetUnitDto) => {
        setEditingUnit(unit);
        unitForm.setData({
            unit_code: unit.unit_code,
            serial_number: unit.serial_number ?? '',
            location_id: unit.location_id ? String(unit.location_id) : '',
            condition: unit.condition,
            status: unit.status,
            acquired_at: unit.acquired_at ? unit.acquired_at.slice(0, 10) : '',
            notes: unit.notes ?? '',
            custom_attributes: unit.custom_attributes ?? {},
        });
        setUnitModalOpen(true);
    };

    const handleUnitSubmit = (event: FormEvent) => {
        event.preventDefault();
        const payload = {
            ...unitForm.data,
            location_id: unitForm.data.location_id ? Number(unitForm.data.location_id) : null,
            acquired_at: unitForm.data.acquired_at || null,
        };

        if (editingUnit) {
            router.patch(`/admin/assets/${asset.id}/units/${editingUnit.id}`, payload, {
                onSuccess: () => setUnitModalOpen(false),
            });
        } else {
            router.post(`/admin/assets/${asset.id}/units`, payload, {
                onSuccess: () => setUnitModalOpen(false),
            });
        }
    };

    const handleDeleteUnit = (unit: AssetUnitDto) => {
        if (!window.confirm(t('catalog.confirm_delete_unit', { code: unit.unit_code }))) {
            return;
        }
        router.delete(`/admin/assets/${asset.id}/units/${unit.id}`);
    };

    const handleStockSubmit = (event: FormEvent) => {
        event.preventDefault();
        router.post(
            `/admin/assets/${asset.id}/adjust-stock`,
            {
                delta: Number(stockForm.data.delta),
                reason: stockForm.data.reason || null,
            },
            {
                onSuccess: () => {
                    stockForm.reset();
                    setStockModalOpen(false);
                },
            },
        );
    };

    const unitColumns: TableColumn<AssetUnitDto>[] = [
        {
            key: 'unit_code',
            header: t('catalog.unit_code'),
            render: (row) => (
                <div>
                    <code className="font-semibold text-ink">{row.unit_code}</code>
                    {row.serial_number && (
                        <p className="text-caption text-mute">SN: {row.serial_number}</p>
                    )}
                </div>
            ),
        },
        {
            key: 'location',
            header: t('catalog.location_name'),
            render: (row) => row.location?.code ?? '—',
        },
        {
            key: 'condition',
            header: t('catalog.condition'),
            render: (row) => <Badge variant="neutral">{t(`enums.unit_condition.${row.condition}`)}</Badge>,
        },
        {
            key: 'status',
            header: t('catalog.status'),
            render: (row) => (
                <Badge variant={row.status === 'available' ? 'positive' : 'warning'}>
                    {t(`enums.unit_status.${row.status}`)}
                </Badge>
            ),
        },
        {
            key: 'actions',
            header: t('catalog.actions'),
            align: 'right',
            render: (row) => (
                <div className="flex justify-end gap-1.5">
                    <Link
                        href={`/item/${row.qr_token}`}
                        className="inline-flex items-center whitespace-nowrap rounded-sm border border-zinc-200 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 shadow-xs transition hover:border-zinc-300 hover:bg-zinc-50"
                    >
                        QR
                    </Link>
                    {canManage && (
                        <>
                            <Button
                                variant="secondary"
                                size="sm"
                                onClick={() => openEditUnit(row)}
                            >
                                {t('catalog.edit')}
                            </Button>
                            <Button
                                variant="tertiary"
                                size="sm"
                                onClick={() => handleDeleteUnit(row)}
                            >
                                {t('catalog.delete')}
                            </Button>
                        </>
                    )}
                </div>
            ),
        },
    ];

    const qrUrl = typeof window !== 'undefined' ? `${window.location.origin}/item/${asset.qr_token}` : `/item/${asset.qr_token}`;

    return (
        <AppLayout title={asset.name}>
            <Head title={asset.name} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div className="flex items-center gap-3">
                    <Badge variant="neutral">{t(`enums.asset_type.${asset.asset_type}`)}</Badge>
                    <Badge variant={asset.available_quantity > 0 ? 'positive' : 'warning'}>
                        {asset.available_quantity} / {asset.total_quantity}
                    </Badge>
                    <code className="text-body-sm text-body">{asset.sku}</code>
                </div>

                <div className="flex flex-wrap gap-2">
                    <Link
                        href={`/admin/assets/print-qr?asset_ids=${asset.id}`}
                        className="inline-flex items-center rounded-sm border border-zinc-200 bg-white px-3.5 py-2 text-sm font-medium text-zinc-700 shadow-xs transition hover:border-zinc-300 hover:bg-zinc-50"
                    >
                        {t('catalog.print_qr_labels')}
                    </Link>
                    <Link
                        href={`/item/${asset.qr_token}`}
                        className="inline-flex items-center rounded-sm border border-zinc-200 bg-zinc-50 px-3.5 py-2 text-sm font-medium text-zinc-700 transition hover:border-zinc-300 hover:bg-zinc-100"
                    >
                        {t('catalog.public_qr_page')}
                    </Link>
                    {canManage && asset.asset_type === 'bulk' && (
                        <Button variant="secondary" onClick={() => setStockModalOpen(true)}>
                            {t('catalog.adjust_stock')}
                        </Button>
                    )}
                    {canManage && (
                        <Link
                            href={`/admin/assets/${asset.id}/edit`}
                            className="inline-flex items-center rounded-sm bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-xs transition hover:bg-primary-active"
                        >
                            {t('catalog.edit')}
                        </Link>
                    )}
                </div>
            </div>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <Card tone="content" className="lg:col-span-2">
                    <div className="flex flex-col gap-6 sm:flex-row">
                        {asset.image_url && (
                            <img
                                src={asset.image_url}
                                alt={asset.name}
                                className="h-36 w-36 shrink-0 rounded-lg border border-canvas-soft object-cover"
                            />
                        )}
                        <div className="flex-1">
                            <p className="text-body-sm text-mute">{asset.category?.name}</p>
                            <h2 className="text-display-xs font-bold text-ink">{asset.name}</h2>
                            {asset.description && (
                                <p className="mt-2 text-body-md text-body">{asset.description}</p>
                            )}
                            {asset.usage_guide && (
                                <div className="mt-4 rounded-md bg-canvas-soft p-3 text-body-sm text-ink">
                                    <strong>{t('catalog.usage_guide')}:</strong> {asset.usage_guide}
                                </div>
                            )}
                        </div>
                    </div>

                    {asset.custom_attributes && Object.keys(asset.custom_attributes).length > 0 && (
                        <div className="mt-6 border-t border-canvas-soft pt-4">
                            <h3 className="mb-3 text-body-sm font-semibold uppercase tracking-wider text-body">
                                {t('catalog.custom_attributes_title')}
                            </h3>
                            <dl className="grid grid-cols-2 gap-3 text-body-sm sm:grid-cols-3">
                                {Object.entries(asset.custom_attributes).map(([key, val]) => (
                                    <div key={key} className="rounded-md bg-canvas-soft/60 p-3">
                                        <dt className="text-caption text-mute">{key}</dt>
                                        <dd className="font-semibold text-ink">{String(val)}</dd>
                                    </div>
                                ))}
                            </dl>
                        </div>
                    )}
                </Card>

                <Card tone="content" className="flex flex-col items-center justify-center text-center">
                    <QrCodeSvg value={qrUrl} size={156} />
                    <code className="mt-3 text-body-sm font-bold text-ink">{asset.sku}</code>
                    <p className="mt-1 text-caption text-mute">
                        {asset.location ? `${asset.location.code} — ${asset.location.name}` : '—'}
                    </p>
                </Card>
            </div>

            {asset.asset_type === 'serialized' && (
                <Card tone="content" className="mt-6">
                    <div className="mb-4 flex items-center justify-between">
                        <h2 className="text-display-xs font-semibold text-ink">{t('catalog.units_title')}</h2>
                        {canManage && (
                            <Button variant="primary" className="py-2 text-body-sm" onClick={openCreateUnit}>
                                {t('catalog.add_unit')}
                            </Button>
                        )}
                    </div>
                    <Table
                        columns={unitColumns}
                        rows={asset.units ?? []}
                        keyExtractor={(row) => row.id}
                        emptyState={
                            <EmptyState
                                title={t('common.empty_title')}
                                description={t('catalog.units_empty')}
                            />
                        }
                    />
                </Card>
            )}

            {asset.asset_type === 'kit' && (
                <Card tone="content" className="mt-6">
                    <h2 className="mb-4 text-display-xs font-semibold text-ink">
                        {t('catalog.kit_components')}
                    </h2>
                    <div className="divide-y divide-canvas-soft rounded-md border border-canvas-soft">
                        {(asset.kit_items ?? []).map((item, idx) => (
                            <div key={idx} className="flex items-center justify-between px-4 py-3 text-body-sm">
                                <div>
                                    <p className="font-semibold text-ink">{item.component_asset?.name}</p>
                                    <p className="text-caption text-mute">
                                        {item.component_asset?.sku}
                                        {item.component_unit ? ` · ${item.component_unit.unit_code}` : ''}
                                    </p>
                                </div>
                                <Badge variant="neutral">× {item.quantity}</Badge>
                            </div>
                        ))}
                    </div>
                </Card>
            )}

            <Modal
                open={unitModalOpen}
                onClose={() => setUnitModalOpen(false)}
                title={editingUnit ? t('catalog.edit_unit') : t('catalog.add_unit')}
                maxWidthClass="max-w-xl"
            >
                <form onSubmit={handleUnitSubmit} className="flex flex-col gap-4">
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Input
                            label={t('catalog.unit_code')}
                            value={unitForm.data.unit_code}
                            onChange={(e) => unitForm.setData('unit_code', e.target.value)}
                            placeholder={t('catalog.unit_code_auto_hint')}
                            required={Boolean(editingUnit)}
                        />
                        <Input
                            label={t('catalog.serial_number')}
                            value={unitForm.data.serial_number}
                            onChange={(e) => unitForm.setData('serial_number', e.target.value)}
                        />
                        <Select
                            label={t('catalog.location_name')}
                            value={unitForm.data.location_id}
                            onChange={(e) => unitForm.setData('location_id', e.target.value)}
                        >
                            <option value="">{t('catalog.no_location')}</option>
                            {locations.map((l) => (
                                <option key={l.id} value={l.id}>
                                    {l.code} — {l.name}
                                </option>
                            ))}
                        </Select>
                        <Input
                            label={t('catalog.acquired_at')}
                            type="date"
                            value={unitForm.data.acquired_at}
                            onChange={(e) => unitForm.setData('acquired_at', e.target.value)}
                        />
                        <Select
                            label={t('catalog.condition')}
                            value={unitForm.data.condition}
                            onChange={(e) => unitForm.setData('condition', e.target.value as UnitCondition)}
                            options={[
                                { value: 'good', label: t('enums.unit_condition.good') },
                                { value: 'fair', label: t('enums.unit_condition.fair') },
                                { value: 'needs_repair', label: t('enums.unit_condition.needs_repair') },
                                { value: 'damaged', label: t('enums.unit_condition.damaged') },
                                { value: 'lost', label: t('enums.unit_condition.lost') },
                            ]}
                        />
                        <Select
                            label={t('catalog.status')}
                            value={unitForm.data.status}
                            onChange={(e) => unitForm.setData('status', e.target.value as UnitStatus)}
                            options={[
                                { value: 'available', label: t('enums.unit_status.available') },
                                { value: 'loaned', label: t('enums.unit_status.loaned') },
                                { value: 'reserved', label: t('enums.unit_status.reserved') },
                                { value: 'maintenance', label: t('enums.unit_status.maintenance') },
                                { value: 'retired', label: t('enums.unit_status.retired') },
                            ]}
                        />
                    </div>

                    <CustomFieldsEditor
                        schema={asset.category?.custom_field_schema}
                        values={unitForm.data.custom_attributes}
                        onChange={(next) => unitForm.setData('custom_attributes', next)}
                        requireMandatory={false}
                    />

                    <Input
                        label={t('catalog.notes')}
                        value={unitForm.data.notes}
                        onChange={(e) => unitForm.setData('notes', e.target.value)}
                    />

                    <div className="flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setUnitModalOpen(false)}>
                            {t('common.cancel')}
                        </Button>
                        <Button type="submit" variant="primary">
                            {t('common.save')}
                        </Button>
                    </div>
                </form>
            </Modal>

            <Modal
                open={stockModalOpen}
                onClose={() => setStockModalOpen(false)}
                title={t('catalog.adjust_stock')}
            >
                <form onSubmit={handleStockSubmit} className="flex flex-col gap-4">
                    <Input
                        label={t('catalog.stock_delta')}
                        type="number"
                        value={stockForm.data.delta}
                        onChange={(e) => stockForm.setData('delta', e.target.value)}
                        required
                    />
                    <Input
                        label={t('catalog.notes')}
                        value={stockForm.data.reason}
                        onChange={(e) => stockForm.setData('reason', e.target.value)}
                    />
                    <div className="flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setStockModalOpen(false)}>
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
