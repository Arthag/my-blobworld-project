<?php

namespace App\Support;

use Illuminate\Support\Arr;

/**
 * The UI translations that are sent to React: the `app` lang group of the current locale,
 * merged over the fallback locale, flattened to dot keys (e.g. "nav.blobs").
 */
class TranslationBundle
{
    /**
     * @return array<string, string>
     */
    public static function forCurrentLocale(): array
    {
        $loader = app('translator')->getLoader();

        $fallback = $loader->load(config('app.fallback_locale'), 'app');
        $current = $loader->load(app()->getLocale(), 'app');

        return Arr::dot(array_replace_recursive($fallback, $current));
    }
}
