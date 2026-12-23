import { Link, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useTranslation } from '@/hooks/useTranslation';
import type { SharedProps } from '@/types/shared';

interface AppLayoutProps {
    children: ReactNode;
}

/**
 * Page frame: cream background, header with navigation and language switch.
 * The background is a fixed layer *behind* the shared Blob canvas, and the header and content sit
 * above it. Do not give wrappers around a BlobViewer a background (see BlobViewer).
 */
export default function AppLayout({ children }: AppLayoutProps) {
    const { auth, appName, locales, locale, flash } = usePage<SharedProps>().props;
    const { t } = useTranslation();

    return (
        <>
            <div className="fixed inset-0 -z-10 bg-amber-50" />
            <header className="relative z-20 border-b border-amber-200 bg-amber-50/95 sm:sticky sm:top-0">
                <nav className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-6 py-3">
                    <Link href="/" className="text-xl font-bold text-stone-800">{appName}</Link>
                    <div className="flex flex-wrap items-center gap-4 text-sm">
                        {auth.user ? (
                            <>
                                <Link href="/nursery" className="font-medium text-stone-700 hover:underline">
                                    {t('nav.nursery')}
                                </Link>
                                <Link href="/breeding" className="font-medium text-stone-700 hover:underline">
                                    {t('nav.breeding')}
                                </Link>
                                <Link href="/boxes" className="font-medium text-stone-700 hover:underline">
                                    {t('nav.boxes')}
                                </Link>
                                <Link href="/field" className="font-medium text-stone-700 hover:underline">
                                    {t('nav.field')}
                                </Link>
                                <Link href="/blobs" className="font-medium text-stone-700 hover:underline">
                                    {t('nav.blobs')}
                                </Link>
                                <Link href="/inventory" className="font-medium text-stone-700 hover:underline">
                                    {t('nav.inventory')}
                                </Link>
                                <span
                                    data-testid="coin-balance"
                                    title={t('coins.label')}
                                    className="rounded-full bg-amber-200 px-3 py-1 font-semibold text-amber-950"
                                >
                                    {t('coins.balance', { count: auth.user.coins })}
                                </span>
                                <span className="text-stone-500">{auth.user.name}</span>
                                <button
                                    type="button"
                                    onClick={() => router.post('/logout')}
                                    className="rounded-full border border-stone-400 px-3 py-1 hover:bg-white"
                                >
                                    {t('nav.logout')}
                                </button>
                            </>
                        ) : (
                            <>
                                <Link href="/login" className="font-medium text-stone-700 hover:underline">
                                    {t('nav.login')}
                                </Link>
                                <Link href="/register" className="rounded-full bg-stone-800 px-3 py-1 font-medium text-white">
                                    {t('nav.register')}
                                </Link>
                            </>
                        )}
                        <div className="flex gap-1" role="group" aria-label={t('nav.language')}>
                            {locales.map((code) => (
                                <button
                                    key={code}
                                    type="button"
                                    aria-pressed={code === locale}
                                    onClick={() => router.post('/locale', { locale: code }, { preserveScroll: true })}
                                    className={`rounded px-2 py-1 text-xs font-semibold uppercase ${
                                        code === locale ? 'bg-stone-800 text-white' : 'text-stone-600 hover:bg-white'
                                    }`}
                                >
                                    {code}
                                </button>
                            ))}
                        </div>
                    </div>
                </nav>
            </header>
            {flash.collected && (
                <div role="status" data-testid="collected-message" className="relative z-10 border-b border-green-300 bg-green-100">
                    <div className="mx-auto max-w-6xl px-6 py-2 text-sm text-green-950">
                        {t('breeding.collected_message', { coins: flash.collected.coins })}
                    </div>
                </div>
            )}
            {flash.released && (
                <div role="status" data-testid="release-message" className="relative z-10 border-b border-green-300 bg-green-100">
                    <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-6 py-2 text-sm text-green-950">
                        <p>{t('release.success', { blob: flash.released.blobName, fruit: flash.released.fruitName })}</p>
                        <Link href="/inventory" className="font-medium underline">{t('release.view_inventory')}</Link>
                    </div>
                </div>
            )}
            <div className="relative z-10 text-stone-800">{children}</div>
        </>
    );
}
