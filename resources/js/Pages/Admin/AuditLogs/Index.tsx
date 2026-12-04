import { FormEvent, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import { Badge } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { EmptyState } from '@/Components/EmptyState';
import { Input } from '@/Components/Input';
import { Select } from '@/Components/Select';
import { Table, TableColumn } from '@/Components/Table';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { ActivityLogDto, Paginated } from '@/types';

interface SubjectTypeOption {
    value: string;
    label: string;
}

interface AuditLogsIndexProps {
    logs: Paginated<ActivityLogDto>;
    users: Array<{ id: number; name: string }>;
    subjectTypes: SubjectTypeOption[];
    filters: { causer_id: string; subject_type: string; from: string; to: string };
}

export default function AuditLogsIndex({
    logs,
    users,
    subjectTypes,
    filters,
}: AuditLogsIndexProps) {
    const { t } = useTranslation();
    const [causerId, setCauserId] = useState(filters.causer_id);
    const [subjectType, setSubjectType] = useState(filters.subject_type);
    const [from, setFrom] = useState(filters.from);
    const [to, setTo] = useState(filters.to);

    const applyFilter = (e: FormEvent) => {
        e.preventDefault();
        router.get(
            '/admin/audit-logs',
            {
                causer_id: causerId || undefined,
                subject_type: subjectType || undefined,
                from: from || undefined,
                to: to || undefined,
            },
            { preserveState: true },
        );
    };

    const eventBadgeVariant = (description: string) => {
        if (description === 'created') {
            return 'positive' as const;
        }
        if (description === 'deleted' || description === 'policy_overridden') {
            return 'negative' as const;
        }
        if (description === 'bulk_stock_adjusted') {
            return 'warning' as const;
        }
        return 'info' as const;
    };

    const columns: TableColumn<ActivityLogDto>[] = [
        {
            key: 'time',
            header: t('reports.audit_time'),
            render: (row) => (
                <span className="whitespace-nowrap text-xs text-zinc-500">
                    {new Date(row.created_at).toLocaleString()}
                </span>
            ),
        },
        {
            key: 'causer',
            header: t('reports.audit_actor'),
            render: (row) => (
                <span className="font-medium text-zinc-900">
                    {row.causer_name ?? row.causer?.name ?? t('reports.system_actor')}
                </span>
            ),
        },
        {
            key: 'action',
            header: t('reports.audit_event'),
            render: (row) => (
                <Badge variant={eventBadgeVariant(row.description)}>
                    {row.event_label ?? row.description}
                </Badge>
            ),
        },
        {
            key: 'subject',
            header: t('reports.audit_subject'),
            render: (row) => (
                <div className="min-w-0">
                    <p className="text-sm font-medium text-zinc-900">
                        {row.summary ?? row.subject_label ?? '—'}
                    </p>
                    {row.subject_label && (
                        <p className="text-xs text-zinc-500 capitalize">{row.subject_label}</p>
                    )}
                </div>
            ),
        },
    ];

    return (
        <AppLayout title={t('reports.audit_title')}>
            <Head title={t('reports.audit_title')} />

            <p className="mb-6 text-body-md text-body">{t('reports.audit_subtitle')}</p>

            <Card tone="content" className="mb-6">
                <form onSubmit={applyFilter} className="grid grid-cols-1 gap-4 sm:grid-cols-5">
                    <Select value={causerId} onChange={(e) => setCauserId(e.target.value)}>
                        <option value="">{t('reports.all_actors')}</option>
                        {users.map((u) => (
                            <option key={u.id} value={u.id}>
                                {u.name}
                            </option>
                        ))}
                    </Select>
                    <Select value={subjectType} onChange={(e) => setSubjectType(e.target.value)}>
                        <option value="">{t('reports.all_subjects')}</option>
                        {subjectTypes.map((st) => (
                            <option key={st.value} value={st.value}>
                                {st.label}
                            </option>
                        ))}
                    </Select>
                    <Input type="date" value={from} onChange={(e) => setFrom(e.target.value)} />
                    <Input type="date" value={to} onChange={(e) => setTo(e.target.value)} />
                    <Button type="submit" variant="secondary">
                        {t('common.filter')}
                    </Button>
                </form>
            </Card>

            <Card tone="content">
                <Table
                    columns={columns}
                    rows={logs.data}
                    keyExtractor={(row) => row.id}
                    emptyState={
                        <EmptyState
                            title={t('common.empty_title')}
                            description={t('common.empty_description')}
                        />
                    }
                />
            </Card>
        </AppLayout>
    );
}
