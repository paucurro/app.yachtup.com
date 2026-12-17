<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Menu } from '@lucide/vue';
import { useSidebar } from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useNavigation } from '@/composables/useNavigation';
import { navIcon } from '@/lib/navIcons';
import { cn } from '@/lib/utils';

const { mobileItems } = useNavigation();
const { isCurrentOrParentUrl } = useCurrentUrl();
const { setOpenMobile } = useSidebar();

const itemClass =
    'flex min-h-14 flex-1 flex-col items-center justify-center gap-1 px-1 text-xs font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <nav
        :aria-label="$t('Main navigation')"
        class="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-background/95 pb-[env(safe-area-inset-bottom)] backdrop-blur supports-[backdrop-filter]:bg-background/85 md:hidden"
        data-test="mobile-bottom-nav"
    >
        <ul class="flex items-stretch">
            <li v-for="item in mobileItems" :key="item.key" class="flex flex-1">
                <Link
                    :href="item.href"
                    :aria-current="
                        isCurrentOrParentUrl(item.href) ? 'page' : undefined
                    "
                    :class="
                        cn(
                            itemClass,
                            isCurrentOrParentUrl(item.href)
                                ? 'text-primary'
                                : 'text-muted-foreground hover:text-foreground',
                        )
                    "
                >
                    <component
                        :is="navIcon(item.icon)"
                        class="size-6"
                        :stroke-width="
                            isCurrentOrParentUrl(item.href) ? 2.5 : 2
                        "
                    />
                    <span class="max-w-full truncate">{{ item.title }}</span>
                </Link>
            </li>
            <li class="flex flex-1">
                <button
                    type="button"
                    :class="
                        cn(
                            itemClass,
                            'text-muted-foreground hover:text-foreground',
                        )
                    "
                    @click="setOpenMobile(true)"
                >
                    <Menu class="size-6" />
                    <span>{{ $t('More') }}</span>
                </button>
            </li>
        </ul>
    </nav>
</template>
