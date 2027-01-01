<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import AppField from '@/components/AppField.vue';
import AppLayout from '@/components/AppLayout.vue';
import AppModal from '@/components/AppModal.vue';
import SettingsBlock from '@/components/SettingsBlock.vue';
import { useText } from '@/lib/text';
import { update } from '@/routes/account';
import { cancel, confirm, start, stop } from '@/routes/account/two-factor';

const props = defineProps<{
    account: { name: string; email: string | null; steam_id: string | null };
    has_password: boolean;
    two_factor: boolean;
    codes_left: number;
    setup: { secret: string; picture: { size: number; path: string } } | null;
}>();

const page = usePage();
const { t } = useText();

const account = useForm({
    name: props.account.name,
    email: props.account.email ?? '',
    steam_id: props.account.steam_id ?? '',
    password: '',
    current_password: '',
});
const turnOn = useForm({ code: '', current_password: '' });
const turnOff = useForm({ code: '' });
const turningOff = ref(false);

// They come only once. Keep them until the person closes the window.
const codes = ref<string[]>();
watch(
    () => page.flash.codes,
    (value) => {
        codes.value = value ?? codes.value;
    },
    { immediate: true },
);

function save() {
    account.submit(update(), {
        preserveScroll: true,
        onError: () => account.reset('current_password'),
        onSuccess: () => {
            account.password = '';
            account.current_password = '';
        },
    });
}

/** Also runs when the right code closes the window, there is nothing to cancel then. */
function closeSetup() {
    turnOn.reset();
    turnOn.clearErrors();

    if (props.setup) {
        router.visit(cancel(), { preserveScroll: true });
    }
}

function openTurnOff() {
    turnOff.reset();
    turnOff.clearErrors();
    turningOff.value = true;
}
</script>

<template>
    <AppLayout :title="t('My account')">
        <div class="grid gap-8">
            <SettingsBlock
                :title="t('Login')"
                :help="
                    t(
                        'You can log in with the email and password or with Steam. A new password closes the panel in your other browsers.',
                    )
                "
                :form="account"
                @save="save"
            >
                <div class="grid gap-4 p-4 lg:p-5">
                    <AppField
                        v-model="account.name"
                        :label="t('Name')"
                        :error="account.errors.name"
                        name="name"
                        required
                        maxlength="100"
                        autocomplete="name"
                        @input="account.clearErrors('name')"
                    />
                    <AppField
                        v-model="account.email"
                        :label="t('Email')"
                        :error="account.errors.email"
                        type="email"
                        name="email"
                        :required="has_password"
                        maxlength="255"
                        autocomplete="username"
                        @input="account.clearErrors('email')"
                    />
                    <AppField
                        v-model="account.steam_id"
                        :label="t('SteamID64 (optional)')"
                        :help="
                            t(
                                'To also log in with Steam. It starts with 76561.',
                            )
                        "
                        :error="account.errors.steam_id"
                        name="steam_id"
                        inputmode="numeric"
                        maxlength="17"
                        autocomplete="off"
                        @input="account.clearErrors('steam_id')"
                    />
                    <AppField
                        v-model="account.password"
                        :label="t('New password')"
                        :help="
                            has_password
                                ? t(
                                      'At least 10 characters. Empty keeps the one you have.',
                                  )
                                : t('At least 10 characters.')
                        "
                        :error="account.errors.password"
                        type="password"
                        name="password"
                        minlength="10"
                        maxlength="72"
                        autocomplete="new-password"
                        @input="account.clearErrors('password')"
                    />
                    <AppField
                        v-if="has_password"
                        v-model="account.current_password"
                        :label="t('Current password')"
                        :help="t('To confirm that it is you.')"
                        :error="account.errors.current_password"
                        type="password"
                        name="current_password"
                        required
                        autocomplete="current-password"
                        @input="account.clearErrors('current_password')"
                    />
                </div>
            </SettingsBlock>

            <SettingsBlock
                :title="t('Login in two steps')"
                :help="
                    t(
                        'After the password or Steam, the panel also asks for a code from an app on your phone, like Google Authenticator.',
                    )
                "
            >
                <div
                    class="flex flex-wrap items-center justify-between gap-3 p-4 lg:p-5"
                >
                    <p v-if="two_factor">
                        <span class="text-good">{{ t('On') }}</span>
                        <span class="block text-sm text-muted">{{
                            t('Reserve codes left: :count', {
                                count: codes_left,
                            })
                        }}</span>
                    </p>
                    <p v-else class="text-muted">{{ t('Off') }}</p>
                    <button
                        v-if="two_factor"
                        type="button"
                        class="button button-quiet"
                        @click="openTurnOff"
                    >
                        {{ t('Turn off') }}
                    </button>
                    <button
                        v-else
                        type="button"
                        class="button button-quiet"
                        @click="
                            router.visit(start(), {
                                preserveScroll: true,
                                preserveState: true,
                            })
                        "
                    >
                        {{ t('Turn on') }}
                    </button>
                </div>
            </SettingsBlock>
        </div>

        <AppModal
            :open="!!setup"
            :title="t('Login in two steps')"
            @close="closeSetup"
        >
            <form
                v-if="setup"
                class="mt-2 grid gap-4"
                @submit.prevent="
                    turnOn.submit(confirm(), {
                        preserveScroll: true,
                        onError: () => turnOn.reset('current_password'),
                    })
                "
            >
                <p class="text-muted">
                    {{
                        t(
                            'Read this picture with the app, or type the key in it. Then write here the code that the app shows.',
                        )
                    }}
                </p>
                <!-- Dark on white in any theme, or the phone does not read it. -->
                <svg
                    :viewBox="`-3 -3 ${setup.picture.size + 6} ${setup.picture.size + 6}`"
                    role="img"
                    :aria-label="t('QR code of the key')"
                    shape-rendering="crispEdges"
                    class="mx-auto size-52 rounded-md"
                >
                    <path fill="#fff" d="M-3-3h99v99h-99z" />
                    <path fill="#000" :d="setup.picture.path" />
                </svg>
                <p class="text-center font-mono text-sm wrap-anywhere">
                    {{ setup.secret.match(/.{4}/g)?.join(' ') }}
                </p>
                <AppField
                    v-model="turnOn.code"
                    :label="t('Code of the app')"
                    :error="turnOn.errors.code"
                    name="code"
                    required
                    inputmode="numeric"
                    maxlength="20"
                    autocomplete="one-time-code"
                    @input="turnOn.clearErrors('code')"
                />
                <AppField
                    v-if="has_password"
                    v-model="turnOn.current_password"
                    :label="t('Current password')"
                    :error="turnOn.errors.current_password"
                    type="password"
                    name="current_password"
                    required
                    autocomplete="current-password"
                    @input="turnOn.clearErrors('current_password')"
                />
                <div class="flex flex-wrap justify-end gap-3">
                    <button
                        type="button"
                        class="button button-quiet"
                        @click="closeSetup"
                    >
                        {{ t('Go back') }}
                    </button>
                    <button class="button" :disabled="turnOn.processing">
                        {{ t('Turn on') }}
                    </button>
                </div>
            </form>
        </AppModal>

        <AppModal :open="!!codes" :title="t('Reserve codes')" locked>
            <p class="mt-2 text-muted">
                {{
                    t(
                        'Save these codes somewhere safe, they are not shown again. Each one logs you in once if you lose the phone.',
                    )
                }}
            </p>
            <ul
                class="mt-4 grid grid-cols-2 gap-2 rounded-md border border-line bg-page p-4 font-mono"
            >
                <li v-for="code in codes" :key="code">{{ code }}</li>
            </ul>
            <div class="mt-6 flex justify-end">
                <button type="button" class="button" @click="codes = undefined">
                    {{ t('I saved them') }}
                </button>
            </div>
        </AppModal>

        <AppModal
            :open="turningOff"
            :title="t('Turn off the login in two steps?')"
            @close="turningOff = false"
        >
            <form
                class="mt-2 grid gap-4"
                @submit.prevent="
                    turnOff.submit(stop(), {
                        preserveScroll: true,
                        onSuccess: () => (turningOff = false),
                    })
                "
            >
                <AppField
                    v-model="turnOff.code"
                    :label="t('Code of the app')"
                    :help="t('Or one of your reserve codes.')"
                    :error="turnOff.errors.code"
                    name="code"
                    required
                    maxlength="20"
                    autocomplete="one-time-code"
                    @input="turnOff.clearErrors()"
                />
                <div class="flex flex-wrap justify-end gap-3">
                    <button
                        type="button"
                        class="button button-quiet"
                        @click="turningOff = false"
                    >
                        {{ t('Go back') }}
                    </button>
                    <button
                        class="button button-danger"
                        :disabled="turnOff.processing"
                    >
                        {{ t('Turn off') }}
                    </button>
                </div>
            </form>
        </AppModal>
    </AppLayout>
</template>
