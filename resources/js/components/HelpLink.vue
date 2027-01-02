<script setup lang="ts">
import { useText } from '@/lib/text';
import { types } from '@/routes/detections';

// Code: of a cheat or a sign, each one has its place in the page.
defineProps<{ code: string; name: string }>();

const { t } = useText();
</script>

<template>
    <!-- In a new tab, the detection stays open to compare. -->
    <a
        :href="`${types().url}#${code}`"
        target="_blank"
        rel="noopener"
        :aria-label="t('What is :name?', { name })"
        :title="t('What is :name?', { name })"
        class="inline-grid size-6 shrink-0 place-items-center rounded-full border border-control text-sm text-muted hover:border-accent hover:text-accent pointer-coarse:size-8"
        >?</a
    >
</template>
