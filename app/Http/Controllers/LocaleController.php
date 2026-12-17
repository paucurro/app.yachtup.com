<?php

namespace App\Http\Controllers;

use App\Actions\Settings\ChangeLanguage;
use App\Enums\Language;
use App\Http\Requests\UpdateLocaleRequest;
use Illuminate\Http\RedirectResponse;

class LocaleController extends Controller
{
    /**
     * Change the interface language for the current user or guest session.
     */
    public function update(UpdateLocaleRequest $request, ChangeLanguage $changeLanguage): RedirectResponse
    {
        $changeLanguage->handle(
            Language::from($request->validated('locale')),
            $request->user(),
            $request->session(),
        );

        return back();
    }
}
