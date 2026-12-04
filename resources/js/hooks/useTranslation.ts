import { usePage } from '@inertiajs/react';
import { SharedPageProps, TranslationNode } from '@/types';

function resolveKey(node: TranslationNode | undefined, parts: string[]): string | undefined {
    let current: TranslationNode | undefined = node;

    for (const part of parts) {
        if (current === undefined || typeof current === 'string') {
            return undefined;
        }
        current = current[part];
    }

    return typeof current === 'string' ? current : undefined;
}

export function useTranslation() {
    const { translations, locale } = usePage<SharedPageProps>().props;

    const t = (key: string, replacements?: Record<string, string | number>): string => {
        const parts = key.split('.');
        const [group, ...rest] = parts;
        const resolved = resolveKey(translations?.[group], rest) ?? key;

        if (!replacements) {
            return resolved;
        }

        return Object.entries(replacements).reduce(
            (acc, [param, value]) => acc.replaceAll(`:${param}`, String(value)),
            resolved,
        );
    };

    return { t, locale };
}
