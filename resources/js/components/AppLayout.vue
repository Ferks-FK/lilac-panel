<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppIcon from '@/components/AppIcon.vue';
import AppMenu from '@/components/AppMenu.vue';
import LilacMark from '@/components/LilacMark.vue';
import LocaleSwitch from '@/components/LocaleSwitch.vue';
import { useText } from '@/lib/text';
import { dashboard, logout } from '@/routes';
import { index as servers } from '@/routes/servers';
import { index as users } from '@/routes/users';

defineProps<{ title: string }>();

const page = usePage();
const { t } = useText();

const links = computed(() => [
    {
        href: dashboard().url,
        icon: 'dashboard' as const,
        text: t('Dashboard'),
    },
    { href: servers().url, icon: 'server' as const, text: t('Servers') },
    { href: users().url, icon: 'users' as const, text: t('Users') },
]);
</script>

<template>
    <Head :title="title" />
    <div class="min-h-svh lg:grid lg:grid-cols-[15rem_minmax(0,1fr)]">
        <a
            href="#content"
            class="absolute -top-20 left-4 z-20 button focus:top-2"
        >
            {{ t('Skip to the content') }}
        </a>
        <header
            class="flex flex-wrap items-center gap-x-3 gap-y-1 border-b border-line bg-surface px-3 py-2 lg:sticky lg:top-0 lg:h-svh lg:flex-col lg:flex-nowrap lg:items-stretch lg:border-r lg:border-b-0 lg:p-3"
        >
            <Link
                :href="dashboard().url"
                class="mr-auto flex h-11 items-center gap-2 rounded-md px-2 text-lg font-bold lg:mr-0"
            >
                <LilacMark class="size-6 text-accent" />
                Lilac
            </Link>
            <nav
                class="order-last flex w-full [scrollbar-width:none] gap-1 overflow-x-auto lg:order-none lg:grow lg:flex-col"
            >
                <Link
                    v-for="link in links"
                    :key="link.href"
                    :href="link.href"
                    class="flex h-11 items-center gap-3 rounded-md px-3 text-muted hover:bg-page hover:text-ink aria-[current=page]:bg-accent/15 aria-[current=page]:font-bold aria-[current=page]:text-ink lg:h-10"
                    :aria-current="page.url === link.href ? 'page' : undefined"
                >
                    <AppIcon :name="link.icon" class="hidden sm:block" />
                    {{ link.text }}
                </Link>
            </nav>
            <AppMenu
                button-class="flex h-11 min-w-0 items-center gap-2 rounded-md px-3 text-left hover:bg-page lg:h-auto lg:py-2"
            >
                <template #button>
                    <span class="min-w-0 lg:grow">
                        <span class="block max-w-40 truncate lg:max-w-none">{{
                            page.props.user?.name
                        }}</span>
                        <span class="hidden text-sm text-muted lg:block">{{
                            page.props.user?.role === 'owner'
                                ? t('Owner')
                                : t('Administrator')
                        }}</span>
                    </span>
                    <AppIcon name="expand" class="text-muted" />
                </template>
                <LocaleSwitch link-class="menu-item" />
                <div class="my-1 border-t border-line" />
                <Link
                    :href="logout().url"
                    method="post"
                    as="button"
                    class="menu-item"
                >
                    {{ t('Log out') }}
                </Link>
            </AppMenu>
        </header>
        <main id="content" tabindex="-1" class="outline-none">
            <div
                class="flex min-h-16 flex-wrap items-center justify-between gap-3 border-b border-line bg-surface px-4 py-3 lg:px-8"
            >
                <h1 class="text-xl font-bold">{{ title }}</h1>
                <slot name="actions" />
            </div>
            <div class="p-4 lg:p-8">
                <slot />
            </div>
        </main>
    </div>
</template>
