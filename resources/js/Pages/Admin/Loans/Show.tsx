import { ChangeEvent, FormEvent, useState } from 'react';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Badge, BadgeVariant } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { FileUpload } from '@/Components/FileUpload';
import { Input } from '@/Components/Input';
import { Modal } from '@/Components/Modal';
import { Select } from '@/Components/Select';
import { Table, TableColumn } from '@/Components/Table';
import { Toast } from '@/Components/Toast';
import { compressImage } from '@/Features/ImageCompress/compressImage';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { LoanDto, LoanItemDto, LoanItemStatus, LoanStatus, SharedPageProps, UnitCondition } from '@/types';

interface LoanShowProps {
    loan: LoanDto;
    whatsappUrl: string | null;
    canProcess: boolean;
    canDownloadBast: boolean;
}

const loanBadgeVariant: Record<LoanStatus, BadgeVariant> = {
    active: 'info',
    partially_returned: 'warning',
    returned: 'positive',
    overdue: 'negative',
    cancelled: 'neutral',
};

const itemBadgeVariant: Record<LoanItemStatus, BadgeVariant> = {
    loaned: 'info',
    partially_returned: 'warning',
    returned: 'positive',
    damaged: 'negative',
    lost: 'negative',
};

interface CheckinDraftLine {
    selected: boolean;
    loan_item_id: number;
    label: string;
    remaining: number;
    quantity_returned: number;
    condition_in: UnitCondition;
    notes: string;
    photos: File[];
}

export default function LoanShow({
    loan,
    whatsappUrl,
    canProcess,
    canDownloadBast,
}: LoanShowProps) {
    const { features, errors } = usePage<SharedPageProps & { errors: Record<string, string> }>().props;
    const { t } = useTranslation();

    const [checkinModalOpen, setCheckinModalOpen] = useState(false);
    const [renewModalOpen, setRenewModalOpen] = useState(false);

    const openReturnableItems = (loan.items ?? []).filter(
        (item) => item.status === 'loaned' || item.status === 'partially_returned',
    );

    const [checkinLines, setCheckinLines] = useState<CheckinDraftLine[]>([]);

    const renewForm = useForm({
        due_at: new Date(new Date(loan.due_at).getTime() + 3 * 86400000).toISOString().slice(0, 16),
        notes: '',
    });

    const openCheckinModal = () => {
        setCheckinLines(
            openReturnableItems.map((item) => ({
                selected: true,
                loan_item_id: item.id,
                label: `${item.asset?.name ?? ''} (${item.asset_unit?.unit_code ?? item.asset?.sku ?? ''})`,
                remaining: item.quantity_loaned - item.quantity_returned,
                quantity_returned: item.quantity_loaned - item.quantity_returned,
                condition_in: 'good',
                notes: '',
                photos: [],
            })),
        );
        setCheckinModalOpen(true);
    };

    const handleCheckinPhoto = async (loanItemId: number, event: ChangeEvent<HTMLInputElement>) => {
        const files = Array.from(event.target.files ?? []);
        if (files.length === 0) {
            return;
        }
        const compressed = await Promise.all(files.slice(0, 3).map((f) => compressImage(f)));
        setCheckinLines((prev) =>
            prev.map((line) =>
                line.loan_item_id === loanItemId ? { ...line, photos: [...line.photos, ...compressed].slice(0, 5) } : line,
            ),
        );
    };

    const submitCheckin = (event: FormEvent) => {
        event.preventDefault();
        const selected = checkinLines.filter((l) => l.selected);
        if (selected.length === 0) {
            return;
        }

        router.post(
            `/admin/loans/${loan.id}/checkin`,
            {
                items: selected.map((l) => ({
                    loan_item_id: l.loan_item_id,
                    quantity_returned: l.quantity_returned,
                    condition_in: l.condition_in,
                    notes: l.notes || null,
                    photos: l.photos,
                })),
            } as never,
            {
                forceFormData: true,
                onSuccess: () => setCheckinModalOpen(false),
            },
        );
    };

    const submitRenew = (event: FormEvent) => {
        event.preventDefault();
        renewForm.post(`/admin/loans/${loan.id}/renew`, {
            onSuccess: () => setRenewModalOpen(false),
        });
    };

    const handleDepositAction = (depositId: number, status: 'returned' | 'forfeited') => {
        router.patch(`/admin/loans/${loan.id}/deposits/${depositId}`, { status });
    };

    const itemColumns: TableColumn<LoanItemDto>[] = [
        {
            key: 'asset',
            header: t('catalog.asset_name'),
            render: (row) => (
                <div>
                    <p className="font-semibold text-ink">{row.asset?.name}</p>
                    <p className="text-caption text-mute">
                        {row.asset_unit?.unit_code ?? row.asset?.sku}
                        {row.parent_kit_asset ? ` · ${row.parent_kit_asset.name}` : ''}
                    </p>
                </div>
            ),
        },
        {
            key: 'qty',
            header: t('catalog.quantity'),
            align: 'right',
            render: (row) => `${row.quantity_returned} / ${row.quantity_loaned}`,
        },
        {
            key: 'condition',
            header: t('catalog.condition'),
            render: (row) => (
                <div className="text-caption">
                    <p>{t(`enums.unit_condition.${row.condition_out}`)}</p>
                    {row.condition_in && (
                        <p className="text-mute">→ {t(`enums.unit_condition.${row.condition_in}`)}</p>
                    )}
                </div>
            ),
        },
        {
            key: 'status',
            header: t('catalog.status'),
            render: (row) => (
                <Badge variant={itemBadgeVariant[row.status]}>
                    {t(`enums.loan_item_status.${row.status}`)}
                </Badge>
            ),
        },
    ];

    const isClosed = loan.status === 'returned' || loan.status === 'cancelled';

    return (
        <AppLayout title={loan.loan_code}>
            <Head title={loan.loan_code} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div className="flex items-center gap-3">
                    <Badge variant={loanBadgeVariant[loan.status]}>
                        {t(`enums.loan_status.${loan.status}`)}
                    </Badge>
                    <span className="text-body-sm text-body">
                        {t('loans.due_at')}: {new Date(loan.due_at).toLocaleString()}
                    </span>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    {whatsappUrl && (
                        <a
                            href={whatsappUrl}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center rounded-sm border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-sm font-medium text-emerald-700 transition hover:bg-emerald-100"
                        >
                            {t('loans.send_whatsapp')}
                        </a>
                    )}
                    {features.bast_pdf && canDownloadBast && (
                        <a
                            href={`/loans/${loan.id}/bast`}
                            className="inline-flex items-center rounded-sm border border-zinc-200 bg-white px-3 py-1.5 text-sm font-medium text-zinc-700 shadow-xs transition hover:border-zinc-300 hover:bg-zinc-50"
                        >
                            {t('loans.download_bast')}
                        </a>
                    )}
                    {canProcess && !isClosed && (
                        <>
                            <Button variant="secondary" onClick={() => setRenewModalOpen(true)}>
                                {t('loans.renew_loan')}
                            </Button>
                            <Button variant="primary" onClick={openCheckinModal}>
                                {t('loans.process_checkin')}
                            </Button>
                        </>
                    )}
                </div>
            </div>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <Card tone="content" className="lg:col-span-2">
                    <h2 className="mb-4 text-display-xs font-semibold text-ink">{t('loans.loan_items_title')}</h2>
                    <Table
                        columns={itemColumns}
                        rows={loan.items ?? []}
                        keyExtractor={(row) => row.id}
                    />
                </Card>

                <div className="flex flex-col gap-6">
                    <Card tone="content">
                        <h2 className="text-display-xs font-semibold text-ink">{t('loans.borrower_section')}</h2>
                        <dl className="mt-4 flex flex-col gap-2 text-body-sm">
                            <div>
                                <dt className="text-mute">{t('loans.borrower_name')}</dt>
                                <dd className="font-semibold text-ink">{loan.borrower?.name}</dd>
                            </div>
                            <div>
                                <dt className="text-mute">{t('loans.borrower_phone')}</dt>
                                <dd className="font-semibold text-ink">{loan.borrower?.phone}</dd>
                            </div>
                            <div>
                                <dt className="text-mute">{t('loans.operator_name')}</dt>
                                <dd className="font-semibold text-ink">{loan.operator?.name}</dd>
                            </div>
                            {loan.purpose && (
                                <div>
                                    <dt className="text-mute">{t('loans.purpose')}</dt>
                                    <dd className="text-ink">{loan.purpose}</dd>
                                </div>
                            )}
                        </dl>
                    </Card>

                    {features.deposits && (loan.deposits ?? []).length > 0 && (
                        <Card tone="sage">
                            <h2 className="text-display-xs font-semibold text-ink">{t('loans.deposit_title')}</h2>
                            <div className="mt-4 flex flex-col gap-3">
                                {(loan.deposits ?? []).map((dep) => (
                                    <div key={dep.id} className="rounded-md bg-canvas p-3 text-body-sm">
                                        <div className="flex items-center justify-between">
                                            <span className="font-semibold text-ink">
                                                {t(`enums.deposit_type.${dep.type}`)}
                                            </span>
                                            <Badge variant={dep.status === 'returned' ? 'positive' : dep.status === 'forfeited' ? 'negative' : 'warning'}>
                                                {t(`enums.deposit_status.${dep.status}`)}
                                            </Badge>
                                        </div>
                                        {dep.amount && <p className="mt-1 font-semibold text-ink">{dep.amount}</p>}
                                        {dep.description && <p className="text-caption text-body">{dep.description}</p>}
                                        {canProcess && dep.status === 'held' && (
                                            <div className="mt-3 flex gap-1.5">
                                                <Button
                                                    variant="primary"
                                                    size="sm"
                                                    onClick={() => handleDepositAction(dep.id, 'returned')}
                                                >
                                                    {t('loans.return_deposit')}
                                                </Button>
                                                <Button
                                                    variant="tertiary"
                                                    size="sm"
                                                    onClick={() => handleDepositAction(dep.id, 'forfeited')}
                                                >
                                                    {t('loans.forfeit_deposit')}
                                                </Button>
                                            </div>
                                        )}
                                    </div>
                                ))}
                            </div>
                        </Card>
                    )}
                </div>
            </div>

            <Modal
                open={checkinModalOpen}
                onClose={() => setCheckinModalOpen(false)}
                title={t('loans.process_checkin')}
                maxWidthClass="max-w-2xl"
            >
                <form onSubmit={submitCheckin} className="flex flex-col gap-4">
                    {errors.items && <Toast message={errors.items} tone="negative" />}
                    {errors.loan && <Toast message={errors.loan} tone="negative" />}

                    {checkinLines.map((line) => (
                        <div key={line.loan_item_id} className="rounded-md border border-canvas-soft p-3">
                            <label className="flex min-h-[44px] items-center gap-2 py-1 font-semibold text-ink">
                                <input
                                    type="checkbox"
                                    checked={line.selected}
                                    onChange={(e) =>
                                        setCheckinLines((prev) =>
                                            prev.map((l) =>
                                                l.loan_item_id === line.loan_item_id
                                                    ? { ...l, selected: e.target.checked }
                                                    : l,
                                            ),
                                        )
                                    }
                                    className="h-4 w-4 accent-ink"
                                />
                                <span>{line.label}</span>
                            </label>

                            {line.selected && (
                                <div className="mt-3 flex flex-col gap-3">
                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        <Input
                                            label={t('loans.return_qty')}
                                            type="number"
                                            min={1}
                                            max={line.remaining}
                                            value={String(line.quantity_returned)}
                                            onChange={(e) =>
                                                setCheckinLines((prev) =>
                                                    prev.map((l) =>
                                                        l.loan_item_id === line.loan_item_id
                                                            ? { ...l, quantity_returned: Number(e.target.value) }
                                                            : l,
                                                    ),
                                                )
                                            }
                                        />
                                        <Select
                                            label={t('loans.condition_in')}
                                            value={line.condition_in}
                                            onChange={(e) =>
                                                setCheckinLines((prev) =>
                                                    prev.map((l) =>
                                                        l.loan_item_id === line.loan_item_id
                                                            ? { ...l, condition_in: e.target.value as UnitCondition }
                                                            : l,
                                                    ),
                                                )
                                            }
                                            options={[
                                                { value: 'good', label: t('enums.unit_condition.good') },
                                                { value: 'fair', label: t('enums.unit_condition.fair') },
                                                { value: 'needs_repair', label: t('enums.unit_condition.needs_repair') },
                                                { value: 'damaged', label: t('enums.unit_condition.damaged') },
                                                { value: 'lost', label: t('enums.unit_condition.lost') },
                                            ]}
                                        />
                                        <div>
                                            <FileUpload
                                                label={t('loans.inspection_photos')}
                                                accept="image/*"
                                                multiple
                                                onChange={(e) => handleCheckinPhoto(line.loan_item_id, e)}
                                                selectedText={
                                                    line.photos.length > 0
                                                        ? t('loans.photos_ready', { count: line.photos.length })
                                                        : undefined
                                                }
                                            />
                                        </div>
                                    </div>
                                    <Input
                                        label={t('catalog.notes')}
                                        value={line.notes}
                                        onChange={(e) =>
                                            setCheckinLines((prev) =>
                                                prev.map((l) =>
                                                    l.loan_item_id === line.loan_item_id
                                                        ? { ...l, notes: e.target.value }
                                                        : l,
                                                ),
                                            )
                                        }
                                    />
                                </div>
                            )}
                        </div>
                    ))}

                    <div className="flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setCheckinModalOpen(false)}>
                            {t('common.cancel')}
                        </Button>
                        <Button type="submit" variant="primary">
                            {t('common.confirm')}
                        </Button>
                    </div>
                </form>
            </Modal>

            <Modal
                open={renewModalOpen}
                onClose={() => setRenewModalOpen(false)}
                title={t('loans.renew_loan')}
            >
                <form onSubmit={submitRenew} className="flex flex-col gap-4">
                    <Input
                        label={t('loans.new_due_at')}
                        type="datetime-local"
                        value={renewForm.data.due_at}
                        onChange={(e) => renewForm.setData('due_at', e.target.value)}
                        error={renewForm.errors.due_at}
                        required
                    />
                    <Input
                        label={t('catalog.notes')}
                        value={renewForm.data.notes}
                        onChange={(e) => renewForm.setData('notes', e.target.value)}
                    />
                    <div className="flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setRenewModalOpen(false)}>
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
