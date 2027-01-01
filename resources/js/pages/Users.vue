<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { ref, useTemplateRef } from 'vue';
import AccountForm from '@/components/AccountForm.vue';
import AppIcon from '@/components/AppIcon.vue';
import AppLayout from '@/components/AppLayout.vue';
import AppMenu from '@/components/AppMenu.vue';
import AppModal from '@/components/AppModal.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { useText } from '@/lib/text';
import { edit as account } from '@/routes/account';
import { destroy, store, update } from '@/routes/users';

type User = {
    id: number;
    name: string;
    email: string | null;
    steam_id: string | null;
    role: 'owner' | 'admin';
    has_password: boolean;
};

defineProps<{ users: User[] }>();

const page = usePage();
const { t } = useText();
const dialog = useTemplateRef('dialog');
const adding = ref(false);
const editing = ref<User>();

function remove(user: User) {
    dialog.value?.ask({
        title: t('Delete the account of :name?', { name: user.name }),
        text: t('This person loses the access to the panel right away.'),
        confirm: t('Delete account'),
        action: () => {
            router.visit(destroy(user.id), { preserveScroll: true });
        },
    });
}
</script>

<template>
    <AppLayout :title="t('Users')">
        <template #actions>
            <button type="button" class="button" @click="adding = true">
                <AppIcon name="plus" />
                {{ t('Add user') }}
            </button>
        </template>

        <div class="rounded-lg border border-line bg-surface">
            <table class="w-full text-left">
                <thead class="text-sm text-muted">
                    <tr class="border-b border-line">
                        <th class="px-4 py-3 font-bold lg:px-5">
                            {{ t('Name') }}
                        </th>
                        <th class="hidden px-4 py-3 font-bold md:table-cell">
                            {{ t('Email') }}
                        </th>
                        <th class="hidden px-4 py-3 font-bold md:table-cell">
                            SteamID64
                        </th>
                        <th class="px-4 py-3 font-bold">{{ t('Role') }}</th>
                        <th class="w-16">
                            <span class="sr-only">{{ t('Actions') }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="user in users"
                        :key="user.id"
                        class="h-16 border-b border-line last:border-b-0"
                    >
                        <th
                            scope="row"
                            class="w-full px-4 py-3 font-bold wrap-anywhere md:w-auto lg:px-5"
                        >
                            {{ user.name }}
                            <span
                                class="block text-sm font-normal text-muted md:hidden"
                                >{{ user.email ?? user.steam_id }}</span
                            >
                        </th>
                        <td
                            class="hidden px-4 py-3 wrap-anywhere md:table-cell"
                        >
                            <span v-if="user.email">{{ user.email }}</span>
                            <span v-else class="text-muted">{{
                                t('Not set')
                            }}</span>
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            <span
                                v-if="user.steam_id"
                                class="font-mono text-sm"
                                >{{ user.steam_id }}</span
                            >
                            <span v-else class="text-muted">{{
                                t('Not set')
                            }}</span>
                        </td>
                        <td class="px-4 py-3">
                            {{
                                user.role === 'owner'
                                    ? t('Owner')
                                    : t('Administrator')
                            }}
                        </td>
                        <td class="px-2 text-right">
                            <AppMenu
                                v-if="
                                    user.role !== 'owner' ||
                                    user.id === page.props.user?.id
                                "
                                :label="
                                    t('Actions of :name', { name: user.name })
                                "
                                button-class="grid size-11 place-items-center rounded-md text-muted hover:bg-page hover:text-ink lg:size-10"
                            >
                                <template #button>
                                    <AppIcon name="more" />
                                </template>
                                <Link
                                    v-if="user.id === page.props.user?.id"
                                    :href="account().url"
                                    class="menu-item"
                                >
                                    {{ t('My account') }}
                                </Link>
                                <template v-else>
                                    <button
                                        type="button"
                                        class="menu-item"
                                        @click="editing = user"
                                    >
                                        {{ t('Edit') }}
                                    </button>
                                    <button
                                        type="button"
                                        class="menu-item text-danger"
                                        @click="remove(user)"
                                    >
                                        {{ t('Delete account') }}
                                    </button>
                                </template>
                            </AppMenu>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <AppModal :open="adding" :title="t('Add user')" @close="adding = false">
            <p class="mt-2 mb-4 text-muted">
                {{
                    t(
                        'The panel does not send emails. Give the password to the person yourself.',
                    )
                }}
            </p>
            <AccountForm
                v-if="adding"
                v-slot="{ busy }"
                :action="store()"
                @saved="adding = false"
            >
                <div class="mt-2 flex flex-wrap justify-end gap-3">
                    <button
                        type="button"
                        class="button button-quiet"
                        @click="adding = false"
                    >
                        {{ t('Go back') }}
                    </button>
                    <button class="button" :disabled="busy">
                        {{ t('Add user') }}
                    </button>
                </div>
            </AccountForm>
        </AppModal>

        <AppModal
            :open="!!editing"
            :title="
                t('Edit the account of :name', { name: editing?.name ?? '' })
            "
            @close="editing = undefined"
        >
            <p class="mt-2 mb-4 text-muted">
                {{
                    t(
                        'A new password logs this person out everywhere. Give it to the person yourself.',
                    )
                }}
            </p>
            <AccountForm
                v-if="editing"
                v-slot="{ busy }"
                :action="update(editing.id)"
                :user="editing"
                @saved="editing = undefined"
            >
                <div class="mt-2 flex flex-wrap justify-end gap-3">
                    <button
                        type="button"
                        class="button button-quiet"
                        @click="editing = undefined"
                    >
                        {{ t('Go back') }}
                    </button>
                    <button class="button" :disabled="busy">
                        {{ t('Save') }}
                    </button>
                </div>
            </AccountForm>
        </AppModal>

        <ConfirmDialog ref="dialog" />
    </AppLayout>
</template>
