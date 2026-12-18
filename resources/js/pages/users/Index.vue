<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Mail, Pencil, Plus, Users } from '@lucide/vue';
import { computed, ref } from 'vue';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import DataGrid from '@/components/app/DataGrid.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import SearchInput from '@/components/app/SearchInput.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/composables/useFilters';
import { trans } from '@/lib/i18n';
import { index } from '@/routes/users';
import type { GridColumn, Option, Paginated, StaffUser } from '@/types';
import UserFormDialog from './UserFormDialog.vue';

const props = defineProps<{
    users: Paginated<StaffUser>;
    filters: { sort: string; search: string; role: string; status: string };
    roles: Option<string>[];
    locales: Option<string>[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Users', href: index() }],
    },
});

const filters = useFilters({ ...props.filters }, { reset: ['users'] });

const columns: GridColumn[] = [
    { key: 'name', label: 'Name', sortable: true, class: 'min-w-56' },
    { key: 'email', label: 'Email', sortable: true },
    { key: 'locale', label: 'Language' },
    { key: 'role', label: 'Role', sortable: true },
    { key: 'active', label: 'Status', sortable: true },
    { key: 'actions', label: 'Actions', align: 'right', class: 'w-28' },
];

const roleOptions = computed<Option<string>[]>(() => [
    { value: '', label: trans('All roles') },
    ...props.roles,
]);

const statusOptions = computed<Option<string>[]>(() => [
    { value: '', label: trans('Active and inactive') },
    { value: 'active', label: trans('Active') },
    { value: 'inactive', label: trans('Inactive') },
]);

const localeLabel = (value: string) =>
    props.locales.find((locale) => locale.value === value)?.label ?? value;

const dialogOpen = ref(false);
const editing = ref<StaffUser | null>(null);
const dialogKey = ref(0);

function openForm(user: StaffUser | null) {
    editing.value = user;
    dialogKey.value++;
    dialogOpen.value = true;
}
</script>

<template>
    <Head :title="$t('Users')" />

    <PageContainer width="full" fill>
        <PageHeader
            :title="$t('Users')"
            :description="$t('Office staff and technicians who use the app.')"
        >
            <template #actions>
                <Button @click="openForm(null)">
                    <Plus />
                    {{ $t('New user') }}
                </Button>
            </template>
        </PageHeader>

        <div class="flex flex-col gap-3 sm:flex-row">
            <SearchInput v-model="filters.search" />
            <NativeSelect
                v-model="filters.role"
                :options="roleOptions"
                :aria-label="$t('Role')"
                class="sm:w-48"
            />
            <NativeSelect
                v-model="filters.status"
                :options="statusOptions"
                :aria-label="$t('Status')"
                class="sm:w-52"
            />
        </div>

        <DataGrid
            v-model:sort="filters.sort"
            data="users"
            :paginator="users"
            :columns="columns"
            :empty-icon="Users"
            :empty-title="$t('No results found.')"
            :row-class="(user) => (user.active ? undefined : 'opacity-70')"
        >
            <template #cell-name="{ row }">
                <span class="flex items-center gap-3">
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-lg text-xs font-semibold text-white"
                        :style="{ backgroundColor: row.color ?? '#475569' }"
                        aria-hidden="true"
                    >
                        {{ row.name.charAt(0) }}
                    </span>
                    <span class="font-medium">{{ row.name }}</span>
                </span>
            </template>
            <template #cell-locale="{ row }">{{
                localeLabel(row.locale)
            }}</template>
            <template #cell-role="{ row }">
                <StatusBadge :label="row.role_label" tone="info" />
            </template>
            <template #cell-active="{ row }">
                <StatusBadge
                    :label="row.active ? $t('Active') : $t('Inactive')"
                    :tone="row.active ? 'success' : 'neutral'"
                />
            </template>
            <template #cell-actions="{ row }">
                <div class="flex justify-end">
                    <ConfirmAction
                        v-if="row.active"
                        :action="UserController.sendAccess(row.id)"
                        :title="$t('Send access email?')"
                        :description="
                            $t(
                                ':name will receive a link to choose a new password.',
                                { name: row.name },
                            )
                        "
                        :confirm-label="$t('Send')"
                        :destructive="false"
                    >
                        <Button
                            variant="ghost"
                            size="icon"
                            :aria-label="$t('Send access email')"
                            :title="$t('Send access email')"
                        >
                            <Mail />
                        </Button>
                    </ConfirmAction>
                    <Button
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('Edit')"
                        @click="openForm(row)"
                    >
                        <Pencil />
                    </Button>
                </div>
            </template>

            <template #card="{ row }">
                <div
                    class="flex flex-wrap items-center gap-3 rounded-xl border bg-card p-4"
                    :class="{ 'opacity-70': !row.active }"
                >
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg text-sm font-semibold text-white"
                        :style="{ backgroundColor: row.color ?? '#475569' }"
                        aria-hidden="true"
                    >
                        {{ row.name.charAt(0) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ row.name }}</p>
                        <p class="truncate text-sm text-muted-foreground">
                            {{ row.email }} · {{ localeLabel(row.locale) }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <StatusBadge :label="row.role_label" tone="info" />
                        <StatusBadge
                            :label="row.active ? $t('Active') : $t('Inactive')"
                            :tone="row.active ? 'success' : 'neutral'"
                        />
                    </div>
                    <Button
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('Edit')"
                        @click="openForm(row)"
                    >
                        <Pencil />
                    </Button>
                </div>
            </template>
        </DataGrid>
    </PageContainer>

    <UserFormDialog
        :key="dialogKey"
        v-model:open="dialogOpen"
        :user="editing"
        :roles="roles"
        :locales="locales"
    />
</template>
