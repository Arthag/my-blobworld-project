import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';

import AppLayout from '@/components/AppLayout';
import BreedStats from '@/components/BreedStats';
import { BlobRenderProvider, BlobViewer } from '@/components/blobs';
import { useBlobLabels } from '@/hooks/useBlobLabels';
import { useFormat } from '@/hooks/useFormat';
import { useTranslation } from '@/hooks/useTranslation';
import type { Blob } from '@/types/blob';
import type { CommunityFilters, CommunityLimits, CommunityOffer } from '@/types/community';

interface CommunityProps {
    offers: CommunityOffer[];
    pagination: { page: number; lastPage: number; total: number };
    filters: CommunityFilters;
    myOffers: CommunityOffer[];
    /** Own Blobs that can be offered now. */
    offerableBlobs: Blob[];
    /** Own Blobs that can breed right now (empty while the Breeding Box is busy). */
    ownParents: Blob[];
    boxFree: boolean;
    limits: CommunityLimits;
}

export default function Index({ offers, pagination, filters, myOffers, offerableBlobs, ownParents, boxFree, limits }: CommunityProps) {
    const { t, tc } = useTranslation();

    return (
        <AppLayout>
            <BlobRenderProvider>
                <Head title={t('community.title')} />
                <main className="mx-auto max-w-6xl space-y-10 p-6">
                    <div>
                        <h1 className="text-3xl font-bold">{t('community.title')}</h1>
                        <p className="text-stone-600">{t('community.intro')}</p>
                    </div>

                    <MyOffers offers={myOffers} offerableBlobs={offerableBlobs} limits={limits} />

                    <section aria-labelledby="browse-heading" className="space-y-4">
                        <h2 id="browse-heading" className="text-2xl font-bold">{t('community.browse_title')}</h2>
                        <FilterForm filters={filters} />
                        <p className="text-sm text-stone-600" data-testid="offer-total">{tc('community.results', pagination.total)}</p>
                        {offers.length === 0 ? (
                            <p data-testid="no-offers" className="rounded-xl border-2 border-dashed border-amber-300 p-6 text-center text-stone-600">
                                {t('community.empty')}
                            </p>
                        ) : (
                            <ul className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                {offers.map((offer) => (
                                    <li key={offer.id} data-testid="community-offer">
                                        <OfferCard offer={offer} ownParents={ownParents} boxFree={boxFree} />
                                    </li>
                                ))}
                            </ul>
                        )}
                        <Pagination pagination={pagination} filters={filters} />
                    </section>
                </main>
            </BlobRenderProvider>
        </AppLayout>
    );
}

function MyOffers({ offers, offerableBlobs, limits }: { offers: CommunityOffer[]; offerableBlobs: Blob[]; limits: CommunityLimits }) {
    const { t, tc } = useTranslation();
    const form = useForm({ blob_id: '', fee: String(limits.feeMin) });
    const errors = form.errors as Record<string, string>;
    const full = offers.length >= limits.maxOffers;

    function publish(event: FormEvent) {
        event.preventDefault();
        form.post('/community/offers', { preserveScroll: true, onSuccess: () => form.reset('blob_id') });
    }

    return (
        <section aria-labelledby="my-offers-heading" className="space-y-4" data-testid="my-offers">
            <div>
                <h2 id="my-offers-heading" className="text-2xl font-bold">{t('community.my_offers')}</h2>
                <p className="text-sm text-stone-600">{t('community.my_offers_count', { count: offers.length, max: limits.maxOffers })}</p>
            </div>
            {offers.length === 0 ? (
                <p className="text-stone-600">{t('community.my_offers_empty')}</p>
            ) : (
                <ul className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {offers.map((offer) => (
                        <li key={offer.id} data-testid="my-offer"><OfferCard offer={offer} own /></li>
                    ))}
                </ul>
            )}
            {offers.length > 0 && <p className="text-xs text-stone-500">{t('community.withdraw_hint')}</p>}

            {!full && (
                <form onSubmit={publish} className="space-y-3 rounded-xl border border-amber-200 p-4">
                    <h3 className="text-lg font-semibold">{t('community.publish_title')}</h3>
                    {offerableBlobs.length === 0 ? (
                        <p data-testid="no-offerable" className="text-sm text-stone-600">{t('community.publish_none')}</p>
                    ) : (
                        <div className="flex flex-wrap items-end gap-3">
                            <label className="text-sm">
                                <span className="block font-medium">{t('community.publish_blob')}</span>
                                <select
                                    value={form.data.blob_id}
                                    onChange={(event) => form.setData('blob_id', event.target.value)}
                                    className="rounded-lg border border-amber-300 bg-white px-2 py-1"
                                >
                                    <option value="">—</option>
                                    {offerableBlobs.map((blob) => (
                                        <option key={blob.id} value={blob.id}>{blob.name} ({t(`gender.${blob.gender}`)}, #{blob.id})</option>
                                    ))}
                                </select>
                            </label>
                            <label className="text-sm">
                                <span className="block font-medium">{t('community.publish_fee')}</span>
                                <input
                                    type="number"
                                    min={limits.feeMin}
                                    max={limits.feeMax}
                                    value={form.data.fee}
                                    onChange={(event) => form.setData('fee', event.target.value)}
                                    className="w-24 rounded-lg border border-amber-300 px-2 py-1"
                                />
                            </label>
                            <button
                                type="submit"
                                disabled={form.processing || form.data.blob_id === ''}
                                className="rounded-full bg-stone-800 px-5 py-2 font-medium text-white disabled:opacity-40"
                            >
                                {t('community.publish_submit')}
                            </button>
                        </div>
                    )}
                    {errors.offer && <p role="alert" className="text-sm text-red-700">{errors.offer}</p>}
                </form>
            )}
        </section>
    );
}

function OfferCard({ offer, own = false, ownParents = [], boxFree = false }: {
    offer: CommunityOffer;
    own?: boolean;
    ownParents?: Blob[];
    boxFree?: boolean;
}) {
    const { t, tc } = useTranslation();
    const format = useFormat();
    const { ageLabel } = useBlobLabels();
    const { blob } = offer;

    const availability = offer.available
        ? t('community.available')
        : offer.availableAt
          ? t('community.busy_until', { time: format.time(offer.availableAt) })
          : t('community.busy_owner');

    return (
        <article className="space-y-1 rounded-xl border border-amber-200 p-3">
            <BlobViewer blob={blob} className="h-40 rounded-lg" />
            <p className="text-center font-semibold">{blob.name}</p>
            <p className="text-center text-xs text-stone-500">
                {t(`gender.${blob.gender}`)} · {t(`growth.${blob.growthStage}`)} · {ageLabel(blob)}
            </p>
            {!own && <p className="text-center text-xs text-stone-600">{t('community.offered_by', { owner: offer.ownerName })}</p>}
            <p className="text-center text-sm font-semibold" data-testid="offer-fee">{tc('coins.count', offer.fee)}</p>
            <p
                data-testid="offer-availability"
                data-available={offer.available}
                className={`text-center text-xs font-medium ${offer.available ? 'text-green-800' : 'text-amber-800'}`}
            >
                {availability}
            </p>
            <BreedStats blob={blob} />
            {own ? <WithdrawButton offer={offer} /> : <BreedControl offer={offer} ownParents={ownParents} boxFree={boxFree} />}
        </article>
    );
}

function WithdrawButton({ offer }: { offer: CommunityOffer }) {
    const { t } = useTranslation();
    const form = useForm({});
    const error = (form.errors as Record<string, string>).offer;

    return (
        <div className="pt-1 text-center">
            <button
                type="button"
                disabled={form.processing}
                onClick={() => form.delete(`/community/offers/${offer.id}`, { preserveScroll: true })}
                className="rounded-full border border-stone-400 px-4 py-1 text-sm hover:bg-white disabled:opacity-40"
            >
                {t('community.withdraw')}
            </button>
            {error && <p role="alert" className="text-sm text-red-700">{error}</p>}
        </div>
    );
}

function BreedControl({ offer, ownParents, boxFree }: { offer: CommunityOffer; ownParents: Blob[]; boxFree: boolean }) {
    const { t, tc } = useTranslation();
    const partners = ownParents.filter((candidate) => candidate.gender !== offer.blob.gender);
    const [selected, setSelected] = useState('');
    const form = useForm({ blob_id: '' });
    const errors = form.errors as Record<string, string>;

    if (!boxFree) {
        return <p className="text-center text-xs text-stone-600">{t('community.box_busy')}</p>;
    }
    if (partners.length === 0) {
        return <p className="text-center text-xs text-stone-600">{t('community.no_partner', { gender: t(`gender.${offer.blob.gender === 'male' ? 'female' : 'male'}`) })}</p>;
    }

    function breed(event: FormEvent) {
        event.preventDefault();
        router.post(`/community/offers/${offer.id}/breed`, { blob_id: selected }, { preserveScroll: true });
    }

    return (
        <form onSubmit={breed} className="space-y-2 pt-1">
            <label className="block text-xs">
                <span className="block font-medium">{t('community.pick_own')}</span>
                <select
                    value={selected}
                    onChange={(event) => { setSelected(event.target.value); form.setData('blob_id', event.target.value); }}
                    className="w-full rounded-lg border border-amber-300 bg-white px-2 py-1"
                >
                    <option value="">—</option>
                    {partners.map((blob) => (
                        <option key={blob.id} value={blob.id}>{blob.name} (#{blob.id})</option>
                    ))}
                </select>
            </label>
            <button
                type="submit"
                disabled={selected === '' || !offer.available}
                className="w-full rounded-full bg-stone-800 px-4 py-2 text-sm font-medium text-white disabled:opacity-40"
            >
                {t('community.breed', { fee: tc('coins.count', offer.fee) })}
            </button>
            {errors.breeding && <p role="alert" className="text-sm text-red-700">{errors.breeding}</p>}
        </form>
    );
}

function FilterForm({ filters }: { filters: CommunityFilters }) {
    const { t } = useTranslation();
    const [values, setValues] = useState({ gender: filters.gender, owner: filters.owner, minCommunity: String(filters.minCommunity) });

    function query(page?: number) {
        return {
            ...(values.gender ? { gender: values.gender } : {}),
            ...(values.owner ? { owner: values.owner } : {}),
            ...(values.minCommunity ? { min_community: values.minCommunity } : {}),
            ...(page && page > 1 ? { page } : {}),
        };
    }

    function apply(event: FormEvent) {
        event.preventDefault();
        router.get('/community', query(), { preserveScroll: true, preserveState: true });
    }

    function reset() {
        setValues({ gender: '', owner: '', minCommunity: '' });
        router.get('/community', {}, { preserveScroll: true });
    }

    return (
        <form onSubmit={apply} className="flex flex-wrap items-end gap-3 text-sm" data-testid="community-filters">
            <label>
                <span className="block font-medium">{t('community.filter_gender')}</span>
                <select
                    value={values.gender}
                    onChange={(event) => setValues({ ...values, gender: event.target.value as CommunityFilters['gender'] })}
                    className="rounded-lg border border-amber-300 bg-white px-2 py-1"
                >
                    <option value="">{t('community.filter_any')}</option>
                    <option value="female">{t('gender.female')}</option>
                    <option value="male">{t('gender.male')}</option>
                </select>
            </label>
            <label>
                <span className="block font-medium">{t('community.filter_owner')}</span>
                <input
                    type="search"
                    value={values.owner}
                    onChange={(event) => setValues({ ...values, owner: event.target.value })}
                    className="rounded-lg border border-amber-300 px-2 py-1"
                />
            </label>
            <label>
                <span className="block font-medium">{t('community.filter_min')}</span>
                <input
                    type="number"
                    min={0}
                    value={values.minCommunity}
                    onChange={(event) => setValues({ ...values, minCommunity: event.target.value })}
                    className="w-24 rounded-lg border border-amber-300 px-2 py-1"
                />
            </label>
            <button type="submit" className="rounded-full bg-stone-800 px-4 py-1.5 font-medium text-white">{t('community.filter_apply')}</button>
            <button type="button" onClick={reset} className="rounded-full border border-stone-400 px-4 py-1.5">{t('community.filter_reset')}</button>
        </form>
    );
}

function Pagination({ pagination, filters }: { pagination: CommunityProps['pagination']; filters: CommunityFilters }) {
    const { t } = useTranslation();
    if (pagination.lastPage <= 1) {
        return null;
    }
    const href = (page: number) => {
        const params = new URLSearchParams();
        if (filters.gender) params.set('gender', filters.gender);
        if (filters.owner) params.set('owner', filters.owner);
        if (filters.minCommunity !== '') params.set('min_community', String(filters.minCommunity));
        if (page > 1) params.set('page', String(page));
        const query = params.toString();
        return query ? `/community?${query}` : '/community';
    };

    return (
        <nav className="flex items-center justify-center gap-4 text-sm" aria-label={t('community.browse_title')}>
            {pagination.page > 1 && <Link href={href(pagination.page - 1)} preserveScroll className="underline">{t('community.previous')}</Link>}
            <span>{t('community.page', { page: pagination.page, last: pagination.lastPage })}</span>
            {pagination.page < pagination.lastPage && <Link href={href(pagination.page + 1)} preserveScroll className="underline">{t('community.next')}</Link>}
        </nav>
    );
}
