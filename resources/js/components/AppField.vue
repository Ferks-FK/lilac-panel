<script setup lang="ts">
import { ref, useId } from 'vue';
import { useText } from '@/lib/text';

// The other attributes go to the input.
defineOptions({ inheritAttrs: false });
defineProps<{
    label: string;
    type?: string;
    help?: string;
    error?: string;
}>();

const model = defineModel<string>({ required: true });
const { t } = useText();
const id = useId();
const visible = ref(false);
</script>

<template>
    <div>
        <label :for="id" class="font-bold">{{ label }}</label>
        <div class="relative mt-1">
            <input
                :id="id"
                v-model="model"
                v-bind="$attrs"
                :type="visible ? 'text' : type"
                :aria-invalid="!!error"
                :aria-describedby="error || help ? `${id}-help` : undefined"
                class="input"
                :class="{ 'pr-24': type === 'password' }"
            />
            <button
                v-if="type === 'password'"
                type="button"
                class="absolute inset-y-0 right-0 rounded-md px-3 text-sm text-muted hover:text-ink"
                :aria-label="visible ? t('Hide password') : t('Show password')"
                @click="visible = !visible"
            >
                {{ visible ? t('Hide') : t('Show') }}
            </button>
        </div>
        <p
            v-if="error || help"
            :id="`${id}-help`"
            class="mt-1 text-sm"
            :class="error ? 'text-danger' : 'text-muted'"
        >
            {{ error || help }}
        </p>
    </div>
</template>
