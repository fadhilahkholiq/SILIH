import { ChangeEvent, FormEvent, useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Bell, Building2, Download, Hash, SlidersHorizontal } from 'lucide-react';
import { Badge } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { FileUpload } from '@/Components/FileUpload';
import { Input } from '@/Components/Input';
import { Select } from '@/Components/Select';
import { Toast } from '@/Components/Toast';
import { compressImage } from '@/Features/ImageCompress/compressImage';
import { useTranslation } from '@/hooks/useTranslation';
import { AppLayout } from '@/Layouts/AppLayout';
import { FeatureKey, FeatureToggles, OrganizationInfo } from '@/types';

interface SettingsPageProps {
    canManage: boolean;
    canBackup: boolean;
    featureToggles: FeatureToggles;
    organization: OrganizationInfo;
    notifications: Record<string, unknown>;
    numbering: Record<string, unknown>;
}

type SettingsTabKey = 'organization' | 'features' | 'notifications' | 'numbering';

const VALID_TABS: SettingsTabKey[] = ['organization', 'features', 'notifications', 'numbering'];

function getInitialTab(): SettingsTabKey {
    if (typeof window === 'undefined') {
        return 'organization';
    }
    const param = new URLSearchParams(window.location.search).get('tab');
    if (param && VALID_TABS.includes(param as SettingsTabKey)) {
        return param as SettingsTabKey;
    }
    return 'organization';
}

export default function Settings({
    canManage,
    canBackup,
    featureToggles,
    organization,
    notifications,
    numbering,
}: SettingsPageProps) {
    const { t } = useTranslation();
    const [activeTab, setActiveTab] = useState<SettingsTabKey>(getInitialTab);

    const featuresForm = useForm<{ features: FeatureToggles }>({
        features: { ...featureToggles },
    });

    const [orgState, setOrgState] = useState({
        name: organization.name,
        short_name: organization.short_name,
        tagline: organization.tagline,
        email: organization.email ?? '',
        phone: organization.phone ?? '',
        address: organization.address ?? '',
        timezone: organization.timezone,
        locale: organization.locale,
        currency: organization.currency,
        default_requires_approval: organization.default_requires_approval,
    });
    const [logoFile, setLogoFile] = useState<File | null>(null);

    const notifForm = useForm({
        email_enabled: Boolean(notifications.email_enabled ?? true),
        h_minus_1_enabled: Boolean(notifications.h_minus_1_enabled ?? true),
        due_today_enabled: Boolean(notifications.due_today_enabled ?? true),
        overdue_enabled: Boolean(notifications.overdue_enabled ?? true),
        webhook_url: String(notifications.webhook_url ?? ''),
        webhook_secret: String(notifications.webhook_secret ?? ''),
        whatsapp_template: String(notifications.whatsapp_template ?? ''),
    });

    const numberingForm = useForm({
        loan_prefix: String(numbering.loan_prefix ?? 'LN'),
        reservation_prefix: String(numbering.reservation_prefix ?? 'RSV'),
        unit_prefix: String(numbering.unit_prefix ?? 'AST'),
        member_prefix: String(numbering.member_prefix ?? 'MBR'),
        reset_monthly: Boolean(numbering.reset_monthly ?? true),
    });

    const featureKeys = Object.keys(featureToggles) as FeatureKey[];

    const handleTabChange = (tab: SettingsTabKey) => {
        setActiveTab(tab);
        if (typeof window !== 'undefined') {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url.toString());
        }
    };

    const toggleFeature = (key: FeatureKey) => {
        if (!canManage) {
            return;
        }
        featuresForm.setData('features', {
            ...featuresForm.data.features,
            [key]: !featuresForm.data.features[key],
        });
    };

    const handleLogoChange = async (e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file) {
            return;
        }
        const compressed = await compressImage(file, { maxDimension: 640 });
        setLogoFile(compressed);
    };

    const submitOrg = (e: FormEvent) => {
        e.preventDefault();
        if (!canManage) {
            return;
        }
        router.post(
            '/admin/settings/organization',
            {
                ...orgState,
                default_requires_approval: orgState.default_requires_approval ? 1 : 0,
                ...(logoFile ? { logo: logoFile } : {}),
            },
            { forceFormData: true },
        );
    };

    const submitFeatures = (e: FormEvent) => {
        e.preventDefault();
        if (!canManage) {
            return;
        }
        featuresForm.patch('/admin/settings/features');
    };

    const submitNotifications = (e: FormEvent) => {
        e.preventDefault();
        if (!canManage) {
            return;
        }
        notifForm.patch('/admin/settings/notifications');
    };

    const submitNumbering = (e: FormEvent) => {
        e.preventDefault();
        if (!canManage) {
            return;
        }
        numberingForm.patch('/admin/settings/numbering');
    };

    const tabs: Array<{ key: SettingsTabKey; label: string; icon: typeof Building2 }> = [
        { key: 'organization', label: t('settings.tab_organization'), icon: Building2 },
        { key: 'features', label: t('settings.tab_features'), icon: SlidersHorizontal },
        { key: 'notifications', label: t('settings.tab_notifications'), icon: Bell },
        { key: 'numbering', label: t('settings.tab_numbering'), icon: Hash },
    ];

    return (
        <AppLayout title={t('settings.title')}>
            <Head title={t('settings.title')} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <p className="text-sm text-zinc-600">{t('settings.subtitle')}</p>
                {canBackup && (
                    <a
                        href="/admin/backups/download"
                        className="inline-flex h-10 items-center gap-2 rounded-sm bg-zinc-900 px-4 text-xs font-semibold text-primary shadow-xs transition hover:bg-zinc-800"
                    >
                        <Download className="h-4 w-4" />
                        <span>{t('settings.download_backup')}</span>
                    </a>
                )}
            </div>

            {!canManage && (
                <div className="mb-6">
                    <Toast message={t('settings.read_only_notice')} tone="warning" />
                </div>
            )}

            {/* Tab Bar */}
            <div className="mb-6 border-b border-zinc-200">
                <nav
                    aria-label={t('settings.title')}
                    className="-mb-px flex items-center gap-1 overflow-x-auto sm:gap-2"
                >
                    {tabs.map((tab) => {
                        const Icon = tab.icon;
                        const isActive = activeTab === tab.key;
                        return (
                            <button
                                key={tab.key}
                                type="button"
                                role="tab"
                                aria-selected={isActive}
                                onClick={() => handleTabChange(tab.key)}
                                className={`inline-flex shrink-0 cursor-pointer items-center gap-2 border-b-2 px-3.5 py-2.5 text-xs font-semibold whitespace-nowrap transition-colors sm:text-sm ${
                                    isActive
                                        ? 'border-zinc-900 text-zinc-900'
                                        : 'border-transparent text-zinc-500 hover:border-zinc-300 hover:text-zinc-900'
                                }`}
                            >
                                <Icon className="h-4 w-4 shrink-0 stroke-[1.75]" />
                                <span>{tab.label}</span>
                            </button>
                        );
                    })}
                </nav>
            </div>

            {/* Active Tab Panel */}
            <div className="max-w-3xl">
                {activeTab === 'organization' && (
                    <section className="rounded-lg border border-zinc-200 bg-white p-5 shadow-xs sm:p-6">
                        <div className="flex items-center justify-between gap-4 border-b border-zinc-100 pb-4">
                            <h2 className="text-base font-bold tracking-tight text-zinc-900">
                                {t('settings.org_section')}
                            </h2>
                            {!canManage && <Badge variant="warning">{t('common.read_only')}</Badge>}
                        </div>

                        <form onSubmit={submitOrg} className="mt-5 flex flex-col gap-4">
                            <Input
                                label={t('settings.org_name')}
                                value={orgState.name}
                                disabled={!canManage}
                                onChange={(e) => setOrgState({ ...orgState, name: e.target.value })}
                                required
                            />
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <Input
                                    label={t('settings.org_short_name')}
                                    value={orgState.short_name}
                                    disabled={!canManage}
                                    onChange={(e) =>
                                        setOrgState({ ...orgState, short_name: e.target.value })
                                    }
                                    required
                                />
                                <Input
                                    label={t('settings.org_currency')}
                                    value={orgState.currency}
                                    disabled={!canManage}
                                    onChange={(e) =>
                                        setOrgState({ ...orgState, currency: e.target.value })
                                    }
                                    required
                                />
                            </div>
                            <Input
                                label={t('settings.org_tagline')}
                                value={orgState.tagline}
                                disabled={!canManage}
                                onChange={(e) => setOrgState({ ...orgState, tagline: e.target.value })}
                            />
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <Input
                                    label={t('auth.email_label')}
                                    type="email"
                                    value={orgState.email}
                                    disabled={!canManage}
                                    onChange={(e) => setOrgState({ ...orgState, email: e.target.value })}
                                />
                                <Input
                                    label={t('loans.borrower_phone')}
                                    value={orgState.phone}
                                    disabled={!canManage}
                                    onChange={(e) => setOrgState({ ...orgState, phone: e.target.value })}
                                />
                            </div>
                            <Input
                                label={t('catalog.address')}
                                value={orgState.address}
                                disabled={!canManage}
                                onChange={(e) => setOrgState({ ...orgState, address: e.target.value })}
                            />
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <Input
                                    label={t('settings.org_timezone')}
                                    value={orgState.timezone}
                                    disabled={!canManage}
                                    onChange={(e) =>
                                        setOrgState({ ...orgState, timezone: e.target.value })
                                    }
                                />
                                <Select
                                    label={t('settings.org_locale')}
                                    value={orgState.locale}
                                    disabled={!canManage}
                                    onChange={(e) =>
                                        setOrgState({
                                            ...orgState,
                                            locale: e.target.value as 'id' | 'en',
                                        })
                                    }
                                    options={[
                                        { value: 'id', label: t('common.lang_id') },
                                        { value: 'en', label: t('common.lang_en') },
                                    ]}
                                />
                            </div>
                            {canManage && (
                                <>
                                    <FileUpload
                                        label={t('settings.org_logo')}
                                        accept="image/*"
                                        onChange={handleLogoChange}
                                        selectedText={logoFile?.name}
                                    />
                                    <div className="flex justify-end border-t border-zinc-100 pt-4">
                                        <Button type="submit" variant="primary">
                                            {t('common.save')}
                                        </Button>
                                    </div>
                                </>
                            )}
                        </form>
                    </section>
                )}

                {activeTab === 'features' && (
                    <section className="rounded-lg border border-zinc-200 bg-white p-5 shadow-xs sm:p-6">
                        <div className="flex items-center justify-between gap-4 border-b border-zinc-100 pb-4">
                            <div>
                                <h2 className="text-base font-bold tracking-tight text-zinc-900">
                                    {t('settings.features_section')}
                                </h2>
                                <p className="mt-1 text-xs text-zinc-500">
                                    {t('settings.features_hint')}
                                </p>
                            </div>
                            {!canManage && <Badge variant="warning">{t('common.read_only')}</Badge>}
                        </div>

                        <form onSubmit={submitFeatures} className="mt-5 flex flex-col gap-2.5">
                            {featureKeys.map((key) => {
                                const active = featuresForm.data.features[key];
                                return (
                                    <label
                                        key={key}
                                        className="flex cursor-pointer items-center justify-between rounded-sm border border-zinc-200/80 px-4 py-3 transition hover:border-zinc-300 hover:bg-zinc-50/50"
                                    >
                                        <span className="text-sm font-semibold text-zinc-900">
                                            {t(`settings.feature_labels.${key}`)}
                                        </span>
                                        <div className="flex items-center gap-3">
                                            <Badge variant={active ? 'positive' : 'neutral'}>
                                                {active ? t('common.enabled') : t('common.disabled')}
                                            </Badge>
                                            <input
                                                type="checkbox"
                                                checked={active}
                                                disabled={!canManage}
                                                onChange={() => toggleFeature(key)}
                                                className="h-4 w-4 rounded border-zinc-300 accent-zinc-900"
                                            />
                                        </div>
                                    </label>
                                );
                            })}

                            {canManage && (
                                <div className="mt-2 flex justify-end border-t border-zinc-100 pt-4">
                                    <Button
                                        type="submit"
                                        variant="primary"
                                        loading={featuresForm.processing}
                                    >
                                        {t('settings.save_features')}
                                    </Button>
                                </div>
                            )}
                        </form>
                    </section>
                )}

                {activeTab === 'notifications' && (
                    <section className="rounded-lg border border-zinc-200 bg-white p-5 shadow-xs sm:p-6">
                        <div className="flex items-center justify-between gap-4 border-b border-zinc-100 pb-4">
                            <h2 className="text-base font-bold tracking-tight text-zinc-900">
                                {t('settings.notifications_section')}
                            </h2>
                            {!canManage && <Badge variant="warning">{t('common.read_only')}</Badge>}
                        </div>

                        <div className="mt-4 rounded-sm border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-xs leading-relaxed text-zinc-600">
                            {t('settings.notifications_info')}
                        </div>

                        <form onSubmit={submitNotifications} className="mt-5 flex flex-col gap-4">
                            <div>
                                <label className="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-zinc-900">
                                    <input
                                        type="checkbox"
                                        checked={notifForm.data.email_enabled}
                                        disabled={!canManage}
                                        onChange={(e) =>
                                            notifForm.setData('email_enabled', e.target.checked)
                                        }
                                        className="h-4 w-4 accent-zinc-900"
                                    />
                                    <span>{t('settings.email_enabled')}</span>
                                </label>
                                <p className="mt-1 pl-6 text-xs text-zinc-500">
                                    {t('settings.email_enabled_hint')}
                                </p>
                            </div>

                            <Input
                                label={t('settings.webhook_url')}
                                hint={t('settings.webhook_url_hint')}
                                value={notifForm.data.webhook_url}
                                disabled={!canManage}
                                onChange={(e) => notifForm.setData('webhook_url', e.target.value)}
                            />

                            <Input
                                label={t('settings.whatsapp_template')}
                                hint={t('settings.whatsapp_template_hint')}
                                value={notifForm.data.whatsapp_template}
                                disabled={!canManage}
                                onChange={(e) => notifForm.setData('whatsapp_template', e.target.value)}
                                required
                            />

                            {canManage && (
                                <div className="flex justify-end border-t border-zinc-100 pt-4">
                                    <Button type="submit" variant="primary" loading={notifForm.processing}>
                                        {t('common.save')}
                                    </Button>
                                </div>
                            )}
                        </form>
                    </section>
                )}

                {activeTab === 'numbering' && (
                    <section className="rounded-lg border border-zinc-200 bg-white p-5 shadow-xs sm:p-6">
                        <div className="flex items-center justify-between gap-4 border-b border-zinc-100 pb-4">
                            <h2 className="text-base font-bold tracking-tight text-zinc-900">
                                {t('settings.numbering_section')}
                            </h2>
                            {!canManage && <Badge variant="warning">{t('common.read_only')}</Badge>}
                        </div>

                        <form onSubmit={submitNumbering} className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <Input
                                label={t('settings.loan_prefix')}
                                value={numberingForm.data.loan_prefix}
                                disabled={!canManage}
                                onChange={(e) => numberingForm.setData('loan_prefix', e.target.value)}
                                required
                            />
                            <Input
                                label={t('settings.reservation_prefix')}
                                value={numberingForm.data.reservation_prefix}
                                disabled={!canManage}
                                onChange={(e) =>
                                    numberingForm.setData('reservation_prefix', e.target.value)
                                }
                                required
                            />
                            <Input
                                label={t('settings.unit_prefix')}
                                value={numberingForm.data.unit_prefix}
                                disabled={!canManage}
                                onChange={(e) => numberingForm.setData('unit_prefix', e.target.value)}
                                required
                            />
                            <Input
                                label={t('settings.member_prefix')}
                                value={numberingForm.data.member_prefix}
                                disabled={!canManage}
                                onChange={(e) => numberingForm.setData('member_prefix', e.target.value)}
                                required
                            />
                            {canManage && (
                                <div className="flex justify-end border-t border-zinc-100 pt-4 sm:col-span-2">
                                    <Button type="submit" variant="primary" loading={numberingForm.processing}>
                                        {t('common.save')}
                                    </Button>
                                </div>
                            )}
                        </form>
                    </section>
                )}
            </div>
        </AppLayout>
    );
}
