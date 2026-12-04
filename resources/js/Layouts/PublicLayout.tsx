import { ReactNode, useEffect, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { ArrowUp, Mail, MapPin, Phone } from 'lucide-react';
import { BrandMark, LocaleSwitcher } from '@/Components/LocaleSwitcher';
import { SeoHead } from '@/Components/SeoHead';
import { FlashToaster } from '@/Components/Toast';
import { useTranslation } from '@/hooks/useTranslation';
import { SharedPageProps } from '@/types';

interface PublicLayoutProps {
    children: ReactNode;
}

export function PublicLayout({ children }: PublicLayoutProps) {
    const page = usePage<SharedPageProps>();
    const { auth, features, org } = page.props;
    const currentUrl = page.url ?? '/';
    const { t } = useTranslation();

    const isHome = currentUrl === '/' || currentUrl.startsWith('/?');
    const isCatalog = currentUrl.startsWith('/catalog');
    const isLogin = currentUrl.startsWith('/login');

    const currentYear = new Date().getFullYear();
    const orgName = org.name || t('common.app_name');
    const normalizedPhone = org.phone ? org.phone.replace(/[^0-9]/g, '') : '';
    const hasContactDetails = Boolean(org.address || org.email || org.phone);

    const navLinkClass = (active: boolean) =>
        `whitespace-nowrap rounded-sm px-2.5 py-1.5 text-xs transition-colors sm:px-3 sm:text-sm ${
            active
                ? 'bg-zinc-100 font-semibold text-zinc-900'
                : 'font-medium text-zinc-600 hover:bg-zinc-100/70 hover:text-zinc-900'
        }`;

    const [showBackToTop, setShowBackToTop] = useState(false);

    useEffect(() => {
        if (typeof window === 'undefined') {
            return;
        }

        const handleScroll = () => {
            setShowBackToTop(window.scrollY > 240);
        };

        handleScroll();
        window.addEventListener('scroll', handleScroll, { passive: true });
        return () => window.removeEventListener('scroll', handleScroll);
    }, []);

    const handleBackToTop = () => {
        if (typeof window !== 'undefined') {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    };

    return (
        <div className="flex min-h-screen flex-col bg-white text-zinc-900">
            <SeoHead />
            <header className="sticky top-0 z-40 border-b border-zinc-200/80 bg-white/85 backdrop-blur-md">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-2 px-4 py-3 sm:gap-3 sm:px-6 lg:px-8">
                    <Link href="/" className="shrink-0">
                        <BrandMark name={org.short_name || t('common.app_name')} />
                    </Link>

                    <nav className="flex items-center gap-1 sm:gap-2.5">
                        <Link href="/" className={navLinkClass(isHome)}>
                            {t('nav.home')}
                        </Link>
                        {features.public_catalog && (
                            <Link href="/catalog" className={navLinkClass(isCatalog)}>
                                {t('nav.catalog')}
                            </Link>
                        )}
                        <div className="mx-0.5 hidden sm:block">
                            <LocaleSwitcher />
                        </div>
                        {auth.user ? (
                            <Link
                                href="/dashboard"
                                className="whitespace-nowrap rounded-sm bg-primary px-3 py-1.5 text-xs font-semibold text-on-primary transition-colors hover:bg-primary-hover active:bg-primary-active sm:px-3.5 sm:text-sm"
                            >
                                {t('nav.dashboard')}
                            </Link>
                        ) : (
                            !isLogin && (
                                <Link
                                    href="/login"
                                    className="whitespace-nowrap rounded-sm bg-primary px-3 py-1.5 text-xs font-semibold text-on-primary transition-colors hover:bg-primary-hover active:bg-primary-active sm:px-3.5 sm:text-sm"
                                >
                                    {t('nav.login')}
                                </Link>
                            )
                        )}
                    </nav>
                </div>
            </header>

            <main className="flex-1">{children}</main>

            <footer className="mt-16 border-t border-zinc-200/90 bg-white text-zinc-600">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    {/* Main 4-Column Grid */}
                    <div className="grid grid-cols-1 gap-10 py-12 md:grid-cols-12">
                        {/* Column 1 — Brand & Identity */}
                        <div className="space-y-4 md:col-span-5">
                            <div className="space-y-1.5">
                                <Link href="/" className="inline-flex items-center gap-2.5">
                                    <BrandMark name={orgName} />
                                </Link>
                                <p className="text-xs font-semibold text-zinc-700">
                                    {t('common.app_full_name')}
                                </p>
                            </div>

                            <p className="max-w-sm text-sm leading-relaxed text-zinc-500">
                                {t('home.footer_note')}
                            </p>
                        </div>

                        {/* Column 2 — Navigasi */}
                        <div className="space-y-3 md:col-span-2">
                            <h3 className="text-xs font-semibold uppercase tracking-wider text-zinc-900">
                                {t('home.footer_nav_title')}
                            </h3>
                            <ul className="space-y-2.5 text-sm">
                                <li>
                                    <Link
                                        href="/"
                                        className="text-zinc-600 transition-colors hover:text-zinc-900"
                                    >
                                        {t('nav.home')}
                                    </Link>
                                </li>
                                {features.public_catalog && (
                                    <li>
                                        <Link
                                            href="/catalog"
                                            className="text-zinc-600 transition-colors hover:text-zinc-900"
                                        >
                                            {t('nav.catalog')}
                                        </Link>
                                    </li>
                                )}
                                <li>
                                    <Link
                                        href={auth.user ? '/dashboard' : '/login'}
                                        className="text-zinc-600 transition-colors hover:text-zinc-900"
                                    >
                                        {auth.user ? t('nav.dashboard') : t('nav.login')}
                                    </Link>
                                </li>
                            </ul>
                        </div>

                        {/* Column 3 — Fitur Layanan */}
                        <div className="space-y-3 md:col-span-2">
                            <h3 className="text-xs font-semibold uppercase tracking-wider text-zinc-900">
                                {t('home.footer_services_title')}
                            </h3>
                            <ul className="space-y-2.5 text-sm text-zinc-500">
                                <li>
                                    {features.public_catalog ? (
                                        <Link
                                            href="/catalog"
                                            className="transition-colors hover:text-zinc-900"
                                        >
                                            {t('home.footer_service_availability')}
                                        </Link>
                                    ) : (
                                        <span>{t('home.footer_service_availability')}</span>
                                    )}
                                </li>
                                {features.reservations && (
                                    <li>
                                        <Link
                                            href={auth.user ? '/member/reservations' : '/login'}
                                            className="transition-colors hover:text-zinc-900"
                                        >
                                            {t('home.footer_service_reservation')}
                                        </Link>
                                    </li>
                                )}
                                <li>
                                    <Link
                                        href="/guidelines"
                                        className="transition-colors hover:text-zinc-900"
                                    >
                                        {t('home.footer_service_guide')}
                                    </Link>
                                </li>
                            </ul>
                        </div>

                        {/* Column 4 — Kontak Pengurus */}
                        <div className="space-y-3 md:col-span-3">
                            <h3 className="text-xs font-semibold uppercase tracking-wider text-zinc-900">
                                {t('home.footer_contact_title')}
                            </h3>

                            {hasContactDetails ? (
                                <ul className="space-y-2.5 text-sm text-zinc-600">
                                    {org.address && (
                                        <li className="flex items-start gap-2.5">
                                            <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-zinc-400" />
                                            <span className="leading-snug">{org.address}</span>
                                        </li>
                                    )}
                                    {org.email && (
                                        <li className="flex items-center gap-2.5">
                                            <Mail className="h-4 w-4 shrink-0 text-zinc-400" />
                                            <a
                                                href={`mailto:${org.email}`}
                                                className="truncate transition-colors hover:text-zinc-900"
                                            >
                                                {org.email}
                                            </a>
                                        </li>
                                    )}
                                    {org.phone && (
                                        <li className="flex items-center gap-2.5">
                                            <Phone className="h-4 w-4 shrink-0 text-zinc-400" />
                                            {normalizedPhone ? (
                                                <a
                                                    href={`https://wa.me/${normalizedPhone}`}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="transition-colors hover:text-zinc-900"
                                                >
                                                    {org.phone}
                                                </a>
                                            ) : (
                                                <span>{org.phone}</span>
                                            )}
                                        </li>
                                    )}
                                </ul>
                            ) : (
                                <p className="text-sm leading-relaxed text-zinc-500">
                                    {t('home.footer_contact_fallback')}
                                </p>
                            )}
                        </div>
                    </div>

                    {/* Bottom Utility Bar */}
                    <div className="flex flex-col items-center justify-between gap-3 border-t border-zinc-200/80 py-6 text-xs text-zinc-500 sm:flex-row">
                        <div className="flex flex-wrap items-center justify-center gap-2 sm:justify-start">
                            <span>
                                © {currentYear} {orgName}.
                            </span>
                            <a
                                href="https://github.com/fadhilahkholiq/SILIH"
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center gap-1.5 font-medium text-zinc-600 transition-colors hover:text-zinc-900"
                            >
                                <svg
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                    className="h-3.5 w-3.5 fill-current"
                                >
                                    <path d="M12 1.27a11 11 0 0 0-3.48 21.46c.55.1.73-.24.73-.53v-1.85c-3.03.66-3.67-1.45-3.67-1.45-.5-1.26-1.21-1.6-1.21-1.6-.99-.68.07-.67.07-.67 1.1.08 1.67 1.13 1.67 1.13.97 1.66 2.54 1.18 3.16.9.1-.7.38-1.18.69-1.45-2.42-.27-4.96-1.21-4.96-5.38 0-1.19.42-2.16 1.12-2.92-.11-.28-.49-1.39.11-2.89 0 0 .92-.29 3 1.12a10.4 10.4 0 0 1 5.5 0c2.08-1.41 3-1.12 3-1.12.6 1.5.22 2.61.11 2.89.7.76 1.12 1.73 1.12 2.92 0 4.18-2.55 5.1-4.98 5.37.39.34.74 1.01.74 2.04v3.02c0 .29.19.63.74.53A11 11 0 0 0 12 1.27Z" />
                                </svg>
                                <span>{t('home.footer_code_by')}</span>
                            </a>
                        </div>

                        <div className="flex flex-wrap items-center justify-center gap-4">
                            <LocaleSwitcher />
                        </div>
                    </div>
                </div>
            </footer>

            {showBackToTop && (
                <button
                    type="button"
                    onClick={handleBackToTop}
                    aria-label={t('home.footer_back_to_top')}
                    title={t('home.footer_back_to_top')}
                    className="fixed right-5 bottom-20 z-40 inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-full border border-zinc-200 bg-white/95 text-zinc-800 shadow-md backdrop-blur-sm transition hover:border-zinc-300 hover:bg-primary hover:text-on-primary focus:outline-none focus:ring-2 focus:ring-zinc-900/15"
                >
                    <ArrowUp className="h-4 w-4 stroke-[2]" />
                </button>
            )}

            <FlashToaster />
        </div>
    );
}
