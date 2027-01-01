<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AppField from '@/components/AppField.vue';
import GuestLayout from '@/components/GuestLayout.vue';
import { useText } from '@/lib/text';
import { login } from '@/routes';
import { check } from '@/routes/login/code';

const { t } = useText();
const form = useForm({ code: '' });
</script>

<template>
    <GuestLayout :title="t('Login in two steps')" plain>
        <h1 class="text-2xl font-bold">{{ t('Login in two steps') }}</h1>
        <form
            class="mt-6 grid gap-4 text-left"
            @submit.prevent="
                form.submit(check(), { onError: () => form.reset() })
            "
        >
            <AppField
                v-model="form.code"
                :label="t('Code of the app')"
                :help="t('Or one of your reserve codes.')"
                :error="form.errors.code"
                name="code"
                required
                autofocus
                maxlength="20"
                autocomplete="one-time-code"
                @input="form.clearErrors()"
            />
            <button class="mt-1 button w-full" :disabled="form.processing">
                {{ t('Log in') }}
            </button>
            <Link :href="login().url" class="button w-full button-quiet">
                {{ t('Go back') }}
            </Link>
        </form>
    </GuestLayout>
</template>
