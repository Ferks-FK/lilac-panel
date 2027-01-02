<script setup lang="ts">
import AppLayout from '@/components/AppLayout.vue';
import { useCheats } from '@/lib/cheats';
import { useText } from '@/lib/text';
import { index as detections } from '@/routes/detections';

const { t } = useText();
const { cheatCodes, cheatName, signCodes, signName } = useCheats();

// The one that the "?" of a detection asked for.
const chosen = window.location.hash.slice(1);

/** What the plugin does today. A new cheat or sign in cheats.ts needs its text here. */
const texts = (): Record<string, string> => ({
    aimbot: t(
        'Aims for the player. Lilac looks at the aim before each kill and around each bullet that hits. What it can find is in the list of signs below.',
    ),
    aimlock: t(
        'Holds the aim on an enemy. The aim jumped more than 20° onto an enemy in one tick, stayed on it and followed it. It takes two of these in 3 minutes to count.',
    ),
    angles: t(
        'The view was at an angle that the game does not allow. Cheats do it to be harder to hit. Not checked in Left 4 Dead 1 and 2.',
    ),
    bhop: t(
        'Jumped again right when it touched the ground, many times in a row. A trained player does it sometimes, a script almost always.',
    ),
    speedhack: t(
        'Makes the game of the player run faster than the real time. Every 3 seconds created are one detection. A bad connection does not cause it: it delays commands, but never makes new ones. A fake choke is when the game tells the server that it held back more packets than any real connection does.',
    ),
    infected_damage: t(
        'An infected hurt a survivor more in one second than the game allows. A plugin that changes the damage can cause it too. The first time is only in the log of the server.',
    ),
    survivor_damage: t(
        'A survivor hurt the Tank more in one second than the weapon allows. A plugin that changes the damage can cause it too. The first time is only in the log of the server.',
    ),
    macro: t(
        'Pressed the jump or the attack key around 20 times in one second. A program does it, and the mouse wheel too. It is a hint and not proof of a cheat.',
    ),
    convar: t(
        'A setting of the game had a value that the server does not allow. Some cheats change them, and some players do it by hand to see better. The name and the value are in the detection.',
    ),
    convar_no_answer: t(
        'The game of the player did not answer for 2 minutes when the server asked for its settings. A cheat can block the questions, but a game with problems can also stop answering.',
    ),
    lerp: t(
        'The interpolation (cl_interp) was above the limit of the server. High values show the enemies late, and that can be abused. Anyone can change it by hand, so the player is only kicked.',
    ),
    nolerp: t(
        'The interpolation was zero, or less than the game allows. Cheats do it to aim better.',
    ),
    chat_clear: t(
        'Sent a message with line breaks, that pushes away what the others wrote in the chat.',
    ),
    name: t(
        'The name had line breaks or characters that are not valid. Normally the player is only kicked, and can come back with another name.',
    ),
    shot_return: t(
        'Only the shot had another angle, the aim was back right after it. Silent aim and no spread do this.',
    ),
    aim_shake: t(
        'The aim went back and forth in almost every tick before the shot. No spread and silent aim do this. In a server with a low tick rate, a hand that shakes very fast can look the same.',
    ),
    shot_leave: t(
        'A still aim turned to the target, shot and left right after. An aimbot that turns only a few degrees at a time does this.',
    ),
    aim_snap: t(
        'Right before the kill, the aim jumped more than 10° to the target at once.',
    ),
    aim_snap2: t(
        'Right before the kill, the aim jumped more than 5° at once and ended almost exactly on the target.',
    ),
    autoshoot: t(
        'The attack key was down for only 1 tick, or 2 when there is another sign, like a cheat that shoots by itself. The mouse wheel can do it too. It does not show in the demo.',
    ),
    angle_repeat: t(
        'Only the shot that killed had another angle. Right before and right after it, the aim was somewhere else.',
    ),
    smooth_converge: t(
        'The aim went to the target in steps of almost the same size. The steps of a hand change more.',
    ),
    jitter: t(
        'The aim moved a lot in every tick before the kill, and the shot was still on the target.',
    ),
    total_delta: t(
        'The aim turned more than 450° in the half second before the kill.',
    ),
});

const lists = () => [
    {
        title: t('Cheats'),
        help: t('What Lilac looks for, and what else can cause it.'),
        codes: cheatCodes,
        name: cheatName,
    },
    {
        title: t('Signs of aimbot'),
        help: t(
            'The first three are seen in each bullet that hits, and 8 of the last 30 with the same one are a detection. The others are seen in each kill. The result "Signs" is not a detection, it only tells that some bullets had them.',
        ),
        codes: signCodes,
        name: signName,
    },
];
</script>

<template>
    <AppLayout
        :title="t('Types of detection')"
        :parent="{ text: t('Detections'), href: detections().url }"
    >
        <div class="grid max-w-4xl gap-4 lg:gap-6">
            <section
                v-for="list in lists()"
                :key="list.title"
                class="rounded-lg border border-line bg-surface"
            >
                <div class="border-b border-line px-4 py-3 lg:px-5">
                    <h2 class="text-lg font-bold">{{ list.title }}</h2>
                    <p class="text-sm text-muted">{{ list.help }}</p>
                </div>
                <dl class="divide-y divide-line">
                    <div
                        v-for="code in list.codes"
                        :id="code"
                        :key="code"
                        class="grid gap-x-6 px-4 py-3 md:grid-cols-[11rem_minmax(0,1fr)] lg:px-5"
                        :class="{ 'bg-accent/15': code === chosen }"
                    >
                        <dt class="font-bold">{{ list.name(code) }}</dt>
                        <dd>{{ texts()[code] }}</dd>
                    </div>
                </dl>
            </section>
        </div>
    </AppLayout>
</template>
