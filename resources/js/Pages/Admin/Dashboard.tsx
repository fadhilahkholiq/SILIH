import { Head, Link, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeftRight,
    ArrowUpRight,
    CalendarClock,
    CheckCircle2,
    Clock,
    MessageCircle,
    PackagePlus,
    QrCode,
    Wrench,
} from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { SharedPageProps } from '@/types';

interface AttentionLoanSummary {
    id: number;
    loan_code: string;
    borrower_name: string;
    items_count: number;
    due_at: string | null;
    is_overdue: boolean;
    days_until_due: number;
    whatsapp_url: string | null;
}

interface RecentActivitySummary {
    id: number;
    description: string;
    event_label?: string;
    subject_label: string | null;
    subject_id: number | null;
    summary?: string;
    causer_name: string | null;
    created_at: string | null;
}

interface DashboardProps {
    stats: {
        assets_count: number;
        active_loans_count: number;
        due_today_count: number;
        overdue_count: number;
        pending_reservations_count: number;
        pending_renewals_count: number;
        maintenance_count: number;
        units_in_maintenance_count: number;
        open_incidents_count: number;
    };
    overdueLoans: AttentionLoanSummary[];
    attentionLoans?: AttentionLoanSummary[];
    recentActivities?: RecentActivitySummary[];
}

export default function Dashboard({
    stats,
    overdueLoans,
    attentionLoans,
    recentActivities = [],
}: DashboardProps) {
    const { auth } = usePage<SharedPageProps>().props;
    const { t } = useTranslation();

    const permissions = auth.user?.permissions ?? [];
    const hasPermission = (perm: string) => permissions.includes(perm);
    const loansList = attentionLoans ?? overdueLoans;
    const hasOverdue = stats.overdue_count > 0;

    return (
        <AppLayout title={t('dashboard.title')} subtitle={t('dashboard.subtitle')}>
            <Head title={t('dashboard.title')} />

            {/* Top KPI Row */}
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    href="/admin/loans?status=active"
                    className="group rounded-xl border border-zinc-200 bg-white p-5 shadow-xs transition hover:border-zinc-300"
                >
                    <div className="flex items-start justify-between gap-3">
                        <p className="text-xs font-medium text-zinc-500">{t('dashboard.stat_loans')}</p>
                        <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-700 transition group-hover:bg-zinc-200/70">
                            <ArrowLeftRight className="h-4 w-4 stroke-[1.75]" />
                        </span>
                    </div>
                    <p className="mt-3 text-3xl font-bold tracking-tight text-zinc-900">
                        {stats.active_loans_count}
                    </p>
                    <p className="mt-1.5 text-xs text-zinc-500">
                        {t('dashboard.stat_due_today')}:{' '}
                        <span className="font-semibold text-zinc-700">{stats.due_today_count}</span>
                    </p>
                </Link>

                <Link
                    href="/admin/loans?status=overdue"
                    className={`group rounded-xl border p-5 shadow-xs transition ${
                        hasOverdue
                            ? 'border-red-200 bg-red-50/70 text-red-700 hover:border-red-300'
                            : 'border-zinc-200 bg-white text-zinc-900 hover:border-zinc-300'
                    }`}
                >
                    <div className="flex items-start justify-between gap-3">
                        <p className={`text-xs font-medium ${hasOverdue ? 'text-red-700' : 'text-zinc-500'}`}>
                            {t('dashboard.stat_overdue')}
                        </p>
                        <span
                            className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-lg ${
                                hasOverdue ? 'bg-red-100 text-red-700' : 'bg-zinc-100 text-zinc-600'
                            }`}
                        >
                            <AlertTriangle className="h-4 w-4 stroke-[1.75]" />
                        </span>
                    </div>
                    <div className="mt-3 flex items-center gap-2.5">
                        <p
                            className={`text-3xl font-bold tracking-tight ${
                                hasOverdue ? 'text-red-700' : 'text-zinc-900'
                            }`}
                        >
                            {stats.overdue_count}
                        </p>
                        {hasOverdue && (
                            <span className="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-2 py-0.5 text-[11px] font-semibold text-red-700">
                                {t('dashboard.due_badge_overdue')}
                            </span>
                        )}
                    </div>
                    <p className={`mt-1.5 text-xs ${hasOverdue ? 'text-red-600' : 'text-zinc-500'}`}>
                        {t('dashboard.overdue_list_title')}
                    </p>
                </Link>

                <Link
                    href="/admin/reservations"
                    className="group rounded-xl border border-zinc-200 bg-white p-5 shadow-xs transition hover:border-zinc-300"
                >
                    <div className="flex items-start justify-between gap-3">
                        <p className="text-xs font-medium text-zinc-500">{t('dashboard.stat_reservations')}</p>
                        <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-700 transition group-hover:bg-zinc-200/70">
                            <CalendarClock className="h-4 w-4 stroke-[1.75]" />
                        </span>
                    </div>
                    <p className="mt-3 text-3xl font-bold tracking-tight text-zinc-900">
                        {stats.pending_reservations_count}
                    </p>
                    <p className="mt-1.5 text-xs text-zinc-500">
                        {t('dashboard.stat_renewals')}:{' '}
                        <span className="font-semibold text-zinc-700">{stats.pending_renewals_count}</span>
                    </p>
                </Link>

                <Link
                    href="/admin/maintenance"
                    className="group rounded-xl border border-zinc-200 bg-white p-5 shadow-xs transition hover:border-zinc-300"
                >
                    <div className="flex items-start justify-between gap-3">
                        <p className="text-xs font-medium text-zinc-500">{t('dashboard.stat_maintenance')}</p>
                        <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-700 transition group-hover:bg-zinc-200/70">
                            <Wrench className="h-4 w-4 stroke-[1.75]" />
                        </span>
                    </div>
                    <div className="mt-3 flex items-center gap-2.5">
                        <p className="text-3xl font-bold tracking-tight text-zinc-900">
                            {stats.units_in_maintenance_count}
                        </p>
                        <span
                            className={`h-2.5 w-2.5 rounded-full ${
                                stats.units_in_maintenance_count > 0 ? 'bg-amber-500' : 'bg-emerald-500'
                            }`}
                        />
                    </div>
                    <p className="mt-1.5 text-xs text-zinc-500">
                        {t('dashboard.stat_open_incidents')}:{' '}
                        <span className="font-semibold text-zinc-700">{stats.open_incidents_count}</span>
                    </p>
                </Link>
            </div>

            {/* Operational 2-Column Workspace */}
            <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
                {/* Left 2 Cols: Overdue & Upcoming Due Loans */}
                <section className="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xs lg:col-span-2">
                    <div className="flex items-center justify-between border-b border-zinc-200 px-5 py-4">
                        <h2 className="text-sm font-semibold text-zinc-900">
                            {t('dashboard.overdue_and_due_soon_title')}
                        </h2>
                        <Link
                            href="/admin/loans"
                            className="inline-flex items-center gap-1 text-xs font-medium text-zinc-500 transition hover:text-zinc-900"
                        >
                            <span>{t('dashboard.view_all')}</span>
                            <ArrowUpRight className="h-3.5 w-3.5 stroke-[1.75]" />
                        </Link>
                    </div>

                    {loansList.length === 0 ? (
                        <div className="flex flex-col items-center justify-center px-6 py-10 text-center">
                            <div className="mb-3 flex h-10 w-10 items-center justify-center rounded-full border border-zinc-200 bg-zinc-50 text-zinc-500">
                                <CheckCircle2 className="h-5 w-5 stroke-[1.75]" />
                            </div>
                            <p className="text-sm font-semibold text-zinc-900">{t('dashboard.no_due_soon_title')}</p>
                            <p className="mt-1 max-w-sm text-xs text-zinc-500">{t('dashboard.no_due_soon_desc')}</p>
                        </div>
                    ) : (
                        <div className="divide-y divide-zinc-100">
                            {loansList.map((loan) => {
                                const dueBadge = loan.is_overdue
                                    ? {
                                          label: t('dashboard.due_badge_overdue'),
                                          cls: 'border-red-200 bg-red-50 text-red-700',
                                      }
                                    : loan.days_until_due <= 0
                                      ? {
                                            label: t('dashboard.due_badge_today'),
                                            cls: 'border-amber-200 bg-amber-50 text-amber-700',
                                        }
                                      : {
                                            label: t('dashboard.due_badge_upcoming', { days: loan.days_until_due }),
                                            cls: 'border-zinc-200 bg-zinc-50 text-zinc-700',
                                        };

                                return (
                                    <div
                                        key={loan.id}
                                        className="flex flex-col gap-3 px-5 py-3.5 transition hover:bg-zinc-50/70 sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <Link
                                                    href={`/admin/loans/${loan.id}`}
                                                    className="text-sm font-semibold text-zinc-900 hover:underline"
                                                >
                                                    {loan.borrower_name}
                                                </Link>
                                                <code className="rounded bg-zinc-100 px-1.5 py-0.5 text-[11px] font-medium text-zinc-600">
                                                    {loan.loan_code}
                                                </code>
                                                <span className="text-xs text-zinc-400">·</span>
                                                <span className="text-xs text-zinc-500">
                                                    {t('dashboard.items_count_label', { count: loan.items_count })}
                                                </span>
                                            </div>
                                            {loan.due_at && (
                                                <p className="mt-0.5 text-xs text-zinc-500">
                                                    {t('loans.due_at')}: {new Date(loan.due_at).toLocaleString()}
                                                </p>
                                            )}
                                        </div>

                                        <div className="flex shrink-0 items-center gap-2">
                                            <span
                                                className={`inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold ${dueBadge.cls}`}
                                            >
                                                {dueBadge.label}
                                            </span>

                                            {loan.whatsapp_url && (
                                                <a
                                                    href={loan.whatsapp_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs font-medium text-zinc-700 transition hover:border-zinc-300 hover:bg-zinc-50"
                                                >
                                                    <MessageCircle className="h-3.5 w-3.5 stroke-[1.75] text-emerald-600" />
                                                    <span>{t('dashboard.remind_whatsapp')}</span>
                                                </a>
                                            )}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </section>

                {/* Right 1 Col: Quick Actions & Recent Activity */}
                <div className="flex flex-col gap-6">
                    <section className="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs">
                        <h2 className="text-sm font-semibold text-zinc-900">{t('dashboard.quick_actions_title')}</h2>
                        <div className="mt-3 flex flex-col gap-2">
                            {hasPermission('loans.process') && (
                                <Link
                                    href="/admin/loans/checkout"
                                    className="flex items-center justify-between rounded-lg border border-zinc-200 bg-zinc-50/60 px-3.5 py-2.5 text-sm font-medium text-zinc-800 transition hover:border-zinc-300 hover:bg-zinc-100/80"
                                >
                                    <span className="flex items-center gap-2.5">
                                        <QrCode className="h-4 w-4 stroke-[1.75] text-zinc-600" />
                                        <span>{t('dashboard.quick_action_scan')}</span>
                                    </span>
                                    <ArrowUpRight className="h-3.5 w-3.5 stroke-[1.75] text-zinc-400" />
                                </Link>
                            )}
                            {hasPermission('catalog.manage') && (
                                <Link
                                    href="/admin/assets/create"
                                    className="flex items-center justify-between rounded-lg border border-zinc-200 bg-zinc-50/60 px-3.5 py-2.5 text-sm font-medium text-zinc-800 transition hover:border-zinc-300 hover:bg-zinc-100/80"
                                >
                                    <span className="flex items-center gap-2.5">
                                        <PackagePlus className="h-4 w-4 stroke-[1.75] text-zinc-600" />
                                        <span>{t('dashboard.quick_action_add_asset')}</span>
                                    </span>
                                    <ArrowUpRight className="h-3.5 w-3.5 stroke-[1.75] text-zinc-400" />
                                </Link>
                            )}
                            {hasPermission('catalog.view') && (
                                <Link
                                    href="/admin/assets/print-qr"
                                    className="flex items-center justify-between rounded-lg border border-zinc-200 bg-zinc-50/60 px-3.5 py-2.5 text-sm font-medium text-zinc-800 transition hover:border-zinc-300 hover:bg-zinc-100/80"
                                >
                                    <span className="flex items-center gap-2.5">
                                        <QrCode className="h-4 w-4 stroke-[1.75] text-zinc-600" />
                                        <span>{t('dashboard.quick_action_print_qr')}</span>
                                    </span>
                                    <ArrowUpRight className="h-3.5 w-3.5 stroke-[1.75] text-zinc-400" />
                                </Link>
                            )}
                        </div>
                    </section>

                    <section className="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs">
                        <div className="flex items-center justify-between gap-2">
                            <h2 className="text-sm font-semibold text-zinc-900">
                                {t('dashboard.recent_activity_title')}
                            </h2>
                            {hasPermission('audit.view') && (
                                <Link
                                    href="/admin/audit-logs"
                                    className="text-xs font-medium text-zinc-500 hover:text-zinc-900"
                                >
                                    {t('dashboard.view_all')}
                                </Link>
                            )}
                        </div>

                        {recentActivities.length === 0 ? (
                            <p className="mt-4 py-4 text-center text-xs text-zinc-500">
                                {t('dashboard.no_recent_activity')}
                            </p>
                        ) : (
                            <div className="mt-3 divide-y divide-zinc-100">
                                {recentActivities.map((item) => (
                                    <div key={item.id} className="flex items-start gap-2.5 py-2.5 first:pt-1 last:pb-0">
                                        <span className="mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-zinc-500">
                                            <Clock className="h-3 w-3 stroke-[1.75]" />
                                        </span>
                                        <div className="min-w-0 flex-1">
                                            <p className="line-clamp-2 text-xs font-medium leading-relaxed text-zinc-900">
                                                {item.summary ?? `${item.description}${item.subject_label ? ` · ${item.subject_label}` : ''}`}
                                            </p>
                                            <p className="mt-0.5 truncate text-[11px] text-zinc-500">
                                                {item.created_at
                                                    ? new Date(item.created_at).toLocaleString()
                                                    : '—'}
                                            </p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}
