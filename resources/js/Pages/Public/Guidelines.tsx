import { Head, Link, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    ArrowRight,
    CheckCircle2,
    ChevronRight,
    QrCode,
    ShieldCheck,
} from 'lucide-react';
import { PublicLayout } from '@/Layouts/PublicLayout';
import { useTranslation } from '@/hooks/useTranslation';
import { SharedPageProps } from '@/types';

export default function Guidelines() {
    const { auth, features } = usePage<SharedPageProps>().props;
    const { t } = useTranslation();

    const generalRules = [
        t('guidelines.section_1_item_1'),
        t('guidelines.section_1_item_2'),
        t('guidelines.section_1_item_3'),
    ];

    const borrowSteps = [
        t('guidelines.section_2_step_1'),
        t('guidelines.section_2_step_2'),
        t('guidelines.section_2_step_3'),
        t('guidelines.section_2_step_4'),
    ];

    const exceptionRules = [
        t('guidelines.section_3_item_1'),
        t('guidelines.section_3_item_2'),
        t('guidelines.section_3_item_3'),
    ];

    return (
        <PublicLayout>
            <Head title={t('guidelines.title')} />

            <div className="min-h-full border-b border-zinc-200/70 bg-zinc-50/70 py-8 sm:py-12">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    {/* Mobile Back Link */}
                    <div className="mb-4 sm:hidden">
                        <Link
                            href="/"
                            className="inline-flex items-center gap-1.5 rounded-sm border border-zinc-200 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-700 shadow-xs"
                        >
                            <ArrowLeft className="h-3.5 w-3.5" />
                            <span>{t('nav.home')}</span>
                        </Link>
                    </div>

                    {/* Desktop Breadcrumb */}
                    <nav
                        aria-label="Breadcrumb"
                        className="mb-6 hidden items-center gap-1.5 text-xs font-medium text-zinc-500 sm:flex"
                    >
                        <Link href="/" className="transition-colors hover:text-zinc-900">
                            {t('nav.home')}
                        </Link>
                        <ChevronRight className="h-3.5 w-3.5 text-zinc-400" />
                        <span className="font-semibold text-zinc-900">{t('guidelines.title')}</span>
                    </nav>

                    {/* Header */}
                    <div className="max-w-2xl">
                        <h1 className="text-2xl font-bold tracking-tight text-zinc-900 sm:text-3xl">
                            {t('guidelines.title')}
                        </h1>
                        <p className="mt-2 text-sm leading-relaxed text-zinc-600 sm:text-base">
                            {t('guidelines.subtitle')}
                        </p>
                    </div>

                    {/* Guideline Sections */}
                    <div className="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-12">
                        <div className="space-y-6 lg:col-span-8">
                            {/* Section 1 */}
                            <section className="rounded-2xl border border-zinc-200 bg-white p-6 shadow-xs">
                                <div className="flex items-center gap-2.5">
                                    <span className="flex h-9 w-9 items-center justify-center rounded-sm border border-zinc-200/80 bg-zinc-100 text-zinc-900">
                                        <ShieldCheck className="h-4 w-4 stroke-[1.75]" />
                                    </span>
                                    <h2 className="text-base font-bold tracking-tight text-zinc-900">
                                        {t('guidelines.section_1_title')}
                                    </h2>
                                </div>
                                <ul className="mt-4 space-y-3 text-sm leading-relaxed text-zinc-600">
                                    {generalRules.map((item) => (
                                        <li key={item} className="flex items-start gap-2.5">
                                            <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                                            <span>{item}</span>
                                        </li>
                                    ))}
                                </ul>
                            </section>

                            {/* Section 2 */}
                            <section className="rounded-2xl border border-zinc-200 bg-white p-6 shadow-xs">
                                <div className="flex items-center gap-2.5">
                                    <span className="flex h-9 w-9 items-center justify-center rounded-sm border border-zinc-200/80 bg-zinc-100 text-zinc-900">
                                        <QrCode className="h-4 w-4 stroke-[1.75]" />
                                    </span>
                                    <h2 className="text-base font-bold tracking-tight text-zinc-900">
                                        {t('guidelines.section_2_title')}
                                    </h2>
                                </div>
                                <ol className="mt-4 space-y-3.5">
                                    {borrowSteps.map((step, index) => (
                                        <li key={step} className="flex items-start gap-3">
                                            <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-xs font-bold text-white">
                                                {index + 1}
                                            </span>
                                            <span className="text-sm leading-relaxed text-zinc-600">{step}</span>
                                        </li>
                                    ))}
                                </ol>
                            </section>

                            {/* Section 3 */}
                            <section className="rounded-2xl border border-zinc-200 bg-white p-6 shadow-xs">
                                <div className="flex items-center gap-2.5">
                                    <span className="flex h-9 w-9 items-center justify-center rounded-sm border border-zinc-200/80 bg-zinc-100 text-zinc-900">
                                        <AlertCircle className="h-4 w-4 stroke-[1.75]" />
                                    </span>
                                    <h2 className="text-base font-bold tracking-tight text-zinc-900">
                                        {t('guidelines.section_3_title')}
                                    </h2>
                                </div>
                                <ul className="mt-4 space-y-3 text-sm leading-relaxed text-zinc-600">
                                    {exceptionRules.map((item) => (
                                        <li key={item} className="flex items-start gap-2.5">
                                            <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                                            <span>{item}</span>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        </div>

                        {/* Sidebar Action Card */}
                        <aside className="lg:sticky lg:top-24 lg:col-span-4">
                            <div className="rounded-2xl border border-zinc-200 bg-white p-6 shadow-xs">
                                <h2 className="text-base font-bold tracking-tight text-zinc-900">
                                    {t('guidelines.cta_title')}
                                </h2>
                                <p className="mt-2 text-sm leading-relaxed text-zinc-600">
                                    {t('guidelines.cta_desc')}
                                </p>
                                <div className="mt-5 space-y-2.5">
                                    {features.public_catalog && (
                                        <Link
                                            href="/catalog"
                                            className="inline-flex h-10 w-full items-center justify-center gap-2 rounded-sm bg-primary px-4 text-sm font-semibold text-on-primary shadow-xs transition-colors hover:bg-primary-hover active:bg-primary-active"
                                        >
                                            <span>{t('guidelines.cta_catalog')}</span>
                                            <ArrowRight className="h-4 w-4" />
                                        </Link>
                                    )}
                                    <Link
                                        href={auth.user ? '/dashboard' : '/login'}
                                        className="inline-flex h-10 w-full items-center justify-center rounded-sm border border-zinc-200 bg-white px-4 text-sm font-semibold text-zinc-900 shadow-xs transition-colors hover:border-zinc-300 hover:bg-zinc-50"
                                    >
                                        {auth.user ? t('guidelines.cta_dashboard') : t('guidelines.cta_login')}
                                    </Link>
                                </div>
                            </div>
                        </aside>
                    </div>
                </div>
            </div>
        </PublicLayout>
    );
}
