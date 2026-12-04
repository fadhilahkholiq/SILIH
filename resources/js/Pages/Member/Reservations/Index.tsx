import { Head, Link, router } from '@inertiajs/react';
import { Badge, BadgeVariant } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { EmptyState } from '@/Components/EmptyState';
import { Table, TableColumn } from '@/Components/Table';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { Paginated, ReservationDto, ReservationStatus } from '@/types';

interface MemberReservationsProps {
    reservations: Paginated<ReservationDto>;
}

const statusVariant: Record<ReservationStatus, BadgeVariant> = {
    pending: 'warning',
    approved: 'positive',
    rejected: 'negative',
    converted: 'info',
    cancelled: 'neutral',
    expired: 'neutral',
};

export default function MemberReservationsIndex({ reservations }: MemberReservationsProps) {
    const { t } = useTranslation();

    const handleCancel = (reservation: ReservationDto) => {
        router.post(`/member/reservations/${reservation.id}/cancel`);
    };

    const columns: TableColumn<ReservationDto>[] = [
        {
            key: 'code',
            header: t('reservations.code'),
            render: (row) => <code className="font-bold text-ink">{row.reservation_code}</code>,
        },
        {
            key: 'items',
            header: t('loans.items_count'),
            render: (row) =>
                (row.items ?? [])
                    .map((i) => `${i.asset?.name ?? ''} (${i.asset_unit?.unit_code ?? i.quantity})`)
                    .join(', '),
        },
        {
            key: 'window',
            header: t('reservations.window'),
            render: (row) => (
                <div className="text-caption">
                    <p>{new Date(row.start_at).toLocaleString()}</p>
                    <p className="text-mute">→ {new Date(row.end_at).toLocaleString()}</p>
                </div>
            ),
        },
        {
            key: 'status',
            header: t('catalog.status'),
            render: (row) => (
                <div>
                    <Badge variant={statusVariant[row.status]}>
                        {t(`enums.reservation_status.${row.status}`)}
                    </Badge>
                    {row.rejection_reason && (
                        <p className="mt-1 text-caption text-negative">{row.rejection_reason}</p>
                    )}
                </div>
            ),
        },
        {
            key: 'actions',
            header: t('catalog.actions'),
            align: 'right',
            render: (row) =>
                row.status === 'pending' || row.status === 'approved' ? (
                    <Button
                        variant="tertiary"
                        size="sm"
                        onClick={() => handleCancel(row)}
                    >
                        {t('common.cancel')}
                    </Button>
                ) : null,
        },
    ];

    return (
        <AppLayout title={t('reservations.my_reservations')}>
            <Head title={t('reservations.my_reservations')} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <p className="text-body-md text-body">{t('reservations.member_reservations_subtitle')}</p>
                <Link
                    href="/member/reservations/create"
                    className="rounded-xl bg-primary px-5 py-2.5 text-body-sm font-semibold text-on-primary hover:bg-primary-active"
                >
                    {t('reservations.new_reservation')}
                </Link>
            </div>

            <Card tone="content">
                <Table
                    columns={columns}
                    rows={reservations.data}
                    keyExtractor={(row) => row.id}
                    emptyState={
                        <EmptyState
                            title={t('common.empty_title')}
                            description={t('reservations.empty')}
                        />
                    }
                />
            </Card>
        </AppLayout>
    );
}
