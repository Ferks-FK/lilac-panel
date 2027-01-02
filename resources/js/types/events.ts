/** What docs/panel-api.md of Lilac sends. */
export type CheatEvent = {
    id: number;
    player: string | null;
    steam_id: string | null;
    action: string;
    cheat: string;
    detection: number | null;
    ban_minutes: number | null;
    server: { id: number; name: string };
    ip: string | null;
    game: string | null;
    map: string | null;
    match_id: string | null;
    demo_tick: number | null;
    lilac: string | null;
    connection: Record<string, unknown> | null;
    evidence: Record<string, unknown> | null;
    occurred_at: string;
};

/** What an administrator decided about a player. */
export type Conclusion = {
    verdict: string;
    note: string | null;
    by: string | null;
    at: string | null;
};

/** An IP of a player and the other accounts that Lilac reported with it. */
export type PlayerIp = {
    ip: string;
    last_at: string;
    others: { name: string | null; steam_id: string; banned: boolean }[];
};
