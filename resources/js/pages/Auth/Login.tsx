import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import AppLayout from '@/components/AppLayout';
import FormField from '@/components/FormField';
import { useTranslation } from '@/hooks/useTranslation';

export default function Login() {
    const { t } = useTranslation();
    const form = useForm({ email: '', password: '', remember: false });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post('/login', { onFinish: () => form.reset('password') });
    }

    return (
        <AppLayout>
            <Head title={t('auth.login_title')} />
            <main className="mx-auto max-w-sm px-6 py-12">
                <h1 className="mb-6 text-3xl font-bold">{t('auth.login_title')}</h1>
                <form onSubmit={submit} className="space-y-4">
                    <FormField
                        label={t('auth.email')}
                        name="email"
                        type="email"
                        autoComplete="email"
                        required
                        value={form.data.email}
                        onChange={(event) => form.setData('email', event.target.value)}
                        error={form.errors.email}
                    />
                    <FormField
                        label={t('auth.password')}
                        name="password"
                        type="password"
                        autoComplete="current-password"
                        required
                        value={form.data.password}
                        onChange={(event) => form.setData('password', event.target.value)}
                        error={form.errors.password}
                    />
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={form.data.remember}
                            onChange={(event) => form.setData('remember', event.target.checked)}
                        />
                        {t('auth.remember')}
                    </label>
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="w-full rounded-full bg-stone-800 px-5 py-2 font-medium text-white disabled:opacity-50"
                    >
                        {t('auth.submit_login')}
                    </button>
                </form>
                <p className="mt-4 text-sm text-stone-600">
                    {t('auth.no_account')}{' '}
                    <Link href="/register" className="font-medium underline">{t('nav.register')}</Link>
                </p>
            </main>
        </AppLayout>
    );
}
