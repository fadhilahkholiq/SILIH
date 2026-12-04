import { ReactNode, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import {
    ArrowLeftRight,
    BarChart3,
    CalendarClock,
    Clock,
    ExternalLink,
    FolderTree,
    LayoutDashboard,
    LogOut,
    LucideIcon,
    MapPin,
    Menu,
    Package,
    QrCode,
    ScrollText,
    Settings,
    ShieldCheck,
    UserCog,
    Users,
    Wrench,
    X,
} from 'lucide-react';
import { BrandMark, LocaleSwitcher } from '@/Components/LocaleSwitcher';
import { SeoHead } from '@/Components/SeoHead';
import { FlashToaster } from '@/Components/Toast';
import { useTranslation } from '@/hooks/useTranslation';
import { SharedPageProps } from '@/types';

interface AppLayoutProps {
    title?: string;
    subtitle?: string;
    children: ReactNode;
}

interface NavItem {
    href: string;
    label: string;
    icon: LucideIcon;
    active: boolean;
    visible: boolean;
}

interface NavGroup {
    key: string;
    label: string;
    items: NavItem[];
}

function getInitials(name: string): string {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) {
        return 'U';
    }
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }
    return (parts[0][0] + parts[1][0]).toUpperCase();
}

export function AppLayout({ title, subtitle, children }: AppLayoutProps) {
    const { url, props } = usePage<SharedPageProps>();
    const { auth, features, org } = props;
    const { t } = useTranslation();
    const [mobileOpen, setMobileOpen] = useState(false);

    const permissions = auth.user?.permissions ?? [];
    const roles = auth.user?.roles ?? [];

    const hasPermission = (perm: string) => permissions.includes(perm);
    const isStaff = roles.some((r) => r === 'super_admin' || r === 'operator' || r === 'auditor');
    const isSuperAdmin = roles.includes('super_admin');
    const canProcessLoans = hasPermission('loans.process');

    const navGroups: NavGroup[] = (
        isStaff
            ? [
                  {
                      key: 'main',
                      label: t('nav.group_main'),
                      items: [
                          {
                              href: '/dashboard',
                              label: t('nav.dashboard'),
                              icon: LayoutDashboard,
                              active: url.startsWith('/dashboard'),
                              visible: true,
                          },
                      ],
                  },
                  {
                      key: 'operations',
                      label: t('nav.group_operations'),
                      items: [
                          {
                              href: '/admin/loans',
                              label: t('nav.loans'),
                              icon: ArrowLeftRight,
                              active: url.startsWith('/admin/loans'),
                              visible: hasPermission('loans.view'),
                          },
                          {
                              href: '/admin/reservations',
                              label: t('nav.reservations'),
                              icon: CalendarClock,
                              active: url.startsWith('/admin/reservations'),
                              visible: features.reservations && hasPermission('reservations.view'),
                          },
                          {
                              href: '/admin/borrowers',
                              label: t('nav.borrowers'),
                              icon: Users,
                              active: url.startsWith('/admin/borrowers'),
                              visible: true,
                          },
                      ],
                  },
                  {
                      key: 'inventory',
                      label: t('nav.group_inventory'),
                      items: [
                          {
                              href: '/admin/assets',
                              label: t('nav.assets'),
                              icon: Package,
                              active:
                                  url.startsWith('/admin/assets') &&
                                  !url.startsWith('/admin/assets/print-qr') &&
                                  !url.startsWith('/admin/assets/import'),
                              visible: hasPermission('catalog.view'),
                          },
                          {
                              href: '/admin/categories',
                              label: t('nav.categories'),
                              icon: FolderTree,
                              active: url.startsWith('/admin/categories'),
                              visible: hasPermission('catalog.view'),
                          },
                          {
                              href: '/admin/locations',
                              label: t('nav.locations'),
                              icon: MapPin,
                              active: url.startsWith('/admin/locations'),
                              visible: hasPermission('locations.view'),
                          },
                          {
                              href: '/admin/maintenance',
                              label: t('nav.maintenance'),
                              icon: Wrench,
                              active: url.startsWith('/admin/maintenance'),
                              visible: features.maintenance && hasPermission('maintenance.view'),
                          },
                      ],
                  },
                  {
                      key: 'system',
                      label: t('nav.group_system'),
                      items: [
                          {
                              href: '/admin/reports',
                              label: t('nav.reports'),
                              icon: BarChart3,
                              active: url.startsWith('/admin/reports'),
                              visible: hasPermission('reports.view'),
                          },
                          {
                              href: '/admin/audit-logs',
                              label: t('nav.audit_logs'),
                              icon: ScrollText,
                              active: url.startsWith('/admin/audit-logs'),
                              visible: hasPermission('audit.view'),
                          },
                          {
                              href: '/admin/policies',
                              label: t('nav.policies'),
                              icon: ShieldCheck,
                              active: url.startsWith('/admin/policies'),
                              visible: features.policies && hasPermission('policies.view'),
                          },
                          {
                              href: '/admin/users',
                              label: t('nav.users'),
                              icon: UserCog,
                              active: url.startsWith('/admin/users'),
                              visible: isSuperAdmin && hasPermission('users.manage'),
                          },
                          {
                              href: '/admin/settings',
                              label: t('nav.settings'),
                              icon: Settings,
                              active: url.startsWith('/admin/settings'),
                              visible: isSuperAdmin,
                          },
                      ],
                  },
              ]
            : [
                  {
                      key: 'main',
                      label: t('nav.group_main'),
                      items: [
                          {
                              href: '/member/dashboard',
                              label: t('nav.member_portal'),
                              icon: LayoutDashboard,
                              active: url === '/member/dashboard',
                              visible: true,
                          },
                          {
                              href: '/member/reservations',
                              label: t('nav.reservations'),
                              icon: CalendarClock,
                              active: url.startsWith('/member/reservations'),
                              visible: features.reservations && hasPermission('reservations.view_own'),
                          },
                          {
                              href: '/member/waitlists',
                              label: t('nav.waitlists'),
                              icon: Clock,
                              active: url.startsWith('/member/waitlists'),
                              visible: features.waitlist && hasPermission('waitlist.join'),
                          },
                      ],
                  },
              ]
    )
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => item.visible),
        }))
        .filter((group) => group.items.length > 0);

    const handleLogout = () => {
        router.post('/logout');
    };

    const primaryRole = roles[0];

    const renderSidebarBody = (onNavigate?: () => void) => (
        <>
            <div className="flex-1 overflow-y-auto px-3 py-4">
                <div className="mb-5 flex items-center justify-between px-2">
                    <Link href={isStaff ? '/dashboard' : '/member/dashboard'} onClick={onNavigate}>
                        <BrandMark name={org.short_name || t('common.app_name')} />
                    </Link>
                    {onNavigate && (
                        <button
                            type="button"
                            onClick={onNavigate}
                            aria-label={t('common.close_menu')}
                            className="inline-flex h-8 w-8 items-center justify-center rounded-lg text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 lg:hidden"
                        >
                            <X className="h-4 w-4 stroke-[1.75]" />
                        </button>
                    )}
                </div>

                <nav className="flex flex-col gap-5">
                    {navGroups.map((group) => (
                        <div key={group.key}>
                            <p className="mb-1.5 px-2.5 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                                {group.label}
                            </p>
                            <div className="flex flex-col gap-0.5">
                                {group.items.map((item) => {
                                    const Icon = item.icon;
                                    return (
                                        <Link
                                            key={item.href}
                                            href={item.href}
                                            onClick={onNavigate}
                                            className={`flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm font-medium transition-colors ${
                                                item.active
                                                    ? 'bg-zinc-100 text-zinc-900 font-semibold'
                                                    : 'text-zinc-600 hover:bg-zinc-50 hover:text-zinc-900'
                                            }`}
                                        >
                                            <Icon
                                                className={`h-4 w-4 shrink-0 stroke-[1.75] ${
                                                    item.active ? 'text-zinc-900' : 'text-zinc-400'
                                                }`}
                                            />
                                            <span className="truncate">{item.label}</span>
                                        </Link>
                                    );
                                })}
                            </div>
                        </div>
                    ))}
                </nav>
            </div>

            {/* Sticky Sidebar Footer */}
            <div className="shrink-0 border-t border-zinc-200 bg-white p-3">
                {features.public_catalog && (
                    <a
                        href="/catalog"
                        target="_blank"
                        rel="noreferrer"
                        className="mb-2 flex items-center justify-between rounded-lg px-2.5 py-2 text-xs font-medium text-zinc-500 transition-colors hover:bg-zinc-50 hover:text-zinc-900"
                    >
                        <span>{t('nav.catalog')}</span>
                        <ExternalLink className="h-3.5 w-3.5 stroke-[1.75]" />
                    </a>
                )}

                {auth.user && (
                    <div className="flex items-center gap-2.5 rounded-xl border border-zinc-200 bg-zinc-50/80 p-2.5">
                        <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-xs font-semibold text-white">
                            {getInitials(auth.user.name)}
                        </div>
                        <div className="min-w-0 flex-1">
                            <p className="truncate text-xs font-semibold text-zinc-900">{auth.user.name}</p>
                            {primaryRole && (
                                <p className="truncate text-[11px] font-medium text-zinc-500">
                                    {t(`enums.user_role.${primaryRole}`)}
                                </p>
                            )}
                        </div>
                        <button
                            type="button"
                            onClick={handleLogout}
                            title={t('nav.logout')}
                            aria-label={t('nav.logout')}
                            className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-zinc-500 transition-colors hover:bg-zinc-200/70 hover:text-zinc-900"
                        >
                            <LogOut className="h-4 w-4 stroke-[1.75]" />
                        </button>
                    </div>
                )}
            </div>
        </>
    );

    return (
        <div className="flex min-h-screen bg-zinc-50 text-zinc-900">
            <SeoHead />
            {/* Desktop Sticky Sidebar */}
            <aside className="sticky top-0 hidden h-screen w-64 shrink-0 flex-col border-r border-zinc-200 bg-white lg:flex">
                {renderSidebarBody()}
            </aside>

            {/* Mobile Slide-Over Drawer */}
            {mobileOpen && (
                <div
                    className="fixed inset-0 z-50 bg-zinc-900/40 backdrop-blur-[1px] lg:hidden"
                    onClick={() => setMobileOpen(false)}
                >
                    <aside
                        className="flex h-full w-72 max-w-[85vw] flex-col border-r border-zinc-200 bg-white shadow-xl"
                        onClick={(e) => e.stopPropagation()}
                    >
                        {renderSidebarBody(() => setMobileOpen(false))}
                    </aside>
                </div>
            )}

            {/* Main Content */}
            <div className="flex min-w-0 flex-1 flex-col">
                <header className="sticky top-0 z-30 border-b border-zinc-200 bg-white/95 px-4 py-3 backdrop-blur-xs sm:px-6">
                    <div className="mx-auto flex max-w-[1200px] items-center justify-between gap-3">
                        <div className="flex min-w-0 items-center gap-3">
                            <button
                                type="button"
                                className="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-700 hover:bg-zinc-50 lg:hidden"
                                onClick={() => setMobileOpen(true)}
                                aria-label={t('common.open_menu')}
                            >
                                <Menu className="h-4 w-4 stroke-[1.75]" />
                            </button>
                            <div className="min-w-0">
                                {title && (
                                    <h1 className="truncate text-lg font-semibold tracking-tight text-zinc-900">
                                        {title}
                                    </h1>
                                )}
                                {subtitle && (
                                    <p className="hidden truncate text-xs text-zinc-500 sm:block">{subtitle}</p>
                                )}
                            </div>
                        </div>

                        <div className="flex shrink-0 items-center gap-2.5">
                            {isStaff && canProcessLoans && (
                                <Link
                                    href="/admin/loans/checkout"
                                    className="inline-flex items-center gap-1.5 rounded-lg bg-zinc-900 px-3 py-2 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-zinc-800 sm:px-3.5 sm:text-sm"
                                >
                                    <QrCode className="h-4 w-4 stroke-[1.75]" />
                                    <span>{t('nav.quick_checkout_cta')}</span>
                                </Link>
                            )}
                            <LocaleSwitcher />
                        </div>
                    </div>
                </header>

                <main className="mx-auto w-full max-w-[1200px] flex-1 p-4 sm:p-6">{children}</main>
            </div>

            <FlashToaster />
        </div>
    );
}
