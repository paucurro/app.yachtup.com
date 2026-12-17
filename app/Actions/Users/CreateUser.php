<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Str;

class CreateUser
{
    public function __construct(private readonly SendAccountAccess $sendAccountAccess) {}

    /**
     * The account starts with an unknown random password; the user sets their own from the email.
     *
     * @param  array{name: string, email: string, role: string, color: string, locale: string, active: bool}  $data
     */
    public function handle(array $data): User
    {
        $user = User::query()->create([
            ...$data,
            'password' => Str::password(40),
            'email_verified_at' => now(),
        ]);

        if ($user->active) {
            $this->sendAccountAccess->handle($user);
        }

        return $user;
    }
}
