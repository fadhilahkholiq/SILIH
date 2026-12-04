import { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    Banknote,
    BookOpen,
    Boxes,
    Check,
    CheckSquare,
    ChevronRight,
    Copy,
    Folder,
    Layers,
    MapPin,
    MessageCircle,
    Package,
    Pencil,
    QrCode,
    Tag,
} from 'lucide-react';
import { useTranslation } from '@/hooks/useTranslation';
import { PublicLayout } from '@/Layouts/PublicLayout';
import {
    AssetDto,
    AssetUnitDto,
    CustomFieldDefinition,
    LocationHierarchyRef,
    SharedPageProps,
} from '@/types';

interface ItemDetailProps {
    asset: AssetDto;
    unit: AssetUnitDto | null;
    canProcessLoan: boolean;
    canEditAsset?: boolean;
    scanCode: string;
}

const UPPERCASE_ACRONYMS = new Set([
    'ISBN',
    'ISSN',
    'SKU',
    'ID',
    'QR',
    'URL',
    'RAM',
    'CPU',
    'GPU',
    'SSD',
    'HDD',
    'USB',
    'HDMI',
    'LED',
    'LCD',
    'AC',
    'DC',
    'PIN',
    'HP',
]);

function formatAttributeLabel(key: string, schema: CustomFieldDefinition[] | null | undefined): string {
    const matched = schema?.find((field) => field.key === key);
    if (matched?.label) {
        return matched.label;
    }

    return key
        .split(/[_\-\s]+/)
        .filter(Boolean)
        .map((segment) => {
            const upper = segment.toUpperCase();
            if (UPPERCASE_ACRONYMS.has(upper)) {
                return upper;
            }
            return segment.charAt(0).toUpperCase() + segment.slice(1).toLowerCase();
        })
        .join(' ');
}

function buildLocationHierarchy(location: LocationHierarchyRef | null | undefined): string {
    if (!location) {
        return '';
    }

    const parts: string[] = [];
    let current: LocationHierarchyRef | null | undefined = location;
    let guard = 0;

    while (current && guard < 6) {
        parts.unshift(current.name);
        current = current.parent;
        guard += 1;
    }

    return parts.join(' › ');
}

export default function ItemDetail({
    asset,
    unit,
    canProcessLoan,
    canEditAsset = false,
    scanCode,
}: ItemDetailProps) {
    const { auth, features, org } = usePage<SharedPageProps>().props;
    const { t } = useTranslation();

    const [copied, setCopied] = useState(false);
    const [joiningWaitlist, setJoiningWaitlist] = useState(false);

    const mergedAttributes: Record<string, string | number | boolean | null> = {
        ...(asset.custom_attributes ?? {}),
        ...(unit?.custom_attributes ?? {}),
    };
    const attributeEntries = Object.entries(mergedAttributes).filter(
        ([, value]) => value !== null && value !== undefined && String(value).trim() !== '',
    );

    const effectiveLocation = unit?.location ?? asset.location;
    const locationHierarchy = buildLocationHierarchy(effectiveLocation);

    const isAvailable = unit ? unit.status === 'available' : asset.available_quantity > 0;
    const totalCount = unit ? 1 : Math.max(asset.total_quantity, 0);
    const availableCount = unit ? (isAvailable ? 1 : 0) : Math.max(asset.available_quantity, 0);
    const availabilityPercent =
        totalCount > 0 ? Math.min(100, Math.max(0, Math.round((availableCount / totalCount) * 100))) : 0;

    const depositNumber = Number(asset.deposit_amount ?? 0);
    const showDeposit = features.deposits && depositNumber > 0;

    const userPermissions = auth.user?.permissions ?? [];
    const userRoles = auth.user?.roles ?? [];
    const isAuditor = userRoles.includes('auditor');
    const canReserve = userPermissions.includes('reservations.create') && !isAuditor;
    const canJoinWaitlist = userPermissions.includes('waitlist.join') && !isAuditor;

    const normalizedPhone = org.phone ? org.phone.replace(/[^0-9]/g, '') : '';
    const waText = encodeURIComponent(
        t('catalog.wa_inquiry_template', { item: asset.name, code: scanCode }),
    );
    const contactHref = normalizedPhone
        ? `https://wa.me/${normalizedPhone}?text=${waText}`
        : org.email
          ? `mailto:${org.email}?subject=${encodeURIComponent(asset.name)}`
          : null;

    const checklistItems = asset.checklist_template ?? [];
    const units = asset.units ?? [];
    const kitItems = asset.kit_items ?? [];

    const formatAttributeValue = (value: string | number | boolean | null): string => {
        if (typeof value === 'boolean') {
            return value ? t('common.yes') : t('common.no');
        }
        return String(value);
    };

    const formatCurrency = (amount: number): string => {
        try {
            return new Intl.NumberFormat(org.locale === 'en' ? 'en-US' : 'id-ID', {
                style: 'currency',
                currency: org.currency || 'IDR',
                maximumFractionDigits: 0,
            }).format(amount);
        } catch {
            return `${org.currency || 'IDR'} ${amount.toLocaleString()}`;
        }
    };

    const handleCopyLink = async () => {
        if (typeof window === 'undefined') {
            return;
        }
        try {
            await navigator.clipboard.writeText(window.location.href);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2000);
        } catch {
            // Clipboard access may be blocked on insecure origins
        }
    };

    const handleJoinWaitlist = () => {
        setJoiningWaitlist(true);
        router.post(
            '/member/waitlists',
            { asset_id: asset.id },
            {
                preserveScroll: true,
                onFinish: () => setJoiningWaitlist(false),
            },
        );
    };

    return (
        <PublicLayout>
            <Head title={unit ? `${asset.name} (${unit.unit_code})` : asset.name} />

            <div className="min-h-full border-b border-zinc-200/70 bg-zinc-50/70 py-6 sm:py-10">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    {/* Mobile Compact Back Button */}
                    <div className="mb-4 sm:hidden">
                        <Link
                            href={features.public_catalog ? '/catalog' : '/'}
                            className="inline-flex items-center gap-1.5 rounded-sm border border-zinc-200 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-700 shadow-xs transition hover:border-zinc-300 hover:text-zinc-900"
                        >
                            <ArrowLeft className="h-3.5 w-3.5" />
                            <span>{features.public_catalog ? t('nav.catalog') : t('nav.home')}</span>
                        </Link>
                    </div>

                    {/* Desktop Breadcrumb Bar */}
                    <nav
                        aria-label="Breadcrumb"
                        className="mb-6 hidden flex-wrap items-center gap-1.5 text-xs font-medium text-zinc-500 sm:flex"
                    >
                        <Link href="/" className="transition-colors hover:text-zinc-900">
                            {t('nav.home')}
                        </Link>
                        {features.public_catalog && (
                            <>
                                <ChevronRight className="h-3.5 w-3.5 text-zinc-400" />
                                <Link href="/catalog" className="transition-colors hover:text-zinc-900">
                                    {t('nav.catalog')}
                                </Link>
                            </>
                        )}
                        {asset.category && (
                            <>
                                <ChevronRight className="h-3.5 w-3.5 text-zinc-400" />
                                {features.public_catalog ? (
                                    <Link
                                        href={`/catalog?category_id=${asset.category.id}`}
                                        className="transition-colors hover:text-zinc-900"
                                    >
                                        {asset.category.name}
                                    </Link>
                                ) : (
                                    <span>{asset.category.name}</span>
                                )}
                            </>
                        )}
                        <ChevronRight className="h-3.5 w-3.5 text-zinc-400" />
                        <span className="max-w-[320px] truncate font-semibold text-zinc-900">
                            {asset.name}
                        </span>
                    </nav>

                    {/* 2-Column Layout */}
                    <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-12 lg:gap-8">
                        {/* Left Column: Asset Showcase & Specifications */}
                        <div className="min-w-0 space-y-6 lg:col-span-8">
                            {/* Main Overview Card */}
                            <section className="rounded-2xl border border-zinc-200 bg-white p-5 shadow-xs sm:p-6">
                                <div className="flex flex-col gap-6 sm:flex-row">
                                    {/* Framed Media Container */}
                                    <div className="flex aspect-[4/3] w-full shrink-0 items-center justify-center overflow-hidden rounded-xl border border-zinc-200/70 bg-zinc-100/80 p-3 sm:aspect-[3/4] sm:w-52">
                                        {asset.image_url ? (
                                            <img
                                                src={asset.image_url}
                                                alt={asset.name}
                                                className="max-h-full max-w-full rounded-lg object-contain"
                                            />
                                        ) : (
                                            <div className="flex flex-col items-center gap-2 text-zinc-400">
                                                <Package className="h-10 w-10 stroke-[1.5]" />
                                                <span className="text-xs font-medium">
                                                    {t('catalog.no_image')}
                                                </span>
                                            </div>
                                        )}
                                    </div>

                                    {/* Header Metadata */}
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="inline-flex items-center rounded-full border border-zinc-200 bg-zinc-50 px-2.5 py-0.5 text-[11px] font-medium text-zinc-700">
                                                {t(`enums.asset_type.${asset.asset_type}`)}
                                            </span>
                                            <span className="inline-flex items-center rounded-full border border-zinc-200 bg-white px-2.5 py-0.5 font-mono text-[11px] font-medium text-zinc-600">
                                                {scanCode}
                                            </span>
                                            <span
                                                className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${
                                                    isAvailable
                                                        ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                        : 'border-amber-200 bg-amber-50 text-amber-700'
                                                }`}
                                            >
                                                {unit
                                                    ? t(`enums.unit_status.${unit.status}`)
                                                    : isAvailable
                                                      ? t('catalog.available_count', {
                                                            count: asset.available_quantity,
                                                        })
                                                      : t('catalog.unavailable')}
                                            </span>
                                        </div>

                                        <h1 className="mt-3 text-2xl font-bold tracking-tight text-zinc-900 sm:text-3xl">
                                            {asset.name}
                                        </h1>

                                        <div className="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs font-medium text-zinc-600 sm:text-sm">
                                            {asset.category && (
                                                <span className="inline-flex items-center gap-1.5">
                                                    <Tag className="h-3.5 w-3.5 text-zinc-400" />
                                                    <span>{asset.category.name}</span>
                                                </span>
                                            )}
                                            {effectiveLocation && (
                                                <span className="inline-flex items-center gap-1.5">
                                                    <MapPin className="h-3.5 w-3.5 text-zinc-400" />
                                                    <span>{effectiveLocation.name}</span>
                                                </span>
                                            )}
                                        </div>

                                        {asset.description && (
                                            <p className="mt-4 whitespace-pre-line text-sm leading-relaxed text-zinc-600">
                                                {asset.description}
                                            </p>
                                        )}
                                    </div>
                                </div>
                            </section>

                            {/* Specifications / Custom Attributes Card */}
                            {attributeEntries.length > 0 && (
                                <section className="rounded-2xl border border-zinc-200 bg-white p-5 shadow-xs sm:p-6">
                                    <h2 className="text-sm font-bold tracking-tight text-zinc-900">
                                        {t('catalog.custom_attributes_title')}
                                    </h2>
                                    <dl className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3">
                                        {attributeEntries.map(([key, value]) => (
                                            <div
                                                key={key}
                                                className="rounded-lg border border-zinc-100 bg-zinc-50/60 px-3.5 py-2.5"
                                            >
                                                <dt className="text-xs font-medium text-zinc-500">
                                                    {formatAttributeLabel(
                                                        key,
                                                        asset.category?.custom_field_schema,
                                                    )}
                                                </dt>
                                                <dd className="mt-1 break-words text-sm font-semibold text-zinc-900">
                                                    {formatAttributeValue(value)}
                                                </dd>
                                            </div>
                                        ))}
                                    </dl>
                                </section>
                            )}

                            {/* Usage Guide & Standard Checklist Card */}
                            {(asset.usage_guide || checklistItems.length > 0) && (
                                <section className="rounded-2xl border border-zinc-200 bg-white p-5 shadow-xs sm:p-6">
                                    {asset.usage_guide && (
                                        <div>
                                            <div className="flex items-center gap-2">
                                                <BookOpen className="h-4 w-4 text-zinc-500" />
                                                <h2 className="text-sm font-bold tracking-tight text-zinc-900">
                                                    {t('catalog.usage_guide')}
                                                </h2>
                                            </div>
                                            <p className="mt-3 whitespace-pre-line text-sm leading-relaxed text-zinc-600">
                                                {asset.usage_guide}
                                            </p>
                                        </div>
                                    )}

                                    {checklistItems.length > 0 && (
                                        <div
                                            className={
                                                asset.usage_guide
                                                    ? 'mt-5 border-t border-zinc-100 pt-5'
                                                    : undefined
                                            }
                                        >
                                            <div className="flex items-center gap-2">
                                                <CheckSquare className="h-4 w-4 text-zinc-500" />
                                                <h2 className="text-sm font-bold tracking-tight text-zinc-900">
                                                    {t('catalog.standard_checklist')}
                                                </h2>
                                            </div>
                                            <div className="mt-3 flex flex-wrap gap-2">
                                                {checklistItems.map((item, idx) => (
                                                    <span
                                                        key={`${item}-${idx}`}
                                                        className="inline-flex items-center gap-1.5 rounded-full border border-zinc-200 bg-zinc-50 px-3 py-1 text-xs font-medium text-zinc-700"
                                                    >
                                                        <Check className="h-3 w-3 text-emerald-600" />
                                                        <span>{item}</span>
                                                    </span>
                                                ))}
                                            </div>
                                        </div>
                                    )}
                                </section>
                            )}

                            {/* Contextual Serialized Physical Units Card */}
                            {asset.asset_type === 'serialized' && units.length > 0 && (
                                <section className="rounded-2xl border border-zinc-200 bg-white p-5 shadow-xs sm:p-6">
                                    <div className="flex items-center justify-between gap-2">
                                        <h2 className="text-sm font-bold tracking-tight text-zinc-900">
                                            {t('catalog.physical_units_title')}
                                        </h2>
                                        <span className="text-xs font-medium text-zinc-500">
                                            {units.length}
                                        </span>
                                    </div>
                                    <div className="mt-4 divide-y divide-zinc-100 rounded-xl border border-zinc-200/80">
                                        {units.map((item) => {
                                            const isScannedUnit = unit?.id === item.id;
                                            const unitAvailable = item.status === 'available';
                                            return (
                                                <Link
                                                    key={item.id}
                                                    href={`/item/${item.qr_token}`}
                                                    className={`flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-xs transition first:rounded-t-xl last:rounded-b-xl ${
                                                        isScannedUnit
                                                            ? 'bg-primary/10 hover:bg-primary/15'
                                                            : 'bg-white hover:bg-zinc-50'
                                                    }`}
                                                >
                                                    <div className="min-w-0">
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <span className="font-mono text-sm font-semibold text-zinc-900">
                                                                {item.unit_code}
                                                            </span>
                                                            {isScannedUnit && (
                                                                <span className="inline-flex items-center rounded-full border border-zinc-900/20 bg-primary px-2 py-0.5 text-[10px] font-semibold text-on-primary">
                                                                    {t('catalog.scanned_unit_badge')}
                                                                </span>
                                                            )}
                                                        </div>
                                                        <div className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-zinc-500">
                                                            {item.serial_number && (
                                                                <span className="font-mono">
                                                                    {t('catalog.serial_short', {
                                                                        sn: item.serial_number,
                                                                    })}
                                                                </span>
                                                            )}
                                                            {(item.location ?? asset.location) && (
                                                                <span className="inline-flex items-center gap-1">
                                                                    <MapPin className="h-3 w-3 text-zinc-400" />
                                                                    <span>
                                                                        {
                                                                            (
                                                                                item.location ??
                                                                                asset.location
                                                                            )?.name
                                                                        }
                                                                    </span>
                                                                </span>
                                                            )}
                                                        </div>
                                                    </div>

                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        <span className="inline-flex items-center rounded-full border border-zinc-200 bg-zinc-50 px-2.5 py-0.5 text-[11px] font-medium text-zinc-700">
                                                            {t(`enums.unit_condition.${item.condition}`)}
                                                        </span>
                                                        <span
                                                            className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${
                                                                unitAvailable
                                                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                                    : 'border-amber-200 bg-amber-50 text-amber-700'
                                                            }`}
                                                        >
                                                            {t(`enums.unit_status.${item.status}`)}
                                                        </span>
                                                    </div>
                                                </Link>
                                            );
                                        })}
                                    </div>
                                </section>
                            )}

                            {/* Contextual Kit Components Card */}
                            {asset.asset_type === 'kit' && kitItems.length > 0 && (
                                <section className="rounded-2xl border border-zinc-200 bg-white p-5 shadow-xs sm:p-6">
                                    <div className="flex items-center gap-2">
                                        <Boxes className="h-4 w-4 text-zinc-500" />
                                        <h2 className="text-sm font-bold tracking-tight text-zinc-900">
                                            {t('catalog.kit_components_title')}
                                        </h2>
                                    </div>
                                    <ul className="mt-4 divide-y divide-zinc-100 rounded-xl border border-zinc-200/80">
                                        {kitItems.map((component, idx) => (
                                            <li
                                                key={component.id ?? `${component.component_asset_id}-${idx}`}
                                                className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm"
                                            >
                                                <div className="min-w-0">
                                                    <p className="font-semibold text-zinc-900">
                                                        {component.component_asset?.name ?? '—'}
                                                    </p>
                                                    <div className="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-zinc-500">
                                                        {component.component_asset?.sku && (
                                                            <span className="font-mono">
                                                                {component.component_asset.sku}
                                                            </span>
                                                        )}
                                                        {component.component_unit?.unit_code && (
                                                            <span className="font-mono text-zinc-600">
                                                                · {component.component_unit.unit_code}
                                                            </span>
                                                        )}
                                                    </div>
                                                </div>
                                                <span className="inline-flex shrink-0 items-center rounded-full border border-zinc-200 bg-zinc-50 px-2.5 py-0.5 text-xs font-semibold text-zinc-700">
                                                    {t('catalog.quantity_unit', { count: component.quantity })}
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                </section>
                            )}
                        </div>

                        {/* Right Column: Sticky Availability & Action Card */}
                        <aside className="min-w-0 space-y-4 lg:sticky lg:top-24 lg:col-span-4">
                            <div className="rounded-2xl border border-zinc-200 bg-white p-5 shadow-xs sm:p-6">
                                <h2 className="text-base font-bold tracking-tight text-zinc-900">
                                    {t('catalog.borrowing_info')}
                                </h2>

                                {/* Live Availability Header */}
                                <div className="mt-4 rounded-xl border border-zinc-100 bg-zinc-50/70 p-4">
                                    <div className="flex items-center gap-2">
                                        <span
                                            className={`h-2 w-2 rounded-full ${
                                                isAvailable ? 'bg-emerald-500' : 'bg-amber-500'
                                            }`}
                                        />
                                        <span className="text-xs font-semibold text-zinc-700">
                                            {isAvailable
                                                ? t('catalog.status_available_borrow')
                                                : t('catalog.status_unavailable_borrow')}
                                        </span>
                                    </div>

                                    <div className="mt-2.5 flex items-baseline justify-between gap-2">
                                        <span className="text-2xl font-bold tabular-nums tracking-tight text-zinc-900">
                                            {availableCount} / {totalCount}
                                        </span>
                                        <span className="text-xs font-medium text-zinc-500">
                                            {t('catalog.availability')}
                                        </span>
                                    </div>

                                    <div className="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-zinc-200/80">
                                        <div
                                            className={`h-full rounded-full transition-all ${
                                                isAvailable ? 'bg-emerald-500' : 'bg-amber-400'
                                            }`}
                                            style={{ width: `${availabilityPercent}%` }}
                                        />
                                    </div>
                                </div>

                                {/* Structured Detail Rows */}
                                <dl className="mt-5 divide-y divide-zinc-100 border-t border-zinc-100 text-sm">
                                    <div className="py-3">
                                        <dt className="flex items-center gap-1.5 text-xs font-medium text-zinc-500">
                                            <MapPin className="h-3.5 w-3.5 text-zinc-400" />
                                            <span>{t('catalog.location_name')}</span>
                                        </dt>
                                        <dd className="mt-1 flex flex-wrap items-center gap-2 font-semibold text-zinc-900">
                                            {effectiveLocation ? (
                                                <>
                                                    <span className="rounded-sm border border-zinc-200 bg-zinc-50 px-1.5 py-0.5 font-mono text-xs text-zinc-700">
                                                        {effectiveLocation.code}
                                                    </span>
                                                    <span className="text-sm">{locationHierarchy}</span>
                                                </>
                                            ) : (
                                                <span>—</span>
                                            )}
                                        </dd>
                                    </div>

                                    <div className="py-3">
                                        <dt className="flex items-center gap-1.5 text-xs font-medium text-zinc-500">
                                            <Folder className="h-3.5 w-3.5 text-zinc-400" />
                                            <span>{t('catalog.category_label')}</span>
                                        </dt>
                                        <dd className="mt-1 font-semibold text-zinc-900">
                                            {asset.category?.name ?? '—'}
                                        </dd>
                                    </div>

                                    <div className="py-3">
                                        <dt className="flex items-center gap-1.5 text-xs font-medium text-zinc-500">
                                            <Layers className="h-3.5 w-3.5 text-zinc-400" />
                                            <span>{t('catalog.asset_type')}</span>
                                        </dt>
                                        <dd className="mt-1 font-semibold text-zinc-900">
                                            {t(`enums.asset_type.${asset.asset_type}`)}
                                        </dd>
                                    </div>

                                    {unit && (
                                        <div className="py-3">
                                            <dt className="flex items-center gap-1.5 text-xs font-medium text-zinc-500">
                                                <QrCode className="h-3.5 w-3.5 text-zinc-400" />
                                                <span>{t('catalog.condition')}</span>
                                            </dt>
                                            <dd className="mt-1 font-semibold text-zinc-900">
                                                {t(`enums.unit_condition.${unit.condition}`)}
                                            </dd>
                                        </div>
                                    )}

                                    {showDeposit && (
                                        <div className="py-3">
                                            <dt className="flex items-center gap-1.5 text-xs font-medium text-zinc-500">
                                                <Banknote className="h-3.5 w-3.5 text-zinc-400" />
                                                <span>{t('catalog.deposit_label')}</span>
                                            </dt>
                                            <dd className="mt-1 font-semibold text-zinc-900">
                                                {formatCurrency(depositNumber)}
                                            </dd>
                                        </div>
                                    )}
                                </dl>

                                {/* Context-Aware Actions */}
                                <div className="mt-5 space-y-2.5">
                                    {canProcessLoan && (
                                        <>
                                            <Link
                                                href={`/admin/loans/checkout?scan=${encodeURIComponent(scanCode)}`}
                                                className="inline-flex h-11 w-full items-center justify-center gap-2 rounded-sm bg-primary px-4 text-sm font-semibold text-on-primary shadow-xs transition-colors hover:bg-primary-hover active:bg-primary-active"
                                            >
                                                <QrCode className="h-4 w-4" />
                                                <span>{t('catalog.process_loan_cta')}</span>
                                            </Link>

                                            {canEditAsset && (
                                                <Link
                                                    href={`/admin/assets/${asset.id}/edit`}
                                                    className="inline-flex h-10 w-full items-center justify-center gap-2 rounded-sm border border-zinc-200 bg-white px-4 text-sm font-semibold text-zinc-900 shadow-xs transition-colors hover:border-zinc-300 hover:bg-zinc-50"
                                                >
                                                    <Pencil className="h-3.5 w-3.5 text-zinc-500" />
                                                    <span>{t('catalog.edit_asset_cta')}</span>
                                                </Link>
                                            )}
                                        </>
                                    )}

                                    {auth.user && !canProcessLoan && !isAuditor && (
                                        <>
                                            {features.reservations && isAvailable && canReserve && (
                                                <Link
                                                    href={`/member/reservations/create?asset_id=${asset.id}`}
                                                    className="inline-flex h-11 w-full items-center justify-center rounded-sm bg-primary px-4 text-sm font-semibold text-on-primary shadow-xs transition-colors hover:bg-primary-hover active:bg-primary-active"
                                                >
                                                    {t('catalog.request_reservation_cta')}
                                                </Link>
                                            )}

                                            {!isAvailable && features.waitlist && canJoinWaitlist && (
                                                <button
                                                    type="button"
                                                    onClick={handleJoinWaitlist}
                                                    disabled={joiningWaitlist}
                                                    className="inline-flex h-11 w-full cursor-pointer items-center justify-center rounded-sm bg-primary px-4 text-sm font-semibold text-on-primary shadow-xs transition-colors hover:bg-primary-hover active:bg-primary-active disabled:cursor-not-allowed disabled:opacity-60"
                                                >
                                                    {joiningWaitlist
                                                        ? t('common.loading')
                                                        : t('catalog.join_waitlist_cta')}
                                                </button>
                                            )}
                                        </>
                                    )}

                                    {!auth.user && features.reservations && (
                                        <Link
                                            href="/login"
                                            className="inline-flex h-11 w-full items-center justify-center rounded-sm bg-primary px-4 text-sm font-semibold text-on-primary shadow-xs transition-colors hover:bg-primary-hover active:bg-primary-active"
                                        >
                                            {t('catalog.login_to_reserve_cta')}
                                        </Link>
                                    )}

                                    {contactHref && (
                                        <a
                                            href={contactHref}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="inline-flex h-10 w-full items-center justify-center gap-2 rounded-sm border border-zinc-200 bg-white px-4 text-sm font-semibold text-zinc-900 shadow-xs transition-colors hover:border-zinc-300 hover:bg-zinc-50"
                                        >
                                            <MessageCircle className="h-4 w-4 text-zinc-500" />
                                            <span>{t('catalog.contact_organization')}</span>
                                        </a>
                                    )}
                                </div>

                                {/* Utility Row: Copy Link */}
                                <div className="mt-4 border-t border-zinc-100 pt-4">
                                    <button
                                        type="button"
                                        onClick={handleCopyLink}
                                        className="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-sm px-3 py-1.5 text-xs font-semibold text-zinc-600 transition-colors hover:bg-zinc-100 hover:text-zinc-900"
                                    >
                                        {copied ? (
                                            <>
                                                <Check className="h-3.5 w-3.5 text-emerald-600" />
                                                <span className="text-emerald-700">
                                                    {t('catalog.link_copied')}
                                                </span>
                                            </>
                                        ) : (
                                            <>
                                                <Copy className="h-3.5 w-3.5 text-zinc-400" />
                                                <span>{t('catalog.copy_link')}</span>
                                            </>
                                        )}
                                    </button>
                                </div>
                            </div>
                        </aside>
                    </div>
                </div>
            </div>
        </PublicLayout>
    );
}
