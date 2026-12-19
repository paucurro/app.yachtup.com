<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Translation\FileLoader;
use RuntimeException;

/**
 * Laravel merges the extra JSON paths before lang/, so a laravel-lang string would win over
 * the app's own one with the same key ("Start" would read "Comenzar" instead of "Inicio").
 * This loader reads lang/ first and the app paths (lang/ui) last, so the app's strings win.
 */
class UiFirstTranslationLoader extends FileLoader
{
    /**
     * @param  string  $locale
     * @return array<string, string>
     */
    protected function loadJsonPaths($locale): array
    {
        return (new Collection([...$this->paths, ...$this->jsonPaths]))
            ->reduce(function (array $output, string $path) use ($locale): array {
                if (! $this->files->exists($full = "{$path}/{$locale}.json")) {
                    return $output;
                }

                $decoded = json_decode($this->files->get($full), true);

                if (! is_array($decoded)) {
                    throw new RuntimeException("Translation file [{$full}] contains an invalid JSON structure.");
                }

                return array_replace($output, $decoded);
            }, []);
    }
}
