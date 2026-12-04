import { FormEvent } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Badge } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { EmptyState } from '@/Components/EmptyState';
import { Input } from '@/Components/Input';
import { Select } from '@/Components/Select';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { WaitlistDto } from '@/types';

interface WaitlistsIndexProps {
    waitlists: WaitlistDto[];
    assets: Array<{ id: number; name: string; sku: string; available_quantity: number }>;
}

export default function MemberWaitlistsIndex({ waitlists, assets }: WaitlistsIndexProps) {
    const { t } = useTranslation();

    const form = useForm({
        asset_id: assets[0]?.id ? String(assets[0].id) : '',
        desired_start_at: '',
    });

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/member/waitlists', {
            onSuccess: () => form.reset('desired_start_at'),
        });
    };

    const handleCancel = (id: number) => {
        router.post(`/member/waitlists/${id}/cancel`);
    };

    return (
        <AppLayout title={t('reservations.my_waitlists')}>
            <Head title={t('reservations.my_waitlists')} />

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <Card tone="sage">
                    <h2 className="mb-4 text-display-xs font-semibold text-ink">
                        {t('reservations.join_waitlist')}
                    </h2>
                    <form onSubmit={handleSubmit} className="flex flex-col gap-4">
                        <Select
                            label={t('catalog.asset_name')}
                            value={form.data.asset_id}
                            onChange={(e) => form.setData('asset_id', e.target.value)}
                            error={form.errors.asset_id}
                            required
                        >
                            {assets.map((asset) => (
                                <option key={asset.id} value={asset.id}>
                                    {asset.sku} — {asset.name}
                                </option>
                            ))}
                        </Select>
                        <Input
                            label={t('reservations.desired_start_at')}
                            type="date"
                            value={form.data.desired_start_at}
                            onChange={(e) => form.setData('desired_start_at', e.target.value)}
                        />
                        <Button type="submit" variant="primary" loading={form.processing}>
                            {t('reservations.join_waitlist')}
                        </Button>
                    </form>
                </Card>

                <Card tone="content" className="lg:col-span-2">
                    <h2 className="mb-4 text-display-xs font-semibold text-ink">
                        {t('reservations.my_waitlists')}
                    </h2>
                    {waitlists.length === 0 ? (
                        <EmptyState
                            title={t('common.empty_title')}
                            description={t('reservations.waitlists_empty')}
                        />
                    ) : (
                        <div className="flex flex-col gap-3">
                            {waitlists.map((w) => (
                                <div
                                    key={w.id}
                                    className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-canvas-soft p-4"
                                >
                                    <div>
                                        <p className="font-semibold text-ink">{w.asset?.name}</p>
                                        <p className="text-caption text-mute">
                                            {w.asset?.sku}
                                            {w.desired_start_at ? ` · ${w.desired_start_at}` : ''}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Badge variant={w.status === 'notified' ? 'positive' : 'neutral'}>
                                            {t(`enums.waitlist_status.${w.status}`)}
                                        </Badge>
                                        {(w.status === 'waiting' || w.status === 'notified') && (
                                            <Button
                                                variant="tertiary"
                                                size="sm"
                                                onClick={() => handleCancel(w.id)}
                                            >
                                                {t('common.cancel')}
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </Card>
            </div>
        </AppLayout>
    );
}
