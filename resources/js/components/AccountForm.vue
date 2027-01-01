<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import AppField from '@/components/AppField.vue';
import { useText } from '@/lib/text';
import type { RouteDefinition } from '@/wayfinder';

// User: the account to change. Extra: what else goes with the account.
const props = defineProps<{
    action: RouteDefinition<'post'> | RouteDefinition<'put'>;
    user?: {
        name: string;
        email: string | null;
        steam_id: string | null;
        has_password: boolean;
    };
    extra?: Record<string, string>;
}>();
const emit = defineEmits<{ saved: [] }>();

const { t } = useText();
const form = useForm({
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    password: '',
    steam_id: props.user?.steam_id ?? '',
});

function save() {
    form.transform((data) => ({ ...data, ...props.extra })).submit(
        props.action,
        { preserveScroll: true, onSuccess: () => emit('saved') },
    );
}
</script>

<template>
    <form class="grid gap-4 text-left" @submit.prevent="save">
        <AppField
            v-model="form.name"
            :label="t('Name')"
            :error="form.errors.name"
            name="name"
            required
            autofocus
            maxlength="100"
            autocomplete="off"
            @input="form.clearErrors('name')"
        />
        <AppField
            v-model="form.email"
            :label="t('Email')"
            :error="form.errors.email"
            type="email"
            name="email"
            :required="!user || user.has_password"
            maxlength="255"
            autocomplete="off"
            @input="form.clearErrors('email')"
        />
        <AppField
            v-model="form.password"
            :label="user ? t('New password') : t('Password')"
            :help="
                user?.has_password
                    ? t('At least 10 characters. Empty keeps the current one.')
                    : t('At least 10 characters.')
            "
            :error="form.errors.password"
            type="password"
            name="password"
            :required="!user"
            minlength="10"
            maxlength="72"
            autocomplete="new-password"
            @input="form.clearErrors('password')"
        />
        <AppField
            v-model="form.steam_id"
            :label="t('SteamID64 (optional)')"
            :help="t('To also log in with Steam. It starts with 76561.')"
            :error="form.errors.steam_id"
            name="steam_id"
            inputmode="numeric"
            maxlength="17"
            autocomplete="off"
            @input="form.clearErrors('steam_id')"
        />
        <slot :busy="form.processing" />
    </form>
</template>
