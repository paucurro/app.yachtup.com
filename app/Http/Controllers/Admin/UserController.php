<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Users\CreateUser;
use App\Actions\Users\SendAccountAccess;
use App\Enums\Language;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\SaveUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\GridSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(Role::class)],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $sort = GridSort::fromRequest($request, [
            'name' => 'name',
            'email' => 'email',
            'role' => 'role',
            'active' => 'active',
        ], default: 'name');

        $users = User::query()
            ->when($search !== '', fn ($query) => $query->whereAny(['name', 'email'], 'like', "%{$search}%"))
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('active', $status === 'active'))
            ->tap(fn (Builder $query) => $sort->apply($query))
            ->paginate(GridSort::PAGE_SIZE)
            ->withQueryString();

        return Inertia::render('users/Index', [
            'users' => Inertia::scroll(UserResource::collection($users)),
            'filters' => [
                'sort' => $sort->value(),
                'search' => $search,
                'role' => $filters['role'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'roles' => Role::options(),
            'locales' => Language::options(),
        ]);
    }

    public function store(SaveUserRequest $request, CreateUser $createUser): RedirectResponse
    {
        /** @var array{name: string, email: string, role: string, color: string, locale: string, active: bool} $data */
        $data = $request->validated();

        $user = $createUser->handle($data);

        $this->toast($user->active
            ? __('User created. We have emailed them a link to choose their password.')
            : __('User created.'));

        return back();
    }

    public function update(SaveUserRequest $request, User $user): RedirectResponse
    {
        $user->update($request->validated());

        $this->toast(__('Changes saved.'));

        return back();
    }

    public function sendAccess(User $user, SendAccountAccess $sendAccountAccess): RedirectResponse
    {
        Gate::authorize('sendAccess', $user);

        $sendAccountAccess->handle($user);

        $this->toast(__('Access email sent to :email.', ['email' => $user->email]));

        return back();
    }
}
