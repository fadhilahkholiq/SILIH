import { FormEvent, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { Plus, QrCode, Upload } from 'lucide-react';
import { Badge } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { EmptyState } from '@/Components/EmptyState';
import { Input } from '@/Components/Input';
import { Select } from '@/Components/Select';
import { Table, TableColumn } from '@/Components/Table';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { AssetDto, CategoryDto, LocationDto, Paginated } from '@/types';

interface AssetsIndexProps {
    assets: Paginated<AssetDto>;
    categories: Pick<CategoryDto, 'id' | 'name'>[];
    locations: Pick<LocationDto, 'id' | 'code' | 'name'>[];
    filters: {
        search: string;
        category_id: string;
        location_id: string;
        asset_type: string;
    };
    canManage: boolean;
    canImport: boolean;
}

export default function AssetsIndex({
    assets,
    categories,
    locations,
    filters,
    canManage,
    canImport,
}: AssetsIndexProps) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const [categoryId, setCategoryId] = useState(filters.category_id);
    const [locationId, setLocationId] = useState(filters.location_id);
    const [assetType, setAssetType] = useState(filters.asset_type);
    const [selectedIds, setSelectedIds] = useState<number[]>([]);

    const applyFilters = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            '/admin/assets',
            {
                search: search || undefined,
                category_id: categoryId || undefined,
                location_id: locationId || undefined,
                asset_type: assetType || undefined,
            },
            { preserveState: true },
        );
    };

    const toggleSelect = (id: number) => {
        setSelectedIds((prev) =>
            prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id],
        );
    };

    const columns: TableColumn<AssetDto>[] = [
        {
            key: 'select',
            header: '#',
            render: (row) => (
                <input
                    type="checkbox"
                    checked={selectedIds.includes(row.id)}
                    onChange={() => toggleSelect(row.id)}
                    className="h-4 w-4 accent-ink"
                />
            ),
        },
        {
            key: 'name',
            header: t('catalog.asset_name'),
            render: (row) => (
                <Link href={`/admin/assets/${row.id}`} className="flex items-center gap-3 font-semibold text-ink hover:underline">
                    {row.image_url && (
                        <img
                            src={row.image_url}
                            alt={row.name}
                            className="h-10 w-10 shrink-0 rounded-lg border border-zinc-200 object-cover"
                        />
                    )}
                    <div>
                        <p>{row.name}</p>
                        <p className="text-caption text-mute">{row.sku}</p>
                    </div>
                </Link>
            ),
        },
        {
            key: 'type',
            header: t('catalog.asset_type'),
            render: (row) => <Badge variant="neutral">{t(`enums.asset_type.${row.asset_type}`)}</Badge>,
        },
        {
            key: 'category',
            header: t('catalog.category_name'),
            render: (row) => row.category?.name ?? '—',
        },
        {
            key: 'location',
            header: t('catalog.location_name'),
            render: (row) => (row.location ? `${row.location.code}` : '—'),
        },
        {
            key: 'availability',
            header: t('catalog.availability'),
            align: 'right',
            render: (row) => (
                <Badge variant={row.available_quantity > 0 ? 'positive' : 'warning'}>
                    {row.available_quantity} / {row.total_quantity}
                </Badge>
            ),
        },
        {
            key: 'actions',
            header: t('catalog.actions'),
            align: 'right',
            render: (row) => (
                <div className="flex justify-end gap-1.5">
                    <Link
                        href={`/admin/assets/${row.id}`}
                        className="inline-flex items-center whitespace-nowrap rounded-sm border border-zinc-200 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 shadow-xs transition hover:border-zinc-300 hover:bg-zinc-50"
                    >
                        {t('catalog.view')}
                    </Link>
                    {canManage && (
                        <Link
                            href={`/admin/assets/${row.id}/edit`}
                            className="inline-flex items-center whitespace-nowrap rounded-sm border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-xs font-medium text-zinc-700 transition hover:border-zinc-300 hover:bg-zinc-100"
                        >
                            {t('catalog.edit')}
                        </Link>
                    )}
                </div>
            ),
        },
    ];

    return (
        <AppLayout title={t('catalog.assets_title')}>
            <Head title={t('catalog.assets_title')} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <p className="text-body-md text-body">{t('catalog.assets_subtitle')}</p>
                <div className="flex flex-wrap items-center gap-2">
                    <Link
                        href={
                            selectedIds.length > 0
                                ? `/admin/assets/print-qr?asset_ids=${selectedIds.join(',')}`
                                : '/admin/assets/print-qr'
                        }
                        className="inline-flex items-center gap-1.5 rounded-sm border border-zinc-200 bg-white px-3.5 py-2 text-sm font-medium text-zinc-700 shadow-xs transition hover:border-zinc-300 hover:bg-zinc-50"
                    >
                        <QrCode className="h-4 w-4 stroke-[1.75]" />
                        <span>
                            {selectedIds.length > 0
                                ? t('catalog.print_selected_qr', { count: selectedIds.length })
                                : t('nav.print_qr')}
                        </span>
                    </Link>
                    {canImport && (
                        <Link
                            href="/admin/assets/import"
                            className="inline-flex items-center gap-1.5 rounded-sm border border-zinc-200 bg-white px-3.5 py-2 text-sm font-medium text-zinc-700 shadow-xs transition hover:border-zinc-300 hover:bg-zinc-50"
                        >
                            <Upload className="h-4 w-4 stroke-[1.75]" />
                            <span>{t('nav.import_csv')}</span>
                        </Link>
                    )}
                    {canManage && (
                        <Link
                            href="/admin/assets/create"
                            className="inline-flex items-center gap-1.5 rounded-sm bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-xs transition hover:bg-primary-active"
                        >
                            <Plus className="h-4 w-4 stroke-[2]" />
                            <span>{t('catalog.add_asset')}</span>
                        </Link>
                    )}
                </div>
            </div>

            <Card tone="content" className="mb-6">
                <form onSubmit={applyFilters} className="grid grid-cols-1 gap-4 sm:grid-cols-5">
                    <Input
                        placeholder={t('catalog.search_placeholder')}
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                    />
                    <Select value={categoryId} onChange={(e) => setCategoryId(e.target.value)}>
                        <option value="">{t('catalog.all_categories')}</option>
                        {categories.map((cat) => (
                            <option key={cat.id} value={cat.id}>
                                {cat.name}
                            </option>
                        ))}
                    </Select>
                    <Select value={locationId} onChange={(e) => setLocationId(e.target.value)}>
                        <option value="">{t('catalog.all_locations')}</option>
                        {locations.map((loc) => (
                            <option key={loc.id} value={loc.id}>
                                {loc.code} — {loc.name}
                            </option>
                        ))}
                    </Select>
                    <Select value={assetType} onChange={(e) => setAssetType(e.target.value)}>
                        <option value="">{t('catalog.all_types')}</option>
                        <option value="serialized">{t('enums.asset_type.serialized')}</option>
                        <option value="bulk">{t('enums.asset_type.bulk')}</option>
                        <option value="kit">{t('enums.asset_type.kit')}</option>
                    </Select>
                    <Button type="submit" variant="secondary">
                        {t('common.filter')}
                    </Button>
                </form>
            </Card>

            <Card tone="content">
                <Table
                    columns={columns}
                    rows={assets.data}
                    keyExtractor={(row) => row.id}
                    emptyState={
                        <EmptyState
                            title={t('common.empty_title')}
                            description={t('catalog.assets_empty')}
                        />
                    }
                />

                {assets.last_page > 1 && (
                    <div className="mt-4 flex flex-wrap justify-end gap-2">
                        {assets.links.map((link, idx) =>
                            link.url ? (
                                <Link
                                    key={idx}
                                    href={link.url}
                                    className={`rounded-sm px-3 py-1.5 text-body-sm font-semibold ${
                                        link.active
                                            ? 'bg-primary text-on-primary'
                                            : 'bg-canvas-soft text-ink hover:bg-primary-pale'
                                    }`}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            ) : null,
                        )}
                    </div>
                )}
            </Card>
        </AppLayout>
    );
}
