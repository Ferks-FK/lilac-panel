<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLayout from '@/components/AppLayout.vue';
import { useCheats } from '@/lib/cheats';
import { useText } from '@/lib/text';
import { update } from '@/routes/settings';

const props = defineProps<{
    received: Record<string, number>;
    hidden: string[];
}>();

const { t, number } = useText();
const { cheatCodes, cheatName } = useCheats();

// A newer plugin can send cheats that this panel does not know.
const codes = computed(() => [
    ...new Set([
        ...cheatCodes,
        ...Object.keys(props.received),
        ...props.hidden,
    ]),
]);
const form = useForm({
    shown: codes.value.filter((code) => !props.hidden.includes(code)),
});

function save() {
    form.transform(({ shown }) => ({
        hidden_cheats: codes.value.filter((code) => !shown.includes(code)),
    })).put(update().url, { preserveScroll: true });
}
</script>

<template>
    <AppLayout :title="t('Settings')">
        <form
            class="grid items-start gap-4 lg:grid-cols-[18rem_minmax(0,40rem)] lg:gap-8"
            @submit.prevent="save"
        >
            <div>
                <h2 id="cheats" class="text-lg font-bold">
                    {{ t('Detections you see') }}
                </h2>
                <p id="cheats-help" class="mt-1 text-muted">
                    {{
                        t(
                            'What you turn off leaves your dashboard and your list. It is still saved, the other administrators still see it, and the cheat filter still finds it.',
                        )
                    }}
                </p>
            </div>
            <div class="rounded-lg border border-line bg-surface">
                <ul
                    role="group"
                    aria-labelledby="cheats"
                    aria-describedby="cheats-help"
                    class="divide-y divide-line"
                >
                    <li v-for="code in codes" :key="code">
                        <label
                            class="flex min-h-12 cursor-pointer items-center gap-3 px-4 py-2 hover:bg-page lg:px-5"
                        >
                            <input
                                v-model="form.shown"
                                type="checkbox"
                                :value="code"
                                class="size-5 shrink-0 accent-accent"
                            />
                            <span class="grow wrap-anywhere">{{
                                cheatName(code)
                            }}</span>
                            <span class="shrink-0 text-sm text-muted">{{
                                t('Received: :count', {
                                    count: number(received[code] ?? 0),
                                })
                            }}</span>
                        </label>
                    </li>
                </ul>
                <div
                    class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-line px-4 py-3 lg:px-5"
                >
                    <button class="button" :disabled="form.processing">
                        {{ t('Save') }}
                    </button>
                    <p role="status" class="text-good">
                        {{ form.recentlySuccessful ? t('Saved.') : '' }}
                    </p>
                    <p v-if="form.hasErrors" role="alert" class="text-danger">
                        {{ Object.values(form.errors)[0] }}
                    </p>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
