<?php

namespace App\Http\Resources;

use App\Models\Blob;
use App\Models\BreedingSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Date;

/**
 * A running session. Mirrored by `BreedingSession` in resources/js/types/breeding.ts.
 *
 * The stored offspring stays hidden while the timer runs. Once the timer has finished, its appearance
 * (gender and genes) is shown, so the player sees the result before collecting. Needs `mother` and `father`
 * (with `habitat`) loaded.
 *
 * @mixin BreedingSession
 */
class BreedingSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $now = Date::now();
        $ready = $this->isReady($now);

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'startedAt' => $this->started_at->toIso8601ZuluString(),
            'endsAt' => $this->ends_at->toIso8601ZuluString(),
            // Server clock: the browser counts down from this and then asks again.
            'secondsRemaining' => $ready ? 0 : (int) ceil($now->diffInSeconds($this->ends_at, false)),
            'ready' => $ready,
            // Set when the session used a community offer: the owner's display name and the fee the breeder paid.
            'community' => $this->offer_id ? ['ownerName' => $this->offer->owner->name, 'fee' => $this->fee_paid] : null,
            'mother' => new BlobResource($this->mother),
            'father' => new BlobResource($this->father),
            'offspring' => $ready ? [
                // The stage the newborn is in right now: collected late, it may already be a juvenile.
                'growthMultiplier' => (new Blob(['birthday' => $this->ends_at]))->growthStage($now)->sizeMultiplier(),
                'gender' => $this->offspring_gender->value,
                'name' => __('blobs.default_name.'.$this->offspring_gender->value),
                'genes' => $this->offspring_genes->toArray(),
                'birthday' => $this->ends_at->toIso8601ZuluString(),
            ] : null,
        ];
    }
}
