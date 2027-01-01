<script setup lang="ts">
import { ref } from 'vue';
import AppModal from '@/components/AppModal.vue';
import { useText } from '@/lib/text';

type Question = {
    title: string;
    text: string;
    confirm: string;
    action: () => void;
};

const { t } = useText();
const open = ref(false);
const question = ref<Question>();

defineExpose({
    ask(next: Question) {
        question.value = next;
        open.value = true;
    },
});

function confirm() {
    open.value = false;
    question.value?.action();
}
</script>

<template>
    <AppModal :open="open" :title="question?.title ?? ''" @close="open = false">
        <p class="mt-2 text-muted">{{ question?.text }}</p>
        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <button
                type="button"
                class="button button-quiet"
                autofocus
                @click="open = false"
            >
                {{ t('Go back') }}
            </button>
            <button type="button" class="button button-danger" @click="confirm">
                {{ question?.confirm }}
            </button>
        </div>
    </AppModal>
</template>
