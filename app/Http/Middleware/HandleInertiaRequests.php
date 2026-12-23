<?php

namespace App\Http\Middleware;

use App\Support\TranslationBundle;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Props shared with every page. Mirrored by `SharedProps` in resources/js/types/shared.ts:
     * change both together.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'coins' => (int) $user->coins,
                ] : null,
            ],
            // One-time messages, e.g. the fruit received for releasing a Blob.
            'flash' => [
                'released' => fn () => $request->session()->get('released'),
                'collected' => fn () => $request->session()->get('collected'),
                'purchased' => fn () => $request->session()->get('purchased'),
            ],
            'locale' => app()->getLocale(),
            'locales' => config('blobworld.locales'),
            'translations' => fn () => TranslationBundle::forCurrentLocale(),
        ];
    }
}
