import { useEffect, useState } from 'react';
import { usePage } from '@inertiajs/react';
import { useTranslation } from '@/hooks/useTranslation';
import { SharedPageProps } from '@/types';

export type ToastTone = 'positive' | 'negative' | 'warning';

interface ToastProps {
    message: string;
    tone?: ToastTone;
    onDismiss?: () => void;
}

const toneAccent: Record<ToastTone, string> = {
    positive: 'border-l-4 border-l-positive',
    negative: 'border-l-4 border-l-negative',
    warning: 'border-l-4 border-l-warning',
};

export function Toast({ message, tone = 'positive', onDismiss }: ToastProps) {
    const { t } = useTranslation();

    return (
        <div
            role="status"
            className={`flex items-center justify-between gap-4 rounded-xl border border-canvas-soft bg-canvas px-4 py-3 text-body-sm text-ink shadow-md ${toneAccent[tone]}`}
        >
            <span className="font-medium">{message}</span>
            {onDismiss && (
                <button
                    type="button"
                    onClick={onDismiss}
                    className="text-mute hover:text-ink"
                    aria-label={t('common.close')}
                >
                    <svg className="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" strokeWidth="2">
                        <path d="M5 5l10 10M15 5L5 15" strokeLinecap="round" />
                    </svg>
                </button>
            )}
        </div>
    );
}

export function FlashToaster() {
    const { flash } = usePage<SharedPageProps>().props;
    const [dismissed, setDismissed] = useState(false);

    useEffect(() => {
        setDismissed(false);
    }, [flash.success, flash.error, flash.warning]);

    if (dismissed) {
        return null;
    }

    const active = flash.error
        ? { message: flash.error, tone: 'negative' as const }
        : flash.warning
          ? { message: flash.warning, tone: 'warning' as const }
          : flash.success
            ? { message: flash.success, tone: 'positive' as const }
            : null;

    if (!active) {
        return null;
    }

    return (
        <div className="fixed right-4 bottom-4 z-50 max-w-sm">
            <Toast
                message={active.message}
                tone={active.tone}
                onDismiss={() => setDismissed(true)}
            />
        </div>
    );
}
