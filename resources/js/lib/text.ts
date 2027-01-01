import { usePage } from '@inertiajs/vue3';
import pt_BR from '../../../lang/pt_BR.json';

// English is the key. The same files translate the messages of Laravel.
const texts: Record<string, Record<string, string>> = { pt_BR };

export function useText() {
    const page = usePage();
    const language = () => page.props.locale.replace('_', '-');

    function t(text: string, values: Record<string, string | number> = {}) {
        const translated = texts[page.props.locale]?.[text] ?? text;

        return translated.replace(/:(\w+)/g, (all, key: string) =>
            String(values[key] ?? all),
        );
    }

    function number(value: number) {
        return value.toLocaleString(language());
    }

    function dateTime(iso: string) {
        return new Date(iso).toLocaleString(language());
    }

    /** "5 minutes ago" */
    function ago(iso: string) {
        const seconds = Math.min(0, (Date.parse(iso) - Date.now()) / 1000);
        const format = new Intl.RelativeTimeFormat(language(), {
            numeric: 'auto',
        });

        for (const [unit, size] of [
            ['day', 86400],
            ['hour', 3600],
            ['minute', 60],
        ] as const) {
            if (-seconds >= size) {
                return format.format(Math.ceil(seconds / size), unit);
            }
        }

        return format.format(Math.ceil(seconds), 'second');
    }

    /** "15 minutes", "1 day" */
    function duration(minutes: number) {
        const [unit, size] =
            minutes % 1440 === 0
                ? ['day', 1440]
                : minutes % 60 === 0
                  ? ['hour', 60]
                  : ['minute', 1];

        return new Intl.NumberFormat(language(), {
            style: 'unit',
            unit,
            unitDisplay: 'long',
        }).format(minutes / size);
    }

    return { t, number, dateTime, ago, duration };
}
