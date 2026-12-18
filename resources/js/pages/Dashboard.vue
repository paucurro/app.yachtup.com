<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ChevronRight, Inbox } from '@lucide/vue';
import { computed } from 'vue';
import AssignmentCard from '@/components/my-jobs/AssignmentCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { useNavigation } from '@/composables/useNavigation';
import { navIcon } from '@/lib/navIcons';
import { dashboard } from '@/routes';
import { index as myJobs } from '@/routes/my-jobs';
import type { MyAssignment } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Home',
                href: dashboard(),
            },
        ],
    },
});

defineProps<{
    todayJobs: { data: MyAssignment[] } | null;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);
const { groups } = useNavigation();

const sections = computed(() =>
    groups.value
        .flatMap((group) => group.items)
        .filter((item) => item.key !== 'dashboard'),
);
</script>

<template>
    <Head :title="$t('Home')" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <header class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('Hello, :name', { name: user?.name ?? '' }) }}
            </h1>
            <StatusBadge v-if="user" :label="user.role_label" tone="info" />
        </header>

        <section
            v-if="todayJobs"
            class="grid gap-3"
            aria-labelledby="today-jobs-heading"
        >
            <div class="flex items-center justify-between gap-3">
                <h2 id="today-jobs-heading" class="text-lg font-semibold">
                    {{ $t("Today's jobs") }}
                </h2>
                <Link
                    :href="myJobs()"
                    class="text-sm font-medium text-primary underline-offset-4 hover:underline"
                >
                    {{ $t('All my jobs') }}
                </Link>
            </div>
            <AssignmentCard
                v-for="assignment in todayJobs.data"
                :key="assignment.id"
                :assignment="assignment"
            />
            <div
                v-if="!todayJobs.data.length"
                class="flex flex-col items-center gap-3 rounded-xl border border-dashed p-8 text-center"
            >
                <Inbox
                    class="size-10 text-muted-foreground"
                    aria-hidden="true"
                />
                <p class="max-w-sm text-sm text-muted-foreground">
                    {{
                        $t(
                            'Jobs assigned to you by the office will appear here.',
                        )
                    }}
                </p>
            </div>
        </section>

        <section :aria-label="$t('Sections')">
            <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <li v-for="item in sections" :key="item.key">
                    <Link
                        :href="item.href"
                        class="flex min-h-16 items-center gap-4 rounded-xl border bg-card p-4 transition-colors hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                        >
                            <component
                                :is="navIcon(item.icon)"
                                class="size-5"
                            />
                        </span>
                        <span class="flex-1 font-medium">{{ item.title }}</span>
                        <ChevronRight
                            class="size-5 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </Link>
                </li>
            </ul>
        </section>
    </div>
</template>
