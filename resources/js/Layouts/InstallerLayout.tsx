import { ReactNode } from 'react';
import { BrandMark, LocaleSwitcher } from '@/Components/LocaleSwitcher';
import { FlashToaster } from '@/Components/Toast';
import { useTranslation } from '@/hooks/useTranslation';

interface InstallerLayoutProps {
    children: ReactNode;
}

export function InstallerLayout({ children }: InstallerLayoutProps) {
    const { t } = useTranslation();

    return (
        <div className="min-h-screen bg-canvas-soft text-ink">
            <header className="border-b border-canvas-soft bg-canvas">
                <div className="mx-auto flex max-w-[1200px] items-center justify-between px-6 py-3">
                    <BrandMark name={t('common.app_name')} />
                    <LocaleSwitcher />
                </div>
            </header>

            <main className="mx-auto max-w-3xl px-6 py-12">{children}</main>

            <FlashToaster />
        </div>
    );
}
