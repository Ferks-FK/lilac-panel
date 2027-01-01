<script setup lang="ts">
import { computed } from 'vue';
import AppLayout from '@/components/AppLayout.vue';
import OwnSettings from '@/components/OwnSettings.vue';
import PanelSettingsBlocks from '@/components/PanelSettings.vue';
import { useCheats } from '@/lib/cheats';
import { useText } from '@/lib/text';
import type { PanelSettings } from '@/types/settings';

const props = defineProps<{
    received: Record<string, number>;
    hidden: string[];
    review: { review_days: number; review_min: number };
    panel: PanelSettings | null;
}>();

const { t } = useText();
const { cheatCodes } = useCheats();

// A newer plugin can send cheats that this panel does not know.
const codes = computed(() => [
    ...new Set([
        ...cheatCodes,
        ...Object.keys(props.received),
        ...props.hidden,
    ]),
]);
</script>

<template>
    <AppLayout :title="t('Settings')">
        <section class="grid gap-8">
            <h2 class="text-lg font-bold">{{ t('Only for you') }}</h2>
            <OwnSettings
                :codes="codes"
                :received="received"
                :hidden="hidden"
                :review="review"
            />
        </section>
        <section
            v-if="panel"
            class="mt-10 grid gap-8 border-t border-line pt-8"
        >
            <div>
                <h2 class="text-lg font-bold">
                    {{ t('For the whole panel') }}
                </h2>
                <p class="text-muted">
                    {{ t('Only the owner sees and changes this part.') }}
                </p>
            </div>
            <PanelSettingsBlocks :panel="panel" />
        </section>
    </AppLayout>
</template>
