import { ReactNode } from 'react';
import { Button } from '@/Components/Button';
import { useTranslation } from '@/hooks/useTranslation';

interface PrintLayoutProps {
    title?: string;
    children: ReactNode;
}

export function PrintLayout({ title, children }: PrintLayoutProps) {
    const { t } = useTranslation();

    return (
        <div className="min-h-screen bg-canvas text-ink">
            <div className="no-print border-b border-canvas-soft bg-canvas-soft px-6 py-3">
                <div className="mx-auto flex max-w-[1200px] items-center justify-between gap-4">
                    <span className="text-body-sm font-semibold text-ink">
                        {title ?? t('common.app_name')}
                    </span>
                    <Button variant="primary" onClick={() => window.print()} className="py-2 text-body-sm">
                        {t('common.print')}
                    </Button>
                </div>
            </div>

            <main className="mx-auto max-w-[1200px] p-6">{children}</main>
        </div>
    );
}
