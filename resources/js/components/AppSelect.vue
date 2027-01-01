<script setup lang="ts" generic="T extends string | number | null">
import { useId } from 'vue';

defineProps<{
    label: string;
    options: { value: T; text: string }[];
    error?: string;
}>();

const model = defineModel<T>({ required: true });
const id = useId();
</script>

<template>
    <div>
        <label :for="id" class="font-bold">{{ label }}</label>
        <select
            :id="id"
            v-model="model"
            :aria-invalid="!!error"
            :aria-describedby="error ? `${id}-help` : undefined"
            class="mt-1 input"
        >
            <option
                v-for="option in options"
                :key="String(option.value)"
                :value="option.value"
            >
                {{ option.text }}
            </option>
        </select>
        <p v-if="error" :id="`${id}-help`" class="mt-1 text-sm text-danger">
            {{ error }}
        </p>
    </div>
</template>
