import { ReactNode } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { ArrowLeft, CalendarCheck, FileCheck, QrCode } from 'lucide-react';
import { LocaleSwitcher } from '@/Components/LocaleSwitcher';
import { SeoHead } from '@/Components/SeoHead';
import { FlashToaster } from '@/Components/Toast';
import { useTranslation } from '@/hooks/useTranslation';
import { SharedPageProps } from '@/types';

interface AuthLayoutProps {
    children: ReactNode;
}

export function AuthLayout({ children }: AuthLayoutProps) {
    const { org } = usePage<SharedPageProps>().props;
    const { t } = useTranslation();

    const highlights = [
        { icon: QrCode, text: t('auth.hero_highlight_1') },
        { icon: CalendarCheck, text: t('auth.hero_highlight_2') },
        { icon: FileCheck, text: t('auth.hero_highlight_3') },
    ];

    return (
        <div className="grid min-h-screen bg-white text-zinc-900 lg:grid-cols-2">
            <SeoHead />
            {/* Left Showcase Panel */}
            <aside className="relative hidden flex-col justify-between overflow-hidden bg-zinc-950 p-12 text-white lg:flex">
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -top-28 -right-28 h-80 w-80 rounded-full bg-primary/15 blur-3xl"
                />
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-primary/10 blur-3xl"
                />

                <div className="relative z-10">
                    <Link href="/" className="inline-flex items-center gap-3">
                        <span className="flex h-9 w-9 items-center justify-center rounded-sm bg-primary text-base font-black tracking-tight text-on-primary">
                            S
                        </span>
                        <span className="flex flex-col">
                            <span className="text-base font-bold tracking-tight text-white">
                                {org.short_name || t('common.app_name')}
                            </span>
                            <span className="text-xs text-zinc-400">
                                {t('common.app_full_name')}
                            </span>
                        </span>
                    </Link>
                </div>

                <div className="relative z-10 my-auto max-w-lg py-10">
                    <h2 className="text-3xl font-bold leading-tight tracking-tight text-white">
                        {t('auth.hero_headline')}
                    </h2>

                    <ul className="mt-8 space-y-4">
                        {highlights.map((item) => {
                            const Icon = item.icon;
                            return (
                                <li key={item.text} className="flex items-center gap-3.5">
                                    <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-sm border border-primary/30 bg-primary/15 text-primary">
                                        <Icon className="h-4 w-4 stroke-[1.75]" />
                                    </span>
                                    <span className="text-sm leading-snug text-zinc-300">{item.text}</span>
                                </li>
                            );
                        })}
                    </ul>
                </div>

                <div className="relative z-10 border-t border-zinc-800/80 pt-6">
                    <p className="text-sm font-semibold text-white">{org.name || t('common.app_name')}</p>
                    <p className="mt-1 text-xs text-zinc-400">{t('home.footer_note')}</p>
                </div>
            </aside>

            {/* Right Form Panel */}
            <div className="flex min-h-screen flex-col justify-between bg-white px-6 py-6 sm:px-10 sm:py-8">
                <div className="flex items-center justify-between gap-4">
                    <Link
                        href="/"
                        className="inline-flex items-center gap-1.5 rounded-sm px-2.5 py-1.5 text-xs font-medium text-zinc-600 transition-colors hover:bg-zinc-100 hover:text-zinc-900"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" />
                        <span>{t('auth.back_to_home')}</span>
                    </Link>
                    <LocaleSwitcher />
                </div>

                <main className="mx-auto my-auto w-full max-w-sm py-10">
                    <div className="mb-8 flex items-center gap-2.5 lg:hidden">
                        <span className="flex h-8 w-8 items-center justify-center rounded-sm bg-primary text-sm font-black tracking-tight text-on-primary">
                            S
                        </span>
                        <span className="text-base font-bold tracking-tight text-zinc-900">
                            {org.short_name || t('common.app_name')}
                        </span>
                    </div>
                    {children}
                </main>

                <footer className="text-center text-xs text-zinc-400">
                    {org.name || t('common.app_full_name')}
                </footer>
            </div>

            <FlashToaster />
        </div>
    );
}
