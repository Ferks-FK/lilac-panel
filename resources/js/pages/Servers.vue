<script setup lang="ts">
import { Link, router, useForm, usePage, usePoll } from '@inertiajs/vue3';
import { ref, useTemplateRef, watch } from 'vue';
import AppField from '@/components/AppField.vue';
import AppIcon from '@/components/AppIcon.vue';
import AppLayout from '@/components/AppLayout.vue';
import AppMenu from '@/components/AppMenu.vue';
import AppModal from '@/components/AppModal.vue';
import AppTime from '@/components/AppTime.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { useText } from '@/lib/text';
import { destroy, show, store } from '@/routes/servers';
import { renew, revoke } from '@/routes/servers/token';

type Server = {
    id: number;
    name: string;
    has_token: boolean;
    last_seen_at: string | null;
    lilac: string | null;
    events_count: number;
};

defineProps<{ servers: Server[] }>();

const page = usePage();
const { t, number } = useText();
const form = useForm({ name: '' });
const dialog = useTemplateRef('dialog');
const adding = ref(false);

// The page refreshes by itself, but the token comes only once. Keep it here.
const token = ref<typeof page.flash.token>();
const copied = ref(false);
// Browsers only allow it over HTTPS or on localhost.
const canCopy = window.isSecureContext;

// Immediate, because Inertia keeps this page after a form and makes it again after a button.
watch(
    () => page.flash.token,
    (value) => {
        if (value) {
            token.value = value;
            copied.value = false;
            adding.value = false;
        }
    },
    { immediate: true },
);

usePoll(10000, { only: ['servers'] });

const config = () =>
    `lilac_panel_url "${window.location.origin}"\nlilac_panel_token "${token.value?.value}"`;

async function copy() {
    await navigator.clipboard.writeText(config());
    copied.value = true;
}

function openForm() {
    form.reset();
    form.clearErrors();
    adding.value = true;
}

function add() {
    form.submit(store(), { preserveScroll: true });
}

function renewToken(server: Server) {
    const action = () =>
        router.visit(renew(server.id), { preserveScroll: true });

    if (!server.has_token) {
        return action();
    }

    dialog.value?.ask({
        title: t('New token for :name?', { name: server.name }),
        text: t(
            'The current token stops working now. The server sends nothing until you put the new one in its config.',
        ),
        confirm: t('Make a new token'),
        action,
    });
}

function revokeToken(server: Server) {
    dialog.value?.ask({
        title: t('Revoke the token of :name?', { name: server.name }),
        text: t(
            'The server can no longer send detections. What it already sent stays here.',
        ),
        confirm: t('Revoke token'),
        action: () => {
            router.visit(revoke(server.id), { preserveScroll: true });
        },
    });
}

function remove(server: Server) {
    dialog.value?.ask({
        title: t('Delete :name?', { name: server.name }),
        text: t('It never sent a detection, so nothing else is lost.'),
        confirm: t('Delete server'),
        action: () => {
            router.visit(destroy(server.id), { preserveScroll: true });
        },
    });
}
</script>

<template>
    <AppLayout :title="t('Servers')">
        <template v-if="servers.length" #actions>
            <button type="button" class="button" @click="openForm">
                <AppIcon name="plus" />
                {{ t('Add server') }}
            </button>
        </template>

        <div class="rounded-lg border border-line bg-surface">
            <div
                v-if="!servers.length"
                class="mx-auto max-w-md px-6 py-16 text-center"
            >
                <h2 class="text-lg font-bold">{{ t('No server yet') }}</h2>
                <p class="mt-1 text-muted">
                    {{
                        t(
                            'Each game server needs a token to send here what Lilac detects.',
                        )
                    }}
                </p>
                <button type="button" class="mt-6 button" @click="openForm">
                    <AppIcon name="plus" />
                    {{ t('Add server') }}
                </button>
            </div>
            <table v-else class="w-full text-left">
                <thead class="text-sm text-muted">
                    <tr class="border-b border-line">
                        <th class="px-4 py-3 font-bold lg:px-5">
                            {{ t('Name') }}
                        </th>
                        <th class="px-4 py-3 font-bold">
                            {{ t('Token') }}
                        </th>
                        <th class="hidden px-4 py-3 font-bold md:table-cell">
                            {{ t('Last contact') }}
                        </th>
                        <th class="hidden px-4 py-3 font-bold md:table-cell">
                            {{ t('Lilac in the last event') }}
                        </th>
                        <th
                            class="hidden px-4 py-3 text-right font-bold md:table-cell"
                        >
                            {{ t('Events') }}
                        </th>
                        <th class="w-16">
                            <span class="sr-only">{{ t('Actions') }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="server in servers"
                        :key="server.id"
                        class="border-b border-line last:border-b-0"
                    >
                        <th
                            scope="row"
                            class="w-full px-4 py-3 font-bold wrap-anywhere md:w-auto lg:px-5"
                        >
                            <Link
                                :href="show(server.id).url"
                                class="text-accent underline underline-offset-4"
                                >{{ server.name }}</Link
                            >
                            <span
                                class="block text-sm font-normal text-muted md:hidden"
                            >
                                <AppTime :value="server.last_seen_at" />
                                <template v-if="server.lilac">
                                    · Lilac {{ server.lilac }}</template
                                >
                            </span>
                        </th>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span
                                class="rounded-md border px-2 py-0.5 text-sm"
                                :class="
                                    server.has_token
                                        ? 'border-good/40 text-good'
                                        : 'border-danger/40 text-danger'
                                "
                                >{{
                                    server.has_token
                                        ? t('Active')
                                        : t('No token')
                                }}</span
                            >
                        </td>
                        <td
                            class="hidden px-4 py-3 whitespace-nowrap text-muted md:table-cell"
                        >
                            <AppTime :value="server.last_seen_at" />
                        </td>
                        <td
                            class="hidden px-4 py-3 wrap-anywhere text-muted md:table-cell"
                        >
                            {{ server.lilac ?? t('Unknown') }}
                        </td>
                        <td
                            class="hidden px-4 py-3 text-right tabular-nums md:table-cell"
                        >
                            {{ number(server.events_count) }}
                        </td>
                        <td class="px-2 text-right">
                            <AppMenu
                                :label="
                                    t('Actions of :name', { name: server.name })
                                "
                                button-class="grid size-11 place-items-center rounded-md text-muted hover:bg-page hover:text-ink lg:size-10"
                            >
                                <template #button>
                                    <AppIcon name="more" />
                                </template>
                                <button
                                    type="button"
                                    class="menu-item"
                                    @click="renewToken(server)"
                                >
                                    {{ t('New token') }}
                                </button>
                                <button
                                    v-if="server.has_token"
                                    type="button"
                                    class="menu-item"
                                    @click="revokeToken(server)"
                                >
                                    {{ t('Revoke token') }}
                                </button>
                                <button
                                    v-if="!server.events_count"
                                    type="button"
                                    class="menu-item text-danger"
                                    @click="remove(server)"
                                >
                                    {{ t('Delete server') }}
                                </button>
                            </AppMenu>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <AppModal
            :open="adding"
            :title="t('Add server')"
            @close="adding = false"
        >
            <form class="mt-4" @submit.prevent="add">
                <AppField
                    v-model="form.name"
                    :label="t('Server name')"
                    :help="t('Only to recognize it here, like Versus 1.')"
                    :error="form.errors.name"
                    required
                    autofocus
                    maxlength="100"
                    autocomplete="off"
                    @input="form.clearErrors()"
                />
                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <button
                        type="button"
                        class="button button-quiet"
                        @click="adding = false"
                    >
                        {{ t('Go back') }}
                    </button>
                    <button class="button" :disabled="form.processing">
                        {{ t('Add server') }}
                    </button>
                </div>
            </form>
        </AppModal>

        <AppModal
            :open="!!token"
            :title="t('Token of :server', { server: token?.server ?? '' })"
            locked
            @close="token = undefined"
        >
            <p class="mt-2 text-muted">
                {{
                    t(
                        'Copy it now, it is not shown again. It goes in this file of the server:',
                    )
                }}
            </p>
            <p class="mt-4 font-mono text-sm">cfg/sourcemod/lilac_config.cfg</p>
            <pre
                class="mt-1 rounded-md border border-line bg-page p-3 font-mono text-sm wrap-anywhere whitespace-pre-wrap"
                >{{ config() }}</pre>
            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <button
                    type="button"
                    class="button button-quiet"
                    @click="token = undefined"
                >
                    {{ t('Close') }}
                </button>
                <button
                    v-if="canCopy"
                    type="button"
                    class="button"
                    autofocus
                    aria-live="polite"
                    @click="copy"
                >
                    {{ copied ? t('Copied') : t('Copy') }}
                </button>
            </div>
        </AppModal>

        <ConfirmDialog ref="dialog" />
    </AppLayout>
</template>
