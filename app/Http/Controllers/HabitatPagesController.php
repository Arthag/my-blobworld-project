<?php

namespace App\Http\Controllers;

use App\Enums\HabitatType;
use App\Http\Resources\BlobResource;
use App\Http\Resources\HabitatResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The Blob Boxes and Open Field pages. Both also receive all habitats, for the "move to" choices. */
class HabitatPagesController extends Controller
{
    public function nursery(Request $request): Response
    {
        return $this->page($request, 'Habitats/Nursery', HabitatType::Nursery);
    }

    public function boxes(Request $request): Response
    {
        return $this->page($request, 'Habitats/Boxes', HabitatType::BlobBox);
    }

    public function field(Request $request): Response
    {
        return $this->page($request, 'Habitats/Field', HabitatType::OpenField);
    }

    private function page(Request $request, string $component, HabitatType $type): Response
    {
        $user = $request->user();
        $habitats = $user->habitats()->withCount('blobs')->orderBy('type')->orderBy('position')->get();
        $shownHabitatIds = $habitats->where('type', $type)->pluck('id');

        return Inertia::render($component, [
            'habitats' => HabitatResource::collection($habitats),
            'blobs' => BlobResource::collection(
                $user->blobs()->active()
                    ->whereIn('habitat_id', $shownHabitatIds)
                    ->with('habitat')->withBreedingState()
                    ->orderBy('habitat_id')->orderBy('slot')->get(),
            ),
        ]);
    }
}
