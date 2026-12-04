import { FormEvent, useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Badge, BadgeVariant } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { EmptyState } from '@/Components/EmptyState';
import { Input } from '@/Components/Input';
import { Modal } from '@/Components/Modal';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { LoanDto, LoanStatus, ReservationDto, ReservationStatus, SharedPageProps, WaitlistDto } from '@/types';

interface MemberDashboardProps {
    loans: LoanDto[];
    reservations: ReservationDto[];
    waitlists: WaitlistDto[];
}

const loanStatusVariant: Record<LoanStatus, BadgeVariant> = {
    active: 'info',
    partially_returned: 'warning',
    returned: 'positive',
    overdue: 'negative',
    cancelled: 'neutral',
};

const reservationStatusVariant: Record<ReservationStatus, BadgeVariant> = {
    pending: 'warning',
    approved: 'positive',
    rejected: 'negative',
    converted: 'info',
    cancelled: 'neutral',
    expired: 'neutral',
};

export default function MemberDashboard({
    loans,
    reservations,
    waitlists,
}: MemberDashboardProps) {
    const { features } = usePage<SharedPageProps>().props;
    const { t } = useTranslation();

    const [renewLoan, setRenewLoan] = useState<LoanDto | null>(null);
    const renewForm = useForm({
        requested_due_at: '',
        reason: '',
    });

    const openRenewModal = (loan: LoanDto) => {
        setRenewLoan(loan);
        renewForm.setData({
            requested_due_at: new Date(new Date(loan.due_at).getTime() + 3 * 86400000).toISOString().slice(0, 16),
            reason: '',
        });
    };

    const submitRenewal = (event: FormEvent) => {
        event.preventDefault();
        if (!renewLoan) {
            return;
        }
        renewForm.post(`/member/loans/${renewLoan.id}/renew`, {
            onSuccess: () => setRenewLoan(null),
        });
    };

    const dueCountdownLabel = (dueIso: string, status: LoanStatus): string => {
        if (status === 'returned' || status === 'cancelled') {
            return t(`enums.loan_status.${status}`);
        }
        const diffDays = Math.ceil((new Date(dueIso).getTime() - Date.now()) / 86400000);
        if (diffDays < 0) {
            return t('reservations.overdue_days', { days: Math.abs(diffDays) });
        }
        if (diffDays === 0) {
            return t('reservations.due_today');
        }
        return t('reservations.due_in_days', { days: diffDays });
    };

    return (
        <AppLayout title={t('reservations.member_dashboard_title')}>
            <Head title={t('reservations.member_dashboard_title')} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <p className="text-body-md text-body">{t('reservations.member_dashboard_subtitle')}</p>
                {features.reservations && (
                    <Link
                        href="/member/reservations/create"
                        className="rounded-xl bg-primary px-5 py-2.5 text-body-sm font-semibold text-on-primary hover:bg-primary-active"
                    >
                        {t('reservations.new_reservation')}
                    </Link>
                )}
            </div>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <Card tone="content" className="lg:col-span-2">
                    <h2 className="mb-4 text-display-xs font-semibold text-ink">
                        {t('reservations.my_loans')}
                    </h2>

                    {loans.length === 0 ? (
                        <EmptyState
                            title={t('common.empty_title')}
                            description={t('loans.loans_empty')}
                        />
                    ) : (
                        <div className="flex flex-col gap-3">
                            {loans.map((loan) => {
                                const canRenew =
                                    loan.status === 'active' ||
                                    loan.status === 'partially_returned' ||
                                    loan.status === 'overdue';
                                const hasPendingRenewal = (loan.renewal_requests ?? []).some(
                                    (r) => r.status === 'pending',
                                );

                                return (
                                    <div key={loan.id} className="rounded-xl border border-canvas-soft p-4">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <code className="font-bold text-ink">{loan.loan_code}</code>
                                                <p className="text-caption text-mute">
                                                    {(loan.items ?? [])
                                                        .map((i) => `${i.asset?.name ?? ''} (${i.quantity_loaned})`)
                                                        .join(', ')}
                                                </p>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Badge variant={loanStatusVariant[loan.status]}>
                                                    {dueCountdownLabel(loan.due_at, loan.status)}
                                                </Badge>
                                            </div>
                                        </div>

                                        <div className="mt-3 flex flex-wrap items-center gap-2">
                                            {features.bast_pdf && loan.bast_pdf_path && (
                                                <a
                                                    href={`/loans/${loan.id}/bast`}
                                                    className="inline-flex items-center rounded-sm border border-zinc-200 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 shadow-xs transition hover:border-zinc-300 hover:bg-zinc-50"
                                                >
                                                    {t('loans.download_bast')}
                                                </a>
                                            )}
                                            {canRenew && !hasPendingRenewal && (
                                                <Button
                                                    variant="secondary"
                                                    size="sm"
                                                    onClick={() => openRenewModal(loan)}
                                                >
                                                    {t('reservations.request_renewal')}
                                                </Button>
                                            )}
                                            {hasPendingRenewal && (
                                                <Badge variant="warning">{t('reservations.renewal_pending_badge')}</Badge>
                                            )}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </Card>

                <div className="flex flex-col gap-6">
                    {features.reservations && (
                        <Card tone="sage">
                            <div className="mb-3 flex items-center justify-between">
                                <h2 className="text-display-xs font-semibold text-ink">
                                    {t('reservations.my_reservations')}
                                </h2>
                                <Link href="/member/reservations" className="text-caption font-semibold underline">
                                    {t('catalog.view')}
                                </Link>
                            </div>
                            <div className="flex flex-col gap-2">
                                {reservations.length === 0 ? (
                                    <p className="text-body-sm text-mute">{t('reservations.empty')}</p>
                                ) : (
                                    reservations.slice(0, 5).map((r) => (
                                        <div key={r.id} className="flex items-center justify-between rounded-md bg-canvas p-3 text-caption">
                                            <div>
                                                <code className="font-semibold text-ink">{r.reservation_code}</code>
                                                <p className="text-mute">{new Date(r.start_at).toLocaleDateString()}</p>
                                            </div>
                                            <Badge variant={reservationStatusVariant[r.status]}>
                                                {t(`enums.reservation_status.${r.status}`)}
                                            </Badge>
                                        </div>
                                    ))
                                )}
                            </div>
                        </Card>
                    )}

                    {features.waitlist && (
                        <Card tone="content">
                            <div className="mb-3 flex items-center justify-between">
                                <h2 className="text-display-xs font-semibold text-ink">
                                    {t('reservations.my_waitlists')}
                                </h2>
                                <Link href="/member/waitlists" className="text-caption font-semibold underline">
                                    {t('catalog.view')}
                                </Link>
                            </div>
                            <div className="flex flex-col gap-2">
                                {waitlists.length === 0 ? (
                                    <p className="text-body-sm text-mute">{t('reservations.waitlists_empty')}</p>
                                ) : (
                                    waitlists.slice(0, 5).map((w) => (
                                        <div key={w.id} className="flex items-center justify-between rounded-md bg-canvas-soft p-3 text-caption">
                                            <span className="font-semibold text-ink">{w.asset?.name}</span>
                                            <Badge variant={w.status === 'notified' ? 'positive' : 'neutral'}>
                                                {t(`enums.waitlist_status.${w.status}`)}
                                            </Badge>
                                        </div>
                                    ))
                                )}
                            </div>
                        </Card>
                    )}
                </div>
            </div>

            <Modal
                open={renewLoan !== null}
                onClose={() => setRenewLoan(null)}
                title={t('reservations.request_renewal')}
            >
                <form onSubmit={submitRenewal} className="flex flex-col gap-4">
                    <Input
                        label={t('loans.new_due_at')}
                        type="datetime-local"
                        value={renewForm.data.requested_due_at}
                        onChange={(e) => renewForm.setData('requested_due_at', e.target.value)}
                        error={renewForm.errors.requested_due_at}
                        required
                    />
                    <Input
                        label={t('reservations.renewal_reason')}
                        value={renewForm.data.reason}
                        onChange={(e) => renewForm.setData('reason', e.target.value)}
                    />
                    <div className="flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setRenewLoan(null)}>
                            {t('common.cancel')}
                        </Button>
                        <Button type="submit" variant="primary" loading={renewForm.processing}>
                            {t('common.confirm')}
                        </Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
