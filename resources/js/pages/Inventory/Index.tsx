import { Head } from '@inertiajs/react';

import AppLayout from '@/components/AppLayout';
import { useTranslation } from '@/hooks/useTranslation';
import type { InventoryItem } from '@/types/inventory';

interface InventoryProps {
    items: InventoryItem[];
}

export default function Index({ items }: InventoryProps) {
    const { t } = useTranslation();

    return (
        <AppLayout>
            <Head title={t('inventory.title')} />
            <main className="mx-auto max-w-6xl space-y-6 p-6">
                <div>
                    <h1 className="text-3xl font-bold">{t('inventory.title')}</h1>
                    <p className="text-stone-600">{t('inventory.intro')}</p>
                </div>

                {items.length === 0 ? (
                    <p
                        data-testid="inventory-empty"
                        className="rounded-xl border-2 border-dashed border-amber-300 p-6 text-center text-stone-600"
                    >
                        {t('inventory.empty')}
                    </p>
                ) : (
                    <ul className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {items.map((item) => (
                            <li
                                key={item.key}
                                data-testid="inventory-item"
                                data-item-key={item.key}
                                className="flex items-center gap-4 rounded-2xl border border-amber-200 p-4"
                            >
                                {item.imageUrl ? (
                                    <img src={item.imageUrl} alt="" className="size-16 shrink-0 rounded-full" />
                                ) : (
                                    <span
                                        aria-hidden="true"
                                        className="size-16 shrink-0 rounded-full border border-stone-300 shadow-inner"
                                        style={{ backgroundColor: item.color }}
                                    />
                                )}
                                <div className="min-w-0 flex-1">
                                    <h2 className="font-semibold">{item.name}</h2>
                                    <p className="text-sm text-stone-600">{item.description}</p>
                                </div>
                                <p className="text-center" aria-label={`${t('inventory.quantity')}: ${item.quantity}`}>
                                    <span className="block text-2xl font-bold" data-testid="item-quantity">×{item.quantity}</span>
                                </p>
                            </li>
                        ))}
                    </ul>
                )}
            </main>
        </AppLayout>
    );
}
