<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Save } from 'lucide-vue-next';
import { update } from '@/actions/App/Http/Controllers/Admin/ContentController';
import SeoHead from '@/components/common/SeoHead.vue';
import UiButton from '@/components/ui/UiButton.vue';
import UiCard from '@/components/ui/UiCard.vue';
import UiInput from '@/components/ui/UiInput.vue';
import UiLabel from '@/components/ui/UiLabel.vue';
import { useToast } from '@/composables/useToast';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { SeoMetaPayload } from '@/types/content';

defineOptions({ layout: AdminLayout });

interface Integrations {
    joinModal: { discordWebhookUrl: string };
    leave: { discordWebhookUrl: string };
    whatsapp: {
        baseUrl: string;
        username: string;
        password: string;
        deviceId: string;
        communityId: string;
        groupId: string;
    };
}

const props = defineProps<{
    integrations: Integrations;
    hasWhatsappPassword: boolean;
    seo: SeoMetaPayload;
}>();

const toast = useToast();
const form = useForm<Integrations>(
    JSON.parse(JSON.stringify(props.integrations)) as Integrations,
);
const webhookPlaceholder = 'https://discord.com/api/webhooks/...';

function save() {
    form.put(update.url(), {
        preserveScroll: true,
        onSuccess: () => (form.whatsapp.password = ''),
        onError: (errors) => toast.error(Object.values(errors)[0]),
    });
}
</script>

<template>
    <SeoHead :seo="seo" />

    <form class="min-w-0 space-y-6" @submit.prevent="save">
        <UiCard class="space-y-5 p-5">
            <div>
                <h2 class="font-heading text-xl font-bold uppercase">
                    Webhook Discord
                </h2>
                <p class="text-[11px] text-white/45">
                    Hanya disimpan di server, tidak pernah dikirim ke
                    pengunjung.
                </p>
            </div>
            <div>
                <UiLabel for="discord-webhook">
                    Webhook Notifikasi Pelamar
                </UiLabel>
                <UiInput
                    id="discord-webhook"
                    v-model="form.joinModal.discordWebhookUrl"
                    type="url"
                    :placeholder="webhookPlaceholder"
                />
            </div>
            <div>
                <UiLabel for="leave-webhook">Webhook Form Perizinan</UiLabel>
                <UiInput
                    id="leave-webhook"
                    v-model="form.leave.discordWebhookUrl"
                    type="url"
                    :placeholder="webhookPlaceholder"
                />
                <p class="mt-1 text-[10px] text-white/40">
                    Selama webhook ini dan grup WhatsApp sama-sama kosong,
                    anggota tidak bisa mengirim izin.
                </p>
            </div>
        </UiCard>

        <UiCard class="space-y-5 p-5">
            <div>
                <h2 class="font-heading text-xl font-bold uppercase">
                    WhatsApp (GoWA)
                </h2>
                <p class="text-[11px] text-white/45">
                    Pengumuman → komunitas. Izin & pendaftaran baru → grup (tag
                    semua). Update status → nomor pelamar.
                </p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <UiLabel for="wa-url">URL Server GoWA</UiLabel>
                    <UiInput
                        id="wa-url"
                        v-model="form.whatsapp.baseUrl"
                        type="url"
                        placeholder="https://gowa.example.com"
                    />
                </div>
                <div>
                    <UiLabel for="wa-username">Username</UiLabel>
                    <UiInput
                        id="wa-username"
                        v-model="form.whatsapp.username"
                        autocomplete="off"
                    />
                </div>
                <div>
                    <UiLabel for="wa-password">
                        Password
                        {{
                            hasWhatsappPassword
                                ? '(tersimpan, kosongkan jika tidak diubah)'
                                : ''
                        }}
                    </UiLabel>
                    <UiInput
                        id="wa-password"
                        v-model="form.whatsapp.password"
                        type="password"
                        autocomplete="new-password"
                    />
                </div>
                <div class="sm:col-span-2">
                    <UiLabel for="wa-device">Device ID (opsional)</UiLabel>
                    <UiInput id="wa-device" v-model="form.whatsapp.deviceId" />
                    <p class="mt-1 text-[10px] text-white/40">
                        Isi bila akun GoWA terhubung ke lebih dari satu
                        perangkat.
                    </p>
                </div>
                <div>
                    <UiLabel for="wa-community">ID Grup Pengumuman Komunitas</UiLabel>
                    <UiInput
                        id="wa-community"
                        v-model="form.whatsapp.communityId"
                        placeholder="120363...@g.us"
                    />
                </div>
                <div>
                    <UiLabel for="wa-group">ID Grup</UiLabel>
                    <UiInput
                        id="wa-group"
                        v-model="form.whatsapp.groupId"
                        placeholder="120363...@g.us"
                    />
                </div>
            </div>
        </UiCard>

        <div class="flex justify-end">
            <UiButton type="submit" :disabled="form.processing">
                <Save class="h-4 w-4" aria-hidden="true" />
                <span>{{ form.processing ? 'Menyimpan...' : 'Simpan' }}</span>
            </UiButton>
        </div>
    </form>
</template>
