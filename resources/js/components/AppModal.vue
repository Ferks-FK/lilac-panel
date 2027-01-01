<script setup lang="ts">
import { onMounted, useId, useTemplateRef, watch } from 'vue';

// Locked: only its own button closes it, for what is shown once.
const props = defineProps<{ open: boolean; title: string; locked?: boolean }>();
const emit = defineEmits<{ close: [] }>();

const id = useId();
const dialog = useTemplateRef('dialog');

function sync() {
    if (props.open) {
        dialog.value?.showModal();
    } else {
        dialog.value?.close();
    }
}

/** The browser tells it late, the window can be open again with something else. */
function closed() {
    if (!dialog.value?.open) {
        emit('close');
    }
}

onMounted(sync);
watch(() => props.open, sync, { flush: 'post' });
</script>

<template>
    <dialog
        ref="dialog"
        :aria-labelledby="id"
        :closedby="locked ? 'none' : 'any'"
        class="m-auto w-[min(32rem,calc(100vw-2rem))] rounded-lg border border-line bg-surface text-ink backdrop:bg-black/50"
        @cancel="locked && $event.preventDefault()"
        @close="closed"
    >
        <div class="p-6">
            <h2 :id="id" class="text-xl font-bold wrap-anywhere">
                {{ title }}
            </h2>
            <slot />
        </div>
    </dialog>
</template>
