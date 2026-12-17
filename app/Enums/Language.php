<?php

namespace App\Enums;

/**
 * Interface languages. User-entered content is stored as typed, untranslated.
 */
enum Language: string
{
    case Spanish = 'es';
    case English = 'en';
    case German = 'de';

    /**
     * Each language is shown in its own name so anyone can find theirs.
     */
    public function nativeName(): string
    {
        return match ($this) {
            self::Spanish => 'Español',
            self::English => 'English',
            self::German => 'Deutsch',
        };
    }

    public static function default(): self
    {
        return self::tryFrom((string) config('app.locale')) ?? self::Spanish;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $language) => ['value' => $language->value, 'label' => $language->nativeName()],
            self::cases(),
        );
    }
}
