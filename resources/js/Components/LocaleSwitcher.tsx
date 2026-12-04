import { router, usePage } from '@inertiajs/react';
import { SharedPageProps } from '@/types';

export function LocaleSwitcher() {
    const { locale, available_locales } = usePage<SharedPageProps>().props;

    const handleSwitch = (nextLocale: 'id' | 'en') => {
        if (nextLocale === locale) {
            return;
        }

        router.post('/locale', { locale: nextLocale }, { preserveScroll: true });
    };

    return (
        <div className="inline-flex items-center rounded-lg border border-zinc-200 bg-zinc-100/80 p-0.5">
            {available_locales.map((item) => {
                const active = item === locale;
                return (
                    <button
                        key={item}
                        type="button"
                        onClick={() => handleSwitch(item)}
                        className={`rounded-md px-2.5 py-1 text-xs font-semibold uppercase transition-colors ${
                            active
                                ? 'bg-white text-zinc-900 shadow-xs'
                                : 'text-zinc-500 hover:text-zinc-900'
                        }`}
                    >
                        {item}
                    </button>
                );
            })}
        </div>
    );
}

export function BrandMark({ name = 'SILIH' }: { name?: string }) {
    return (
        <span className="inline-flex items-center gap-2.5">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-primary text-on-primary text-sm font-black tracking-tight shadow-xs">
                S
            </span>
            <span className="text-base font-bold tracking-tight text-zinc-900">{name}</span>
        </span>
    );
}
