<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useTemplateRef } from 'vue';
import AppField from '@/components/AppField.vue';
import AppSelect from '@/components/AppSelect.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DiscordStyle from '@/components/DiscordStyle.vue';
import SettingsBlock from '@/components/SettingsBlock.vue';
import { useText } from '@/lib/text';
import { demos as saveDemos, keep as saveKeep } from '@/routes/settings';
import type { PanelSettings } from '@/types/settings';

const props = defineProps<{ panel: PanelSettings }>();

const { t } = useText();
const dialog = useTemplateRef('dialog');

const demos = useForm({ demo_url: props.panel.demo_url ?? '' });

const keep = useForm({
    keep_ip_days: props.panel.keep_ip_days,
    keep_event_days: props.panel.keep_event_days,
});
const periods = () => [
    { value: null, text: t('Forever') },
    ...[30, 90, 180, 365, 730].map((value) => ({
        value,
        text: t(':count days', { count: value }),
    })),
];

/** Less time than before deletes something right now. */
function saveDays() {
    const action = () => keep.submit(saveKeep(), { preserveScroll: true });
    const shorter = (['keep_ip_days', 'keep_event_days'] as const).some(
        (field) => (keep[field] ?? Infinity) < (props.panel[field] ?? Infinity),
    );

    if (!shorter) {
        return action();
    }

    dialog.value?.ask({
        title: t('Delete what is older than that?'),
        text: t(
            'It happens now and every day from now on. It can not be undone.',
        ),
        confirm: t('Save and delete'),
        action,
    });
}
</script>

<template>
    <SettingsBlock
        :title="t('Demos')"
        :help="
            t(
                'If a site keeps the demos of your servers, each detection gets a button that opens the one of its match.',
            )
        "
        :form="demos"
        @save="demos.submit(saveDemos(), { preserveScroll: true })"
    >
        <div class="p-4 lg:p-5">
            <AppField
                v-model="demos.demo_url"
                :label="t('Address of the site')"
                :help="
                    t(
                        'Put {match} where the MatchID goes, like https://demos.example.com/?match={match}',
                    )
                "
                :error="demos.errors.demo_url"
                name="demo_url"
                type="url"
                maxlength="255"
                autocomplete="off"
                @input="demos.clearErrors()"
            />
        </div>
    </SettingsBlock>

    <DiscordStyle :style="panel.discord_style" />

    <SettingsBlock
        :title="t('How long to keep')"
        :help="
            t(
                'The address of a player is personal data. Bans always stay, they tell why the player is out.',
            )
        "
        :form="keep"
        @save="saveDays"
    >
        <div class="grid gap-4 p-4 sm:grid-cols-2 lg:p-5">
            <AppSelect
                v-model="keep.keep_ip_days"
                :label="t('IP addresses of players')"
                :error="keep.errors.keep_ip_days"
                :options="periods()"
            />
            <AppSelect
                v-model="keep.keep_event_days"
                :label="t('Detections and kicks')"
                :error="keep.errors.keep_event_days"
                :options="periods()"
            />
        </div>
    </SettingsBlock>

    <ConfirmDialog ref="dialog" />
</template>
