<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Notifications\AccountAccessNotification;
use Illuminate\Support\Facades\Password;

class SendAccountAccess
{
    public function handle(User $user): void
    {
        $token = Password::broker()->createToken($user);

        $user->notify(new AccountAccessNotification($token));
    }
}
