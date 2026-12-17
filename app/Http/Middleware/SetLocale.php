<?php

namespace App\Http\Middleware;

use App\Enums\Language;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Interface language: user preference, then session (guests), then browser, then app default.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $language = $this->resolve($request);

        app()->setLocale($language->value);
        Carbon::setLocale($language->value);

        return $next($request);
    }

    private function resolve(Request $request): Language
    {
        if ($request->user()) {
            return $request->user()->locale;
        }

        $fromSession = Language::tryFrom((string) $request->session()->get('locale'));

        if ($fromSession) {
            return $fromSession;
        }

        $fromBrowser = $request->getPreferredLanguage(Language::values());

        return Language::tryFrom((string) $fromBrowser) ?? Language::default();
    }
}
