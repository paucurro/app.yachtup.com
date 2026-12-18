<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import PageContainer from '@/components/app/PageContainer.vue';
import CalendarBoard from '@/components/calendar/CalendarBoard.vue';
import CalendarToolbar from '@/components/calendar/CalendarToolbar.vue';
import QuickAssignDialog from '@/components/planning/QuickAssignDialog.vue';
import { index } from '@/routes/calendar';
import { show as showWorkOrder } from '@/routes/work-orders';
import type {
    BoardAssignment,
    CalendarBoardData,
    CalendarViewValue,
    Option,
    TechnicianOption,
} from '@/types';

const props = defineProps<{
    board: CalendarBoardData;
    views: Option<string>[];
    technicians: TechnicianOption[];
    can: { plan: boolean; force: boolean };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Calendar', href: index() }],
    },
});

function navigate(view: CalendarViewValue, date: string) {
    router.get(
        index.url(),
        { view, date },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

// On a phone, open on today's single day unless a view was asked for.
onMounted(() => {
    const params = new URLSearchParams(window.location.search);

    if (
        !params.has('view') &&
        window.matchMedia('(max-width: 767px)').matches
    ) {
        navigate('day', props.board.period.date);
    }
});

const page = usePage();

function assignmentHref(assignment: BoardAssignment): string | null {
    return page.props.auth.user?.role === 'tecnico'
        ? null
        : showWorkOrder.url(assignment.work_order_id);
}

const planning = ref<{ userId: number; userName: string; date: string } | null>(
    null,
);
const planOpen = ref(false);

function plan(userId: number, date: string) {
    planning.value = {
        userId,
        userName:
            props.board.rows.find((row) => row.user.id === userId)?.user.name ??
            '',
        date,
    };
    planOpen.value = true;
}
</script>

<template>
    <Head :title="$t('Calendar')" />

    <PageContainer width="full" fill>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="sr-only">{{ $t('Calendar') }}</h1>
            <CalendarToolbar
                :period="board.period"
                :views="views"
                @navigate="navigate"
            />
            <p v-if="!can.plan" class="text-sm text-muted-foreground">
                {{ $t('Read only') }}
            </p>
        </div>

        <CalendarBoard
            :board="board"
            :can-plan="can.plan"
            :assignment-href="assignmentHref"
            @plan="plan"
        />
    </PageContainer>

    <QuickAssignDialog
        v-if="planning"
        :key="`${planning.userId}-${planning.date}`"
        v-model:open="planOpen"
        :user-id="planning.userId"
        :user-name="planning.userName"
        :date="planning.date"
        :can-force="can.force"
    />
</template>
