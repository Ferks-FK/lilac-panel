<script setup lang="ts">
import { useText } from '@/lib/text';

defineProps<{ value: string | null }>();

const { t, ago, dateTime } = useText();
</script>

<template>
    <time v-if="value" :datetime="value" :title="dateTime(value)">{{
        ago(value)
    }}</time>
    <span v-else>{{ t('Never') }}</span>
</template>
