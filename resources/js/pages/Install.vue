<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { nextTick, ref, useTemplateRef, watch } from 'vue';
import AccountForm from '@/components/AccountForm.vue';
import AppField from '@/components/AppField.vue';
import AppSelect from '@/components/AppSelect.vue';
import GuestLayout from '@/components/GuestLayout.vue';
import { useText } from '@/lib/text';
import { store, database as testDatabase } from '@/routes/install';

const props = defineProps<{ drivers: string[] }>();

const page = usePage();
const { t } = useText();
const box = useTemplateRef<HTMLElement>('box');
const database = useForm({
    db_driver: props.drivers[0] ?? '',
    db_host: '127.0.0.1',
    db_port: '3306',
    db_name: '',
    db_user: '',
    db_password: '',
});
const tested = ref(false);
const names: Record<string, string> = {
    sqlite: t('SQLite, a file of the panel'),
    mysql: t('MySQL or MariaDB'),
};

watch(tested, async () => {
    await nextTick();
    box.value?.querySelector<HTMLElement>('input, select')?.focus();
});
</script>

<template>
    <GuestLayout :title="t('Install the panel')" plain>
        <div ref="box">
            <h1 class="text-2xl font-bold">{{ t('Install the panel') }}</h1>
            <p class="mt-2 mb-6 text-muted" aria-live="polite">
                {{
                    tested
                        ? t('Step 2 of 2: your account, the owner of the panel')
                        : t('Step 1 of 2: where to keep the data')
                }}
            </p>

            <p v-if="!drivers.length" role="alert" class="text-danger">
                {{
                    t(
                        'This PHP can not use any database. Turn on the extension pdo_sqlite or pdo_mysql and open this page again.',
                    )
                }}
            </p>

            <form
                v-else-if="!tested"
                class="grid gap-4 text-left"
                @submit.prevent="
                    database.submit(testDatabase(), {
                        onSuccess: () => (tested = true),
                    })
                "
            >
                <AppSelect
                    v-model="database.db_driver"
                    :label="t('Database')"
                    :options="
                        drivers.map((value) => ({ value, text: names[value] }))
                    "
                    @change="database.clearErrors()"
                />
                <template v-if="database.db_driver === 'mysql'">
                    <div class="grid grid-cols-[1fr_6rem] items-start gap-3">
                        <AppField
                            v-model="database.db_host"
                            :label="t('Address')"
                            :error="database.errors.db_host"
                            name="db_host"
                            required
                            maxlength="255"
                            autocomplete="off"
                            @input="database.clearErrors()"
                        />
                        <AppField
                            v-model="database.db_port"
                            :label="t('Port')"
                            :error="database.errors.db_port"
                            name="db_port"
                            required
                            inputmode="numeric"
                            maxlength="5"
                            autocomplete="off"
                            @input="database.clearErrors()"
                        />
                    </div>
                    <AppField
                        v-model="database.db_name"
                        :label="t('Name of the database')"
                        :help="t('It has to exist already, and be empty.')"
                        :error="database.errors.db_name"
                        name="db_name"
                        required
                        maxlength="255"
                        autocomplete="off"
                        @input="database.clearErrors()"
                    />
                    <AppField
                        v-model="database.db_user"
                        :label="t('User')"
                        :error="database.errors.db_user"
                        name="db_user"
                        required
                        maxlength="255"
                        autocomplete="off"
                        @input="database.clearErrors()"
                    />
                    <AppField
                        v-model="database.db_password"
                        :label="t('Password')"
                        :error="database.errors.db_password"
                        type="password"
                        name="db_password"
                        maxlength="255"
                        autocomplete="off"
                        @input="database.clearErrors()"
                    />
                </template>
                <p
                    v-if="database.errors.db_driver"
                    role="alert"
                    class="text-sm wrap-anywhere text-danger"
                >
                    {{ database.errors.db_driver }}
                </p>
                <button
                    class="mt-1 button w-full"
                    :disabled="database.processing"
                >
                    {{
                        database.processing
                            ? t('Testing...')
                            : t('Test and continue')
                    }}
                </button>
            </form>

            <AccountForm
                v-else
                v-slot="{ busy }"
                :action="store()"
                :extra="database.data()"
            >
                <p
                    v-if="page.props.errors.db_driver"
                    role="alert"
                    class="text-sm wrap-anywhere text-danger"
                >
                    {{ page.props.errors.db_driver }}
                </p>
                <button class="mt-1 button w-full" :disabled="busy">
                    {{ busy ? t('Installing...') : t('Install') }}
                </button>
                <button
                    type="button"
                    class="button w-full button-quiet"
                    :disabled="busy"
                    @click="tested = false"
                >
                    {{ t('Go back') }}
                </button>
            </AccountForm>
        </div>
    </GuestLayout>
</template>
