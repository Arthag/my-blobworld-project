<?php

namespace App\Http\Controllers;

use App\Exceptions\BreedingException;
use App\Http\Resources\BlobResource;
use App\Http\Resources\BreedingSessionResource;
use App\Services\Breeding\BreedingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BreedingController extends Controller
{
    /** The Breeding Box: the running session, or the choice of parents. */
    public function index(Request $request, BreedingService $breeding): Response
    {
        $user = $request->user();
        $session = $breeding->activeSession($user);

        return Inertia::render('Breeding/Index', [
            'session' => $session
                ? new BreedingSessionResource($session->load(['mother.habitat', 'father.habitat']))
                : null,
            // Only needed to choose parents; with a running session the Box is busy.
            'blobs' => $session ? [] : BlobResource::collection(
                $user->blobs()->active()->with('habitat')->withBreedingState()->orderBy('id')->get(),
            ),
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
            $breeding->collect($user, $session);
        } catch (BreedingException $exception) {
            throw ValidationException::withMessages(['collect' => __('breeding.errors.'.$exception->reason)]);
        }

        return redirect()->route('nursery.index')
            ->with('collected', ['coins' => (int) config('blobworld.breeding.reward_coins')]);
    }
}
