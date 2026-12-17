<?php

namespace App\Services;

use Illuminate\Translation\Translator;

/**
 * The JSON translation strings (framework + app UI) the Vue front end needs for a locale.
 */
class TranslationCatalog
{
    public function __construct(private readonly Translator $translator) {}

    /**
     * @return array<string, string>
     */
    public function forLocale(string $locale): array
    {
        return $this->translator->getLoader()->load($locale, '*', '*');
    }
}
