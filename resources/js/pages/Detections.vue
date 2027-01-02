<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import ActionBadge from '@/components/ActionBadge.vue';
import AppLayout from '@/components/AppLayout.vue';
import AppTime from '@/components/AppTime.vue';
import EventDetails from '@/components/EventDetails.vue';
import HiddenNote from '@/components/HiddenNote.vue';
import PlayerConclusion from '@/components/PlayerConclusion.vue';
import PlayerIps from '@/components/PlayerIps.vue';
import { useCheats } from '@/lib/cheats';
import { useText } from '@/lib/text';
import { index as detections, types } from '@/routes/detections';
import { show as playerPage } from '@/routes/players';
import { index as servers, show } from '@/routes/servers';
import type { CheatEvent, Conclusion, PlayerIp } from '@/types/events';

const props = defineProps<{
    server: { id: number; name: string; last_seen_at: string | null } | null;
    player: {
        name: string | null;
        steam_id: string;
        last_event_id: number;
        conclusion: Conclusion | null;
        ips: PlayerIp[];
    } | null;
    filters: { search: string; server: string; cheat: string; action: string };
    hidden: string[];
    options: {
        servers: { id: number; name: string }[];
        cheats: string[];
        actions: string[];
    };
    events: {
        rows: CheatEvent[];
        total: number;
        page: number;
        pages: number;
        previous: string | null;
        next: string | null;
    };
}>();

const { t, number } = useText();
const { cheatName, actionName } = useCheats();
const filters = reactive({ ...props.filters });
const filtered = computed(() => Object.values(filters).some(Boolean));
const opened = ref<CheatEvent>();
let timer = 0;

const parent = computed(() => {
    if (props.player) {
        return { text: t('Detections'), href: detections().url };
    }

    return props.server
        ? { text: t('Servers'), href: servers().url }
        : undefined;
});

watch(filters, () => {
    clearTimeout(timer);
    timer = window.setTimeout(() => {
        router.get(
            address(),
            Object.fromEntries(
                Object.entries(filters).filter(([, value]) => value),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 300);
});
onBeforeUnmount(() => clearTimeout(timer));

function address() {
    if (props.player) {
        return playerPage(props.player.steam_id).url;
    }

    return props.server ? show(props.server.id).url : detections().url;
}

function clear() {
    Object.assign(filters, { search: '', server: '', cheat: '', action: '' });
}
</script>

<template>
    <AppLayout
        :title="
            player
                ? (player.name ?? player.steam_id)
                : (server?.name ?? t('Detections'))
        "
        :parent="parent"
    >
        <template #actions>
            <a
                v-if="player"
                :href="`https://steamcommunity.com/profiles/${player.steam_id}`"
                target="_blank"
                rel="noopener noreferrer"
                class="font-mono text-sm text-accent underline underline-offset-4"
                >{{ player.steam_id }}</a
            >
            <p v-else-if="server" class="text-muted">
                {{ t('Last contact') }}:
                <AppTime :value="server.last_seen_at" />
            </p>
            <Link
                v-else
                :href="types().url"
                class="text-accent underline underline-offset-4"
                >{{ t('Types of detection') }}</Link
            >
        </template>

        <div
            :class="
                player &&
                'grid items-start gap-4 lg:gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]'
            "
        >
            <div v-if="player" class="grid gap-4 lg:gap-6 xl:order-last">
                <PlayerConclusion :player="player" />
                <PlayerIps :ips="player.ips" />
            </div>
            <div class="rounded-lg border border-line bg-surface">
                <div
                    role="search"
                    class="grid gap-3 border-b border-line p-4 sm:grid-cols-2 lg:px-5 xl:flex"
                >
                    <input
                        v-if="!player"
                        v-model="filters.search"
                        type="search"
                        maxlength="128"
                        autocomplete="off"
                        :aria-label="t('Name or SteamID')"
                        :placeholder="t('Name or SteamID')"
                        class="input xl:max-w-72"
                    />
                    <select
                        v-if="!server"
                        v-model="filters.server"
                        :aria-label="t('Server')"
                        class="input xl:w-auto xl:max-w-64"
                    >
                        <option value="">{{ t('All servers') }}</option>
                        <option
                            v-for="item in options.servers"
                            :key="item.id"
                            :value="String(item.id)"
                        >
                            {{ item.name }}
                        </option>
                    </select>
                    <select
                        v-model="filters.cheat"
                        :aria-label="t('Cheat')"
                        class="input xl:w-auto"
                    >
                        <option value="">{{ t('All cheats') }}</option>
                        <option
                            v-for="code in options.cheats"
                            :key="code"
                            :value="code"
                        >
                            {{ cheatName(code) }}
                        </option>
                    </select>
                    <select
                        v-model="filters.action"
                        :aria-label="t('Result')"
                        class="input xl:w-auto"
                    >
                        <option value="">{{ t('All results') }}</option>
                        <option
                            v-for="code in options.actions"
                            :key="code"
                            :value="code"
                        >
                            {{ actionName(code) }}
                        </option>
                    </select>
                    <button
                        v-if="filtered"
                        type="button"
                        class="button button-quiet"
                        @click="clear"
                    >
                        {{ t('Clear filters') }}
                    </button>
                </div>

                <HiddenNote
                    :cheats="hidden"
                    class="border-b border-line px-4 py-2 lg:px-5"
                />

                <p
                    v-if="!events.rows.length"
                    role="status"
                    class="px-4 py-12 text-center text-muted"
                >
                    {{
                        filtered
                            ? t('Nothing found with these filters.')
                            : t(
                                  'Nothing yet. What Lilac detects shows up here.',
                              )
                    }}
                </p>
                <table v-else class="w-full text-left">
                    <thead class="text-sm text-muted">
                        <tr class="border-b border-line">
                            <th class="px-4 py-3 font-bold lg:px-5">
                                {{ t('Player') }}
                            </th>
                            <th
                                class="hidden px-4 py-3 font-bold md:table-cell"
                            >
                                {{ t('Cheat') }}
                            </th>
                            <th class="px-4 py-3 font-bold">
                                {{ t('Result') }}
                            </th>
                            <th
                                v-if="!server"
                                class="hidden px-4 py-3 font-bold md:table-cell"
                            >
                                {{ t('Server') }}
                            </th>
                            <th
                                class="hidden px-4 py-3 font-bold"
                                :class="
                                    player ? '2xl:table-cell' : 'xl:table-cell'
                                "
                            >
                                {{ t('Map') }}
                            </th>
                            <th
                                class="hidden px-4 py-3 text-right font-bold md:table-cell lg:px-5"
                            >
                                {{ t('When') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="event in events.rows"
                            :key="event.id"
                            class="cursor-pointer border-b border-line hover:bg-page"
                            @click="opened = event"
                        >
                            <th
                                scope="row"
                                class="w-full px-4 py-3 font-normal md:w-auto lg:px-5"
                            >
                                <button
                                    type="button"
                                    class="text-left font-bold wrap-anywhere hover:underline"
                                >
                                    {{ event.player ?? t('Unknown player') }}
                                </button>
                                <span
                                    v-if="!player"
                                    class="hidden font-mono text-sm text-muted md:block"
                                    >{{ event.steam_id }}</span
                                >
                                <span
                                    class="block text-sm wrap-anywhere text-muted md:hidden"
                                >
                                    <span class="text-ink">{{
                                        cheatName(event.cheat)
                                    }}</span>
                                    <template v-if="!server">
                                        · {{ event.server.name }}</template
                                    >
                                </span>
                            </th>
                            <td
                                class="hidden px-4 py-3 wrap-anywhere md:table-cell"
                            >
                                {{ cheatName(event.cheat) }}
                            </td>
                            <td class="px-4 py-3">
                                <ActionBadge :action="event.action" />
                                <AppTime
                                    :value="event.occurred_at"
                                    class="mt-1 block text-sm whitespace-nowrap text-muted md:hidden"
                                />
                            </td>
                            <td
                                v-if="!server"
                                class="hidden max-w-56 min-w-32 px-4 py-3 wrap-break-word md:table-cell"
                            >
                                {{ event.server.name }}
                            </td>
                            <td
                                class="hidden max-w-56 truncate px-4 py-3 text-muted"
                                :class="
                                    player ? '2xl:table-cell' : 'xl:table-cell'
                                "
                            >
                                {{ event.map }}
                            </td>
                            <td
                                class="hidden px-4 py-3 text-right whitespace-nowrap text-muted md:table-cell lg:px-5"
                            >
                                <AppTime :value="event.occurred_at" />
                            </td>
                        </tr>
                    </tbody>
                </table>

                <nav
                    v-if="events.rows.length"
                    :aria-label="t('Pages')"
                    class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 lg:px-5"
                >
                    <p class="text-sm text-muted" role="status">
                        {{
                            t('Total: :count', { count: number(events.total) })
                        }}
                        ·
                        {{
                            t('Page :page of :pages', {
                                page: number(events.page),
                                pages: number(events.pages),
                            })
                        }}
                    </p>
                    <div v-if="events.pages > 1" class="flex gap-3">
                        <Link
                            v-if="events.previous"
                            :href="events.previous"
                            class="button button-quiet"
                            >{{ t('Previous') }}</Link
                        >
                        <Link
                            v-if="events.next"
                            :href="events.next"
                            class="button button-quiet"
                            >{{ t('Next') }}</Link
                        >
                    </div>
                </nav>
            </div>
        </div>

        <EventDetails
            :event="opened"
            :alone="!!player"
            @close="opened = undefined"
        />
    </AppLayout>
</template>
