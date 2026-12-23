import { Head, Link, usePage } from '@inertiajs/react';

import AppLayout from '@/components/AppLayout';
import { useTranslation } from '@/hooks/useTranslation';
import type { SharedProps } from '@/types/shared';

export default function Welcome() {
    const { appName } = usePage<SharedProps>().props;
    const { t } = useTranslation();

    return (
        <AppLayout>
            <Head title={t('welcome.tagline')} />
            <main className="flex min-h-[70vh] flex-col items-center justify-center gap-4 px-6 text-center">
                <h1 className="text-5xl font-bold">{appName}</h1>
                <p className="text-xl">{t('welcome.tagline')}</p>
                <p className="max-w-md text-stone-600">{t('welcome.intro')}</p>
                <div className="mt-2 flex gap-3">
                    <Link href="/register" className="rounded-full bg-stone-800 px-5 py-2 font-medium text-white">
                        {t('nav.register')}
                    </Link>
                    <Link href="/login" className="rounded-full border border-stone-400 px-5 py-2 font-medium">
                        {t('nav.login')}
                    </Link>
                </div>
            </main>
        </AppLayout>
    );
}
