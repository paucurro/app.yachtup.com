<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Builds the menu a user may see. Access itself is enforced by the same gates on each route.
 *
 * @phpstan-type NavItem array{key: string, title: string, href: string, icon: string, mobile: bool}
 * @phpstan-type NavGroup array{title: string, items: list<NavItem>}
 */
class NavigationBuilder
{
    /**
     * Sections in menu order: [key, title, route, icon, gate ability (null = everyone), in mobile bar].
     *
     * @var array<string, list<array{string, string, string, string, string|null, bool}>>
     */
    private const GROUPS = [
        'Work' => [
            ['dashboard', 'Home', 'dashboard', 'house', null, true],
            ['my-jobs', 'My jobs', 'my-jobs.index', 'wrench', 'access-technician-area', true],
            ['jobs', 'Jobs', 'work-orders.index', 'clipboard-list', 'access-office', true],
            ['calendar', 'Calendar', 'calendar.index', 'calendar-days', null, true],
        ],
        'Management' => [
            ['clients', 'Clients', 'clients.index', 'contact', 'access-office', true],
            ['boats', 'Boats', 'boats.index', 'sailboat', 'access-office', false],
            ['ports', 'Ports', 'ports.index', 'anchor', 'access-office', false],
            ['absences', 'Absences', 'absences.index', 'calendar-off', 'access-office', false],
            ['billing', 'Billing', 'billing.index', 'receipt-euro', 'access-office', false],
            ['hours', 'Hours report', 'hours.index', 'clock', 'access-office', false],
        ],
        'Administration' => [
            ['users', 'Users', 'users.index', 'user-cog', 'access-admin', false],
            ['configuration', 'Configuration', 'configuration.index', 'settings-2', 'access-admin', false],
        ],
    ];

    /**
     * @return list<NavGroup>
     */
    public function for(User $user): array
    {
        $gate = Gate::forUser($user);
        $groups = [];

        foreach (self::GROUPS as $groupTitle => $sections) {
            $items = [];

            foreach ($sections as [$key, $title, $route, $icon, $ability, $mobile]) {
                if ($ability !== null && $gate->denies($ability)) {
                    continue;
                }

                $items[] = [
                    'key' => $key,
                    'title' => $this->translate($title),
                    'href' => route($route, absolute: false),
                    'icon' => $icon,
                    'mobile' => $mobile,
                ];
            }

            if ($items !== []) {
                $groups[] = ['title' => $this->translate($groupTitle), 'items' => $items];
            }
        }

        return $groups;
    }

    private function translate(string $key): string
    {
        $line = __($key);

        return is_string($line) ? $line : $key;
    }
}
