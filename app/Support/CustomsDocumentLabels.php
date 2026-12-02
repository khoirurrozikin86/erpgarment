<?php

namespace App\Support;

use Illuminate\Support\Facades\Lang;

class CustomsDocumentLabels
{
    public static function forModule(string $module): array
    {
        $labels = [];
        $locales = ['id', config('app.fallback_locale', 'id'), app()->getLocale()];
        $catalogs = array_unique(['bc23', $module]);

        foreach ($locales as $locale) {
            foreach ($catalogs as $catalog) {
                $translations = Lang::get($catalog, [], $locale, false);

                if (is_array($translations)) {
                    $labels = array_replace($labels, $translations);
                }
            }
        }

        return $labels;
    }
}
