<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Header from '@/Layouts/Header.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Inertia } from '@inertiajs/inertia'
import { showSuccess, showError } from '@/Utils/message'; // Import toast functions
import { useAuthStore } from '@/Utils/auth'
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();
const auth = useAuthStore()
const channel = ref(usePage().props.channel || {});
console.log(channel.value);

const formData = ref({
    id:channel.value.live_tv_id,
    name: channel.value.tv_name,
    logo: channel.value.thumbnail,
    channel_id: channel.value.channel_id,
    country: channel.value.country,
    category: channel.value.categories,    
    source: channel.value.streams[0].source,
    label: channel.value.streams[0].label,
    quality: channel.value.streams[0].quality,
    live_tv_url_id: channel.value.streams[0].live_tv_url_id,
    url: channel.value.streams[0].url,
    status: channel.value.publish,
});

async function handleSubmit() {
    try {
        const response = await axios.post('/channels/update', formData.value);
        const data = response.data;

        if (data.success) {
            showSuccess(data.message); // ✅ success toast
            Inertia.visit('/channels/index');
        } else {
            showError(data.message); // ❌ error toast
        }

    } catch (error) {
        // Handle validation errors (422)
        if (error.response?.status === 422 && error.response.data.errors) {
            const errors = error.response.data.errors;
            for (const key in errors) {
                if (errors[key]?.length) {
                    showError(errors[key][0]); // show first validation error
                    break;
                }
            }
        } else if (error.response?.data?.message) {
            showError(error.response.data.message);
        } else {
            console.error('❌ Error updating channel:', error);
            showError('Error saving channel.'); // ❌ generic error toast
        }
    }
}

</script>

<template>

    <Head title="Channel" />

    <AuthenticatedLayout :title="__('Channel')" :desc="__('Edit Channel Details')">

        <div class="glass-card rounded-2xl px-6 py-8">
            <form @submit.prevent="handleSubmit">
                <div class="">
                    <!-- Row 1 -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{ __('NAME') }}
                            </label>
                            <input v-model="formData.name" type="text"
                                placeholder="002 Radio TV"
                                class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{ __('LOGO') }}
                            </label>
                            <input v-model="formData.logo" type="text"
                                placeholder="https://i.imgur.com/7oNe8xj.png"
                                class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{ __('CHANNEL ID') }}
                            </label>
                            <input v-model="formData.channel_id" type="text"
                                placeholder="002RadioTV.do"
                                class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{ __('COUNTRY') }} <span class="text-red-600"></span>
                            </label>
                            <div class="relative">
                                <input v-model="formData.country" type="text"
                                    placeholder="Dominican Republic"
                                    class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                            </div>
                        </div>
                    </div>
                    <!-- Row 4 -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{ __('CATEGORY') }}
                            </label>
                            <input v-model="formData.category" type="text"
                                placeholder="Sports"
                                class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{ __('SOURCE') }}
                            </label>
                            <input v-model="formData.source" type="text"
                                placeholder="SD"
                                class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{ __('QUALITY') }}
                            </label>
                            <input v-model="formData.quality" type="text"
                                placeholder="720p"
                                class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                        </div>
                    </div>

                    <!-- Row 5 -->
                    <div class="grid grid-cols-2 gap-6 mb-6">
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{ __('URL') }}
                            </label>
                            <input v-model="formData.url" type="text"
                                placeholder="https://cdn.002radio.com:3909/live/radio002live.m3u8"
                                class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                        </div>
                </div>

                <!-- Row 5 -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            {{ __('ACTIVE') }}
                        </label>
                        <button type="button" @click="formData.status = !formData.status" :class="[
                            'relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-orange-400 focus:ring-offset-2 align-bottom',
                            formData.status ? 'bg-green-500' : 'bg-gray-300'
                        ]">
                            <span :class="[
                                'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
                                formData.status ? 'translate-x-6' : 'translate-x-1'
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
