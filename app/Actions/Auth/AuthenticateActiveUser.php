<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

/**
 * Fortify login check: valid credentials and an active account.
 */
class AuthenticateActiveUser
{
    public function __invoke(Request $request): ?User
    {
        $user = User::query()
            ->where(Fortify::username(), Str::lower((string) $request->input(Fortify::username())))
            ->first();

        if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
            return null;
        }

        if (! $user->active) {
            throw ValidationException::withMessages([
                Fortify::username() => __('This account is disabled. Contact the office.'),
            ]);
        }

        return $user;
    }
}
