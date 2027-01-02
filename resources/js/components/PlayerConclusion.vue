<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppModal from '@/components/AppModal.vue';
import AppSelect from '@/components/AppSelect.vue';
import AppTime from '@/components/AppTime.vue';
import { useText } from '@/lib/text';
import { conclude } from '@/routes/players';
import type { Conclusion } from '@/types/events';

const props = defineProps<{
    player: {
        name: string | null;
        steam_id: string;
        last_event_id: number;
        conclusion: Conclusion | null;
    };
}>();

const { t } = useText();
const editing = ref(false);
const form = useForm({ verdict: '', note: '' });

const verdicts = (): Record<string, string> => ({
    confirmed: t('Confirmed'),
    inconclusive: t('Inconclusive'),
    false_positive: t('False positive'),
});

function edit() {
    // A click outside closes the window too, what was typed is still there.
    if (!form.isDirty) {
        form.defaults({
            verdict: props.player.conclusion?.verdict ?? '',
            note: props.player.conclusion?.note ?? '',
        }).reset();
    }

    editing.value = true;
}

function cancel() {
    form.reset().clearErrors();
    editing.value = false;
}

function save() {
    const { last_event_id } = props.player;

    form.transform((data) => ({ ...data, last_event_id })).submit(
        conclude(props.player.steam_id),
        {
            preserveScroll: true,
            onSuccess: () => (editing.value = false),
        },
    );
}
</script>

<template>
    <section class="rounded-lg border border-line bg-surface">
        <div
            class="flex items-center justify-between gap-4 border-b border-line px-4 py-3 lg:px-5"
        >
            <h2 class="text-lg font-bold">{{ t('Conclusion') }}</h2>
            <button
                type="button"
                class="text-accent underline underline-offset-4"
                @click="edit"
            >
                {{ player.conclusion ? t('Change') : t('Write') }}
            </button>
        </div>
        <div v-if="player.conclusion" class="px-4 py-3 lg:px-5">
            <p class="font-bold">
                {{
                    verdicts()[player.conclusion.verdict] ??
                    player.conclusion.verdict
                }}
            </p>
            <p
                v-if="player.conclusion.note"
                class="mt-1 wrap-anywhere whitespace-pre-line"
            >
                {{ player.conclusion.note }}
            </p>
            <p class="mt-1 text-sm wrap-anywhere text-muted">
                {{ player.conclusion.by }} ·
                <AppTime :value="player.conclusion.at" />
            </p>
        </div>
        <p v-else class="px-4 py-3 text-sm text-muted lg:px-5">
            {{ t('Nobody wrote a conclusion about this player yet.') }}
        </p>

        <AppModal
            :open="editing"
            :title="
                t('Conclusion about :name', {
                    name: player.name ?? player.steam_id,
                })
            "
            @close="editing = false"
        >
            <p class="mt-2 mb-4 text-muted">
                {{
                    t(
                        'It takes the player out of "To review" until a new detection. It does not ban or unban.',
                    )
                }}
            </p>
            <form class="grid gap-4" @submit.prevent="save">
                <AppSelect
                    v-model="form.verdict"
                    :label="t('Conclusion')"
                    :error="form.errors.verdict"
                    :options="[
                        { value: '', text: t('No conclusion') },
                        ...Object.entries(verdicts()).map(([value, text]) => ({
                            value,
                            text,
                        })),
                    ]"
                    @change="form.clearErrors('verdict')"
                />
                <div>
                    <label for="note" class="font-bold">{{
                        t('Note (optional)')
                    }}</label>
                    <textarea
                        id="note"
                        v-model="form.note"
                        rows="4"
                        maxlength="500"
                        :aria-invalid="!!form.errors.note"
                        aria-describedby="note-help"
                        class="mt-1 input py-2"
                        @input="form.clearErrors()"
                    />
                    <p
                        id="note-help"
                        class="text-sm"
                        :class="form.errors.note ? 'text-danger' : 'text-muted'"
                    >
                        {{
                            form.errors.note ??
                            t('What you saw in the demo, for the next person.')
                        }}
                    </p>
                </div>
                <div class="mt-2 flex flex-wrap justify-end gap-3">
                    <button
                        type="button"
                        class="button button-quiet"
                        @click="cancel"
                    >
                        {{ t('Go back') }}
                    </button>
                    <button class="button" :disabled="form.processing">
                        {{ t('Save') }}
                    </button>
                </div>
            </form>
        </AppModal>
    </section>
</template>
