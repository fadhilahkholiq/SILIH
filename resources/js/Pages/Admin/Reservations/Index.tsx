import { FormEvent, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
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
import { Paginated, RenewalRequestDto, ReservationDto, ReservationStatus } from '@/types';

interface AdminReservationsProps {
    reservations: Paginated<ReservationDto>;
    renewalRequests: RenewalRequestDto[];
    filters: { status: string };
    canApprove: boolean;
    canProcessLoans: boolean;
}

const statusVariant: Record<ReservationStatus, BadgeVariant> = {
    pending: 'warning',
    approved: 'positive',
    rejected: 'negative',
    converted: 'info',
    cancelled: 'neutral',
    expired: 'neutral',
};

export default function AdminReservationsIndex({
    reservations,
    renewalRequests,
    filters,
    canApprove,
    canProcessLoans,
}: AdminReservationsProps) {
    const { t } = useTranslation();
    const [statusFilter, setStatusFilter] = useState(filters.status);
    const [rejectTarget, setRejectTarget] = useState<ReservationDto | null>(null);
    const [rejectionReason, setRejectionReason] = useState('');

    const applyFilter = (event: FormEvent) => {
        event.preventDefault();
        router.get('/admin/reservations', { status: statusFilter || undefined }, { preserveState: true });
    };

    const handleApprove = (res: ReservationDto) => {
        router.post(`/admin/reservations/${res.id}/approve`);
    };

    const handleCancel = (res: ReservationDto) => {
        router.post(`/admin/reservations/${res.id}/cancel`);
    };

    const submitReject = (event: FormEvent) => {
        event.preventDefault();
        if (!rejectTarget) {
            return;
        }
        router.post(
            `/admin/reservations/${rejectTarget.id}/reject`,
            { rejection_reason: rejectionReason },
            {
                onSuccess: () => {
                    setRejectTarget(null);
                    setRejectionReason('');
                },
            },
        );
    };

    const handleReviewRenewal = (req: RenewalRequestDto, decision: 'approved' | 'rejected') => {
        router.post(`/admin/renewals/${req.id}/review`, { decision });
    };

    const columns: TableColumn<ReservationDto>[] = [
        {
            key: 'code',
            header: t('reservations.code'),
            render: (row) => (
                <div>
                    <code className="font-bold text-ink">{row.reservation_code}</code>
                    {row.loan && <p className="text-caption text-positive-deep">→ {row.loan.loan_code}</p>}
                </div>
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
                <Badge variant={statusVariant[row.status]}>
                    {t(`enums.reservation_status.${row.status}`)}
                </Badge>
            ),
        },
        {
            key: 'actions',
            header: t('catalog.actions'),
            align: 'right',
            render: (row) => (
                <div className="flex flex-wrap justify-end gap-1.5">
                    {canApprove && row.status === 'pending' && (
                        <>
                            <Button
                                variant="primary"
                                size="sm"
                                onClick={() => handleApprove(row)}
                            >
                                {t('reservations.approve')}
                            </Button>
                            <Button
                                variant="tertiary"
                                size="sm"
                                onClick={() => setRejectTarget(row)}
                            >
                                {t('reservations.reject')}
                            </Button>
                        </>
                    )}
                    {canApprove && canProcessLoans && row.status === 'approved' && (
                        <>
                            <Link
                                href={`/admin/loans/checkout?reservation_id=${row.id}`}
                                className="inline-flex items-center whitespace-nowrap rounded-sm bg-primary px-2.5 py-1 text-xs font-medium text-on-primary shadow-xs transition hover:bg-primary-active"
                            >
                                {t('reservations.convert_to_loan')}
                            </Link>
                            <Button
                                variant="tertiary"
                                size="sm"
                                onClick={() => handleCancel(row)}
                            >
                                {t('common.cancel')}
                            </Button>
                        </>
                    )}
                </div>
            ),
        },
    ];

    return (
        <AppLayout title={t('reservations.queue_title')}>
            <Head title={t('reservations.queue_title')} />

            <Card tone="content" className="mb-6">
                <form onSubmit={applyFilter} className="flex flex-wrap items-center gap-4">
                    <div className="min-w-[200px] flex-1">
                        <Select value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)}>
                            <option value="">{t('loans.all_statuses')}</option>
                            <option value="pending">{t('enums.reservation_status.pending')}</option>
                            <option value="approved">{t('enums.reservation_status.approved')}</option>
                            <option value="converted">{t('enums.reservation_status.converted')}</option>
                            <option value="rejected">{t('enums.reservation_status.rejected')}</option>
                            <option value="cancelled">{t('enums.reservation_status.cancelled')}</option>
                        </Select>
                    </div>
                    <Button type="submit" variant="secondary">
                        {t('common.filter')}
                    </Button>
                </form>
            </Card>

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

            <Card tone="content" className="mt-6">
                <h2 className="mb-4 text-display-xs font-semibold text-ink">
                    {t('reservations.renewal_requests_title')}
                </h2>

                {renewalRequests.length === 0 ? (
                    <p className="text-body-sm text-mute">{t('reservations.renewals_empty')}</p>
                ) : (
                    <div className="flex flex-col gap-3">
                        {renewalRequests.map((req) => (
                            <div
                                key={req.id}
                                className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-canvas-soft p-4"
                            >
                                <div>
                                    <p className="font-semibold text-ink">
                                        {req.loan?.loan_code} — {req.loan?.borrower?.name}
                                    </p>
                                    <p className="text-caption text-body">
                                        {t('loans.new_due_at')}: {new Date(req.requested_due_at).toLocaleString()}
                                        {req.reason ? ` · ${req.reason}` : ''}
                                    </p>
                                </div>

                                <div className="flex items-center gap-2">
                                    <Badge variant={req.status === 'approved' ? 'positive' : req.status === 'rejected' ? 'negative' : 'warning'}>
                                        {t(`enums.renewal_request_status.${req.status}`)}
                                    </Badge>
                                    {canProcessLoans && req.status === 'pending' && (
                                        <>
                                            <Button
                                                variant="primary"
                                                size="sm"
                                                onClick={() => handleReviewRenewal(req, 'approved')}
                                            >
                                                {t('reservations.approve')}
                                            </Button>
                                            <Button
                                                variant="tertiary"
                                                size="sm"
                                                onClick={() => handleReviewRenewal(req, 'rejected')}
                                            >
                                                {t('reservations.reject')}
                                            </Button>
                                        </>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </Card>

            <Modal
                open={rejectTarget !== null}
                onClose={() => setRejectTarget(null)}
                title={t('reservations.reject')}
            >
                <form onSubmit={submitReject} className="flex flex-col gap-4">
                    <Input
                        label={t('reservations.rejection_reason')}
                        value={rejectionReason}
                        onChange={(e) => setRejectionReason(e.target.value)}
                        required
                    />
                    <div className="flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setRejectTarget(null)}>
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
