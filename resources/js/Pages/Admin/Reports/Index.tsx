import { useState } from 'react';
import { Head } from '@inertiajs/react';
import {
    AlertTriangle,
    BarChart3,
    CalendarRange,
    Download,
    FileText,
    ShieldCheck,
} from 'lucide-react';
import { Badge } from '@/Components/Badge';
import { EmptyState } from '@/Components/EmptyState';
import { Table, TableColumn } from '@/Components/Table';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';

interface ReportsIndexProps {
    summary: {
        most_utilized: Array<{
            sku: string;
            name: string;
            asset_type: string;
            loan_count: number;
            total_quantity_loaned: number;
        }>;
        monthly_volume: Array<{ month: string; loans_count: number }>;
        condition_breakdown: Array<{ condition: string; total: number }>;
        overdue_history: Array<{
            loan_code: string;
            borrower_name: string;
            borrower_phone: string;
            status: string;
            due_at: string;
        }>;
    };
}

type ReportTabKey = 'utilized' | 'monthly' | 'conditions' | 'overdue';

const VALID_TABS: ReportTabKey[] = ['utilized', 'monthly', 'conditions', 'overdue'];

function getInitialTab(): ReportTabKey {
    if (typeof window === 'undefined') {
        return 'utilized';
    }
    const param = new URLSearchParams(window.location.search).get('tab');
    if (param && VALID_TABS.includes(param as ReportTabKey)) {
        return param as ReportTabKey;
    }
    return 'utilized';
}

export default function ReportsIndex({ summary }: ReportsIndexProps) {
    const { t } = useTranslation();
    const [activeTab, setActiveTab] = useState<ReportTabKey>(getInitialTab);

    const handleTabChange = (tab: ReportTabKey) => {
        setActiveTab(tab);
        if (typeof window !== 'undefined') {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url.toString());
        }
    };

    const exportBar = (type: ReportTabKey) => (
        <div className="flex items-center gap-2">
            <a
                href={`/admin/reports/${type}/csv`}
                className="inline-flex h-9 items-center gap-1.5 rounded-sm border border-zinc-200 bg-white px-3 text-xs font-semibold text-zinc-700 shadow-xs transition hover:border-zinc-300 hover:bg-zinc-50 hover:text-zinc-900"
            >
                <Download className="h-3.5 w-3.5 text-zinc-500" />
                <span>CSV</span>
            </a>
            <a
                href={`/admin/reports/${type}/pdf`}
                className="inline-flex h-9 items-center gap-1.5 rounded-sm border border-zinc-200 bg-zinc-50 px-3 text-xs font-semibold text-zinc-700 shadow-xs transition hover:border-zinc-300 hover:bg-zinc-100 hover:text-zinc-900"
            >
                <FileText className="h-3.5 w-3.5 text-zinc-500" />
                <span>PDF</span>
            </a>
        </div>
    );

    const maxMonthlyCount = Math.max(
        1,
        ...summary.monthly_volume.map((item) => item.loans_count),
    );
    const totalConditionUnits = Math.max(
        1,
        summary.condition_breakdown.reduce((acc, item) => acc + item.total, 0),
    );

    const conditionBadgeVariant = (condition: string) => {
        if (condition === 'good') {
            return 'positive';
        }
        if (condition === 'fair' || condition === 'needs_repair') {
            return 'warning';
        }
        return 'negative';
    };

    const utilizedCols: TableColumn<ReportsIndexProps['summary']['most_utilized'][number]>[] = [
        {
            key: 'sku',
            header: t('catalog.sku'),
            render: (r) => <code className="font-mono text-xs text-zinc-700">{r.sku}</code>,
        },
        {
            key: 'name',
            header: t('catalog.asset_name'),
            render: (r) => <span className="font-medium text-zinc-900">{r.name}</span>,
        },
        {
            key: 'type',
            header: t('catalog.asset_type'),
            render: (r) => (
                <Badge variant="neutral">{t(`enums.asset_type.${r.asset_type}`)}</Badge>
            ),
        },
        {
            key: 'count',
            header: t('reports.loan_count'),
            align: 'right',
            render: (r) => <span className="font-semibold tabular-nums">{r.loan_count}</span>,
        },
        {
            key: 'qty',
            header: t('reports.total_qty'),
            align: 'right',
            render: (r) => <span className="tabular-nums">{r.total_quantity_loaned}</span>,
        },
    ];

    const monthlyCols: TableColumn<ReportsIndexProps['summary']['monthly_volume'][number]>[] = [
        {
            key: 'month',
            header: t('reports.month'),
            render: (r) => <span className="font-medium text-zinc-900">{r.month}</span>,
        },
        {
            key: 'bar',
            header: '',
            render: (r) => (
                <div className="h-2 w-full min-w-[120px] max-w-xs overflow-hidden rounded-full bg-zinc-100">
                    <div
                        className="h-full rounded-full bg-zinc-900"
                        style={{ width: `${Math.round((r.loans_count / maxMonthlyCount) * 100)}%` }}
                    />
                </div>
            ),
        },
        {
            key: 'count',
            header: t('reports.loan_count'),
            align: 'right',
            render: (r) => <span className="font-semibold tabular-nums">{r.loans_count}</span>,
        },
    ];

    const conditionCols: TableColumn<ReportsIndexProps['summary']['condition_breakdown'][number]>[] = [
        {
            key: 'condition',
            header: t('catalog.condition'),
            render: (r) => (
                <Badge variant={conditionBadgeVariant(r.condition)}>
                    {t(`enums.unit_condition.${r.condition}`)}
                </Badge>
            ),
        },
        {
            key: 'share',
            header: '',
            render: (r) => (
                <div className="h-2 w-full min-w-[120px] max-w-xs overflow-hidden rounded-full bg-zinc-100">
                    <div
                        className="h-full rounded-full bg-primary"
                        style={{ width: `${Math.round((r.total / totalConditionUnits) * 100)}%` }}
                    />
                </div>
            ),
        },
        {
            key: 'total',
            header: t('catalog.quantity'),
            align: 'right',
            render: (r) => <span className="font-semibold tabular-nums">{r.total}</span>,
        },
    ];

    const overdueCols: TableColumn<ReportsIndexProps['summary']['overdue_history'][number]>[] = [
        {
            key: 'code',
            header: t('loans.loan_code'),
            render: (r) => <code className="font-mono text-xs text-zinc-700">{r.loan_code}</code>,
        },
        {
            key: 'borrower',
            header: t('loans.borrower_name'),
            render: (r) => <span className="font-medium text-zinc-900">{r.borrower_name}</span>,
        },
        {
            key: 'phone',
            header: t('loans.borrower_phone'),
            render: (r) => <span className="text-zinc-600">{r.borrower_phone || '—'}</span>,
        },
        {
            key: 'status',
            header: t('catalog.status'),
            render: (r) => <Badge variant="negative">{t(`enums.loan_status.${r.status}`)}</Badge>,
        },
        {
            key: 'due',
            header: t('loans.due_at'),
            align: 'right',
            render: (r) => (
                <span className="text-xs text-zinc-600">
                    {new Date(r.due_at).toLocaleString()}
                </span>
            ),
        },
    ];

    const tabs: Array<{
        key: ReportTabKey;
        label: string;
        title: string;
        count: number;
        icon: typeof BarChart3;
    }> = [
        {
            key: 'utilized',
            label: t('reports.tab_utilized'),
            title: t('reports.type_utilized'),
            count: summary.most_utilized.length,
            icon: BarChart3,
        },
        {
            key: 'monthly',
            label: t('reports.tab_monthly'),
            title: t('reports.type_monthly'),
            count: summary.monthly_volume.length,
            icon: CalendarRange,
        },
        {
            key: 'conditions',
            label: t('reports.tab_conditions'),
            title: t('reports.type_conditions'),
            count: summary.condition_breakdown.length,
            icon: ShieldCheck,
        },
        {
            key: 'overdue',
            label: t('reports.tab_overdue'),
            title: t('reports.type_overdue'),
            count: summary.overdue_history.length,
            icon: AlertTriangle,
        },
    ];

    const currentTabMeta = tabs.find((item) => item.key === activeTab) ?? tabs[0];

    return (
        <AppLayout title={t('reports.title')}>
            <Head title={t('reports.title')} />

            <p className="mb-6 text-sm text-zinc-600">{t('reports.subtitle')}</p>

            {/* Tab Bar */}
            <div className="mb-6 border-b border-zinc-200">
                <nav
                    aria-label={t('reports.title')}
                    className="-mb-px flex items-center gap-1 overflow-x-auto sm:gap-2"
                >
                    {tabs.map((tab) => {
                        const Icon = tab.icon;
                        const isActive = activeTab === tab.key;
                        return (
                            <button
                                key={tab.key}
                                type="button"
                                role="tab"
                                aria-selected={isActive}
                                onClick={() => handleTabChange(tab.key)}
                                className={`inline-flex shrink-0 cursor-pointer items-center gap-2 border-b-2 px-3.5 py-2.5 text-xs font-semibold whitespace-nowrap transition-colors sm:text-sm ${
                                    isActive
                                        ? 'border-zinc-900 text-zinc-900'
                                        : 'border-transparent text-zinc-500 hover:border-zinc-300 hover:text-zinc-900'
                                }`}
                            >
                                <Icon className="h-4 w-4 shrink-0 stroke-[1.75]" />
                                <span>{tab.label}</span>
                                <span
                                    className={`rounded-full px-2 py-0.5 text-[11px] font-semibold tabular-nums ${
                                        isActive
                                            ? 'bg-zinc-900 text-white'
                                            : tab.key === 'overdue' && tab.count > 0
                                              ? 'bg-red-50 text-red-700'
                                              : 'bg-zinc-100 text-zinc-600'
                                    }`}
                                >
                                    {tab.count}
                                </span>
                            </button>
                        );
                    })}
                </nav>
            </div>

            {/* Active Report Panel */}
            <section className="rounded-lg border border-zinc-200 bg-white p-5 shadow-xs sm:p-6">
                <div className="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 pb-4">
                    <h2 className="text-base font-bold tracking-tight text-zinc-900">
                        {currentTabMeta.title}
                    </h2>
                    {exportBar(activeTab)}
                </div>

                {activeTab === 'utilized' && (
                    <Table
                        columns={utilizedCols}
                        rows={summary.most_utilized}
                        keyExtractor={(r) => r.sku}
                        emptyState={
                            <EmptyState
                                title={t('common.empty_title')}
                                description={t('common.empty_description')}
                            />
                        }
                    />
                )}

                {activeTab === 'monthly' && (
                    <Table
                        columns={monthlyCols}
                        rows={summary.monthly_volume}
                        keyExtractor={(r) => r.month}
                        emptyState={
                            <EmptyState
                                title={t('common.empty_title')}
                                description={t('common.empty_description')}
                            />
                        }
                    />
                )}

                {activeTab === 'conditions' && (
                    <Table
                        columns={conditionCols}
                        rows={summary.condition_breakdown}
                        keyExtractor={(r) => r.condition}
                        emptyState={
                            <EmptyState
                                title={t('common.empty_title')}
                                description={t('common.empty_description')}
                            />
                        }
                    />
                )}

                {activeTab === 'overdue' && (
                    <Table
                        columns={overdueCols}
                        rows={summary.overdue_history}
                        keyExtractor={(r) => r.loan_code}
                        emptyState={
                            <EmptyState
                                title={t('common.empty_title')}
                                description={t('common.empty_description')}
                            />
                        }
                    />
                )}
            </section>
        </AppLayout>
    );
}
