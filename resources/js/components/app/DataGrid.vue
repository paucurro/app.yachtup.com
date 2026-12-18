<script setup lang="ts" generic="T extends { id: number | string }">
import { InfiniteScroll } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';
import { ArrowDown, ArrowUp, ChevronsUpDown } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import { Spinner } from '@/components/ui/spinner';
import { trans } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { GridColumn, Option, Paginated } from '@/types';

/**
 * List with infinite scroll (100 rows per request) and column sorting.
 *
 * Desktop: a table that fills the page width and scrolls inside its own box, with
 * the header fixed. Phones: one card per row in the page scroll, with a "sort by"
 * selector instead of column headers. More rows load on reaching the end.
 *
 * The sort order is "column" (ascending) or "-column" (descending), as the server expects.
 */
const props = withDefaults(
    defineProps<{
        /** Name of the Inertia::scroll() prop. */
        data: string;
        paginator: Paginated<T>;
        columns: GridColumn[];
        emptyTitle: string;
        emptyIcon?: LucideIcon;
        rowClass?: (row: T) => string | undefined;
    }>(),
    { emptyIcon: undefined, rowClass: undefined },
);

const sort = defineModel<string>('sort', { required: true });

defineSlots<
    {
        card(props: { row: T }): unknown;
    } & Record<`cell-${string}`, (props: { row: T }) => unknown>
>();

const rows = computed(() => props.paginator.data);
const sortColumn = computed(() => sort.value.replace(/^-/, ''));
const sortDescending = computed(() => sort.value.startsWith('-'));

function toggleSort(column: GridColumn) {
    if (sortColumn.value === column.key) {
        sort.value = sortDescending.value ? column.key : `-${column.key}`;

        return;
    }

    sort.value = column.descendingFirst ? `-${column.key}` : column.key;
}

function ariaSort(column: GridColumn) {
    if (!column.sortable) {
        return undefined;
    }

    if (sortColumn.value !== column.key) {
        return 'none';
    }

    return sortDescending.value ? 'descending' : 'ascending';
}

const sortOptions = computed<Option<string>[]>(() =>
    props.columns
        .filter((column) => column.sortable)
        .flatMap((column) => [
            {
                value: column.key,
                label: trans(':column, ascending', {
                    column: trans(column.label),
                }),
            },
            {
                value: `-${column.key}`,
                label: trans(':column, descending', {
                    column: trans(column.label),
                }),
            },
        ]),
);

const mobileSort = computed({
    get: () => sort.value,
    set: (value: string | number | null | undefined) => {
        if (typeof value === 'string' && value !== '') {
            sort.value = value;
        }
    },
});

function cellValue(row: T, key: string): unknown {
    return (row as Record<string, unknown>)[key];
}

/** A new first row means the list was filtered or re-sorted: go back to the top. */
const scroller = ref<HTMLElement | null>(null);

watch(
    () => rows.value[0]?.id,
    () => scroller.value?.scrollTo({ top: 0 }),
);
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col gap-3">
        <EmptyState
            v-if="paginator.meta.total === 0"
            :icon="emptyIcon"
            :title="emptyTitle"
        />

        <template v-else>
            <div class="flex items-center justify-between gap-3 md:hidden">
                <p class="text-sm text-muted-foreground">
                    {{ $t(':count results', { count: paginator.meta.total }) }}
                </p>
                <NativeSelect
                    v-model="mobileSort"
                    :options="sortOptions"
                    :aria-label="$t('Sort by')"
                    class="w-56"
                />
            </div>

            <div
                ref="scroller"
                class="md:min-h-0 md:flex-1 md:overflow-auto md:rounded-xl md:border md:bg-card"
            >
                <InfiniteScroll
                    :data="data"
                    only-next
                    preserve-url
                    :buffer="600"
                >
                    <table class="hidden w-full text-sm md:table">
                        <thead>
                            <tr>
                                <th
                                    v-for="column in columns"
                                    :key="column.key"
                                    scope="col"
                                    :aria-sort="ariaSort(column)"
                                    :class="
                                        cn(
                                            'sticky top-0 z-10 h-11 border-b bg-muted px-3 text-left align-middle font-medium whitespace-nowrap text-muted-foreground',
                                            column.align === 'right' &&
                                                'text-right',
                                            column.class,
                                        )
                                    "
                                >
                                    <button
                                        v-if="column.sortable"
                                        type="button"
                                        :class="
                                            cn(
                                                '-mx-2 inline-flex h-8 items-center gap-1.5 rounded-md px-2 hover:bg-background hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                                                sortColumn === column.key &&
                                                    'text-foreground',
                                                column.align === 'right' &&
                                                    'flex-row-reverse',
                                            )
                                        "
                                        @click="toggleSort(column)"
                                    >
                                        {{ $t(column.label) }}
                                        <ArrowDown
                                            v-if="
                                                sortColumn === column.key &&
                                                sortDescending
                                            "
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                        <ArrowUp
                                            v-else-if="
                                                sortColumn === column.key
                                            "
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                        <ChevronsUpDown
                                            v-else
                                            class="size-4 opacity-40"
                                            aria-hidden="true"
                                        />
                                    </button>
                                    <span v-else>{{ $t(column.label) }}</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in rows"
                                :key="row.id"
                                :class="
                                    cn(
                                        'relative border-b transition-colors last:border-b-0 hover:bg-muted/50',
                                        rowClass?.(row),
                                    )
                                "
                            >
                                <td
                                    v-for="column in columns"
                                    :key="column.key"
                                    :class="
                                        cn(
                                            'px-3 py-2.5 align-middle',
                                            column.align === 'right' &&
                                                'text-right',
                                            column.class,
                                        )
                                    "
                                >
                                    <slot
                                        :name="`cell-${column.key}`"
                                        :row="row"
                                    >
                                        {{ cellValue(row, column.key) ?? '' }}
                                    </slot>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <ul class="grid gap-3 md:hidden">
                        <li v-for="row in rows" :key="row.id">
                            <slot name="card" :row="row" />
                        </li>
                    </ul>

                    <template #loading>
                        <div
                            class="flex items-center justify-center gap-2 p-4 text-sm text-muted-foreground"
                            role="status"
                        >
                            <Spinner />
                            {{ $t('Loading more…') }}
                        </div>
                    </template>
                </InfiniteScroll>
            </div>

            <p class="hidden text-xs text-muted-foreground md:block">
                {{
                    $t(':shown of :total', {
                        shown: rows.length,
                        total: paginator.meta.total,
                    })
                }}
            </p>
        </template>
    </div>
</template>
