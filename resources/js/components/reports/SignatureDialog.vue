<script setup lang="ts">
import { Eraser } from '@lucide/vue';
import SignaturePad from 'signature_pad';
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import FormField from '@/components/app/FormField.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';

/**
 * The client signs with a finger on the technician's phone. On signing, the PDF is
 * stored and, if the box is ticked, emailed to the client.
 */
const props = defineProps<{
    clientEmail: string | null;
    errors: Record<string, string>;
    busy: boolean;
}>();

const open = defineModel<boolean>('open', { required: true });
const emit = defineEmits<{
    sign: [payload: Record<string, unknown>];
}>();

const canvas = ref<HTMLCanvasElement | null>(null);
const signedBy = ref('');
const sendEmail = ref(false);
const email = ref('');
const isEmpty = ref(true);
const localError = ref<string | null>(null);
let pad: SignaturePad | null = null;

/**
 * Match the canvas to its size on screen, so lines are sharp and not offset. The phone
 * keyboard also resizes the window: only a new width redraws, and the strokes are kept.
 */
let drawnWidth = 0;

function resize() {
    if (!canvas.value || !pad || canvas.value.offsetWidth === drawnWidth) {
        return;
    }

    const strokes = pad.toData();
    const ratio = Math.max(window.devicePixelRatio || 1, 1);
    drawnWidth = canvas.value.offsetWidth;
    canvas.value.width = canvas.value.offsetWidth * ratio;
    canvas.value.height = canvas.value.offsetHeight * ratio;
    canvas.value.getContext('2d')?.scale(ratio, ratio);
    pad.clear();
    pad.fromData(strokes);
    isEmpty.value = pad.isEmpty();
}

watch(open, async (isOpen) => {
    if (!isOpen) {
        pad?.off();
        pad = null;
        window.removeEventListener('resize', resize);

        return;
    }

    signedBy.value = '';
    sendEmail.value = !!props.clientEmail;
    email.value = props.clientEmail ?? '';
    localError.value = null;

    await nextTick();

    if (canvas.value) {
        drawnWidth = 0;
        pad = new SignaturePad(canvas.value, {
            backgroundColor: 'rgb(255, 255, 255)',
            penColor: 'rgb(15, 23, 42)',
        });
        pad.addEventListener('endStroke', () => {
            isEmpty.value = pad?.isEmpty() ?? true;
        });
        resize();
        window.addEventListener('resize', resize);
    }
});

onBeforeUnmount(() => window.removeEventListener('resize', resize));

function clear() {
    pad?.clear();
    isEmpty.value = true;
}

function sign() {
    if (!pad || pad.isEmpty()) {
        localError.value = 'The client has to sign.';

        return;
    }

    localError.value = null;
    emit('sign', {
        signature: pad.toDataURL('image/png'),
        signed_by: signedBy.value,
        send_email: sendEmail.value,
        email: sendEmail.value ? email.value : null,
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[95svh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ $t('Client signature') }}</DialogTitle>
                <DialogDescription>
                    {{
                        $t(
                            'Once signed, the report is locked. Only the office can reopen it.',
                        )
                    }}
                </DialogDescription>
            </DialogHeader>

            <form id="sign-form" class="grid gap-4" @submit.prevent="sign">
                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium">
                            {{ $t('Sign here') }}
                        </span>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            :disabled="isEmpty"
                            @click="clear"
                        >
                            <Eraser />
                            {{ $t('Clear') }}
                        </Button>
                    </div>
                    <canvas
                        ref="canvas"
                        class="h-48 w-full touch-none rounded-lg border-2 border-dashed bg-white"
                        :aria-label="$t('Signature area')"
                    />
                    <p
                        v-if="localError || errors.signature"
                        class="text-sm text-destructive"
                        role="alert"
                    >
                        {{ localError ? $t(localError) : errors.signature }}
                    </p>
                </div>

                <FormField
                    :label="$t('Name of the person signing')"
                    for="signed-by"
                    :error="errors.signed_by"
                    required
                >
                    <Input
                        id="signed-by"
                        v-model="signedBy"
                        required
                        maxlength="120"
                        autocomplete="name"
                        :aria-invalid="!!errors.signed_by"
                    />
                </FormField>

                <label
                    for="send-email"
                    class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border px-3 py-2 text-sm font-medium has-[[data-state=checked]]:border-primary has-[[data-state=checked]]:bg-primary/5"
                >
                    <Checkbox
                        id="send-email"
                        v-model="sendEmail"
                        class="size-5"
                    />
                    {{ $t('Email the report to the client') }}
                </label>
                <FormField
                    v-if="sendEmail"
                    :label="$t('Email')"
                    for="sign-email"
                    :error="errors.email"
                    required
                >
                    <Input
                        id="sign-email"
                        v-model="email"
                        type="email"
                        inputmode="email"
                        required
                        :aria-invalid="!!errors.email"
                    />
                </FormField>
            </form>

            <DialogFooter>
                <Button variant="outline" @click="open = false">
                    {{ $t('Cancel') }}
                </Button>
                <Button
                    type="submit"
                    form="sign-form"
                    size="lg"
                    :disabled="busy"
                >
                    <Spinner v-if="busy" />
                    {{ $t('Sign and close the report') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
