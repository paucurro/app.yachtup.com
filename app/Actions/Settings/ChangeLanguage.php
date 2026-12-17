<?php

namespace App\Actions\Settings;

use App\Enums\Language;
use App\Models\User;
use Illuminate\Contracts\Session\Session;

class ChangeLanguage
{
    /**
     * Logged-in users keep their language on every device; guests keep it for the session.
     */
    public function handle(Language $language, ?User $user, Session $session): void
    {
        $user?->update(['locale' => $language]);

        $session->put('locale', $language->value);
    }
}
