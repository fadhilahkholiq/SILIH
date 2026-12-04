import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, MapPin, Package, QrCode, ShieldCheck } from 'lucide-react';
import { PublicLayout } from '@/Layouts/PublicLayout';
import { useTranslation } from '@/hooks/useTranslation';
import { AssetDto, SharedPageProps } from '@/types';

interface HomeStats {
    total_assets: number;
    available_now: number;
    categories_count: number;
}

interface HomeProps {
    stats?: HomeStats;
    featuredAssets?: AssetDto[];
}

export default function Home({
    stats = { total_assets: 0, available_now: 0, categories_count: 0 },
    featuredAssets = [],
}: HomeProps) {
    const { auth, features } = usePage<SharedPageProps>().props;
    const { t } = useTranslation();

    const previewItems = featuredAssets.slice(0, 3);
    const catalogShowcase = featuredAssets.slice(0, 4);

    const howItWorks = [
        {
            icon: Package,
            title: t('home.feature_1_title'),
            description: t('home.feature_1_desc'),
        },
        {
            icon: QrCode,
            title: t('home.feature_2_title'),
            description: t('home.feature_2_desc'),
        },
        {
            icon: ShieldCheck,
            title: t('home.feature_3_title'),
            description: t('home.feature_3_desc'),
        },
    ];

    return (
        <PublicLayout>
            <Head title={t('nav.home')} />

            {/* 2-Column Hero Section */}
            <section className="mx-auto max-w-7xl px-4 pt-10 pb-14 sm:px-6 sm:pt-14 lg:px-8 lg:pt-16 lg:pb-20">
                <div className="grid items-center gap-10 lg:grid-cols-12 lg:gap-12">
                    {/* Left Column */}
                    <div className="min-w-0 lg:col-span-7">
                        <span className="inline-flex items-center gap-2 rounded-full border border-zinc-200 bg-zinc-50 px-3 py-1 text-xs font-semibold text-zinc-700">
                            <span className="h-2 w-2 rounded-full bg-primary" />
                            <span>{t('home.eyebrow')}</span>
                        </span>

                        <h1 className="mt-5 text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl lg:text-[44px] lg:leading-[1.12]">
                            {t('home.hero_title')}
                        </h1>

                        <p className="mt-4 max-w-xl text-base leading-relaxed text-zinc-600">
                            {t('home.hero_subtitle')}
                        </p>

                        <div className="mt-7 flex flex-wrap items-center gap-3">
                            {features.public_catalog && (
                                <Link
                                    href="/catalog"
                                    className="inline-flex h-11 items-center gap-2 rounded-sm bg-primary px-5 text-sm font-semibold text-on-primary shadow-xs transition-colors hover:bg-primary-hover active:bg-primary-active"
                                >
                                    <span>{t('home.cta_catalog')}</span>
                                    <ArrowRight className="h-4 w-4" />
                                </Link>
                            )}
                            <Link
                                href={auth.user ? '/dashboard' : '/login'}
                                className="inline-flex h-11 items-center rounded-sm border border-zinc-200 bg-white px-5 text-sm font-semibold text-zinc-900 shadow-xs transition-colors hover:border-zinc-300 hover:bg-zinc-50"
                            >
                                {auth.user ? t('home.cta_dashboard') : t('home.cta_login')}
                            </Link>
                        </div>

                        {/* Live Stats Strip */}
                        <div className="mt-9 grid grid-cols-3 gap-4 border-t border-zinc-200/80 pt-6">
                            <div>
                                <p className="text-2xl font-bold tabular-nums tracking-tight text-zinc-900 sm:text-3xl">
                                    {stats.total_assets}
                                </p>
                                <p className="mt-0.5 text-xs text-zinc-500">{t('home.stat_total_assets')}</p>
                            </div>
                            <div>
                                <p className="text-2xl font-bold tabular-nums tracking-tight text-zinc-900 sm:text-3xl">
                                    {stats.available_now}
                                </p>
                                <p className="mt-0.5 text-xs text-zinc-500">{t('home.stat_available_now')}</p>
                            </div>
                            <div>
                                <p className="text-2xl font-bold tabular-nums tracking-tight text-zinc-900 sm:text-3xl">
                                    {stats.categories_count}
                                </p>
                                <p className="mt-0.5 text-xs text-zinc-500">{t('home.stat_categories')}</p>
                            </div>
                        </div>
                    </div>

                    {/* Right Column: Live System Preview Card */}
                    <div className="min-w-0 lg:col-span-5">
                        <div className="overflow-hidden rounded-lg border border-zinc-200 bg-white p-4 shadow-sm sm:p-5">
                            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 pb-4">
                                <span className="inline-flex items-center gap-2 rounded-sm bg-zinc-100 px-2.5 py-1 text-xs font-semibold text-zinc-800">
                                    <QrCode className="h-3.5 w-3.5 text-zinc-700" />
                                    <span>{t('home.preview_qr_active')}</span>
                                </span>
                            </div>

                            <p className="mt-4 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                                {t('home.preview_title')}
                            </p>

                            {previewItems.length > 0 ? (
                                <div className="mt-3 space-y-2.5">
                                    {previewItems.map((asset) => (
                                        <Link
                                            key={asset.id}
                                            href={`/item/${asset.qr_token}`}
                                            className="flex items-center justify-between gap-3 rounded-sm border border-zinc-200/80 bg-zinc-50/70 p-2.5 transition hover:border-zinc-300 hover:bg-white"
                                        >
                                            <div className="flex min-w-0 items-center gap-3">
                                                <div className="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-sm border border-zinc-200 bg-white p-1">
                                                    {asset.image_url ? (
                                                        <img
                                                            src={asset.image_url}
                                                            alt={asset.name}
                                                            className="max-h-full max-w-full object-contain"
                                                        />
                                                    ) : (
                                                        <Package className="h-4 w-4 text-zinc-400" />
                                                    )}
                                                </div>
                                                <div className="min-w-0">
                                                    <p className="truncate text-sm font-semibold text-zinc-900">
                                                        {asset.name}
                                                    </p>
                                                    <p className="truncate text-xs text-zinc-500">
                                                        {asset.category?.name}
                                                        {asset.location ? ` · ${asset.location.name}` : ''}
                                                    </p>
                                                </div>
                                            </div>
                                            <span className="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                                {t('catalog.available_count', {
                                                    count: asset.available_quantity,
                                                })}
                                            </span>
                                        </Link>
                                    ))}
                                </div>
                            ) : (
                                <div className="mt-3 rounded-sm border border-dashed border-zinc-200 bg-zinc-50 p-6 text-center text-xs text-zinc-500">
                                    {t('home.preview_empty')}
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </section>

            {/* Tersedia di Katalog Preview Grid */}
            {features.public_catalog && catalogShowcase.length > 0 && (
                <section className="border-y border-zinc-200/80 bg-zinc-50/80 py-14">
                    <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                        <div className="flex flex-wrap items-end justify-between gap-4">
                            <div>
                                <h2 className="text-xl font-bold tracking-tight text-zinc-900 sm:text-2xl">
                                    {t('home.featured_title')}
                                </h2>
                                <p className="mt-1 text-sm text-zinc-600">{t('home.featured_subtitle')}</p>
                            </div>
                            <Link
                                href="/catalog"
                                className="inline-flex items-center gap-1.5 text-sm font-semibold text-zinc-900 transition-colors hover:text-zinc-600"
                            >
                                <span>{t('home.featured_view_all')}</span>
                                <ArrowRight className="h-4 w-4" />
                            </Link>
                        </div>

                        <div className="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            {catalogShowcase.map((asset) => (
                                <Link
                                    key={asset.id}
                                    href={`/item/${asset.qr_token}`}
                                    className="group flex flex-col overflow-hidden rounded-lg border border-zinc-200 bg-white transition hover:border-zinc-300 hover:shadow-md"
                                >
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
                                            <Package className="h-8 w-8 text-zinc-300" />
                                        )}
                                    </div>
                                    <div className="flex flex-1 flex-col p-4">
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="truncate text-[11px] font-medium text-zinc-500">
                                                {asset.category?.name}
                                            </span>
                                            <span className="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                                                {t('catalog.available_count', {
                                                    count: asset.available_quantity,
                                                })}
                                            </span>
                                        </div>
                                        <h3 className="mt-2 line-clamp-1 text-sm font-semibold text-zinc-900">
                                            {asset.name}
                                        </h3>
                                        {asset.location && (
                                            <p className="mt-auto inline-flex items-center gap-1 pt-3 text-xs text-zinc-500">
                                                <MapPin className="h-3.5 w-3.5 shrink-0 text-zinc-400" />
                                                <span className="truncate">{asset.location.name}</span>
                                            </p>
                                        )}
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </div>
                </section>
            )}

            {/* How It Works (3 uniform cards) */}
            <section className="mx-auto max-w-7xl px-4 pt-14 pb-2 sm:px-6 sm:pt-16 lg:px-8">
                <div className="max-w-2xl">
                    <h2 className="text-xl font-bold tracking-tight text-zinc-900 sm:text-2xl">
                        {t('home.how_it_works_title')}
                    </h2>
                    <p className="mt-1.5 text-sm text-zinc-600">{t('home.how_it_works_subtitle')}</p>
                </div>

                <div className="mt-8 grid gap-5 md:grid-cols-3">
                    {howItWorks.map((item) => {
                        const Icon = item.icon;
                        return (
                            <div
                                key={item.title}
                                className="rounded-lg border border-zinc-200 bg-white p-6 shadow-xs transition hover:border-zinc-300"
                            >
                                <div className="flex h-10 w-10 items-center justify-center rounded-sm border border-zinc-200/80 bg-zinc-100 text-zinc-900">
                                    <Icon className="h-5 w-5 stroke-[1.75]" />
                                </div>
                                <h3 className="mt-4 text-base font-bold text-zinc-900">{item.title}</h3>
                                <p className="mt-2 text-sm leading-relaxed text-zinc-600">{item.description}</p>
                            </div>
                        );
                    })}
                </div>
            </section>
        </PublicLayout>
    );
}
