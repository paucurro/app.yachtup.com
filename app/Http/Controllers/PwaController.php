<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves the service worker and the web manifest built by Vite (public/build) from the
 * site root, so the worker controls every page and works without coverage.
 */
class PwaController extends Controller
{
    private const FILES = [
        'sw.js' => 'application/javascript',
        'manifest.webmanifest' => 'application/manifest+json',
    ];

    public function __invoke(string $file): BinaryFileResponse
    {
        $path = public_path("build/{$file}");

        abort_unless(isset(self::FILES[$file]) && is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => self::FILES[$file],
            'Cache-Control' => 'no-cache',
            'Service-Worker-Allowed' => '/',
        ]);
    }
}
