import { useText } from '@/lib/text';

/** Names for the codes of docs/panel-api.md. A newer plugin can send others, they show as they came. */
export function useCheats() {
    const { t } = useText();

    const name = (names: Record<string, string>, code: string) =>
        Object.hasOwn(names, code) ? names[code] : code;

    const cheatName = (code: string) =>
        name(
            {
                aimbot: 'Aimbot',
                aimlock: 'Aimlock',
                angles: t('Invalid angles'),
                bhop: 'Bhop',
                speedhack: 'Speedhack',
                infected_damage: t('Infected damage'),
                survivor_damage: t('Survivor damage'),
                macro: 'Macro',
                convar: t('Forbidden ConVar'),
                convar_no_answer: t('ConVar without answer'),
                lerp: 'Lerp',
                nolerp: 'NoLerp',
                chat_clear: t('Chat clear'),
                name: t('Invalid name'),
            },
            code,
        );

    const actionName = (code: string) =>
        name(
            {
                detected: t('Detected'),
                kicked: t('Kicked'),
                banned: t('Banned'),
                signs: t('Signs'),
            },
            code,
        );

    return { cheatName, actionName };
}
