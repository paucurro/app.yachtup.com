import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
};

/** Menu entry built by the server (App\Services\NavigationBuilder) for the user's role. */
export type AppNavItem = {
    key: string;
    title: string;
    href: string;
    icon: string;
    mobile: boolean;
};

export type AppNavGroup = {
    title: string;
    items: AppNavItem[];
};

export type LocaleOption = {
    value: string;
    label: string;
};
