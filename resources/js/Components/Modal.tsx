import { ReactNode, useEffect } from 'react';
import { X } from 'lucide-react';
import { Button } from '@/Components/Button';
import { useTranslation } from '@/hooks/useTranslation';

interface ModalProps {
    open: boolean;
    onClose: () => void;
    title: string;
    children: ReactNode;
    footer?: ReactNode;
    maxWidthClass?: string;
}

export function Modal({
    open,
    onClose,
    title,
    children,
    footer,
    maxWidthClass = 'max-w-lg',
}: ModalProps) {
    const { t } = useTranslation();

    useEffect(() => {
        if (!open) {
            return;
        }

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [open, onClose]);

    if (!open) {
        return null;
    }

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-zinc-900/45 p-4 backdrop-blur-[1px]"
            role="dialog"
            aria-modal="true"
            aria-label={title}
            onClick={onClose}
        >
            <div
                className={`flex max-h-[88vh] w-full ${maxWidthClass} flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white text-zinc-900 shadow-xl`}
                onClick={(event) => event.stopPropagation()}
            >
                <div className="flex shrink-0 items-center justify-between gap-4 border-b border-zinc-200 px-6 py-4">
                    <h2 className="text-base font-semibold tracking-tight text-zinc-900">{title}</h2>
                    <Button variant="icon" onClick={onClose} aria-label={t('common.close')}>
                        <X className="h-4 w-4 stroke-[1.75]" />
                    </Button>
                </div>
                <div className="flex-1 overflow-y-auto px-6 py-5 text-sm text-zinc-700">{children}</div>
                {footer && (
                    <div className="flex shrink-0 items-center justify-end gap-3 border-t border-zinc-200 bg-zinc-50/70 px-6 py-3.5">
                        {footer}
                    </div>
                )}
            </div>
        </div>
    );
}
