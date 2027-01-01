/** What the owner chose for the whole panel. */
export type PanelSettings = {
    demo_url: string | null;
    discord_style: {
        banned: string;
        kicked: string;
        detected: string;
        hide: string[];
    };
    keep_ip_days: number | null;
    keep_event_days: number | null;
};
