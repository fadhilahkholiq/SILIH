import { ChangeEvent, FormEvent, useEffect, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import axios from 'axios';
import { Badge } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { FileUpload } from '@/Components/FileUpload';
import { Input } from '@/Components/Input';
import { Modal } from '@/Components/Modal';
import { Select } from '@/Components/Select';
import { Toast } from '@/Components/Toast';
import { compressImage } from '@/Features/ImageCompress/compressImage';
import { QrScannerModal } from '@/Features/QrScanner/QrScannerModal';
import { SignatureCanvas } from '@/Features/SignaturePad/SignatureCanvas';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { AssetType, BorrowerDto, ChecklistResultItem, DepositType, ReservationDto, SharedPageProps } from '@/types';

interface ScanResponse {
    kind: 'unit' | 'asset';
    asset: {
        id: number;
        name: string;
        sku: string;
        asset_type: AssetType;
        checklist_template: string[];
        deposit_amount: number;
        available_quantity: number;
        total_quantity: number;
    };
    unit: {
        id: number;
        unit_code: string;
        condition: string;
        status: string;
    } | null;
    available: boolean;
    kit_components: Array<{ name: string; sku: string; unit_code?: string | null; quantity: number }>;
}

interface CartItem {
    key: string;
    asset_id: number;
    asset_unit_id: number | null;
    name: string;
    code: string;
    asset_type: AssetType;
    available_quantity: number;
    quantity: number;
    condition_out: 'good' | 'fair' | 'needs_repair';
    checklist_results: ChecklistResultItem[];
    kit_components: Array<{ name: string; sku: string; unit_code?: string | null; quantity: number }>;
    notes: string;
    photos: File[];
}

interface CheckoutPageProps {
    initialBorrowers: BorrowerDto[];
    initialScanCode: string;
    defaultDueAt: string;
    preloadedReservation?: ReservationDto | null;
}

export default function Checkout({
    initialBorrowers,
    initialScanCode,
    defaultDueAt,
    preloadedReservation = null,
}: CheckoutPageProps) {
    const { auth, features, errors } = usePage<SharedPageProps & { errors: Record<string, string> }>().props;
    const { t } = useTranslation();
    const isSuperAdmin = auth.user?.roles.includes('super_admin') ?? false;

    const [scannerOpen, setScannerOpen] = useState(false);
    const [scanCodeInput, setScanCodeInput] = useState('');
    const [scanFeedback, setScanFeedback] = useState<{ message: string; tone: 'positive' | 'warning' | 'negative' } | null>(null);

    const [cart, setCart] = useState<CartItem[]>(() =>
        (preloadedReservation?.items ?? []).map((item) => ({
            key: item.asset_unit_id ? `unit-${item.asset_unit_id}` : `asset-${item.asset_id}`,
            asset_id: item.asset_id,
            asset_unit_id: item.asset_unit_id,
            name: item.asset?.name ?? '',
            code: item.asset_unit?.unit_code ?? item.asset?.sku ?? '',
            asset_type: item.asset?.asset_type ?? 'bulk',
            available_quantity: Math.max(item.quantity, item.asset?.available_quantity ?? item.quantity),
            quantity: item.quantity,
            condition_out: 'good',
            checklist_results: (item.asset?.checklist_template ?? []).map((label) => ({
                item: label,
                checked: true,
                note: '',
            })),
            kit_components: [],
            notes: '',
            photos: [],
        })),
    );
    const [borrowers, setBorrowers] = useState<BorrowerDto[]>(() => {
        if (
            preloadedReservation?.borrower &&
            !initialBorrowers.some((b) => b.id === preloadedReservation.borrower?.id)
        ) {
            return [preloadedReservation.borrower, ...initialBorrowers];
        }
        return initialBorrowers;
    });
    const [borrowerQuery, setBorrowerQuery] = useState('');
    const [selectedBorrowerId, setSelectedBorrowerId] = useState<string>(
        preloadedReservation?.borrower_id
            ? String(preloadedReservation.borrower_id)
            : initialBorrowers[0]?.id
              ? String(initialBorrowers[0].id)
              : '',
    );

    const [walkInModalOpen, setWalkInModalOpen] = useState(false);
    const [walkIn, setWalkIn] = useState({ name: '', phone: '', organization_unit: '' });

    const [dueAt, setDueAt] = useState(defaultDueAt);
    const [purpose, setPurpose] = useState(preloadedReservation?.purpose ?? '');
    const [notes, setNotes] = useState('');
    const [depositType, setDepositType] = useState<'' | DepositType>('');
    const [depositAmount, setDepositAmount] = useState('');
    const [depositDescription, setDepositDescription] = useState('');
    const [borrowerSignature, setBorrowerSignature] = useState<string | null>(null);
    const [operatorSignature, setOperatorSignature] = useState<string | null>(null);
    const [policyOverride, setPolicyOverride] = useState(false);
    const [submitting, setSubmitting] = useState(false);

    const handleScanCode = async (code: string) => {
        const trimmed = code.trim();
        if (!trimmed) {
            return;
        }

        try {
            const { data } = await axios.get<ScanResponse>(`/api/operator/scan/${encodeURIComponent(trimmed)}`);

            if (!data.available) {
                setScanFeedback({
                    message: t('loans.item_unavailable_scan', { name: data.asset.name }),
                    tone: 'negative',
                });
                return;
            }

            const key = data.unit ? `unit-${data.unit.id}` : `asset-${data.asset.id}`;
            const exists = cart.find((item) => item.key === key);

            if (exists) {
                if (data.asset.asset_type === 'bulk') {
                    setCart((prev) =>
                        prev.map((item) =>
                            item.key === key && item.quantity < item.available_quantity
                                ? { ...item, quantity: item.quantity + 1 }
                                : item,
                        ),
                    );
                    setScanFeedback({
                        message: t('loans.scan_incremented', { name: data.asset.name }),
                        tone: 'positive',
                    });
                } else {
                    // Skip duplicate serialized or kit scans automatically
                    setScanFeedback({
                        message: t('loans.duplicate_scan_skipped', { code: data.unit?.unit_code ?? data.asset.sku }),
                        tone: 'warning',
                    });
                }
                return;
            }

            const newItem: CartItem = {
                key,
                asset_id: data.asset.id,
                asset_unit_id: data.unit?.id ?? null,
                name: data.asset.name,
                code: data.unit?.unit_code ?? data.asset.sku,
                asset_type: data.asset.asset_type,
                available_quantity: data.asset.available_quantity,
                quantity: 1,
                condition_out: 'good',
                checklist_results: (data.asset.checklist_template ?? []).map((label) => ({
                    item: label,
                    checked: true,
                    note: '',
                })),
                kit_components: data.kit_components ?? [],
                notes: '',
                photos: [],
            };

            setCart((prev) => [...prev, newItem]);
            setScanFeedback({
                message: t('loans.added_to_cart', { name: newItem.name }),
                tone: 'positive',
            });
        } catch {
            setScanFeedback({
                message: t('loans.scan_not_found'),
                tone: 'negative',
            });
        }
    };

    useEffect(() => {
        if (initialScanCode) {
            handleScanCode(initialScanCode);
        }
    }, [initialScanCode]);

    const searchBorrowers = async (q: string) => {
        setBorrowerQuery(q);
        try {
            const { data } = await axios.get<{ borrowers: BorrowerDto[] }>('/api/operator/borrowers/search', {
                params: { q },
            });
            setBorrowers(data.borrowers);
            if (data.borrowers.length > 0 && !data.borrowers.some((b) => String(b.id) === selectedBorrowerId)) {
                setSelectedBorrowerId(String(data.borrowers[0].id));
            }
        } catch {
            // Keep existing list on transient error
        }
    };

    const handleCreateWalkIn = async (event: FormEvent) => {
        event.preventDefault();
        try {
            const { data } = await axios.post<{ borrower: BorrowerDto }>('/admin/borrowers', walkIn);
            setBorrowers((prev) => [data.borrower, ...prev]);
            setSelectedBorrowerId(String(data.borrower.id));
            setWalkIn({ name: '', phone: '', organization_unit: '' });
            setWalkInModalOpen(false);
        } catch {
            // Validation feedback handled via state if needed
        }
    };

    const handleItemPhotoUpload = async (key: string, event: ChangeEvent<HTMLInputElement>) => {
        const files = Array.from(event.target.files ?? []);
        if (files.length === 0) {
            return;
        }
        const compressed = await Promise.all(files.slice(0, 3).map((file) => compressImage(file)));
        setCart((prev) =>
            prev.map((item) => (item.key === key ? { ...item, photos: [...item.photos, ...compressed].slice(0, 5) } : item)),
        );
    };

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();
        if (cart.length === 0 || !selectedBorrowerId) {
            return;
        }
        setSubmitting(true);

        const payload: Record<string, unknown> = {
            borrower_id: Number(selectedBorrowerId),
            due_at: dueAt,
            purpose: purpose || null,
            notes: notes || null,
            policy_override: isSuperAdmin ? policyOverride : false,
            items: cart.map((item) => ({
                asset_id: item.asset_id,
                asset_unit_id: item.asset_unit_id,
                quantity: item.quantity,
                condition_out: item.condition_out,
                checklist_results: item.checklist_results,
                notes: item.notes || null,
                photos: item.photos,
            })),
        };

        if (features.bast_pdf) {
            payload.borrower_signature = borrowerSignature;
            payload.operator_signature = operatorSignature;
        }

        if (features.deposits && depositType) {
            payload.deposit = {
                type: depositType,
                amount: depositType === 'cash' && depositAmount ? Number(depositAmount) : null,
                description: depositDescription || null,
            };
        }

        const targetUrl = preloadedReservation
            ? `/admin/reservations/${preloadedReservation.id}/convert`
            : '/admin/loans';

        router.post(targetUrl, payload as never, {
            forceFormData: true,
            onFinish: () => setSubmitting(false),
        });
    };

    return (
        <AppLayout title={t('loans.checkout_title')}>
            <Head title={t('loans.checkout_title')} />

            <form onSubmit={handleSubmit} className="flex flex-col gap-6 pb-20">
                {/* Step 1: Mobile-first Scan Bar */}
                <Card tone="sage">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div className="flex-1">
                            <Input
                                label={t('loans.scan_input_label')}
                                value={scanCodeInput}
                                onChange={(e) => setScanCodeInput(e.target.value)}
                                placeholder={t('loans.manual_code_placeholder')}
                            />
                        </div>
                        <Button
                            variant="secondary"
                            onClick={() => {
                                handleScanCode(scanCodeInput);
                                setScanCodeInput('');
                            }}
                        >
                            {t('loans.add_to_cart')}
                        </Button>
                        <Button variant="primary" onClick={() => setScannerOpen(true)}>
                            {t('loans.open_camera_scanner')}
                        </Button>
                    </div>

                    {scanFeedback && (
                        <div className="mt-3">
                            <Toast
                                message={scanFeedback.message}
                                tone={scanFeedback.tone}
                                onDismiss={() => setScanFeedback(null)}
                            />
                        </div>
                    )}
                    {errors.items && (
                        <p className="mt-2 text-body-sm font-semibold text-negative">{errors.items}</p>
                    )}
                </Card>

                {/* Step 2: Cart Items & Pre-checkout Inspections */}
                <Card tone="content">
                    <div className="mb-4 flex items-center justify-between">
                        <h2 className="text-display-xs font-semibold text-ink">
                            {t('loans.checkout_cart')} ({cart.length})
                        </h2>
                    </div>

                    {cart.length === 0 ? (
                        <p className="text-body-sm text-mute">{t('loans.cart_empty_hint')}</p>
                    ) : (
                        <div className="flex flex-col gap-4">
                            {cart.map((item) => (
                                <div key={item.key} className="rounded-xl border border-canvas-soft p-4">
                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <div className="flex items-center gap-2">
                                                <Badge variant="neutral">{t(`enums.asset_type.${item.asset_type}`)}</Badge>
                                                <code className="text-caption font-semibold text-body">{item.code}</code>
                                            </div>
                                            <p className="mt-1 text-body-md font-bold text-ink">{item.name}</p>
                                        </div>

                                        <div className="flex items-center gap-2">
                                            {item.asset_type === 'bulk' && (
                                                <div className="inline-flex items-center gap-1 rounded-xl border border-ink px-1 py-0.5">
                                                    <button
                                                        type="button"
                                                        className="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg font-bold text-ink hover:bg-canvas-soft"
                                                        onClick={() =>
                                                            setCart((prev) =>
                                                                prev.map((c) =>
                                                                    c.key === item.key && c.quantity > 1
                                                                        ? { ...c, quantity: c.quantity - 1 }
                                                                        : c,
                                                                ),
                                                            )
                                                        }
                                                    >
                                                        -
                                                    </button>
                                                    <span className="min-w-[2.5ch] text-center font-bold">{item.quantity}</span>
                                                    <button
                                                        type="button"
                                                        className="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-lg font-bold text-ink hover:bg-canvas-soft"
                                                        onClick={() =>
                                                            setCart((prev) =>
                                                                prev.map((c) =>
                                                                    c.key === item.key && c.quantity < c.available_quantity
                                                                        ? { ...c, quantity: c.quantity + 1 }
                                                                        : c,
                                                                ),
                                                            )
                                                        }
                                                    >
                                                        +
                                                    </button>
                                                </div>
                                            )}

                                            <Button
                                                variant="tertiary"
                                                className="px-3 py-1.5 text-caption"
                                                onClick={() => setCart((prev) => prev.filter((c) => c.key !== item.key))}
                                            >
                                                {t('catalog.remove')}
                                            </Button>
                                        </div>
                                    </div>

                                    {item.kit_components.length > 0 && (
                                        <div className="mt-3 rounded-md bg-canvas-soft p-3 text-caption text-body">
                                            <strong>{t('catalog.kit_components')}:</strong>{' '}
                                            {item.kit_components.map((kc) => `${kc.name} × ${kc.quantity}`).join(', ')}
                                        </div>
                                    )}

                                    <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <Select
                                            label={t('loans.condition_out')}
                                            value={item.condition_out}
                                            onChange={(e) =>
                                                setCart((prev) =>
                                                    prev.map((c) =>
                                                        c.key === item.key
                                                            ? { ...c, condition_out: e.target.value as 'good' | 'fair' | 'needs_repair' }
                                                            : c,
                                                    ),
                                                )
                                            }
                                            options={[
                                                { value: 'good', label: t('enums.unit_condition.good') },
                                                { value: 'fair', label: t('enums.unit_condition.fair') },
                                                { value: 'needs_repair', label: t('enums.unit_condition.needs_repair') },
                                            ]}
                                        />
                                        <div>
                                            <FileUpload
                                                label={t('loans.inspection_photos')}
                                                accept="image/*"
                                                multiple
                                                onChange={(e) => handleItemPhotoUpload(item.key, e)}
                                                selectedText={
                                                    item.photos.length > 0
                                                        ? t('loans.photos_ready', { count: item.photos.length })
                                                        : undefined
                                                }
                                            />
                                        </div>
                                    </div>

                                    {item.checklist_results.length > 0 && (
                                        <div className="mt-3 flex flex-wrap gap-3">
                                            {item.checklist_results.map((chk, chkIdx) => (
                                                <label
                                                    key={chkIdx}
                                                    className="inline-flex items-center gap-2 rounded-pill bg-canvas-soft px-3 py-1.5 text-caption font-semibold text-ink"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        checked={chk.checked}
                                                        onChange={(e) =>
                                                            setCart((prev) =>
                                                                prev.map((c) =>
                                                                    c.key === item.key
                                                                        ? {
                                                                              ...c,
                                                                              checklist_results: c.checklist_results.map(
                                                                                  (row, idx) =>
                                                                                      idx === chkIdx
                                                                                          ? { ...row, checked: e.target.checked }
                                                                                          : row,
                                                                              ),
                                                                          }
                                                                        : c,
                                                                ),
                                                            )
                                                        }
                                                        className="h-3.5 w-3.5 accent-ink"
                                                    />
                                                    <span>{chk.item}</span>
                                                </label>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>
                    )}
                </Card>

                {/* Step 3: Borrower & Loan Terms */}
                <Card tone="content">
                    <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-display-xs font-semibold text-ink">{t('loans.borrower_section')}</h2>
                        <Button variant="tertiary" className="px-4 py-2 text-caption" onClick={() => setWalkInModalOpen(true)}>
                            {t('loans.quick_walk_in')}
                        </Button>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Input
                            label={t('loans.search_borrower_placeholder')}
                            value={borrowerQuery}
                            onChange={(e) => searchBorrowers(e.target.value)}
                        />
                        <Select
                            label={t('loans.select_borrower')}
                            value={selectedBorrowerId}
                            onChange={(e) => setSelectedBorrowerId(e.target.value)}
                            error={errors.borrower_id}
                            required
                        >
                            <option value="">{t('catalog.select_option')}</option>
                            {borrowers.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {b.name} ({b.phone})
                                </option>
                            ))}
                        </Select>
                        <Input
                            label={t('loans.due_at')}
                            type="datetime-local"
                            value={dueAt}
                            onChange={(e) => setDueAt(e.target.value)}
                            error={errors.due_at}
                            required
                        />
                        <Input
                            label={t('loans.purpose')}
                            value={purpose}
                            onChange={(e) => setPurpose(e.target.value)}
                        />
                        <div className="sm:col-span-2">
                            <Input
                                label={t('catalog.notes')}
                                value={notes}
                                onChange={(e) => setNotes(e.target.value)}
                            />
                        </div>
                    </div>
                </Card>

                {/* Step 4: Optional Deposit */}
                {features.deposits && (
                    <Card tone="content">
                        <h2 className="mb-4 text-display-xs font-semibold text-ink">{t('loans.deposit_title')}</h2>
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <Select
                                label={t('loans.deposit_type')}
                                value={depositType}
                                onChange={(e) => setDepositType(e.target.value as '' | DepositType)}
                                options={[
                                    { value: '', label: t('loans.no_deposit') },
                                    { value: 'cash', label: t('enums.deposit_type.cash') },
                                    { value: 'identity_card', label: t('enums.deposit_type.identity_card') },
                                    { value: 'other', label: t('enums.deposit_type.other') },
                                ]}
                            />
                            {depositType === 'cash' && (
                                <Input
                                    label={t('loans.deposit_amount')}
                                    type="number"
                                    min={0}
                                    value={depositAmount}
                                    onChange={(e) => setDepositAmount(e.target.value)}
                                />
                            )}
                            <Input
                                label={t('catalog.description')}
                                value={depositDescription}
                                onChange={(e) => setDepositDescription(e.target.value)}
                            />
                        </div>
                        {errors.deposit && (
                            <p className="mt-2 text-body-sm font-semibold text-negative">{errors.deposit}</p>
                        )}
                    </Card>
                )}

                {/* Step 5: Digital Signatures for BAST */}
                {features.bast_pdf && (
                    <Card tone="content">
                        <h2 className="mb-4 text-display-xs font-semibold text-ink">{t('loans.signatures_title')}</h2>
                        <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <SignatureCanvas
                                label={t('loans.borrower_signature')}
                                onChange={setBorrowerSignature}
                            />
                            <SignatureCanvas
                                label={t('loans.operator_signature')}
                                onChange={setOperatorSignature}
                            />
                        </div>
                        {errors.borrower_signature && (
                            <p className="mt-2 text-body-sm font-semibold text-negative">{errors.borrower_signature}</p>
                        )}
                    </Card>
                )}

                {features.policies && isSuperAdmin && (
                    <label className="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-canvas-soft bg-canvas px-4 py-2 text-body-sm font-semibold text-ink">
                        <input
                            type="checkbox"
                            checked={policyOverride}
                            onChange={(e) => setPolicyOverride(e.target.checked)}
                            className="h-4 w-4 accent-ink"
                        />
                        <span>{t('loans.policy_override_label')}</span>
                    </label>
                )}

                {errors.loan && <Toast message={errors.loan} tone="negative" />}

                <div className="flex justify-end gap-3">
                    <Button
                        type="submit"
                        variant="primary"
                        loading={submitting}
                        disabled={cart.length === 0 || !selectedBorrowerId}
                        className="w-full sm:w-auto"
                    >
                        {submitting ? t('common.loading') : t('loans.confirm_checkout')}
                    </Button>
                </div>
            </form>

            <QrScannerModal
                open={scannerOpen}
                onClose={() => setScannerOpen(false)}
                onDetected={(code) => {
                    handleScanCode(code);
                    setScannerOpen(false);
                }}
            />

            <Modal
                open={walkInModalOpen}
                onClose={() => setWalkInModalOpen(false)}
                title={t('loans.quick_walk_in')}
            >
                <form onSubmit={handleCreateWalkIn} className="flex flex-col gap-4">
                    <Input
                        label={t('loans.borrower_name')}
                        value={walkIn.name}
                        onChange={(e) => setWalkIn({ ...walkIn, name: e.target.value })}
                        required
                    />
                    <Input
                        label={t('loans.borrower_phone')}
                        value={walkIn.phone}
                        onChange={(e) => setWalkIn({ ...walkIn, phone: e.target.value })}
                        required
                    />
                    <Input
                        label={t('loans.organization_unit')}
                        value={walkIn.organization_unit}
                        onChange={(e) => setWalkIn({ ...walkIn, organization_unit: e.target.value })}
                    />
                    <div className="flex justify-end gap-3">
                        <Button variant="secondary" onClick={() => setWalkInModalOpen(false)}>
                            {t('common.cancel')}
                        </Button>
                        <Button type="submit" variant="primary">
                            {t('common.save')}
                        </Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
