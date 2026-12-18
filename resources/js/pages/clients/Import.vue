<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { CircleAlert, FileSpreadsheet, RefreshCw, Upload } from '@lucide/vue';
import { computed } from 'vue';
import ClientImportController from '@/actions/App/Http/Controllers/Office/ClientImportController';
import FormField from '@/components/app/FormField.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import PageContainer from '@/components/app/PageContainer.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { trans } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index } from '@/routes/clients';
import { create } from '@/routes/clients/import';
import type { Option } from '@/types';

type Preview = {
    token: string;
    file_name: string;
    columns: string[];
    sample: string[][];
    rows: number;
    mapping: Record<string, number>;
    existing: number;
};

type ImportReport = {
    created: number;
    updated: number;
    unchanged: number;
    skipped: number;
    errors: { row: number; code: string; name: string; message: string }[];
};

const props = defineProps<{
    preview: Preview | null;
    fields: Option<string>[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Clients', href: index() },
            { title: 'Import from Factusol', href: create() },
        ],
    },
});

const page = usePage();
const report = computed(
    () => (page.flash as { importReport?: ImportReport }).importReport ?? null,
);

const upload = useForm(ClientImportController.store(), {
    file: null as File | null,
});

function chooseFile(event: Event) {
    upload.file = (event.target as HTMLInputElement).files?.[0] ?? null;
}

const mappingForm = useForm(
    ClientImportController.run(props.preview?.token ?? ''),
    {
        mapping: Object.fromEntries(
            props.fields.map((field) => [
                field.value,
                props.preview?.mapping[field.value] ?? null,
            ]),
        ) as Record<string, number | null>,
    },
);

const columnOptions = computed<Option<number>[]>(() =>
    (props.preview?.columns ?? []).map((label, column) => ({
        value: column,
        label: label || trans('Column :number', { number: column + 1 }),
    })),
);

const mappedColumns = computed(
    () =>
        new Set(
            Object.values(mappingForm.mapping).filter(
                (value): value is number => value !== null,
            ),
        ),
);

const fieldError = (field: string) =>
    (mappingForm.errors as Record<string, string | undefined>)[
        `mapping.${field}`
    ];
</script>

<template>
    <Head :title="$t('Import from Factusol')" />

    <PageContainer>
        <PageHeader
            :title="$t('Import from Factusol')"
            :description="
                $t(
                    'Creates new clients and updates the existing ones by their Factusol code. Clients not in the file are not touched.',
                )
            "
        />

        <section
            v-if="report"
            class="grid gap-4 rounded-xl border bg-card p-4 md:p-6"
            aria-live="polite"
        >
            <h2 class="font-semibold">{{ $t('Import report') }}</h2>
            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-lg border p-3">
                    <dt class="text-sm text-muted-foreground">
                        {{ $t('New') }}
                    </dt>
                    <dd class="text-2xl font-semibold">{{ report.created }}</dd>
                </div>
                <div class="rounded-lg border p-3">
                    <dt class="text-sm text-muted-foreground">
                        {{ $t('Updated') }}
                    </dt>
                    <dd class="text-2xl font-semibold">{{ report.updated }}</dd>
                </div>
                <div class="rounded-lg border p-3">
                    <dt class="text-sm text-muted-foreground">
                        {{ $t('No changes') }}
                    </dt>
                    <dd class="text-2xl font-semibold">
                        {{ report.unchanged }}
                    </dd>
                </div>
                <div class="rounded-lg border p-3">
                    <dt class="text-sm text-muted-foreground">
                        {{ $t('Rows without code (skipped)') }}
                    </dt>
                    <dd class="text-2xl font-semibold">{{ report.skipped }}</dd>
                </div>
            </dl>

            <div v-if="report.errors.length" class="grid gap-2">
                <h3
                    class="flex items-center gap-2 font-medium text-destructive"
                >
                    <CircleAlert class="size-4" aria-hidden="true" />
                    {{
                        $t(':count rows with errors were not imported', {
                            count: report.errors.length,
                        })
                    }}
                </h3>
                <div class="max-h-96 overflow-auto rounded-lg border">
                    <table class="w-full text-sm">
                        <thead class="sticky top-0 bg-muted">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium">
                                    {{ $t('Row') }}
                                </th>
                                <th class="px-3 py-2 text-left font-medium">
                                    {{ $t('Code') }}
                                </th>
                                <th class="px-3 py-2 text-left font-medium">
                                    {{ $t('Name') }}
                                </th>
                                <th class="px-3 py-2 text-left font-medium">
                                    {{ $t('Error') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="error in report.errors"
                                :key="error.row"
                                class="border-t"
                            >
                                <td class="px-3 py-2 tabular-nums">
                                    {{ error.row }}
                                </td>
                                <td class="px-3 py-2 font-mono text-xs">
                                    {{ error.code }}
                                </td>
                                <td class="px-3 py-2">{{ error.name }}</td>
                                <td class="px-3 py-2 text-destructive">
                                    {{ error.message }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <Button variant="outline" as-child>
                    <Link :href="index()">{{ $t('Go to clients') }}</Link>
                </Button>
            </div>
        </section>

        <form
            v-if="!preview"
            class="grid gap-4 rounded-xl border bg-card p-4 md:p-6"
            @submit.prevent="upload.submit({ forceFormData: true })"
        >
            <div class="flex items-start gap-4">
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                >
                    <FileSpreadsheet class="size-5" />
                </span>
                <div class="grid gap-1 text-sm">
                    <p class="font-medium">
                        {{ $t('1. Export the client list from Factusol') }}
                    </p>
                    <p class="text-muted-foreground">
                        {{
                            $t(
                                'As an Excel file (XLSX). The general data list and the extended contact list both work; you can import one after the other.',
                            )
                        }}
                    </p>
                </div>
            </div>

            <FormField
                :label="$t('2. Choose the file')"
                for="import-file"
                :error="upload.errors.file"
                required
            >
                <Input
                    id="import-file"
                    type="file"
                    accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                    :aria-invalid="!!upload.errors.file"
                    @change="chooseFile"
                />
            </FormField>

            <div>
                <Button
                    type="submit"
                    :disabled="!upload.file || upload.processing"
                >
                    <Spinner v-if="upload.processing" />
                    <Upload v-else />
                    {{ $t('Upload and preview') }}
                </Button>
            </div>
        </form>

        <form
            v-else
            class="grid gap-6"
            @submit.prevent="mappingForm.submit({ preserveScroll: true })"
        >
            <section class="grid gap-4 rounded-xl border bg-card p-4 md:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-semibold">{{ preview.file_name }}</h2>
                        <p class="text-sm text-muted-foreground">
                            {{
                                $t(
                                    ':rows rows found · :existing clients already have a Factusol code',
                                    {
                                        rows: preview.rows,
                                        existing: preview.existing,
                                    },
                                )
                            }}
                        </p>
                    </div>
                    <Button variant="outline" as-child>
                        <Link :href="create()">
                            <RefreshCw />
                            {{ $t('Choose another file') }}
                        </Link>
                    </Button>
                </div>

                <div>
                    <h3 class="font-medium">{{ $t('Columns') }}</h3>
                    <p class="text-sm text-muted-foreground">
                        {{
                            $t(
                                'Check which column fills each field. Empty cells never erase data already saved.',
                            )
                        }}
                    </p>
                </div>

                <p
                    v-if="mappingForm.errors.mapping"
                    class="text-sm text-destructive"
                    role="alert"
                >
                    {{ mappingForm.errors.mapping }}
                </p>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <FormField
                        v-for="field in fields"
                        :key="field.value"
                        :label="field.label"
                        :for="`map-${field.value}`"
                        :error="fieldError(field.value)"
                        :required="field.value === 'factusol_code'"
                    >
                        <NativeSelect
                            :id="`map-${field.value}`"
                            v-model="mappingForm.mapping[field.value]"
                            :options="columnOptions"
                            :placeholder="$t('Do not import')"
                        />
                    </FormField>
                </div>
            </section>

            <section class="grid gap-3">
                <h3 class="font-medium">{{ $t('First rows') }}</h3>
                <div class="overflow-auto rounded-xl border bg-card">
                    <table class="w-full text-sm">
                        <thead class="bg-muted">
                            <tr>
                                <th
                                    v-for="(
                                        column, columnIndex
                                    ) in preview.columns"
                                    :key="columnIndex"
                                    :class="
                                        cn(
                                            'px-3 py-2 text-left font-medium whitespace-nowrap',
                                            mappedColumns.has(columnIndex)
                                                ? 'text-foreground'
                                                : 'text-muted-foreground line-through',
                                        )
                                    "
                                >
                                    {{ column }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(row, rowIndex) in preview.sample"
                                :key="rowIndex"
                                class="border-t"
                            >
                                <td
                                    v-for="(cell, columnIndex) in row"
                                    :key="columnIndex"
                                    :class="
                                        cn(
                                            'max-w-64 truncate px-3 py-2',
                                            !mappedColumns.has(columnIndex) &&
                                                'text-muted-foreground',
                                        )
                                    "
                                >
                                    {{ cell }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <div
                class="sticky bottom-0 -mx-4 flex justify-end border-t bg-background/95 px-4 py-3 backdrop-blur md:static md:mx-0 md:border-0 md:bg-transparent md:p-0"
            >
                <Button
                    type="submit"
                    size="lg"
                    :disabled="mappingForm.processing"
                >
                    <Spinner v-if="mappingForm.processing" />
                    {{ $t('Import :rows rows', { rows: preview.rows }) }}
                </Button>
            </div>
        </form>
    </PageContainer>
</template>
