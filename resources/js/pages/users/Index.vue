<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Mail, Pencil, Plus, Users } from '@lucide/vue';
import { computed, ref } from 'vue';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import ConfirmAction from '@/components/app/ConfirmAction.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import ResourcePagination from '@/components/app/ResourcePagination.vue';
import SearchInput from '@/components/app/SearchInput.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/composables/useFilters';
import { trans } from '@/lib/i18n';
import { index } from '@/routes/users';
import type { Option, Paginated, StaffUser } from '@/types';
import UserFormDialog from './UserFormDialog.vue';

const props = defineProps<{
    users: Paginated<StaffUser>;
    filters: { search: string; role: string; status: string };
    roles: Option<string>[];
    locales: Option<string>[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Users', href: index() }],
    },
});

const filters = useFilters({ ...props.filters });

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

    <PageContainer>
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

        <EmptyState
            v-if="users.data.length === 0"
            :icon="Users"
            :title="$t('No results found.')"
        />

        <ul v-else class="divide-y rounded-xl border bg-card">
            <li
                v-for="user in users.data"
                :key="user.id"
                class="flex flex-wrap items-center gap-3 p-4"
                :class="{ 'opacity-70': !user.active }"
            >
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg text-sm font-semibold text-white"
                    :style="{ backgroundColor: user.color ?? '#475569' }"
                    aria-hidden="true"
                >
                    {{ user.name.charAt(0) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">{{ user.name }}</p>
                    <p class="truncate text-sm text-muted-foreground">
                        {{ user.email }} · {{ localeLabel(user.locale) }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <StatusBadge :label="user.role_label" tone="info" />
                    <StatusBadge
                        :label="user.active ? $t('Active') : $t('Inactive')"
                        :tone="user.active ? 'success' : 'neutral'"
                    />
                </div>
                <div class="flex items-center">
                    <ConfirmAction
                        v-if="user.active"
                        :action="UserController.sendAccess(user.id)"
                        :title="$t('Send access email?')"
                        :description="
                            $t(
                                ':name will receive a link to choose a new password.',
                                { name: user.name },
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
                        @click="openForm(user)"
                    >
                        <Pencil />
                    </Button>
                </div>
            </li>
        </ul>

        <ResourcePagination :paginator="users" />
    </PageContainer>

    <UserFormDialog
        :key="dialogKey"
        v-model:open="dialogOpen"
        :user="editing"
        :roles="roles"
        :locales="locales"
    />
</template>
