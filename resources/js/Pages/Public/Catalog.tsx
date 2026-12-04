import { FormEvent, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowRight, MapPin, Package, Search } from 'lucide-react';
import { Button } from '@/Components/Button';
import { EmptyState } from '@/Components/EmptyState';
import { Select } from '@/Components/Select';
import { PublicLayout } from '@/Layouts/PublicLayout';
import { useTranslation } from '@/hooks/useTranslation';
import { AssetDto, CategoryDto, Paginated } from '@/types';

interface CatalogProps {
    assets: Paginated<AssetDto>;
    categories: Array<Pick<CategoryDto, 'id' | 'name' | 'slug'>>;
    filters: {
        search?: string;
        category_id?: string | number | null;
        asset_type?: string | null;
        available_only?: boolean;
    };
}

interface QueryParams {
    search?: string;
    category_id?: string;
    asset_type?: string;
    available_only?: boolean;
}

export default function Catalog({ assets, categories, filters }: CatalogProps) {
    const { t } = useTranslation();

    const [search, setSearch] = useState(filters.search ?? '');
    const [categoryId, setCategoryId] = useState(
        filters.category_id ? String(filters.category_id) : '',
    );
    const [assetType, setAssetType] = useState(filters.asset_type ?? '');
    const [availableOnly, setAvailableOnly] = useState(Boolean(filters.available_only));

    const applyFilters = (overrides?: Partial<QueryParams>) => {
        const nextSearch = overrides?.search !== undefined ? overrides.search : search;
        const nextCategory = overrides?.category_id !== undefined ? overrides.category_id : categoryId;
        const nextType = overrides?.asset_type !== undefined ? overrides.asset_type : assetType;
        const nextAvailable =
            overrides?.available_only !== undefined ? overrides.available_only : availableOnly;

        const query: Record<string, string | number> = {};
        if (nextSearch.trim()) {
            query.search = nextSearch.trim();
        }
        if (nextCategory) {
            query.category_id = nextCategory;
        }
        if (nextType) {
            query.asset_type = nextType;
        }
        if (nextAvailable) {
            query.available_only = 1;
        }

        router.get('/catalog', query, { preserveState: true, replace: true });
    };

    const handleFilter = (e: FormEvent) => {
        e.preventDefault();
        applyFilters();
    };

    const handleReset = () => {
        setSearch('');
        setCategoryId('');
        setAssetType('');
        setAvailableOnly(false);
        router.get('/catalog', {}, { preserveState: true, replace: true });
    };

    const handleCategoryPill = (nextId: string) => {
        setCategoryId(nextId);
        applyFilters({ category_id: nextId });
    };

    const hasActiveFilter = Boolean(search.trim() || categoryId || assetType || availableOnly);

    const formatPageLabel = (label: string): string => {
        const stripped = label.replace(/&laquo;|&raquo;/g, '').trim();
        if (label.includes('Previous') || label.includes('laquo')) {
            return t('catalog.pagination_prev');
        }
        if (label.includes('Next') || label.includes('raquo')) {
            return t('catalog.pagination_next');
        }
        return stripped;
    };

    return (
        <PublicLayout>
            <Head title={t('catalog.public_catalog_title')} />

            <div className="min-h-full border-b border-zinc-200/70 bg-zinc-50/70 py-10">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    {/* Header */}
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight text-zinc-900 sm:text-3xl">
                            {t('catalog.public_catalog_title')}
                        </h1>
                        <p className="mt-1.5 text-sm text-zinc-600">
                            {t('catalog.public_catalog_subtitle')}
                        </p>
                    </div>

                    {/* Unified Filter Toolbar */}
                    <form
                        onSubmit={handleFilter}
                        className="mt-6 rounded-md border border-zinc-200 bg-white p-3 shadow-xs"
                    >
                        <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-12 lg:items-center">
                            {/* Search Input */}
                            <div className="relative lg:col-span-4">
                                <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                                <input
                                    type="search"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder={t('catalog.search_placeholder')}
                                    className="h-10 w-full rounded-sm border border-zinc-200 bg-white pr-3 pl-9 text-sm text-zinc-900 shadow-xs transition placeholder:text-zinc-400 hover:border-zinc-300 focus:border-zinc-900 focus:outline-none focus:ring-2 focus:ring-zinc-900/10"
                                />
                            </div>

                            {/* Category Select */}
                            <div className="lg:col-span-3">
                                <Select
                                    value={categoryId}
                                    onChange={(e) => setCategoryId(e.target.value)}
                                    className="h-10 py-0"
                                    aria-label={t('catalog.all_categories')}
                                >
                                    <option value="">{t('catalog.all_categories')}</option>
                                    {categories.map((cat) => (
                                        <option key={cat.id} value={String(cat.id)}>
                                            {cat.name}
                                        </option>
                                    ))}
                                </Select>
                            </div>

                            {/* Asset Type Select */}
                            <div className="lg:col-span-2">
                                <Select
                                    value={assetType}
                                    onChange={(e) => setAssetType(e.target.value)}
                                    className="h-10 py-0"
                                    aria-label={t('catalog.all_types')}
                                >
                                    <option value="">{t('catalog.all_types')}</option>
                                    <option value="serialized">{t('enums.asset_type.serialized')}</option>
                                    <option value="bulk">{t('enums.asset_type.bulk')}</option>
                                    <option value="kit">{t('enums.asset_type.kit')}</option>
                                </Select>
                            </div>

                            {/* Available Toggle + Actions */}
                            <div className="flex flex-wrap items-center gap-2 sm:col-span-2 lg:col-span-3 lg:justify-end">
                                <label className="inline-flex h-10 cursor-pointer items-center gap-2 rounded-sm border border-zinc-200 bg-zinc-50/70 px-3 text-xs font-medium text-zinc-700 transition hover:border-zinc-300">
                                    <input
                                        type="checkbox"
                                        checked={availableOnly}
                                        onChange={(e) => setAvailableOnly(e.target.checked)}
                                        className="h-3.5 w-3.5 rounded border-zinc-300 accent-zinc-900"
                                    />
                                    <span className="whitespace-nowrap">{t('catalog.available_only')}</span>
                                </label>

                                <Button type="submit" className="h-10 px-4">
                                    {t('common.filter')}
                                </Button>

                                {hasActiveFilter && (
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        onClick={handleReset}
                                        className="h-10 px-3"
                                    >
                                        {t('catalog.reset_filters')}
                                    </Button>
                                )}
                            </div>
                        </div>
                    </form>

                    {/* Quick Category Pills */}
                    {categories.length > 0 && (
                        <div className="mt-4 flex items-center gap-2 overflow-x-auto pb-1">
                            <button
                                type="button"
                                onClick={() => handleCategoryPill('')}
                                className={`shrink-0 cursor-pointer rounded-full border px-3 py-1 text-xs font-medium transition-colors ${
                                    categoryId === ''
                                        ? 'border-zinc-900 bg-zinc-900 text-white'
                                        : 'border-zinc-200 bg-white text-zinc-600 hover:border-zinc-300 hover:text-zinc-900'
                                }`}
                            >
                                {t('catalog.all_filter_pill')}
                            </button>
                            {categories.map((cat) => {
                                const active = categoryId === String(cat.id);
                                return (
                                    <button
                                        key={cat.id}
                                        type="button"
                                        onClick={() => handleCategoryPill(String(cat.id))}
                                        className={`shrink-0 cursor-pointer rounded-full border px-3 py-1 text-xs font-medium transition-colors ${
                                            active
                                                ? 'border-zinc-900 bg-zinc-900 text-white'
                                                : 'border-zinc-200 bg-white text-zinc-600 hover:border-zinc-300 hover:text-zinc-900'
                                        }`}
                                    >
                                        {cat.name}
                                    </button>
                                );
                            })}
                        </div>
                    )}

                    {/* Asset Grid */}
                    {assets.data.length === 0 ? (
                        <div className="mt-5">
                            <EmptyState
                                title={t('catalog.assets_empty')}
                                description={t('common.empty_description')}
                            />
                        </div>
                    ) : (
                        <div className="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            {assets.data.map((asset) => {
                                const isAvailable = asset.available_quantity > 0;
                                return (
                                    <Link
                                        key={asset.id}
                                        href={`/item/${asset.qr_token}`}
                                        className="group flex flex-col overflow-hidden rounded-lg border border-zinc-200 bg-white transition hover:border-zinc-300 hover:shadow-md"
                                    >
                                        {/* Thumbnail Frame (non-cropped object-contain showcase) */}
                                        <div className="flex aspect-[4/3] w-full items-center justify-center overflow-hidden border-b border-zinc-100 bg-zinc-100/80 p-3">
                                            {asset.image_url ? (
                                                <img
                                                    src={asset.image_url}
                                                    alt={asset.name}
                                                    loading="lazy"
                                                    decoding="async"
                                                    className="max-h-full max-w-full rounded-sm object-contain transition-transform duration-200 group-hover:scale-[1.03]"
                                                />
                                            ) : (
                                                <div className="flex flex-col items-center gap-1.5 text-zinc-400">
                                                    <Package className="h-8 w-8 stroke-[1.5]" />
                                                    <span className="text-[11px] font-medium">
                                                        {t('catalog.no_image')}
                                                    </span>
                                                </div>
                                            )}
                                        </div>

                                        {/* Card Body */}
                                        <div className="flex flex-1 flex-col p-4">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <span className="inline-flex items-center rounded-full border border-zinc-200 bg-zinc-50 px-2.5 py-0.5 text-[11px] font-medium text-zinc-700">
                                                    {t(`enums.asset_type.${asset.asset_type}`)}
                                                </span>
                                                <span
                                                    className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${
                                                        isAvailable
                                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                            : 'border-amber-200 bg-amber-50 text-amber-700'
                                                    }`}
                                                >
                                                    {isAvailable
                                                        ? t('catalog.available_count', {
                                                              count: asset.available_quantity,
                                                          })
                                                        : t('catalog.unavailable')}
                                                </span>
                                            </div>

                                            <h2 className="mt-3 line-clamp-1 text-base font-semibold text-zinc-900">
                                                {asset.name}
                                            </h2>

                                            <div className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-zinc-500">
                                                {asset.category && (
                                                    <span className="font-medium text-zinc-600">
                                                        {asset.category.name}
                                                    </span>
                                                )}
                                                {asset.location && (
                                                    <span className="inline-flex items-center gap-1">
                                                        <MapPin className="h-3.5 w-3.5 text-zinc-400" />
                                                        <span>{asset.location.name}</span>
                                                    </span>
                                                )}
                                            </div>

                                            {asset.description && (
                                                <p className="mt-2.5 line-clamp-2 text-xs leading-relaxed text-zinc-600">
                                                    {asset.description}
                                                </p>
                                            )}

                                            {/* Footer Bar */}
                                            <div className="mt-auto flex items-center justify-between border-t border-zinc-100 pt-3.5 text-xs">
                                                <span className="font-mono text-zinc-500">{asset.sku}</span>
                                                <span className="inline-flex items-center gap-1 font-semibold text-zinc-900">
                                                    <span>{t('catalog.view_detail_short')}</span>
                                                    <ArrowRight className="h-3.5 w-3.5 transition-transform group-hover:translate-x-0.5" />
                                                </span>
                                            </div>
                                        </div>
                                    </Link>
                                );
                            })}
                        </div>
                    )}

                    {/* Clean Pagination */}
                    {assets.last_page > 1 && (
                        <nav
                            aria-label="Pagination"
                            className="mt-8 flex flex-wrap items-center justify-center gap-1.5"
                        >
                            {assets.links.map((link, index) => {
                                const labelText = formatPageLabel(link.label);
                                if (!link.url) {
                                    return (
                                        <span
                                            key={`${labelText}-${index}`}
                                            className="inline-flex h-9 min-w-9 items-center justify-center rounded-sm border border-zinc-200/70 bg-white/60 px-3 text-xs font-medium text-zinc-400"
                                        >
                                            {labelText}
                                        </span>
                                    );
                                }

                                return (
                                    <Link
                                        key={`${labelText}-${index}`}
                                        href={link.url}
                                        preserveScroll
                                        className={`inline-flex h-9 min-w-9 items-center justify-center rounded-sm border px-3 text-xs font-semibold transition-colors ${
                                            link.active
                                                ? 'border-zinc-900 bg-zinc-900 text-white'
                                                : 'border-zinc-200 bg-white text-zinc-700 hover:border-zinc-300 hover:bg-zinc-50'
                                        }`}
                                    >
                                        {labelText}
                                    </Link>
                                );
                            })}
                        </nav>
                    )}
                </div>
            </div>
        </PublicLayout>
    );
}
