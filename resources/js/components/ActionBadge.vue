<script setup lang="ts">
import { useCheats } from '@/lib/cheats';

defineProps<{ action: string }>();

const { actionName } = useCheats();
</script>

<template>
    <span
        class="rounded-md border px-2 py-0.5 text-sm font-normal whitespace-nowrap"
        :class="
            ['banned', 'kicked'].includes(action)
                ? 'border-danger/40 text-danger'
                : 'border-line text-muted'
        "
        >{{ actionName(action) }}</span
    >
</template>
