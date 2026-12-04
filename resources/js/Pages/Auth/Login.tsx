import { FormEvent, useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowRight, Eye, EyeOff, Lock, Mail } from 'lucide-react';
import { AuthLayout } from '@/Layouts/AuthLayout';
import { useTranslation } from '@/hooks/useTranslation';
import { SharedPageProps } from '@/types';

export default function Login() {
    const { features } = usePage<SharedPageProps>().props;
    const { t } = useTranslation();
    const [showPassword, setShowPassword] = useState(false);

    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        post('/login');
    };

    return (
        <AuthLayout>
            <Head title={t('auth.title')} />

            <div>
                <h1 className="text-2xl font-bold tracking-tight text-zinc-900">{t('auth.title')}</h1>
                <p className="mt-1.5 text-sm leading-relaxed text-zinc-600">{t('auth.subtitle')}</p>
            </div>

            <form onSubmit={handleSubmit} className="mt-7 space-y-4">
                <div className="flex flex-col gap-1.5">
                    <label htmlFor="email" className="text-xs font-medium text-zinc-700">
                        {t('auth.email_label')}
                    </label>
                    <div className="relative">
                        <Mail className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                        <input
                            id="email"
                            type="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            placeholder={t('auth.email_placeholder')}
                            autoComplete="email"
                            required
                            className={`h-11 w-full rounded-sm border bg-white pr-3.5 pl-9 text-sm text-zinc-900 shadow-xs transition placeholder:text-zinc-400 focus:outline-none focus:ring-2 ${
                                errors.email
                                    ? 'border-red-500 focus:border-red-600 focus:ring-red-500/15'
                                    : 'border-zinc-200 hover:border-zinc-300 focus:border-zinc-900 focus:ring-zinc-900/10'
                            }`}
                        />
                    </div>
                    {errors.email && <p className="text-xs text-red-600">{errors.email}</p>}
                </div>

                <div className="flex flex-col gap-1.5">
                    <label htmlFor="password" className="text-xs font-medium text-zinc-700">
                        {t('auth.password_label')}
                    </label>
                    <div className="relative">
                        <Lock className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-zinc-400" />
                        <input
                            id="password"
                            type={showPassword ? 'text' : 'password'}
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            placeholder={t('auth.password_placeholder')}
                            autoComplete="current-password"
                            required
                            className={`h-11 w-full rounded-sm border bg-white pr-10 pl-9 text-sm text-zinc-900 shadow-xs transition placeholder:text-zinc-400 focus:outline-none focus:ring-2 ${
                                errors.password
                                    ? 'border-red-500 focus:border-red-600 focus:ring-red-500/15'
                                    : 'border-zinc-200 hover:border-zinc-300 focus:border-zinc-900 focus:ring-zinc-900/10'
                            }`}
                        />
                        <button
                            type="button"
                            onClick={() => setShowPassword((prev) => !prev)}
                            aria-label={showPassword ? t('auth.hide_password') : t('auth.show_password')}
                            className="absolute top-1/2 right-2.5 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-sm text-zinc-400 transition-colors hover:bg-zinc-100 hover:text-zinc-700"
                        >
                            {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                        </button>
                    </div>
                    {errors.password && <p className="text-xs text-red-600">{errors.password}</p>}
                </div>

                <label className="inline-flex cursor-pointer items-center gap-2.5 text-sm text-zinc-700">
                    <input
                        type="checkbox"
                        checked={data.remember}
                        onChange={(e) => setData('remember', e.target.checked)}
                        className="h-4 w-4 rounded border-zinc-300 accent-zinc-900"
                    />
                    <span>{t('auth.remember_me')}</span>
                </label>

                <button
                    type="submit"
                    disabled={processing}
                    className="inline-flex h-11 w-full cursor-pointer items-center justify-center rounded-sm bg-primary px-4 text-sm font-semibold text-on-primary shadow-xs transition-colors hover:bg-primary-hover active:bg-primary-active disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {processing ? t('common.loading') : t('auth.submit')}
                </button>
            </form>

            {features.public_catalog && (
                <div className="mt-6 border-t border-zinc-100 pt-5 text-center">
                    <Link
                        href="/catalog"
                        className="inline-flex items-center gap-1.5 text-sm font-medium text-zinc-600 transition-colors hover:text-zinc-900"
                    >
                        <span>{t('auth.browse_catalog_cta')}</span>
                        <ArrowRight className="h-3.5 w-3.5" />
                    </Link>
                </div>
            )}
        </AuthLayout>
    );
}
