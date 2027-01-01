<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { locale } from '@/routes';

defineProps<{ linkClass: string }>();

const page = usePage();
const languages = { en: 'English', pt_BR: 'Português' };
</script>

<template>
    <a
        v-for="(name, code) in languages"
        :key="code"
        :href="locale(code).url"
        :lang="code.replace('_', '-')"
        :aria-current="page.props.locale === code ? 'true' : undefined"
        :class="linkClass"
        class="text-muted hover:text-ink aria-[current]:font-bold aria-[current]:text-ink"
    >
        {{ name }}
    </a>
</template>
