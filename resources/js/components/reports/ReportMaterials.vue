<script setup lang="ts">
import { Plus, X } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { formatNumber } from '@/lib/i18n';

export type PlannedLine = {
    work_order_material_id: number;
    description: string;
    planned: number;
    used: boolean;
    quantity: number | string;
};

export type NewLine = {
    key: string;
    quantity: number | string;
    description: string;
};

/**
 * Materials used: the planned ones are ticked (with the quantity really used) and
 * new ones are added, ten at most.
 */
const props = defineProps<{
    disabled: boolean;
    max: number;
}>();

const planned = defineModel<PlannedLine[]>('planned', { required: true });
const added = defineModel<NewLine[]>('added', { required: true });

function addLine() {
    if (added.value.length < props.max) {
        added.value.push({
            key: crypto.randomUUID(),
            quantity: 1,
            description: '',
        });
    }
}
</script>

<template>
    <section
        class="grid gap-4 rounded-xl border bg-card p-4 md:p-6"
        aria-labelledby="materials-heading"
    >
        <h2 id="materials-heading" class="font-semibold">
            {{ $t('Materials used') }}
        </h2>

        <div v-if="planned.length" class="grid gap-2">
            <h3 class="text-sm font-medium text-muted-foreground">
                {{ $t('Planned materials') }}
            </h3>
            <ul class="grid gap-2">
                <li
                    v-for="(line, index) in planned"
                    :key="line.work_order_material_id"
                    class="flex items-center gap-3 rounded-lg border px-3 py-2 has-[[data-state=checked]]:border-primary has-[[data-state=checked]]:bg-primary/5"
                >
                    <Checkbox
                        :id="`planned-${line.work_order_material_id}`"
                        v-model="line.used"
                        class="size-5"
                        :disabled="disabled"
                    />
                    <label
                        :for="`planned-${line.work_order_material_id}`"
                        class="min-w-0 flex-1 cursor-pointer text-sm"
                    >
                        <span class="font-medium">{{ line.description }}</span>
                        <span class="block text-xs text-muted-foreground">
                            {{
                                $t('Planned: :quantity', {
                                    quantity: formatNumber(line.planned),
                                })
                            }}
                        </span>
                    </label>
                    <Input
                        v-if="line.used"
                        v-model="planned[index].quantity"
                        type="number"
                        inputmode="decimal"
                        min="0.01"
                        step="any"
                        class="w-24"
                        :aria-label="
                            $t('Quantity used of :name', {
                                name: line.description,
                            })
                        "
                        :disabled="disabled"
                    />
                </li>
            </ul>
        </div>

        <div class="grid gap-2">
            <h3
                v-if="planned.length"
                class="text-sm font-medium text-muted-foreground"
            >
                {{ $t('Other materials') }}
            </h3>
            <ul v-if="added.length" class="grid gap-2">
                <li
                    v-for="(line, index) in added"
                    :key="line.key"
                    class="grid grid-cols-[5.5rem_1fr_auto] items-center gap-2"
                >
                    <Input
                        v-model="line.quantity"
                        type="number"
                        inputmode="decimal"
                        min="0.01"
                        step="any"
                        :aria-label="$t('Quantity')"
                        :disabled="disabled"
                    />
                    <Input
                        v-model="line.description"
                        maxlength="255"
                        :placeholder="$t('Description')"
                        :aria-label="$t('Description')"
                        :disabled="disabled"
                    />
                    <Button
                        v-if="!disabled"
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('Remove line')"
                        @click="added.splice(index, 1)"
                    >
                        <X />
                    </Button>
                </li>
            </ul>
            <p v-else-if="disabled" class="text-sm text-muted-foreground">—</p>
            <div v-if="!disabled">
                <Button
                    variant="outline"
                    :disabled="added.length >= max"
                    @click="addLine"
                >
                    <Plus />
                    {{ $t('Add material') }}
                </Button>
            </div>
        </div>
    </section>
</template>
