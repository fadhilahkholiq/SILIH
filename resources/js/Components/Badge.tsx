import { ReactNode } from 'react';

export type BadgeVariant = 'positive' | 'negative' | 'warning' | 'neutral' | 'info';

interface BadgeProps {
    variant?: BadgeVariant;
    className?: string;
    children: ReactNode;
}

const variantClasses: Record<BadgeVariant, string> = {
    positive: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    negative: 'border-red-200 bg-red-50 text-red-700',
    warning: 'border-amber-200 bg-amber-50 text-amber-800',
    neutral: 'border-zinc-200 bg-zinc-100 text-zinc-700',
    info: 'border-sky-200 bg-sky-50 text-sky-700',
};

export function Badge({ variant = 'neutral', className = '', children }: BadgeProps) {
    return (
        <span
            className={`inline-flex items-center whitespace-nowrap rounded-full border px-2 py-0.5 text-[11px] font-medium leading-4 ${variantClasses[variant]} ${className}`}
        >
            {children}
        </span>
    );
}
