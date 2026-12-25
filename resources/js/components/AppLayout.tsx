import { Link, router, usePage } from '@inertiajs/react';
import { useEffect } from 'react';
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
    const page = usePage<SharedProps>();
    const { auth, appName, locales, locale, flash } = page.props;
    const { t, tc } = useTranslation();

    // The server renders <html lang>; an Inertia visit does not reload the document, so keep it in step.
    useEffect(() => {
        document.documentElement.lang = locale;
    }, [locale]);
    // The Nursery lives on the Breeding page, so there is a single link for both.
    const navLinks = [
        { href: '/breeding', label: 'nav.breeding' },
        { href: '/community', label: 'nav.community' },
        { href: '/boxes', label: 'nav.boxes' },
        { href: '/field', label: 'nav.field' },
        { href: '/blobs', label: 'nav.blobs' },
        { href: '/inventory', label: 'nav.inventory' },
        { href: '/shop', label: 'nav.shop' },
        { href: '/achievements', label: 'nav.achievements' },
    ];
    const path = page.url.split('?')[0] ?? '';
    const isActive = (href: string) => path === href || path.startsWith(`${href}/`);

    return (
        <>
            <div className="fixed inset-0 -z-10 bg-amber-50" />
            <header className="relative z-20 border-b border-amber-200 bg-amber-50/95 sm:sticky sm:top-0">
                <nav className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-6 py-3">
                    <Link href="/" className="text-xl font-bold text-stone-800">{appName}</Link>
                    <div className="flex flex-wrap items-center gap-4 text-sm">
                        {auth.user ? (
                            <>
                                {navLinks.map((link) => (
                                    <Link
                                        key={link.href}
                                        href={link.href}
                                        aria-current={isActive(link.href) ? 'page' : undefined}
                                        className={`font-medium hover:underline ${isActive(link.href) ? 'rounded-full bg-amber-200 px-3 py-1 text-amber-950' : 'text-stone-700'}`}
                                    >
                                        {t(link.label)}
                                    </Link>
                                ))}
                                <span
                                    data-testid="coin-balance"
                                    title={t('coins.label')}
                                    className="rounded-full bg-amber-200 px-3 py-1 font-semibold text-amber-950"
                                >
                                    {tc('coins.count', auth.user.coins)}
                                </span>
                                <span className="hidden text-stone-500 lg:inline">{auth.user.name}</span>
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
                        <div
                            className="flex overflow-hidden rounded-full border border-stone-400 bg-white/70"
                            role="group"
                            aria-label={t('nav.language')}
                            data-testid="language-switch"
                        >
                            {locales.map((code) => (
                                <button
                                    key={code}
                                    type="button"
                                    lang={code}
                                    aria-pressed={code === locale}
                                    aria-label={t(`languages.${code}`)}
                                    title={t(`languages.${code}`)}
                                    onClick={() => router.post('/locale', { locale: code }, { preserveScroll: true })}
                                    className={`min-h-8 min-w-10 px-3 py-1 text-xs font-bold uppercase ${
                                        code === locale ? 'bg-stone-800 text-white' : 'text-stone-700 hover:bg-amber-100'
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
                        {t('breeding.collected_message', { coins: tc('coins.count', flash.collected.coins) })}
                        {flash.collected.achievements.map((achievement) => (
                            <p key={achievement.key} data-testid="achievement-unlocked" className="mt-1 font-semibold">
                                {achievement.icon} {t('achievements.unlocked_message', { name: achievement.name })} –{' '}
                                <Link href="/achievements" className="underline">{t('achievements.view')}</Link>
                            </p>
                        ))}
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
