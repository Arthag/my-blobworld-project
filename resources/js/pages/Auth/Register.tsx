import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import AppLayout from '@/components/AppLayout';
import FormField from '@/components/FormField';
import { useTranslation } from '@/hooks/useTranslation';

export default function Register() {
    const { t } = useTranslation();
    const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post('/register', { onFinish: () => form.reset('password', 'password_confirmation') });
    }

    return (
        <AppLayout>
            <Head title={t('auth.register_title')} />
            <main className="mx-auto max-w-sm px-6 py-12">
                <h1 className="mb-6 text-3xl font-bold">{t('auth.register_title')}</h1>
                <form onSubmit={submit} className="space-y-4">
                    <FormField
                        label={t('auth.name')}
                        name="name"
                        autoComplete="name"
                        required
                        value={form.data.name}
                        onChange={(event) => form.setData('name', event.target.value)}
                        error={form.errors.name}
                    />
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
                        autoComplete="new-password"
                        required
                        value={form.data.password}
                        onChange={(event) => form.setData('password', event.target.value)}
                        error={form.errors.password}
                    />
                    <FormField
                        label={t('auth.password_confirmation')}
                        name="password_confirmation"
                        type="password"
                        autoComplete="new-password"
                        required
                        value={form.data.password_confirmation}
                        onChange={(event) => form.setData('password_confirmation', event.target.value)}
                        error={form.errors.password_confirmation}
                    />
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="w-full rounded-full bg-stone-800 px-5 py-2 font-medium text-white disabled:opacity-50"
                    >
                        {t('auth.submit_register')}
                    </button>
                </form>
                <p className="mt-4 text-sm text-stone-600">
                    {t('auth.has_account')}{' '}
                    <Link href="/login" className="font-medium underline">{t('nav.login')}</Link>
                </p>
            </main>
        </AppLayout>
    );
}
