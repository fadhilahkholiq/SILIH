import { ButtonHTMLAttributes, ReactNode } from 'react';

export type ButtonVariant = 'primary' | 'secondary' | 'tertiary' | 'icon';
export type ButtonSize = 'sm' | 'md';

interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
    variant?: ButtonVariant;
    size?: ButtonSize;
    loading?: boolean;
    children: ReactNode;
}

const variantClasses: Record<ButtonVariant, string> = {
    primary: 'bg-primary text-on-primary hover:bg-primary-active active:bg-primary-neutral shadow-xs',
    secondary: 'border border-zinc-200 bg-white text-zinc-700 hover:border-zinc-300 hover:bg-zinc-50 shadow-xs',
    tertiary: 'border border-zinc-200 bg-zinc-50 text-zinc-700 hover:border-zinc-300 hover:bg-zinc-100',
    icon: 'border border-zinc-200 bg-white text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900',
};

const sizeClasses: Record<ButtonSize, string> = {
    sm: 'rounded-sm px-2.5 py-1 text-xs font-medium',
    md: 'rounded-sm px-4 py-2 text-sm font-semibold',
};

export function Button({
    variant = 'primary',
    size = 'md',
    loading = false,
    disabled,
    className = '',
    type = 'button',
    children,
    ...props
}: ButtonProps) {
    const dimensionClass = variant === 'icon' ? 'rounded-sm p-1.5' : sizeClasses[size];

    return (
        <button
            type={type}
            disabled={disabled || loading}
            className={`inline-flex items-center justify-center gap-1.5 whitespace-nowrap transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900 disabled:cursor-not-allowed disabled:opacity-50 ${dimensionClass} ${variantClasses[variant]} ${className}`}
            {...props}
        >
            {children}
        </button>
    );
}
