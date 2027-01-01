<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import LocaleSwitch from '@/components/LocaleSwitch.vue';
import { useText } from '@/lib/text';
import { steam } from '@/routes/login';

// Plain: without the login with Steam below.
defineProps<{ title: string; plain?: boolean }>();

const page = usePage();
const { t } = useText();
</script>

<template>
    <Head :title="title" />
    <div class="grid min-h-svh place-content-center gap-4 p-4">
        <main
            class="w-[min(24rem,calc(100vw-2rem))] rounded-lg border border-line bg-surface p-6 text-center sm:p-8"
        >
            <slot />
            <template v-if="!plain">
                <div class="my-5 flex items-center gap-3 text-sm text-muted">
                    <span class="grow border-t border-line" />
                    {{ t('or') }}
                    <span class="grow border-t border-line" />
                </div>
                <a :href="steam().url" class="button w-full button-quiet">
                    {{ t('Log in with Steam') }}
                </a>
                <p
                    v-if="page.props.errors.steam"
                    role="alert"
                    class="mt-3 text-sm text-danger"
                >
                    {{ page.props.errors.steam }}
                </p>
            </template>
        </main>
        <nav class="flex justify-center gap-2">
            <LocaleSwitch link-class="px-3 py-2" />
        </nav>
    </div>
</template>
