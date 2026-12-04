import { FormEvent, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { AvailabilityCalendar } from '@/Components/AvailabilityCalendar';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { Input } from '@/Components/Input';
import { Select } from '@/Components/Select';
import { Toast } from '@/Components/Toast';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { AssetType, SharedPageProps } from '@/types';

interface ReservableAsset {
    id: number;
    name: string;
    sku: string;
    asset_type: AssetType;
    total_quantity: number;
    available_quantity: number;
    units: Array<{ id: number; unit_code: string; status: string }>;
}

interface CreateReservationProps {
    assets: ReservableAsset[];
    initialAssetId: number | null;
}

export default function CreateReservationPage({ assets, initialAssetId }: CreateReservationProps) {
    const { errors } = usePage<SharedPageProps & { errors: Record<string, string> }>().props;
    const { t } = useTranslation();

    const [assetId, setAssetId] = useState(initialAssetId ? String(initialAssetId) : '');
    const [unitId, setUnitId] = useState('');
    const [quantity, setQuantity] = useState('1');
    const [startAt, setStartAt] = useState(() => new Date(Date.now() + 86400000).toISOString().slice(0, 16));
    const [endAt, setEndAt] = useState(() => new Date(Date.now() + 3 * 86400000).toISOString().slice(0, 16));
    const [purpose, setPurpose] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const selectedAsset = assets.find((a) => String(a.id) === assetId) ?? null;

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        if (!selectedAsset) {
            return;
        }
        setSubmitting(true);

        router.post(
            '/member/reservations',
            {
                start_at: startAt,
                end_at: endAt,
                purpose: purpose || null,
                items: [
                    {
                        asset_id: selectedAsset.id,
                        asset_unit_id: unitId ? Number(unitId) : null,
                        quantity: selectedAsset.asset_type === 'bulk' ? Number(quantity) || 1 : 1,
                    },
                ],
            },
            {
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <AppLayout title={t('reservations.new_reservation')}>
            <Head title={t('reservations.new_reservation')} />

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <Card tone="content">
                    <form onSubmit={handleSubmit} className="flex flex-col gap-4">
                        <Select
                            label={t('catalog.asset_name')}
                            value={assetId}
                            onChange={(e) => {
                                setAssetId(e.target.value);
                                setUnitId('');
                                setQuantity('1');
                            }}
                            required
                        >
                            <option value="">{t('catalog.select_option')}</option>
                            {assets.map((asset) => (
                                <option key={asset.id} value={asset.id}>
                                    {asset.sku} — {asset.name} ({t(`enums.asset_type.${asset.asset_type}`)})
                                </option>
                            ))}
                        </Select>

                        {selectedAsset?.asset_type === 'serialized' && selectedAsset.units.length > 0 && (
                            <Select
                                label={t('catalog.unit_optional')}
                                value={unitId}
                                onChange={(e) => setUnitId(e.target.value)}
                            >
                                <option value="">{t('catalog.any_unit')}</option>
                                {selectedAsset.units.map((u) => (
                                    <option key={u.id} value={u.id}>
                                        {u.unit_code}
                                    </option>
                                ))}
                            </Select>
                        )}

                        {selectedAsset?.asset_type === 'bulk' && (
                            <Input
                                label={t('catalog.quantity')}
                                type="number"
                                min={1}
                                max={Math.max(1, selectedAsset.total_quantity)}
                                value={quantity}
                                onChange={(e) => setQuantity(e.target.value)}
                            />
                        )}

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <Input
                                label={t('reservations.start_at')}
                                type="datetime-local"
                                value={startAt}
                                onChange={(e) => setStartAt(e.target.value)}
                                error={errors.start_at}
                                required
                            />
                            <Input
                                label={t('reservations.end_at')}
                                type="datetime-local"
                                value={endAt}
                                onChange={(e) => setEndAt(e.target.value)}
                                error={errors.end_at}
                                required
                            />
                        </div>

                        <Input
                            label={t('loans.purpose')}
                            value={purpose}
                            onChange={(e) => setPurpose(e.target.value)}
                        />

                        {errors.items && <Toast message={errors.items} tone="negative" />}

                        <div className="mt-2 flex justify-end gap-3">
                            <Link
                                href="/member/reservations"
                                className="rounded-xl bg-canvas-soft px-5 py-3 text-button-md font-semibold text-ink hover:bg-primary-pale"
                            >
                                {t('common.cancel')}
                            </Link>
                            <Button type="submit" variant="primary" loading={submitting} disabled={!selectedAsset}>
                                {submitting ? t('common.loading') : t('reservations.submit_booking')}
                            </Button>
                        </div>
                    </form>
                </Card>

                <AvailabilityCalendar
                    assetId={selectedAsset?.id ?? null}
                    unitId={unitId ? Number(unitId) : null}
                />
            </div>
        </AppLayout>
    );
}
