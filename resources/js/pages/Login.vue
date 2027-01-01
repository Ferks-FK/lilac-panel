<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import AppField from '@/components/AppField.vue';
import GuestLayout from '@/components/GuestLayout.vue';
import { useText } from '@/lib/text';
import { password } from '@/routes/login';

const page = usePage();
const { t } = useText();
const form = useForm({ email: '', password: '' });

function login() {
    form.submit(password(), { onError: () => form.reset('password') });
}
</script>

<template>
    <GuestLayout :title="t('Log in')">
        <h1 class="text-2xl font-bold">{{ page.props.name }}</h1>
        <form class="mt-6 grid gap-4 text-left" @submit.prevent="login">
            <AppField
                v-model="form.email"
                :label="t('Email')"
                :error="form.errors.email"
                type="email"
                name="email"
                required
                autofocus
                autocomplete="username"
                @input="form.clearErrors()"
            />
            <AppField
                v-model="form.password"
                :label="t('Password')"
                :error="form.errors.password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                @input="form.clearErrors()"
            />
            <button class="mt-1 button w-full" :disabled="form.processing">
                {{ t('Log in') }}
            </button>
        </form>
    </GuestLayout>
</template>
