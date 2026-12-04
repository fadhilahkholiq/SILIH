import { FormEvent, useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import axios from 'axios';
import { Badge } from '@/Components/Badge';
import { Button } from '@/Components/Button';
import { Card } from '@/Components/Card';
import { Input } from '@/Components/Input';
import { Select } from '@/Components/Select';
import { Toast } from '@/Components/Toast';
import { useTranslation } from '@/hooks/useTranslation';
import { InstallerLayout } from '@/Layouts/InstallerLayout';
import { InstallerDefaults, InstallerRequirements } from '@/types';

interface InstallPageProps {
    requirements: InstallerRequirements;
    defaults: InstallerDefaults;
    timezones: string[];
}

export default function InstallIndex({ requirements, defaults, timezones }: InstallPageProps) {
    const { t } = useTranslation();
    const [step, setStep] = useState<1 | 2 | 3 | 4>(1);

    const [envConfig, setEnvConfig] = useState({
        app_url: defaults.app_url,
        org_name: defaults.org_name,
        timezone: defaults.timezone,
        locale: defaults.locale,
        db_host: defaults.db_host,
        db_port: String(defaults.db_port),
        db_database: defaults.db_database,
        db_username: defaults.db_username,
        db_password: '',
    });

    const [dbStatus, setDbStatus] = useState<{ ok: boolean; message: string } | null>(null);
    const [testingDb, setTestingDb] = useState(false);
    const [runningSetup, setRunningSetup] = useState(false);
    const [setupError, setSetupError] = useState<string | null>(null);

    const adminForm = useForm({
        name: '',
        email: '',
        phone: '',
        password: '',
        password_confirmation: '',
    });

    const steps = [
        { num: 1 as const, title: t('installer.step_1_title') },
        { num: 2 as const, title: t('installer.step_2_title') },
        { num: 3 as const, title: t('installer.step_3_title') },
        { num: 4 as const, title: t('installer.step_4_title') },
    ];

    const handleTestDb = async () => {
        setTestingDb(true);
        setDbStatus(null);

        try {
            const response = await axios.post<{ ok: boolean; message: string }>('/install/database-test', {
                db_host: envConfig.db_host,
                db_port: Number(envConfig.db_port),
                db_database: envConfig.db_database,
                db_username: envConfig.db_username,
                db_password: envConfig.db_password,
            });
            setDbStatus({ ok: response.data.ok, message: response.data.message });
        } catch (error) {
            const message =
                axios.isAxiosError(error) && error.response?.data?.message
                    ? String(error.response.data.message)
                    : t('installer.db_connection_failed', { error: '' });
            setDbStatus({ ok: false, message });
        } finally {
            setTestingDb(false);
        }
    };

    const handleRunSetup = async () => {
        setRunningSetup(true);
        setSetupError(null);

        try {
            await axios.post('/install/setup', {
                ...envConfig,
                db_port: Number(envConfig.db_port),
            });
            setStep(4);
        } catch (error) {
            const message =
                axios.isAxiosError(error) && error.response?.data?.message
                    ? String(error.response.data.message)
                    : t('installer.setup_failed', { error: '' });
            setSetupError(message);
        } finally {
            setRunningSetup(false);
        }
    };

    const handleFinish = (event: FormEvent) => {
        event.preventDefault();
        adminForm.post('/install/admin');
    };

    return (
        <InstallerLayout>
            <Head title={t('installer.title')} />

            <div className="mb-8">
                <Badge variant="positive">{t('installer.badge')}</Badge>
                <h1 className="mt-3 text-display-sm font-black tracking-tight text-ink">
                    {t('installer.title')}
                </h1>
                <p className="mt-2 text-body-md text-body">{t('installer.subtitle')}</p>
            </div>

            <div className="mb-6 grid grid-cols-2 gap-2 sm:grid-cols-4">
                {steps.map((item) => {
                    const active = item.num === step;
                    const completed = item.num < step;
                    return (
                        <div
                            key={item.num}
                            className={`rounded-md px-3 py-2 text-body-sm font-semibold ${
                                active
                                    ? 'bg-primary text-on-primary'
                                    : completed
                                      ? 'bg-primary-pale text-positive-deep'
                                      : 'bg-canvas text-mute'
                            }`}
                        >
                            {item.title}
                        </div>
                    );
                })}
            </div>

            {step === 1 && (
                <Card tone="content">
                    <div className="mb-4 flex items-center justify-between border-b border-canvas-soft pb-3">
                        <span className="text-body-md font-semibold text-ink">
                            {t('installer.php_version_label')}
                        </span>
                        <Badge variant={requirements.php_ok ? 'positive' : 'negative'}>
                            PHP {requirements.php_version}
                        </Badge>
                    </div>

                    <h2 className="mb-3 text-body-sm font-semibold uppercase tracking-wider text-body">
                        {t('installer.extensions_title')}
                    </h2>
                    <div className="mb-6 divide-y divide-canvas-soft rounded-md border border-canvas-soft">
                        {requirements.extensions.map((ext) => (
                            <div key={ext.name} className="flex items-center justify-between px-4 py-2.5 text-body-sm">
                                <span className="font-medium text-ink">{t(ext.label_key)}</span>
                                <Badge variant={ext.passed ? 'positive' : 'negative'}>
                                    {ext.passed ? t('installer.passed') : t('installer.failed')}
                                </Badge>
                            </div>
                        ))}
                    </div>

                    <h2 className="mb-3 text-body-sm font-semibold uppercase tracking-wider text-body">
                        {t('installer.permissions_title')}
                    </h2>
                    <div className="mb-6 divide-y divide-canvas-soft rounded-md border border-canvas-soft">
                        {requirements.permissions.map((perm) => (
                            <div key={perm.path} className="flex items-center justify-between px-4 py-2.5 text-body-sm">
                                <code className="text-ink">{perm.label}</code>
                                <Badge variant={perm.passed ? 'positive' : 'negative'}>
                                    {perm.passed ? t('installer.passed') : t('installer.failed')}
                                </Badge>
                            </div>
                        ))}
                    </div>

                    {!requirements.all_passed && (
                        <div className="mb-4">
                            <Toast message={t('installer.requirements_blocked')} tone="negative" />
                        </div>
                    )}

                    <div className="flex justify-end">
                        <Button
                            variant="primary"
                            disabled={!requirements.all_passed}
                            onClick={() => setStep(2)}
                        >
                            {t('common.next')}
                        </Button>
                    </div>
                </Card>
            )}

            {step === 2 && (
                <Card tone="content">
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <Input
                            label={t('installer.app_url_label')}
                            value={envConfig.app_url}
                            onChange={(e) => setEnvConfig({ ...envConfig, app_url: e.target.value })}
                        />
                        <Input
                            label={t('installer.org_name_label')}
                            value={envConfig.org_name}
                            onChange={(e) => setEnvConfig({ ...envConfig, org_name: e.target.value })}
                        />
                        <Select
                            label={t('installer.timezone_label')}
                            value={envConfig.timezone}
                            onChange={(e) => setEnvConfig({ ...envConfig, timezone: e.target.value })}
                            options={timezones.map((tz) => ({ value: tz, label: tz }))}
                        />
                        <Select
                            label={t('installer.locale_label')}
                            value={envConfig.locale}
                            onChange={(e) =>
                                setEnvConfig({ ...envConfig, locale: e.target.value as 'id' | 'en' })
                            }
                            options={[
                                { value: 'id', label: t('common.lang_id') },
                                { value: 'en', label: t('common.lang_en') },
                            ]}
                        />
                        <Input
                            label={t('installer.db_host_label')}
                            value={envConfig.db_host}
                            onChange={(e) => setEnvConfig({ ...envConfig, db_host: e.target.value })}
                        />
                        <Input
                            label={t('installer.db_port_label')}
                            type="number"
                            value={envConfig.db_port}
                            onChange={(e) => setEnvConfig({ ...envConfig, db_port: e.target.value })}
                        />
                        <Input
                            label={t('installer.db_database_label')}
                            value={envConfig.db_database}
                            onChange={(e) => setEnvConfig({ ...envConfig, db_database: e.target.value })}
                        />
                        <Input
                            label={t('installer.db_username_label')}
                            value={envConfig.db_username}
                            onChange={(e) => setEnvConfig({ ...envConfig, db_username: e.target.value })}
                        />
                        <div className="sm:col-span-2">
                            <Input
                                label={t('installer.db_password_label')}
                                type="password"
                                value={envConfig.db_password}
                                onChange={(e) => setEnvConfig({ ...envConfig, db_password: e.target.value })}
                            />
                        </div>
                    </div>

                    {dbStatus && (
                        <div className="mt-4">
                            <Toast
                                message={dbStatus.message}
                                tone={dbStatus.ok ? 'positive' : 'negative'}
                            />
                        </div>
                    )}

                    <div className="mt-6 flex flex-wrap items-center justify-between gap-3">
                        <Button variant="secondary" onClick={() => setStep(1)}>
                            {t('common.back')}
                        </Button>
                        <div className="flex flex-wrap gap-3">
                            <Button variant="tertiary" loading={testingDb} onClick={handleTestDb}>
                                {testingDb ? t('installer.testing_db') : t('installer.test_db_button')}
                            </Button>
                            <Button variant="primary" onClick={() => setStep(3)}>
                                {t('common.next')}
                            </Button>
                        </div>
                    </div>
                </Card>
            )}

            {step === 3 && (
                <Card tone="content">
                    <p className="text-body-md text-body">{t('installer.setup_ready_hint')}</p>

                    <div className="mt-4 rounded-md bg-canvas-soft p-4 text-body-sm text-ink">
                        <p>
                            <strong>{t('installer.org_name_label')}:</strong> {envConfig.org_name}
                        </p>
                        <p className="mt-1">
                            <strong>{t('installer.app_url_label')}:</strong> {envConfig.app_url}
                        </p>
                        <p className="mt-1">
                            <strong>{t('installer.db_database_label')}:</strong> {envConfig.db_database} (
                            {envConfig.db_host}:{envConfig.db_port})
                        </p>
                    </div>

                    {setupError && (
                        <div className="mt-4">
                            <Toast message={setupError} tone="negative" />
                        </div>
                    )}

                    <div className="mt-6 flex items-center justify-between gap-3">
                        <Button variant="secondary" onClick={() => setStep(2)} disabled={runningSetup}>
                            {t('common.back')}
                        </Button>
                        <Button variant="primary" loading={runningSetup} onClick={handleRunSetup}>
                            {runningSetup ? t('installer.running_setup') : t('installer.run_setup_button')}
                        </Button>
                    </div>
                </Card>
            )}

            {step === 4 && (
                <Card tone="content">
                    <form onSubmit={handleFinish} className="flex flex-col gap-4">
                        <Input
                            label={t('installer.admin_name_label')}
                            value={adminForm.data.name}
                            onChange={(e) => adminForm.setData('name', e.target.value)}
                            error={adminForm.errors.name}
                            required
                        />
                        <Input
                            label={t('installer.admin_email_label')}
                            type="email"
                            value={adminForm.data.email}
                            onChange={(e) => adminForm.setData('email', e.target.value)}
                            error={adminForm.errors.email}
                            required
                        />
                        <Input
                            label={t('installer.admin_phone_label')}
                            value={adminForm.data.phone}
                            onChange={(e) => adminForm.setData('phone', e.target.value)}
                            error={adminForm.errors.phone}
                        />
                        <Input
                            label={t('installer.admin_password_label')}
                            type="password"
                            value={adminForm.data.password}
                            onChange={(e) => adminForm.setData('password', e.target.value)}
                            error={adminForm.errors.password}
                            required
                        />
                        <Input
                            label={t('installer.admin_password_confirmation_label')}
                            type="password"
                            value={adminForm.data.password_confirmation}
                            onChange={(e) => adminForm.setData('password_confirmation', e.target.value)}
                            required
                        />

                        <div className="mt-2 flex justify-end">
                            <Button type="submit" variant="primary" loading={adminForm.processing}>
                                {adminForm.processing ? t('installer.finishing') : t('installer.finish_button')}
                            </Button>
                        </div>
                    </form>
                </Card>
            )}
        </InstallerLayout>
    );
}
