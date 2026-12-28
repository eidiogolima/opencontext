<?php

declare(strict_types=1);

namespace App\Actions\Locale;

use App\Enums\SupportedLocale;

class ResolveLocaleAction
{
    /**
     * @param  array<int, string>  $browserLanguages  Languages from Accept-Language, by preference.
     */
    public function handle(?string $preferredLocale, array $browserLanguages = []): SupportedLocale
    {
        return SupportedLocale::tryFrom((string) $preferredLocale)
            ?? $this->fromBrowser($browserLanguages)
            ?? SupportedLocale::tryFrom(config('app.locale'))
            ?? SupportedLocale::English;
    }

    /**
     * @param  array<int, string>  $languages
     */
    private function fromBrowser(array $languages): ?SupportedLocale
    {
        foreach ($languages as $language) {
            $code = strtolower(substr(str_replace('-', '_', $language), 0, 2));

            $locale = match ($code) {
                'pt' => SupportedLocale::BrazilianPortuguese,
                'es' => SupportedLocale::Spanish,
                'en' => SupportedLocale::English,
                default => null,
            };

            if ($locale !== null) {
                return $locale;
            }
        }

        return null;
    }
}
