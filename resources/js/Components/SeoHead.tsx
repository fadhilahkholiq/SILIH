import { useEffect } from 'react';
import { Head, usePage } from '@inertiajs/react';
import { SharedPageProps } from '@/types';

export function SeoHead() {
    const { seo, locale } = usePage<SharedPageProps>().props;

    useEffect(() => {
        if (typeof document === 'undefined') {
            return;
        }

        document.documentElement.lang = locale;

        // Remove Blade SSR SEO nodes once client-side Inertia Head takes over
        document.head
            .querySelectorAll('[data-silih-ssr-seo], [data-silih-jsonld]')
            .forEach((node) => node.remove());

        if (seo?.schemas && seo.schemas.length > 0) {
            seo.schemas.forEach((schema) => {
                const script = document.createElement('script');
                script.type = 'application/ld+json';
                script.setAttribute('data-silih-jsonld', 'true');
                script.textContent = JSON.stringify(schema);
                document.head.appendChild(script);
            });
        }

        return () => {
            document.head
                .querySelectorAll('[data-silih-jsonld]')
                .forEach((node) => node.remove());
        };
    }, [locale, seo]);

    if (!seo) {
        return null;
    }

    return (
        <Head>
            <meta head-key="description" name="description" content={seo.description} />
            <meta head-key="robots" name="robots" content={seo.robots} />
            <link head-key="canonical" rel="canonical" href={seo.canonical} />

            <meta head-key="og:type" property="og:type" content={seo.og_type} />
            <meta head-key="og:site_name" property="og:site_name" content={seo.site_name} />
            <meta head-key="og:locale" property="og:locale" content={seo.locale} />
            <meta
                head-key="og:locale:alternate"
                property="og:locale:alternate"
                content={seo.alternate_locale}
            />
            <meta head-key="og:title" property="og:title" content={seo.title} />
            <meta head-key="og:description" property="og:description" content={seo.description} />
            <meta head-key="og:url" property="og:url" content={seo.canonical} />
            <meta head-key="og:image" property="og:image" content={seo.image} />

            <meta head-key="twitter:card" name="twitter:card" content="summary_large_image" />
            <meta head-key="twitter:title" name="twitter:title" content={seo.title} />
            <meta head-key="twitter:description" name="twitter:description" content={seo.description} />
            <meta head-key="twitter:image" name="twitter:image" content={seo.image} />
        </Head>
    );
}
