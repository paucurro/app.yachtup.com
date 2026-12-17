<?php

namespace App\Http\Requests\Users;

use App\Enums\Language;
use App\Enums\Role;
use App\Http\Requests\FormRequest;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->editedUser();

        return $user
            ? $this->user()->can('update', $user)
            : $this->user()->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($this->editedUser())],
            'role' => ['required', Rule::enum(Role::class)],
            'color' => ['required', 'hex_color'],
            'locale' => ['required', Rule::enum(Language::class)],
            'active' => ['required', 'boolean'],
        ];
    }

    /**
     * An admin can not lock themselves out: no self-demotion, no self-deactivation.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->editedUser()?->is($this->user()) !== true) {
                    return;
                }

                if ($this->input('role') !== Role::Admin->value) {
                    $validator->errors()->add('role', __('You can not change your own role.'));
                }

                if (! $this->boolean('active')) {
                    $validator->errors()->add('active', __('You can not deactivate your own account.'));
                }
            },
        ];
    }

    private function editedUser(): ?User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }
}
