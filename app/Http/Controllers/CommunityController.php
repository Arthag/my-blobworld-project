<?php

namespace App\Http\Controllers;

use App\Exceptions\BreedingException;
use App\Exceptions\OfferException;
use App\Http\Resources\BlobResource;
use App\Http\Resources\CommunityOfferResource;
use App\Models\BreedingOffer;
use App\Services\Breeding\BreedingService;
use App\Services\Community\BreedingOfferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CommunityController extends Controller
{
    public function index(Request $request, BreedingOfferService $offers, BreedingService $breeding): Response
    {
        $user = $request->user();
        $filters = $request->validate([
            'gender' => ['nullable', 'in:male,female'],
            'owner' => ['nullable', 'string', 'max:100'],
            'min_community' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $filters['min_community'] = isset($filters['min_community']) ? (int) $filters['min_community'] : null;

        $page = $offers->browse($user, $filters, (int) ($filters['page'] ?? 1));
        $boxFree = $breeding->activeSession($user) === null;

        return Inertia::render('Community/Index', [
            'offers' => CommunityOfferResource::collection($page->getCollection())->resolve(),
            'pagination' => ['page' => $page->currentPage(), 'lastPage' => $page->lastPage(), 'total' => $page->total()],
            'filters' => [
                'gender' => $filters['gender'] ?? '',
                'owner' => $filters['owner'] ?? '',
                'minCommunity' => $filters['min_community'] ?? '',
            ],
            'myOffers' => CommunityOfferResource::collection($offers->ownOffers($user))->resolve(),
            // The player's Blobs that can be offered, and the Blobs they can breed with right now.
            'offerableBlobs' => BlobResource::collection($offers->offerableBlobs($user))->resolve(),
            'ownParents' => BlobResource::collection(
                $boxFree ? $user->blobs()->active()->with('habitat')->withBreedingState()->orderBy('id')->get()
                    ->filter(fn ($blob) => $breeding->blockReason($blob) === null)->values() : collect(),
            )->resolve(),
            'boxFree' => $boxFree,
            'limits' => [
                'maxOffers' => $offers->maxOffers(),
                'feeMin' => (int) config('blobworld.community.fee_min'),
                'feeMax' => (int) config('blobworld.community.fee_max'),
            ],
        ]);
    }

    public function publish(Request $request, BreedingOfferService $offers): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate(['blob_id' => ['required', 'integer'], 'fee' => ['required', 'integer']]);
        $blob = $user->blobs()->active()->findOrFail($validated['blob_id']);

        try {
            $offers->publish($user, $blob, (int) $validated['fee']);
        } catch (OfferException $exception) {
            throw ValidationException::withMessages(['offer' => __('community.errors.'.$exception->reason, [
                'max' => $offers->maxOffers(),
                'min' => config('blobworld.community.fee_min'),
                'fee_max' => config('blobworld.community.fee_max'),
            ])]);
        } catch (BreedingException $exception) {
            throw ValidationException::withMessages(['offer' => __('breeding.errors.'.$exception->reason)]);
        }

        return back();
    }

    public function withdraw(Request $request, int $offer, BreedingOfferService $offers): RedirectResponse
    {
        $user = $request->user();
        $offer = $user->breedingOffers()->findOrFail($offer);

        try {
            $offers->withdraw($user, $offer);
        } catch (OfferException $exception) {
            throw ValidationException::withMessages(['offer' => __('community.errors.'.$exception->reason)]);
        }

        return back();
    }

    public function breed(Request $request, int $offer, BreedingService $breeding): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate(['blob_id' => ['required', 'integer']]);
        $offer = BreedingOffer::query()->findOrFail($offer);
        $own = $user->blobs()->active()->findOrFail($validated['blob_id']);

        try {
            $breeding->startWithOffer($user, $own, $offer);
        } catch (BreedingException $exception) {
            throw ValidationException::withMessages(['breeding' => __('breeding.errors.'.$exception->reason)]);
        }

        return redirect()->route('breeding.index');
    }
}
