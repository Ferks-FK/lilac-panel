<script setup lang="ts">
import AccountForm from '@/components/AccountForm.vue';
import GuestLayout from '@/components/GuestLayout.vue';
import { useText } from '@/lib/text';
import { setup } from '@/routes';

const { t } = useText();
</script>

<template>
    <GuestLayout :title="t('Create the first account')">
        <h1 class="text-2xl font-bold">{{ t('Create the first account') }}</h1>
        <p class="mt-2 mb-6 text-muted">
            {{ t('It will be the owner of this panel.') }}
        </p>
        <AccountForm v-slot="{ busy }" :action="setup()">
            <button class="mt-1 button w-full" :disabled="busy">
                {{ t('Create account') }}
            </button>
        </AccountForm>
    </GuestLayout>
</template>
