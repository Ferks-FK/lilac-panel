<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppField from '@/components/AppField.vue';
import SettingsBlock from '@/components/SettingsBlock.vue';
import { useText } from '@/lib/text';
import { discord as saveDiscord } from '@/routes/settings';
import type { PanelSettings } from '@/types/settings';

const props = defineProps<{ style: PanelSettings['discord_style'] }>();

const { t } = useText();

const results = {
    banned: {
        label: t('Color of a ban'),
        punishment: 'The player was banned.',
    },
    kicked: {
        label: t('Color of a kick'),
        punishment: 'The player was kicked.',
    },
    detected: {
        label: t('Color of a detection'),
        punishment:
            'None yet. Suspected detection, the player was not punished.',
    },
};
const example = ref<keyof typeof results>('banned');

/** In the order of the message, with the titles that the plugin writes. */
const parts = [
    { title: 'Player', text: 'Player' },
    {
        code: 'steamid',
        label: 'SteamID64',
        title: 'STEAMID64',
        text: '76561198000000000',
    },
    { title: 'Detection', text: 'Aimbot', wide: true },
    {
        code: 'evidence',
        label: t('Evidence'),
        title: 'Evidence',
        text: 'Detection: 5\nAim-Shake\nHits: 40 of 55',
        wide: true,
    },
    {
        code: 'context',
        label: t('Connection and weapon of the player'),
        title: 'Context',
        text: 'Weapon: smg | Team: Survivor\nPing: 62ms | Loss: 0.0%/0.1% | Choke: 0.0%/0.0%\nConnected: 8m 12s',
        wide: true,
    },
    { code: 'punishment', label: t('Result'), title: 'Punishment', wide: true },
    { code: 'map', label: t('Map'), title: 'Map', text: 'c1m4_atrium' },
    {
        code: 'address',
        label: t('Server address'),
        title: 'Address',
        text: '203.0.113.7:27015',
    },
    { code: 'match_id', label: 'MatchID', title: 'MatchID', text: '710d6837' },
];
const choices = parts.filter((part) => part.code);

const { hide, ...colors } = props.style;
const form = useForm({
    ...colors,
    shown: choices
        .map((part) => part.code)
        .filter((code) => !hide.includes(code!)),
});

const save = () =>
    form
        .transform(({ shown, ...colors }) => ({
            ...colors,
            hide: choices
                .map((part) => part.code)
                .filter((code) => !shown.includes(code)),
        }))
        .put(saveDiscord().url, { preserveScroll: true });
</script>

<template>
    <SettingsBlock
        :title="t('Discord message')"
        :help="
            t(
                'Each server sends its own, to the webhook of its settings. Here you choose how they look. A server takes the changes on the next map, or right away with lilac_panel_test in its console.',
            )
        "
        :form="form"
        @save="save"
    >
        <div class="grid gap-4 p-4 sm:grid-cols-3 lg:p-5">
            <AppField
                v-for="(result, code) in results"
                :key="code"
                v-model="form[code]"
                :label="result.label"
                :error="form.errors[code]"
                :name="code"
                type="color"
                @focus="example = code"
                @input="example = code"
            />
        </div>

        <fieldset class="border-t border-line p-4 lg:p-5">
            <legend class="float-left mb-1 font-bold">
                {{ t('What to show') }}
            </legend>
            <div class="clear-both grid sm:grid-cols-2 sm:gap-x-4">
                <label
                    v-for="part in choices"
                    :key="part.code"
                    class="flex min-h-11 cursor-pointer items-center gap-3"
                >
                    <input
                        v-model="form.shown"
                        type="checkbox"
                        :value="part.code"
                        class="size-5 shrink-0 accent-accent"
                    />
                    {{ part.label }}
                </label>
            </div>
        </fieldset>

        <figure class="border-t border-line p-4 lg:p-5">
            <figcaption>
                <span class="font-bold">{{ t('Example') }}</span>
                <span class="block text-sm text-muted">{{
                    t(
                        'The plugin writes the message in English. The player and the detection always show.',
                    )
                }}</span>
            </figcaption>
            <dl
                lang="en"
                class="mt-3 grid grid-cols-6 gap-3 border-l-4 bg-page p-4 text-sm"
                :style="{ borderColor: form[example] }"
            >
                <div
                    v-for="part in parts.filter(
                        ({ code }) => !code || form.shown.includes(code),
                    )"
                    :key="part.title"
                    :class="
                        part.wide ? 'col-span-6' : 'col-span-3 sm:col-span-2'
                    "
                >
                    <dt class="font-bold">{{ part.title }}</dt>
                    <dd class="wrap-anywhere whitespace-pre-line">
                        {{ part.text ?? results[example].punishment }}
                    </dd>
                </div>
            </dl>
        </figure>
    </SettingsBlock>
</template>
