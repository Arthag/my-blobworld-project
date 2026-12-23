<?php

namespace App\Http\Controllers;

use App\Http\Resources\AchievementResource;
use App\Services\Achievements\AchievementService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AchievementController extends Controller
{
    public function index(Request $request, AchievementService $achievements): Response
    {
        $user = $request->user();

        // Evaluating here also awards achievements for offspring collected before the feature existed.
        $achievements->evaluate($user);

        return Inertia::render('Achievements/Index', [
            'achievements' => AchievementResource::collection($achievements->overview($user)),
        ]);
    }
}
