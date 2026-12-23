<?php

namespace App\Http\Controllers;

use App\Exceptions\BlobMoveException;
use App\Services\Habitats\HabitatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BlobMoveController extends Controller
{
    public function __invoke(Request $request, int $blob, HabitatService $habitats): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate(['habitat_id' => ['required', 'integer']]);

        // Scoped to the player's own records: someone else's Blob or habitat is simply "not found".
        $blob = $user->blobs()->active()->findOrFail($blob);
        $target = $user->habitats()->findOrFail($validated['habitat_id']);

        try {
            $habitats->move($blob, $target);
        } catch (BlobMoveException $exception) {
            throw ValidationException::withMessages([
                'habitat_id' => __('habitats.errors.'.$exception->reason),
            ]);
        }

        return back();
    }
}
