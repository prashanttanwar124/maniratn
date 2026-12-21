<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import PageHeader from '@/components/PageHeader.vue';
import TwoFactorRecoveryCodes from '@/components/TwoFactorRecoveryCodes.vue';
import TwoFactorSetupModal from '@/components/TwoFactorSetupModal.vue';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { disable, enable, show } from '@/routes/two-factor';
import { BreadcrumbItem } from '@/types';
import { Form, Head } from '@inertiajs/vue3';
import { Lock, ShieldBan, ShieldCheck } from 'lucide-vue-next';
import Button from 'primevue/button';
import Tag from 'primevue/tag';
import { onUnmounted, ref } from 'vue';

interface Props {
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
}

withDefaults(defineProps<Props>(), {
    requiresConfirmation: false,
    twoFactorEnabled: false,
});

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Two-Factor Authentication',
        href: show.url(),
    },
];

const { hasSetupData, clearTwoFactorAuthData } = useTwoFactorAuth();
const showSetupModal = ref<boolean>(false);

onUnmounted(() => {
    clearTwoFactorAuthData();
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Two-Factor Authentication" />
        <SettingsLayout>
            <PageHeader
                title="Two-Factor Authentication"
                subtitle="Add an extra verification step during sign-in using an authenticator app."
                :icon="Lock"
                :breadcrumbs="[{ label: 'Dashboard', href: '/dashboard' }, { label: 'Administration' }, { label: 'Two-Factor Auth' }]"
            >
                <template #meta>
                    <Tag :value="twoFactorEnabled ? 'Enabled' : 'Disabled'" :severity="twoFactorEnabled ? 'success' : 'danger'" />
                </template>
            </PageHeader>

            <div class="erp-panel max-w-3xl p-6 space-y-5">
                <HeadingSmall title="Authenticator App Protection" description="Protect administrative and billing sessions with time-based one-time codes." />

                <div v-if="!twoFactorEnabled" class="flex flex-col items-start justify-start space-y-4">
                    <p class="text-sm text-surface-600 leading-relaxed">
                        When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.
                    </p>

                    <div>
                        <Button v-if="hasSetupData" size="small" @click="showSetupModal = true">
                            <ShieldCheck class="h-4 w-4 mr-1.5" :stroke-width="1.65" />
                            Continue Setup
                        </Button>
                        <Form v-else v-bind="enable.form()" @success="showSetupModal = true" #default="{ processing }">
                            <Button type="submit" size="small" :disabled="processing">
                                <ShieldCheck class="h-4 w-4 mr-1.5" :stroke-width="1.65" />
                                Enable 2FA
                            </Button>
                        </Form>
                    </div>
                </div>

                <div v-else class="flex flex-col items-start justify-start space-y-4">
                    <p class="text-sm text-surface-600 leading-relaxed">
                        With two-factor authentication enabled, you will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.
                    </p>

                    <TwoFactorRecoveryCodes />

                    <div class="relative inline pt-2">
                        <Form v-bind="disable.form()" #default="{ processing }">
                            <Button severity="danger" outlined size="small" type="submit" :disabled="processing">
                                <ShieldBan class="h-4 w-4 mr-1.5" :stroke-width="1.65" />
                                Disable 2FA
                            </Button>
                        </Form>
                    </div>
                </div>

                <TwoFactorSetupModal v-model:isOpen="showSetupModal" :requiresConfirmation="requiresConfirmation" :twoFactorEnabled="twoFactorEnabled" />
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
