<?php

namespace App\Http\Controllers\V1\Api\Concerns;

use Illuminate\Http\Request;

trait ResolvesLocale
{
    protected function resolveLang(?Request $request = null): string
    {
        $locale = app()->getLocale();

        return in_array($locale, ['ar', 'fr', 'en'], true) ? $locale : 'ar';
    }

    protected function pickLang(?object $model, string $lang, ?string $fallback = null): ?string
    {
        if (! $model) {
            return $fallback;
        }

        return match ($lang) {
            'fr' => $model->fr ?? $model->en ?? $model->ar ?? $fallback,
            'en' => $model->en ?? $model->fr ?? $model->ar ?? $fallback,
            default => $model->ar ?? $model->fr ?? $model->en ?? $fallback,
        };
    }

    /**
     * @param  array{ar: string, fr: string, en: string}  $map
     */
    protected function tr(array $map, string $lang): string
    {
        return $map[$lang] ?? $map['ar'];
    }
}
