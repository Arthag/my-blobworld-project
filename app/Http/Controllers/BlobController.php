<?php

namespace App\Http\Controllers;

use App\Http\Resources\BlobResource;
use App\Http\Resources\HabitatResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BlobController extends Controller
{
    /** The player's own Blobs and habitats. Released Blobs are excluded. */
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Blobs/Index', [
            'blobs' => BlobResource::collection(
                $user->blobs()->active()->with('habitat')->withBreedingState()
                    ->orderBy('habitat_id')->orderBy('slot')->orderBy('id')->get(),
            ),
            'habitats' => HabitatResource::collection(
                $user->habitats()->withCount('blobs')->orderBy('type')->orderBy('position')->get(),
            ),
        ]);
    }
}
