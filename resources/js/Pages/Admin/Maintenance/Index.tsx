import { FormEvent, useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Badge, BadgeVariant } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { EmptyState } from '@/Components/EmptyState';
import { Input } from '@/Components/Input';
import { Modal } from '@/Components/Modal';
import { Select } from '@/Components/Select';
import { Table, TableColumn } from '@/Components/Table';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import {
    AssetType,
    IncidentReportDto,
    IncidentResolution,
    IncidentSeverity,
    MaintenanceDto,
    MaintenanceStatus,
    MaintenanceType,
} from '@/types';

interface MaintenanceAssetOption {
    id: number;
    name: string;
    sku: string;
    asset_type: AssetType;
    units: Array<{ id: number; unit_code: string; status: string }>;
}

interface MaintenanceIndexProps {
    maintenances: MaintenanceDto[];
    incidents: IncidentReportDto[];
    assets: MaintenanceAssetOption[];
    canManage: boolean;
}

const maintVariant: Record<MaintenanceStatus, BadgeVariant> = {
    scheduled: 'info',
    in_progress: 'warning',
    completed: 'positive',
    cancelled: 'neutral',
};

export default function MaintenanceIndex({
    maintenances,
    incidents,
    assets,
    canManage,
}: MaintenanceIndexProps) {
    const { t } = useTranslation();
    const [maintModalOpen, setMaintModalOpen] = useState(false);
    const [completeTarget, setCompleteTarget] = useState<MaintenanceDto | null>(null);
    const [incidentModalOpen, setIncidentModalOpen] = useState(false);
    const [resolveTarget, setResolveTarget] = useState<IncidentReportDto | null>(null);

    const maintForm = useForm({
        asset_id: assets[0]?.id ? String(assets[0].id) : '',
        asset_unit_id: '',
        quantity: '1',
        type: 'corrective' as MaintenanceType,
        description: '',
        vendor_name: '',
        cost: '0',
        scheduled_at: '',
        next_maintenance_at: '',
        start_immediately: true,
    });

    const completeForm = useForm({
        vendor_name: '',
        cost: '0',
        next_maintenance_at: '',
        unit_condition: 'good',
    });

    const incidentForm = useForm({
        asset_id: assets[0]?.id ? String(assets[0].id) : '',
        asset_unit_id: '',
        severity: 'minor_damage' as IncidentSeverity,
        description: '',
    });

    const resolveForm = useForm({
        resolution: 'repaired' as IncidentResolution,
        resolution_notes: '',
    });

    const selectedMaintAsset = assets.find((a) => String(a.id) === maintForm.data.asset_id);
    const selectedIncidentAsset = assets.find((a) => String(a.id) === incidentForm.data.asset_id);

    const submitMaint = (e: FormEvent) => {
        e.preventDefault();
        router.post(
            '/admin/maintenance',
            {
                ...maintForm.data,
                asset_id: Number(maintForm.data.asset_id),
                asset_unit_id: maintForm.data.asset_unit_id ? Number(maintForm.data.asset_unit_id) : null,
                quantity: Number(maintForm.data.quantity) || 1,
                cost: Number(maintForm.data.cost) || 0,
                scheduled_at: maintForm.data.scheduled_at || null,
                next_maintenance_at: maintForm.data.next_maintenance_at || null,
            },
            {
                onSuccess: () => {
                    maintForm.reset('description', 'vendor_name');
                    setMaintModalOpen(false);
                },
            },
        );
    };

    const submitComplete = (e: FormEvent) => {
        e.preventDefault();
        if (!completeTarget) {
            return;
        }
        router.post(
            `/admin/maintenance/${completeTarget.id}/complete`,
            {
                vendor_name: completeForm.data.vendor_name || null,
                cost: Number(completeForm.data.cost) || 0,
                next_maintenance_at: completeForm.data.next_maintenance_at || null,
                unit_condition: completeForm.data.unit_condition,
            },
            { onSuccess: () => setCompleteTarget(null) },
        );
    };

    const submitIncident = (e: FormEvent) => {
        e.preventDefault();
        router.post(
            '/admin/incidents',
            {
                ...incidentForm.data,
                asset_id: Number(incidentForm.data.asset_id),
                asset_unit_id: incidentForm.data.asset_unit_id ? Number(incidentForm.data.asset_unit_id) : null,
            },
            {
                onSuccess: () => {
                    incidentForm.reset('description');
                    setIncidentModalOpen(false);
                },
            },
        );
    };

    const submitResolve = (e: FormEvent) => {
        e.preventDefault();
        if (!resolveTarget) {
            return;
        }
        router.post(
            `/admin/incidents/${resolveTarget.id}/resolve`,
            resolveForm.data,
            { onSuccess: () => setResolveTarget(null) },
        );
    };

    const maintColumns: TableColumn<MaintenanceDto>[] = [
        {
            key: 'asset',
            header: t('catalog.asset_name'),
            render: (row) => (
                <div>
                    <p className="font-semibold text-ink">{row.asset?.name}</p>
                    <p className="text-caption text-mute">
                        {row.asset_unit?.unit_code ?? `${row.asset?.sku} (×${row.quantity})`}
                    </p>
                </div>
            ),
        },
        {
            key: 'type',
            header: t('maintenance.type'),
            render: (row) => t(`enums.maintenance_type.${row.type}`),
        },
        {
            key: 'vendor',
            header: t('maintenance.vendor_cost'),
            render: (row) => `${row.vendor_name ?? '—'} · ${row.cost}`,
        },
        {
            key: 'status',
            header: t('catalog.status'),
            render: (row) => (
                <Badge variant={maintVariant[row.status]}>
                    {t(`enums.maintenance_status.${row.status}`)}
                </Badge>
            ),
        },
        {
            key: 'actions',
            header: t('catalog.actions'),
            align: 'right',
            render: (row) =>
                canManage ? (
                    <div className="flex justify-end gap-1.5">
                        {row.status === 'scheduled' && (
                            <Button
                                variant="secondary"
                                size="sm"
                                onClick={() => router.post(`/admin/maintenance/${row.id}/start`)}
                            >
                                {t('maintenance.start_action')}
                            </Button>
                        )}
                        {(row.status === 'scheduled' || row.status === 'in_progress') && (
                            <Button
                                variant="primary"
                                size="sm"
                                onClick={() => {
                                    setCompleteTarget(row);
                                    completeForm.setData({
                                        vendor_name: row.vendor_name ?? '',
                                        cost: row.cost ?? '0',
                                        next_maintenance_at: '',
                                        unit_condition: 'good',
                                    });
                                }}
                            >
                                {t('maintenance.complete_action')}
                            </Button>
                        )}
                    </div>
                ) : (
                    <Badge variant="neutral">{t('common.read_only')}</Badge>
                ),
        },
    ];

    const incidentColumns: TableColumn<IncidentReportDto>[] = [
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
            key: 'severity',
            header: t('maintenance.severity'),
            render: (row) => (
                <Badge variant={row.severity === 'lost' ? 'negative' : 'warning'}>
                    {t(`enums.incident_severity.${row.severity}`)}
                </Badge>
            ),
        },
        {
            key: 'description',
            header: t('catalog.description'),
            render: (row) => row.description,
        },
        {
            key: 'resolution',
            header: t('maintenance.resolution'),
            render: (row) => (
                <Badge variant={row.resolution === 'open' ? 'warning' : 'positive'}>
                    {t(`enums.incident_resolution.${row.resolution}`)}
                </Badge>
            ),
        },
        {
            key: 'actions',
            header: t('catalog.actions'),
            align: 'right',
            render: (row) =>
                canManage && row.resolution === 'open' ? (
                    <Button
                        variant="secondary"
                        size="sm"
                        onClick={() => setResolveTarget(row)}
                    >
                        {t('maintenance.resolve_action')}
                    </Button>
                ) : null,
        },
    ];

    return (
        <AppLayout title={t('maintenance.title')}>
            <Head title={t('maintenance.title')} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <p className="text-body-md text-body">{t('maintenance.subtitle')}</p>
                {canManage && (
                    <div className="flex flex-wrap gap-3">
                        <Button variant="tertiary" onClick={() => setIncidentModalOpen(true)}>
                            {t('maintenance.report_incident')}
                        </Button>
                        <Button variant="primary" onClick={() => setMaintModalOpen(true)}>
                            {t('maintenance.log_maintenance')}
                        </Button>
                    </div>
                )}
            </div>

            <Card tone="content">
                <h2 className="mb-4 text-display-xs font-semibold text-ink">
                    {t('maintenance.maintenance_list')}
                </h2>
                <Table
                    columns={maintColumns}
                    rows={maintenances}
                    keyExtractor={(row) => row.id}
                    emptyState={
                        <EmptyState
                            title={t('common.empty_title')}
                            description={t('maintenance.maintenance_empty')}
                        />
                    }
                />
            </Card>

            <Card tone="content" className="mt-6">
                <h2 className="mb-4 text-display-xs font-semibold text-ink">
                    {t('maintenance.incidents_list')}
                </h2>
                <Table
                    columns={incidentColumns}
                    rows={incidents}
                    keyExtractor={(row) => row.id}
                    emptyState={
                        <EmptyState
                            title={t('common.empty_title')}
                            description={t('maintenance.incidents_empty')}
                        />
                    }
                />
            </Card>

            <Modal
                open={maintModalOpen}
                onClose={() => setMaintModalOpen(false)}
                title={t('maintenance.log_maintenance')}
                maxWidthClass="max-w-xl"
            >
                <form onSubmit={submitMaint} className="flex flex-col gap-4">
                    <Select
                        label={t('catalog.asset_name')}
                        value={maintForm.data.asset_id}
                        onChange={(e) =>
                            maintForm.setData({ ...maintForm.data, asset_id: e.target.value, asset_unit_id: '' })
                        }
                        required
                    >
                        {assets.map((a) => (
                            <option key={a.id} value={a.id}>
                                {a.sku} — {a.name}
                            </option>
                        ))}
                    </Select>

                    {selectedMaintAsset?.asset_type === 'serialized' && (
                        <Select
                            label={t('catalog.unit_code')}
                            value={maintForm.data.asset_unit_id}
                            onChange={(e) => maintForm.setData('asset_unit_id', e.target.value)}
                            required
                        >
                            <option value="">{t('catalog.select_option')}</option>
                            {selectedMaintAsset.units.map((u) => (
                                <option key={u.id} value={u.id}>
                                    {u.unit_code}
                                </option>
                            ))}
                        </Select>
                    )}

                    {selectedMaintAsset?.asset_type === 'bulk' && (
                        <Input
                            label={t('catalog.quantity')}
                            type="number"
                            min={1}
                            value={maintForm.data.quantity}
                            onChange={(e) => maintForm.setData('quantity', e.target.value)}
                        />
                    )}

                    <Select
                        label={t('maintenance.type')}
                        value={maintForm.data.type}
                        onChange={(e) => maintForm.setData('type', e.target.value as MaintenanceType)}
                        options={[
                            { value: 'corrective', label: t('enums.maintenance_type.corrective') },
                            { value: 'preventive', label: t('enums.maintenance_type.preventive') },
                            { value: 'inspection', label: t('enums.maintenance_type.inspection') },
                        ]}
                    />

                    <Input
                        label={t('catalog.description')}
                        value={maintForm.data.description}
                        onChange={(e) => maintForm.setData('description', e.target.value)}
                        required
                    />

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Input
                            label={t('maintenance.vendor_name')}
                            value={maintForm.data.vendor_name}
                            onChange={(e) => maintForm.setData('vendor_name', e.target.value)}
                        />
                        <Input
                            label={t('maintenance.cost')}
                            type="number"
                            min={0}
                            value={maintForm.data.cost}
                            onChange={(e) => maintForm.setData('cost', e.target.value)}
                        />
                    </div>

                    <label className="inline-flex items-center gap-2 text-body-sm font-semibold text-ink">
                        <input
                            type="checkbox"
                            checked={maintForm.data.start_immediately}
                            onChange={(e) => maintForm.setData('start_immediately', e.target.checked)}
                            className="h-4 w-4 accent-ink"
                        />
                        <span>{t('maintenance.start_immediately')}</span>
                    </label>

                    <div className="flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setMaintModalOpen(false)}>
                            {t('common.cancel')}
                        </Button>
                        <Button type="submit" variant="primary">
                            {t('common.save')}
                        </Button>
                    </div>
                </form>
            </Modal>

            <Modal
                open={completeTarget !== null}
                onClose={() => setCompleteTarget(null)}
                title={t('maintenance.complete_action')}
            >
                <form onSubmit={submitComplete} className="flex flex-col gap-4">
                    <Input
                        label={t('maintenance.vendor_name')}
                        value={completeForm.data.vendor_name}
                        onChange={(e) => completeForm.setData('vendor_name', e.target.value)}
                    />
                    <Input
                        label={t('maintenance.cost')}
                        type="number"
                        min={0}
                        value={completeForm.data.cost}
                        onChange={(e) => completeForm.setData('cost', e.target.value)}
                    />
                    <Input
                        label={t('maintenance.next_maintenance_at')}
                        type="date"
                        value={completeForm.data.next_maintenance_at}
                        onChange={(e) => completeForm.setData('next_maintenance_at', e.target.value)}
                    />
                    <Select
                        label={t('catalog.condition')}
                        value={completeForm.data.unit_condition}
                        onChange={(e) => completeForm.setData('unit_condition', e.target.value)}
                        options={[
                            { value: 'good', label: t('enums.unit_condition.good') },
                            { value: 'fair', label: t('enums.unit_condition.fair') },
                            { value: 'needs_repair', label: t('enums.unit_condition.needs_repair') },
                        ]}
                    />
                    <div className="flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setCompleteTarget(null)}>
                            {t('common.cancel')}
                        </Button>
                        <Button type="submit" variant="primary">
                            {t('common.confirm')}
                        </Button>
                    </div>
                </form>
            </Modal>

            <Modal
                open={incidentModalOpen}
                onClose={() => setIncidentModalOpen(false)}
                title={t('maintenance.report_incident')}
            >
                <form onSubmit={submitIncident} className="flex flex-col gap-4">
                    <Select
                        label={t('catalog.asset_name')}
                        value={incidentForm.data.asset_id}
                        onChange={(e) =>
                            incidentForm.setData({ ...incidentForm.data, asset_id: e.target.value, asset_unit_id: '' })
                        }
                        required
                    >
                        {assets.map((a) => (
                            <option key={a.id} value={a.id}>
                                {a.sku} — {a.name}
                            </option>
                        ))}
                    </Select>

                    {selectedIncidentAsset?.asset_type === 'serialized' && (
                        <Select
                            label={t('catalog.unit_optional')}
                            value={incidentForm.data.asset_unit_id}
                            onChange={(e) => incidentForm.setData('asset_unit_id', e.target.value)}
                        >
                            <option value="">{t('catalog.select_option')}</option>
                            {selectedIncidentAsset.units.map((u) => (
                                <option key={u.id} value={u.id}>
                                    {u.unit_code}
                                </option>
                            ))}
                        </Select>
                    )}

                    <Select
                        label={t('maintenance.severity')}
                        value={incidentForm.data.severity}
                        onChange={(e) => incidentForm.setData('severity', e.target.value as IncidentSeverity)}
                        options={[
                            { value: 'minor_damage', label: t('enums.incident_severity.minor_damage') },
                            { value: 'major_damage', label: t('enums.incident_severity.major_damage') },
                            { value: 'lost', label: t('enums.incident_severity.lost') },
                        ]}
                    />
                    <Input
                        label={t('catalog.description')}
                        value={incidentForm.data.description}
                        onChange={(e) => incidentForm.setData('description', e.target.value)}
                        required
                    />
                    <div className="flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setIncidentModalOpen(false)}>
                            {t('common.cancel')}
                        </Button>
                        <Button type="submit" variant="primary">
                            {t('common.save')}
                        </Button>
                    </div>
                </form>
            </Modal>

            <Modal
                open={resolveTarget !== null}
                onClose={() => setResolveTarget(null)}
                title={t('maintenance.resolve_action')}
            >
                <form onSubmit={submitResolve} className="flex flex-col gap-4">
                    <Select
                        label={t('maintenance.resolution')}
                        value={resolveForm.data.resolution}
                        onChange={(e) => resolveForm.setData('resolution', e.target.value as IncidentResolution)}
                        options={[
                            { value: 'repaired', label: t('enums.incident_resolution.repaired') },
                            { value: 'replaced', label: t('enums.incident_resolution.replaced') },
                            { value: 'written_off', label: t('enums.incident_resolution.written_off') },
                        ]}
                    />
                    <Input
                        label={t('catalog.notes')}
                        value={resolveForm.data.resolution_notes}
                        onChange={(e) => resolveForm.setData('resolution_notes', e.target.value)}
                    />
                    <div className="flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setResolveTarget(null)}>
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
