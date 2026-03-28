<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Inertia } from '@inertiajs/inertia'
import { showSuccess, showError } from '@/Utils/message';
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();

const notification = ref(usePage().props.notification || {});
console.log(notification.value);

const formData = ref({
    id: notification.value.id,
    text_en: notification.value.text_en || '',
    text_es: notification.value.text_es || '',
    active: notification.value.active !== undefined ? notification.value.active : true,
});

async function handleSubmit() {
    try {
        const response = await axios.post('/notifications/update', formData.value);
        const data = response.data;

        if (data.success) {
            showSuccess(data.message);
            Inertia.visit('/notifications/index');
        } else {
            showError(data.message);
        }

    } catch (error) {
        // Handle validation errors (422)
        if (error.response?.status === 422 && error.response.data.errors) {
            const errors = error.response.data.errors;
            for (const key in errors) {
                if (errors[key]?.length) {
                    showError(errors[key][0]);
                    break;
                }
            }
        } else if (error.response?.data?.message) {
            showError(error.response.data.message);
        } else {
            console.error('❌ Error updating notification:', error);
            showError('Error saving notification.');
        }
    }
}

</script>

<template>

    <Head :title="__('Notification')">
        <!-- Custom favicon -->
        <link rel="icon" type="image/png" href="/img/logo.png" />
    </Head>

    <AuthenticatedLayout :title="__('Notification')" :desc="__('Edit the Notification')">

        <div class="glass-card rounded-2xl px-6 py-8">
            <form @submit.prevent="handleSubmit">
                <div class="">
                    <!-- Row 1 -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{ __('Title (English)') }} <span class="text-red-600">*</span>
                            </label>
                            <textarea v-model="formData.text_en" rows="4"
                                :placeholder="__('Enter notification text in English')"
                                class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{ __('Title (Spanish)') }} <span class="text-red-600">*</span>
                            </label>
                            <textarea v-model="formData.text_es" rows="4"
                                :placeholder="__('Enter notification text in Spanish')"
                                class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                        </div>
                    </div>

                    <!-- Row 2 -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{ __('Active') }}
                            </label>
                            <button type="button" @click="formData.active = !formData.active" :class="[
                                'relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-orange-400 focus:ring-offset-2 align-bottom',
                                formData.active ? 'bg-green-500' : 'bg-gray-300'
                            ]">
                                <span :class="[
                                    'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
                                    formData.active ? 'translate-x-6' : 'translate-x-1'
                                ]" />
                            </button>
                            <span class="ml-3 text-sm font-medium text-gray-700"></span>
                        </div>
                    </div>
                </div>
                <!-- Save Button -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                    <button type="submit"
                        class="px-16 py-3 bg-gradient-to-r from-primary-600 to-primary-500 text-white rounded-full font-medium hover:from-primary-700 hover:to-primary-600 transition-all shadow-lg">
                        {{ __('Save') }}
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Add any custom styles here if needed */
</style>
