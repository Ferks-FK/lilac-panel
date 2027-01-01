<script setup lang="ts">
import { useId, useTemplateRef } from 'vue';

defineProps<{ label?: string; buttonClass: string }>();

const id = useId();
const menu = useTemplateRef('menu');
</script>

<template>
    <button
        type="button"
        :popovertarget="id"
        :aria-label="label"
        :class="buttonClass"
    >
        <slot name="button" />
    </button>
    <div :id="id" ref="menu" popover class="menu" @click="menu?.hidePopover()">
        <slot />
    </div>
</template>
