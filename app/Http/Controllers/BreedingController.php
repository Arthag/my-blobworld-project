<?php

namespace App\Http\Controllers;

use App\Enums\HabitatType;
use App\Exceptions\BreedingException;
use App\Http\Resources\AchievementResource;
use App\Http\Resources\BlobResource;
use App\Http\Resources\BreedingSessionResource;
use App\Http\Resources\HabitatResource;
use App\Services\Breeding\BreedingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BreedingController extends Controller
{
    /** The Breeding page: the Breeding Box on top, the Nursery below it. */
    public function index(Request $request, BreedingService $breeding): Response
    {
        $user = $request->user();
        $session = $breeding->activeSession($user);
        $habitats = $user->habitats()->withCount('blobs')->orderBy('type')->orderBy('position')->get();

        $blobs = $user->blobs()->active()->with('habitat')->withBreedingState()
            ->orderBy('habitat_id')->orderBy('slot')->get();

        return Inertia::render('Breeding/Index', [
            'session' => $session
                ? new BreedingSessionResource($session->load(['mother.habitat', 'father.habitat', 'offer.owner']))
                : null,
            // Only Blobs that may be chosen as parents right now (adult, in a Blob Box, not breeding).
            // While a session runs the Box is busy, so there is nothing to choose.
            'blobs' => BlobResource::collection(
                $session ? collect() : $blobs->filter(fn ($blob) => $breeding->blockReason($blob) === null)->values(),
            ),
            'nurseryBlobs' => BlobResource::collection(
                $blobs->filter(fn ($blob) => $blob->habitat?->type === HabitatType::Nursery)->values(),
            ),
            // All habitats: the Nursery is shown, the rest are move targets.
            'habitats' => HabitatResource::collection($habitats),
        ]);
    }

    public function store(Request $request, BreedingService $breeding): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'mother_id' => ['required', 'integer'],
            'father_id' => ['required', 'integer'],
        ]);

        // Scoped to the player's own Blobs: someone else's Blob is simply "not found".
        $mother = $user->blobs()->active()->findOrFail($validated['mother_id']);
        $father = $user->blobs()->active()->findOrFail($validated['father_id']);

        try {
            $breeding->start($user, $mother, $father);
        } catch (BreedingException $exception) {
            throw ValidationException::withMessages(['breeding' => __('breeding.errors.'.$exception->reason)]);
        }

        return back();
    }

    public function collect(Request $request, int $session, BreedingService $breeding): RedirectResponse
    {
        $user = $request->user();
        $session = $user->breedingSessions()->findOrFail($session);

        try {
            $result = $breeding->collectWithResult($user, $session);
        } catch (BreedingException $exception) {
            throw ValidationException::withMessages(['collect' => __('breeding.errors.'.$exception->reason)]);
        }

        return redirect()->route('breeding.index')->with('collected', [
            'coins' => (int) config('blobworld.breeding.reward_coins'),
            'achievements' => array_map(AchievementResource::summary(...), $result->achievements),
        ]);
    }
}
