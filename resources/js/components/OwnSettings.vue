<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import AppSelect from '@/components/AppSelect.vue';
import SettingsBlock from '@/components/SettingsBlock.vue';
import { useCheats } from '@/lib/cheats';
import { useText } from '@/lib/text';
import { review as saveReview, update } from '@/routes/settings';

const props = defineProps<{
    codes: string[];
    received: Record<string, number>;
    hidden: string[];
    review: { review_days: number; review_min: number };
}>();

const { t, number } = useText();
const { cheatName } = useCheats();

const cheats = useForm({
    shown: props.codes.filter((code) => !props.hidden.includes(code)),
});
const review = useForm({ ...props.review });

function saveCheats() {
    cheats
        .transform(({ shown }) => ({
            hidden_cheats: props.codes.filter((code) => !shown.includes(code)),
        }))
        .put(update().url, { preserveScroll: true });
}
</script>

<template>
    <SettingsBlock
        :title="t('Detections you see')"
        :help="
            t(
                'What you turn off leaves your dashboard and your list. It is still saved, the other administrators still see it, and the cheat filter still finds it.',
            )
        "
        :form="cheats"
        @save="saveCheats"
    >
        <ul
            role="group"
            :aria-label="t('Detections you see')"
            class="divide-y divide-line"
        >
            <li v-for="code in codes" :key="code">
                <label
                    class="flex min-h-12 cursor-pointer items-center gap-3 px-4 py-2 hover:bg-page lg:px-5"
                >
                    <input
                        v-model="cheats.shown"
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
        <p
            v-if="cheats.hasErrors"
            role="alert"
            class="px-4 py-3 text-danger lg:px-5"
        >
            {{ Object.values(cheats.errors)[0] }}
        </p>
    </SettingsBlock>

    <SettingsBlock
        :title="t('To review')"
        :help="t('Who shows up in this list of your dashboard.')"
        :form="review"
        @save="
            review.submit(saveReview(), {
                preserveScroll: true,
            })
        "
    >
        <div class="grid gap-4 p-4 sm:grid-cols-2 lg:p-5">
            <AppSelect
                v-model="review.review_days"
                :label="t('Detected in the last')"
                :error="review.errors.review_days"
                :options="
                    [3, 7, 14, 30, 90].map((value) => ({
                        value,
                        text: t(':count days', { count: value }),
                    }))
                "
            />
            <AppSelect
                v-model="review.review_min"
                :label="t('Detections, at least')"
                :error="review.errors.review_min"
                :options="
                    [1, 2, 3, 5, 10].map((value) => ({
                        value,
                        text: String(value),
                    }))
                "
            />
        </div>
    </SettingsBlock>
</template>
