import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { AppNavItem } from '@/types';

/** Bottom bar holds at most this many sections; the rest live behind "More". */
const MAX_MOBILE_ITEMS = 4;

export function useNavigation() {
    const page = usePage();

    const groups = computed(() => page.props.navigation ?? []);

    const mobileItems = computed<AppNavItem[]>(() =>
        groups.value
            .flatMap((group) => group.items)
            .filter((item) => item.mobile)
            .slice(0, MAX_MOBILE_ITEMS),
    );

    return { groups, mobileItems };
}
