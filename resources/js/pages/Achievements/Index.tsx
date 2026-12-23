import { Head } from '@inertiajs/react';

import AppLayout from '@/components/AppLayout';
import { useTranslation } from '@/hooks/useTranslation';
import type { AchievementStatus } from '@/types/achievements';

interface AchievementsProps {
    achievements: AchievementStatus[];
}

export default function Index({ achievements }: AchievementsProps) {
    const { t, locale } = useTranslation();
    const formatDate = (iso: string) =>
        new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeZone: 'UTC' }).format(new Date(iso));

    return (
        <AppLayout>
            <Head title={t('achievements.title')} />
            <main className="mx-auto max-w-6xl space-y-6 p-6">
                <div>
                    <h1 className="text-3xl font-bold">{t('achievements.title')}</h1>
                    <p className="text-stone-600">{t('achievements.intro')}</p>
                </div>

                {achievements.length === 0 ? (
                    <p className="rounded-xl border-2 border-dashed border-amber-300 p-6 text-center text-stone-600">{t('achievements.empty')}</p>
                ) : (
                    <ul className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {achievements.map((achievement) => (
                            <li
                                key={achievement.key}
                                data-testid="achievement"
                                data-achievement-key={achievement.key}
                                data-unlocked={achievement.unlocked}
                                className={`flex gap-4 rounded-2xl border p-4 ${
                                    achievement.unlocked ? 'border-amber-300 bg-amber-100/60' : 'border-stone-200 bg-white/40'
                                }`}
                            >
                                <span
                                    aria-hidden="true"
                                    className={`flex size-16 shrink-0 items-center justify-center rounded-full border text-3xl ${
                                        achievement.unlocked ? 'border-amber-400 bg-amber-200' : 'border-stone-300 bg-stone-100 opacity-40 grayscale'
                                    }`}
                                >
                                    {achievement.icon}
                                </span>
                                <div className="min-w-0 flex-1 space-y-1">
                                    <h2 className="font-semibold">{achievement.name}</h2>
                                    <p className="text-sm text-stone-600">{achievement.description}</p>
                                    {achievement.progress && !achievement.unlocked && (
                                        <div>
                                            <p className="text-sm font-medium" data-testid="achievement-progress">
                                                {t('achievements.progress', achievement.progress)}
                                            </p>
                                            <progress
                                                className="h-2 w-full"
                                                max={achievement.progress.target}
                                                value={achievement.progress.current}
                                                aria-label={achievement.name}
                                            />
                                        </div>
                                    )}
                                    {achievement.unlocked && achievement.unlockedAt ? (
                                        <p className="text-sm font-medium text-green-900">
                                            {t('achievements.unlocked_on', { date: formatDate(achievement.unlockedAt) })}
                                        </p>
                                    ) : (
                                        <p className="text-sm text-stone-500">{t('achievements.locked')}</p>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </main>
        </AppLayout>
    );
}
