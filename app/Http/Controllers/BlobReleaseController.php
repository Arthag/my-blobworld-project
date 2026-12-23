<?php

namespace App\Http\Controllers;

use App\Exceptions\BlobReleaseException;
use App\Services\Habitats\BlobReleaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BlobReleaseController extends Controller
{
    public function __invoke(Request $request, int $blob, BlobReleaseService $releases): RedirectResponse
    {
        $user = $request->user();

        // Scoped to the player's own Blobs. Released ones are included, so a repeated request gets
        // a clear "already released" message instead of a 404.
        $blob = $user->blobs()->findOrFail($blob);

        try {
            $fruit = $releases->release($user, $blob);
        } catch (BlobReleaseException $exception) {
            throw ValidationException::withMessages([
                'release' => __('release.errors.'.$exception->reason),
            ]);
        }

        return back()->with('released', ['blobName' => $blob->displayName(), 'fruitName' => $fruit->name()]);
    }
}
