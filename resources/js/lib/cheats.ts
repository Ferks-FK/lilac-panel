import { useText } from '@/lib/text';

/** Names for the codes of docs/panel-api.md. A newer plugin can send others, they show as they came. */
export function useCheats() {
    const { t, number } = useText();

    const name = (names: Record<string, string>, code: string) =>
        Object.hasOwn(names, code) ? names[code] : code;

    const cheats = (): Record<string, string> => ({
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
    });

    const cheatName = (code: string) => name(cheats(), code);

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

    /** Same names as in the server logs. */
    const signNames: Record<string, string> = {
        shot_return: 'Shot-Return',
        aim_shake: 'Aim-Shake',
        shot_leave: 'Shot-Leave',
        aim_snap: 'Aim-Snap',
        aim_snap2: 'Aim-Snap2',
        autoshoot: 'Autoshoot',
        angle_repeat: 'Angle-Repeat',
        smooth_converge: 'Smooth-Converge',
        jitter: 'Jitter',
        total_delta: 'Total-Delta',
    };

    const macroNames = (): Record<string, string> => ({
        auto_jump: t('Automatic jump'),
        auto_shoot: t('Automatic shooting'),
    });

    const signName = (value: unknown) =>
        typeof value === 'string'
            ? name({ ...signNames, ...macroNames() }, value)
            : write(value);

    /** Name and unit of each measure. */
    const measures = (cheat: string): Record<string, [string, string?]> => ({
        signs: [t('Signs')],
        delta: [t('Turn'), '°'],
        total_delta: [t('Total turn'), '°'],
        hits: [cheat === 'aimbot' ? t('Bullets with the sign') : t('Hits')],
        bullets: [t('Bullets checked')],
        shot_return: ['Shot-Return'],
        aim_shake: ['Aim-Shake'],
        shot_leave: ['Shot-Leave'],
        target: [t('Target')],
        distance: [t('Distance')],
        snap: [t('Snap'), '°'],
        tracked: [t('Tracked'), '°'],
        locked_ticks: [t('Locked'), ' ticks'],
        pitch: ['Pitch', '°'],
        yaw: ['Yaw', '°'],
        roll: ['Roll', '°'],
        bhops: [t('Perfect hops')],
        jump_ticks: [t('Ticks with the jump key')],
        presses: [t('Key presses')],
        created: [t('Time created'), ' s'],
        run: [t('Commands in each second')],
        fake_choke: [t('Fake choke'), '%'],
        class: [t('Class')],
        weapon: [t('Weapon')],
        damage: [t('Damage')],
        limit: [t('Limit')],
        last_hit: [t('Last hit')],
        damage_type: [t('Damage type')],
        clock_ahead: [t('Clock ahead'), ' s'],
        victim: [t('Victim')],
        type: [t('Type')],
        name: [t('Name')],
        value: [t('Value')],
        seconds: [t('Without answer'), ' s'],
        ms: ['Lerp', ' ms'],
        limit_ms: [t('Limit'), ' ms'],
        message: [t('Message')],
        ping: ['Ping', ' ms'],
        jitter: ['Jitter', ' ms'],
        loss_in: [t('Loss, received'), '%'],
        loss_out: [t('Loss, sent'), '%'],
        choke_in: [t('Choke, received'), '%'],
        choke_out: [t('Choke, sent'), '%'],
    });

    function write(value: unknown): string {
        if (typeof value === 'number') {
            return number(value);
        }

        if (typeof value === 'string') {
            return value;
        }

        if (Array.isArray(value)) {
            return value.map(write).join(', ');
        }

        if (value && typeof value === 'object' && 'name' in value) {
            return [value.name, 'steamid' in value && value.steamid]
                .filter(Boolean)
                .join(' - ');
        }

        return value == null ? t('Unknown') : JSON.stringify(value);
    }

    /** Lines to show of the evidence or of the connection, also what this panel does not know yet. */
    function measured(cheat: string, values: Record<string, unknown> | null) {
        const known = measures(cheat);

        return Object.entries(values ?? {}).map(([key, value]) => {
            const [label, unit = ''] = Object.hasOwn(known, key)
                ? known[key]
                : [key];

            return {
                label,
                signs: key === 'signs' ? [value].flat().map(String) : undefined,
                text:
                    key === 'signs' || key === 'type'
                        ? [value].flat().map(signName).join(', ')
                        : write(value) +
                          (typeof value === 'number' ? unit : ''),
            };
        });
    }

    return {
        cheatCodes: Object.keys(cheats()),
        cheatName,
        actionName,
        signCodes: Object.keys(signNames),
        signName,
        measured,
    };
}
