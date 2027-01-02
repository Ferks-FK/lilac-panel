<script setup lang="ts">
import { Link, usePoll } from '@inertiajs/vue3';
import { ref } from 'vue';
import ActionBadge from '@/components/ActionBadge.vue';
import AppLayout from '@/components/AppLayout.vue';
import AppTime from '@/components/AppTime.vue';
import EventDetails from '@/components/EventDetails.vue';
import HiddenNote from '@/components/HiddenNote.vue';
import { useCheats } from '@/lib/cheats';
import { useText } from '@/lib/text';
import { index as detections } from '@/routes/detections';
import { show as playerPage } from '@/routes/players';
import { index as serversPage, show } from '@/routes/servers';
import type { CheatEvent } from '@/types/events';

type Count = { total: number; today: number };

defineProps<{
    summary: { detections: Count; bans: Count; players: Count };
    latest: CheatEvent[];
    review: {
        id: number;
        player: string | null;
        steam_id: string;
        cheats: string[];
        times: number;
        last_at: string;
    }[];
    servers: {
        id: number;
        name: string;
        has_token: boolean;
        last_seen_at: string | null;
        today: number;
    }[];
    hidden: string[];
    review_rule: { days: number; min: number };
}>();

const { t, number } = useText();
const { cheatName } = useCheats();
const opened = ref<CheatEvent>();

usePoll(30000);
</script>

<template>
    <AppLayout :title="t('Dashboard')">
        <dl
            class="grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-line bg-line xl:grid-cols-4"
        >
            <div
                v-for="item in [
                    {
                        label: t('Detections'),
                        total: summary.detections.total,
                        note: t('In the last 24 hours: :count', {
                            count: number(summary.detections.today),
                        }),
                    },
                    {
                        label: t('Bans'),
                        total: summary.bans.total,
                        note: t('In the last 24 hours: :count', {
                            count: number(summary.bans.today),
                        }),
                    },
                    {
                        label: t('Players'),
                        total: summary.players.total,
                        note: t('New in the last 24 hours: :count', {
                            count: number(summary.players.today),
                        }),
                    },
                    {
                        label: t('Servers'),
                        total: servers.length,
                        note: t('With a token: :count', {
                            count: number(
                                servers.filter((server) => server.has_token)
                                    .length,
                            ),
                        }),
                    },
                ]"
                :key="item.label"
                class="bg-surface px-4 py-4 lg:px-5"
            >
                <dt class="text-muted">{{ item.label }}</dt>
                <dd class="mt-1 text-2xl font-bold tabular-nums">
                    {{ number(item.total) }}
                </dd>
                <dd class="mt-1 text-sm text-muted">
                    {{ item.note }}
                </dd>
            </div>
        </dl>

        <HiddenNote :cheats="hidden" class="mt-4" />

        <div
            class="mt-4 grid items-start gap-4 lg:mt-6 lg:gap-6 xl:grid-cols-[3fr_2fr]"
        >
            <section class="rounded-lg border border-line bg-surface">
                <div
                    class="flex items-center justify-between gap-4 border-b border-line px-4 py-3 lg:px-5"
                >
                    <h2 class="text-lg font-bold">
                        {{ t('Latest detections') }}
                    </h2>
                    <Link
                        :href="detections().url"
                        class="text-accent underline underline-offset-4"
                        >{{ t('See all') }}</Link
                    >
                </div>
                <p v-if="!latest.length" class="px-4 py-6 text-muted lg:px-5">
                    {{ t('Nothing yet. What Lilac detects shows up here.') }}
                </p>
                <ul v-else class="divide-y divide-line">
                    <li
                        v-for="event in latest"
                        :key="event.id"
                        class="flex cursor-pointer items-start justify-between gap-4 px-4 py-3 hover:bg-page lg:px-5"
                        @click="opened = event"
                    >
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-x-2">
                                <button
                                    type="button"
                                    class="text-left font-bold wrap-anywhere hover:underline"
                                >
                                    {{ event.player ?? t('Unknown player') }}
                                </button>
                                <ActionBadge :action="event.action" />
                            </p>
                            <p class="text-sm wrap-anywhere text-muted">
                                <span class="text-ink">{{
                                    cheatName(event.cheat)
                                }}</span>
                                · {{ event.server.name }}
                                <template v-if="event.map">
                                    · {{ event.map }}</template
                                >
                            </p>
                        </div>
                        <AppTime
                            :value="event.occurred_at"
                            class="shrink-0 text-sm text-muted"
                        />
                    </li>
                </ul>
            </section>

            <div class="grid gap-4 lg:gap-6">
                <section class="rounded-lg border border-line bg-surface">
                    <div class="border-b border-line px-4 py-3 lg:px-5">
                        <h2 class="text-lg font-bold">{{ t('To review') }}</h2>
                        <p class="text-sm text-muted">
                            {{
                                t(
                                    'Detected in the last :days days, with no ban by Lilac and no conclusion after it.',
                                    { days: review_rule.days },
                                )
                            }}
                            {{
                                review_rule.min > 1
                                    ? t('With :count detections or more.', {
                                          count: review_rule.min,
                                      })
                                    : ''
                            }}
                        </p>
                    </div>
                    <p
                        v-if="!review.length"
                        class="px-4 py-6 text-muted lg:px-5"
                    >
                        {{ t('Nobody to review.') }}
                    </p>
                    <ul v-else class="divide-y divide-line">
                        <li
                            v-for="item in review"
                            :key="item.id"
                            class="flex items-start justify-between gap-4 px-4 py-3 lg:px-5"
                        >
                            <div class="min-w-0">
                                <Link
                                    :href="playerPage(item.steam_id).url"
                                    class="font-bold wrap-anywhere hover:underline"
                                    >{{ item.player ?? item.steam_id }}</Link
                                >
                                <p class="text-sm text-muted">
                                    <span class="text-ink">{{
                                        item.cheats.map(cheatName).join(', ')
                                    }}</span>
                                    · {{ number(item.times) }}×
                                </p>
                            </div>
                            <AppTime
                                :value="item.last_at"
                                class="shrink-0 text-sm text-muted"
                            />
                        </li>
                    </ul>
                </section>

                <section class="rounded-lg border border-line bg-surface">
                    <div
                        class="flex items-center justify-between gap-4 border-b border-line px-4 py-3 lg:px-5"
                    >
                        <h2 class="text-lg font-bold">{{ t('Servers') }}</h2>
                        <Link
                            :href="serversPage().url"
                            class="text-accent underline underline-offset-4"
                            >{{ t('Manage') }}</Link
                        >
                    </div>
                    <p
                        v-if="!servers.length"
                        class="px-4 py-6 text-muted lg:px-5"
                    >
                        {{ t('No server yet') }}
                    </p>
                    <ul v-else class="divide-y divide-line">
                        <li
                            v-for="server in servers"
                            :key="server.id"
                            class="flex items-start justify-between gap-4 px-4 py-3 lg:px-5"
                        >
                            <div class="min-w-0">
                                <Link
                                    :href="show(server.id).url"
                                    class="font-bold wrap-anywhere hover:underline"
                                    >{{ server.name }}</Link
                                >
                                <p class="text-sm text-muted">
                                    {{ t('Last contact') }}:
                                    <AppTime :value="server.last_seen_at" />
                                </p>
                            </div>
                            <p class="shrink-0 text-sm text-muted tabular-nums">
                                {{
                                    t('Events in 24 h: :count', {
                                        count: number(server.today),
                                    })
                                }}
                            </p>
                        </li>
                    </ul>
                </section>
            </div>
        </div>

        <EventDetails :event="opened" @close="opened = undefined" />
    </AppLayout>
</template>
