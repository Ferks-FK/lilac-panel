<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ActionBadge from '@/components/ActionBadge.vue';
import AppModal from '@/components/AppModal.vue';
import HelpLink from '@/components/HelpLink.vue';
import { useCheats } from '@/lib/cheats';
import { useText } from '@/lib/text';
import { show as playerPage } from '@/routes/players';
import type { CheatEvent } from '@/types/events';

// Alone: the page already shows only this player.
const props = defineProps<{ event?: CheatEvent; alone?: boolean }>();
const emit = defineEmits<{ close: [] }>();

const page = usePage();
const { t, number, dateTime, duration } = useText();
const { cheatCodes, cheatName, signCodes, signName, measured } = useCheats();

/** The demo of the match, when the owner told where they are. */
const demo = computed(() =>
    props.event?.match_id
        ? page.props.demo_url?.replaceAll(
              '{match}',
              encodeURIComponent(props.event.match_id),
          )
        : undefined,
);

const sections = computed(() => {
    const event = props.event;

    if (!event) {
        return [];
    }

    const line = (label: string, text: string | number | null) => ({
        label,
        signs: undefined as string[] | undefined,
        text: text === null ? '' : String(text),
    });

    return [
        {
            title: '',
            lines: [
                line(t('When'), dateTime(event.occurred_at)),
                line(t('Server'), event.server.name),
                line(t('Map'), event.map),
                line(t('Demo tick'), event.demo_tick),
                line('MatchID', event.match_id),
                line(
                    t('Detection number'),
                    event.detection && number(event.detection),
                ),
                line(
                    t('Ban length'),
                    event.ban_minutes === null
                        ? null
                        : event.ban_minutes
                          ? duration(event.ban_minutes)
                          : t('Permanent'),
                ),
                line('IP', event.ip),
                line(t('Game'), event.game),
                line('Lilac', event.lilac),
            ],
        },
        {
            title: t('What Lilac measured'),
            lines: measured(event.cheat, event.evidence),
        },
        {
            title: t('Connection of the player'),
            lines: measured(event.cheat, event.connection),
        },
    ]
        .map(({ title, lines }) => ({
            title,
            lines: lines.filter((item) => item.text !== ''),
        }))
        .filter(({ lines }) => lines.length);
});
</script>

<template>
    <AppModal
        :open="!!event"
        :title="event?.player ?? t('Unknown player')"
        @close="emit('close')"
    >
        <template v-if="event">
            <p class="mt-2 flex flex-wrap items-center gap-2">
                {{ cheatName(event.cheat) }}
                <HelpLink
                    v-if="cheatCodes.includes(event.cheat)"
                    :code="event.cheat"
                    :name="cheatName(event.cheat)"
                />
                <ActionBadge :action="event.action" />
            </p>
            <p v-if="event.steam_id" class="mt-2">
                <a
                    :href="`https://steamcommunity.com/profiles/${event.steam_id}`"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="font-mono text-sm text-accent underline underline-offset-4"
                    >{{ event.steam_id }}</a
                >
            </p>
            <section v-for="section in sections" :key="section.title">
                <h3 v-if="section.title" class="mt-5 font-bold">
                    {{ section.title }}
                </h3>
                <dl class="mt-3 grid grid-cols-[2fr_3fr] gap-x-4 gap-y-1">
                    <template v-for="item in section.lines" :key="item.label">
                        <dt class="text-muted">{{ item.label }}</dt>
                        <dd
                            v-if="item.signs"
                            class="flex flex-wrap gap-x-4 gap-y-1"
                        >
                            <span
                                v-for="code in item.signs"
                                :key="code"
                                class="flex items-center gap-2 wrap-anywhere"
                            >
                                {{ signName(code) }}
                                <HelpLink
                                    v-if="signCodes.includes(code)"
                                    :code="code"
                                    :name="signName(code)"
                                />
                            </span>
                        </dd>
                        <dd v-else class="wrap-anywhere tabular-nums">
                            {{ item.text }}
                        </dd>
                    </template>
                </dl>
            </section>
            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <button
                    type="button"
                    class="button button-quiet"
                    @click="emit('close')"
                >
                    {{ t('Close') }}
                </button>
                <Link
                    v-if="event.steam_id && !alone"
                    :href="playerPage(event.steam_id).url"
                    class="button button-quiet"
                    >{{ t('See history') }}</Link
                >
                <a
                    v-if="demo"
                    :href="demo"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="button"
                    >{{ t('Open demo') }}</a
                >
            </div>
        </template>
    </AppModal>
</template>
