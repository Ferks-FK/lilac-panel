<script setup lang="ts">
import { useId } from 'vue';
import { useText } from '@/lib/text';

// Without a form it has no save button.
defineProps<{
    title: string;
    help: string;
    form?: {
        isDirty: boolean;
        processing: boolean;
        recentlySuccessful: boolean;
    };
}>();
defineEmits<{ save: [] }>();

const { t } = useText();
const id = useId();
</script>

<template>
    <form
        class="grid items-start gap-3 lg:grid-cols-[18rem_minmax(0,40rem)] lg:gap-8"
        :aria-labelledby="id"
        @submit.prevent="$emit('save')"
    >
        <div>
            <h3 :id="id" class="font-bold">{{ title }}</h3>
            <p class="mt-1 text-muted">{{ help }}</p>
        </div>
        <div class="rounded-lg border border-line bg-surface">
            <slot />
            <div
                v-if="form"
                class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-line px-4 py-3 lg:px-5"
            >
                <button
                    class="button"
                    :class="{ 'button-quiet': !form.isDirty }"
                    :disabled="form.processing"
                >
                    {{ t('Save') }}
                </button>
                <p role="status" class="text-good">
                    {{ form.recentlySuccessful ? t('Saved.') : '' }}
                </p>
            </div>
        </div>
    </form>
</template>
