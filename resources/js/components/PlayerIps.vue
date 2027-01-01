<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ActionBadge from '@/components/ActionBadge.vue';
import AppTime from '@/components/AppTime.vue';
import { useText } from '@/lib/text';
import { show } from '@/routes/players';
import type { PlayerIp } from '@/types/events';

defineProps<{ ips: PlayerIp[] }>();

const { t } = useText();
</script>

<template>
    <section class="rounded-lg border border-line bg-surface">
        <div class="border-b border-line px-4 py-3 lg:px-5">
            <h2 class="text-lg font-bold">
                {{ t('Accounts with the same IP') }}
            </h2>
            <p class="text-sm text-muted">
                {{
                    t(
                        'Only accounts that Lilac already reported. People in the same house or with the same provider can share an IP.',
                    )
                }}
            </p>
        </div>
        <p v-if="!ips.length" class="px-4 py-6 text-muted lg:px-5">
            {{ t('There is no saved IP of this player.') }}
        </p>
        <ul v-else class="divide-y divide-line">
            <li v-for="item in ips" :key="item.ip" class="px-4 py-3 lg:px-5">
                <p class="flex flex-wrap justify-between gap-x-4">
                    <span class="font-mono text-sm wrap-anywhere">{{
                        item.ip
                    }}</span>
                    <AppTime :value="item.last_at" class="text-sm text-muted" />
                </p>
                <p v-if="!item.others.length" class="mt-1 text-sm text-muted">
                    {{ t('No other account.') }}
                </p>
                <ul v-else class="mt-1 grid gap-1">
                    <li
                        v-for="other in item.others"
                        :key="other.steam_id"
                        class="flex flex-wrap items-center gap-x-2"
                    >
                        <Link
                            :href="show(other.steam_id).url"
                            class="font-bold wrap-anywhere hover:underline"
                            >{{ other.name ?? other.steam_id }}</Link
                        >
                        <ActionBadge v-if="other.banned" action="banned" />
                    </li>
                </ul>
            </li>
        </ul>
    </section>
</template>
