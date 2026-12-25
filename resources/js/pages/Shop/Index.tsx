import { Head, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

import AppLayout from '@/components/AppLayout';
import { useFormat } from '@/hooks/useFormat';
import { useTranslation } from '@/hooks/useTranslation';
import type { SharedProps } from '@/types/shared';
import type { ShopProduct } from '@/types/shop';

interface ShopProps {
    products: ShopProduct[];
}

export default function Index({ products }: ShopProps) {
    const { t, tc } = useTranslation();
    const format = useFormat();
    const { auth, flash } = usePage<SharedProps>().props;

    return (
        <AppLayout>
            <Head title={t('shop.title')} />
            <main className="mx-auto max-w-6xl space-y-6 p-6">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-3xl font-bold">{t('shop.title')}</h1>
                        <p className="text-stone-600">{t('shop.intro')}</p>
                    </div>
                    <p className="rounded-full bg-amber-200 px-4 py-2 font-semibold text-amber-950" data-testid="shop-balance">
                        {t('shop.balance')}: {format.number(auth.user?.coins ?? 0)}
                    </p>
                </div>

                {flash.purchased && (
                    <p role="status" data-testid="purchase-message" className="rounded-xl border border-green-300 bg-green-100 p-3 text-green-950">
                        {t('shop.success', { product: flash.purchased.product })}
                    </p>
                )}

                {products.length === 0 ? (
                    <p className="rounded-xl border-2 border-dashed border-amber-300 p-6 text-center text-stone-600">{t('shop.empty')}</p>
                ) : (
                    <ul className="grid grid-cols-1 gap-5 md:grid-cols-2">
                        {products.map((product) => (
                            <li key={product.key} data-testid="shop-product" data-product-key={product.key}>
                                <ProductCard product={product} coins={auth.user?.coins ?? 0} />
                            </li>
                        ))}
                    </ul>
                )}
            </main>
        </AppLayout>
    );
}

function ProductCard({ product, coins }: { product: ShopProduct; coins: number }) {
    const { t, tc } = useTranslation();
    const form = useForm({ purchased: product.purchased });
    const errors = form.errors as Record<string, string>;

    function submit(event: FormEvent) {
        event.preventDefault();
        // Send the number we saw, so a repeated or outdated request is refused by the server.
        form.transform(() => ({ purchased: product.purchased }));
        form.post(`/shop/${product.key}/purchase`, { preserveScroll: true });
    }

    return (
        <form onSubmit={submit} className="space-y-3 rounded-2xl border border-amber-200 p-5">
            <div className="flex items-start justify-between gap-3">
                <h2 className="text-xl font-semibold">{product.name}</h2>
                {product.price !== null && (
                    <p className="shrink-0 rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold" data-testid="product-price">
                        {t('shop.price')}: {tc('coins.count', product.price)}
                    </p>
                )}
            </div>
            <p className="text-stone-600">{product.description}</p>

            <div className="space-y-1 text-sm text-stone-700">
                <p data-testid="product-bought">{t('shop.bought', { purchased: product.purchased, limit: product.limit })}</p>
                {product.details.owned !== undefined && <p>{tc('shop.owned', product.details.owned)}</p>}
                {product.details.starter !== undefined && <p>{tc('shop.free_boxes', product.details.starter)}</p>}
                {product.details.prices && <p>{t('shop.schedule', { prices: product.details.prices.join(' / ') })}</p>}
            </div>

            <button
                type="submit"
                disabled={!product.canPurchase || form.processing}
                className="rounded-full bg-stone-800 px-5 py-2 font-medium text-white disabled:opacity-40"
            >
                {product.blockReason === 'limit_reached'
                    ? t('shop.sold_out')
                    : form.processing
                      ? t('shop.buying')
                      : t('shop.buy', { price: tc('coins.count', product.price ?? 0) })}
            </button>
            {product.blockReason === 'not_enough_coins' && product.price !== null && (
                <p role="status" data-testid="need-coins" className="text-sm text-amber-900">
                    {tc('shop.need_coins', product.price - coins)}
                </p>
            )}
            {errors.purchase && <p role="alert" className="text-sm text-red-700">{errors.purchase}</p>}
        </form>
    );
}
