import { HTMLAttributes, ReactNode } from 'react';

export type CardTone = 'content' | 'sage' | 'green' | 'dark';

interface CardProps extends HTMLAttributes<HTMLDivElement> {
    tone?: CardTone;
    bordered?: boolean;
    children: ReactNode;
}

const toneClasses: Record<CardTone, string> = {
    content: 'bg-canvas text-ink',
    sage: 'bg-canvas-soft text-ink',
    green: 'bg-primary-pale text-ink',
    dark: 'bg-ink text-primary',
};

export function Card({
    tone = 'content',
    bordered = false,
    className = '',
    children,
    ...props
}: CardProps) {
    return (
        <div
            className={`rounded-xl p-6 text-body-md ${toneClasses[tone]} ${
                bordered ? 'border border-ink' : ''
            } ${className}`}
            {...props}
        >
            {children}
        </div>
    );
}
