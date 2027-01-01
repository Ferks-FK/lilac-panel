<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useCheats } from '@/lib/cheats';
import { useText } from '@/lib/text';
import { edit as settings } from '@/routes/settings';

defineProps<{ cheats: string[] }>();

const { t } = useText();
const { cheatName } = useCheats();
</script>

<template>
    <p v-if="cheats.length" class="text-sm wrap-anywhere text-muted">
        {{
            t('Hidden by your settings: :cheats.', {
                cheats: cheats.map(cheatName).join(', '),
            })
        }}
        <Link
            :href="settings().url"
            class="text-accent underline underline-offset-4"
            >{{ t('Change') }}</Link
        >
    </p>
</template>
