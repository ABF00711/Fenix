<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import { showSuccess, showError } from '@/Utils/message';
import { useAuthStore } from '@/Utils/auth';
import { Inertia } from '@inertiajs/inertia'
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();
const auth = useAuthStore();
const data = ref(usePage().props.data);
console.log(data.value);
const tmdbBase = import.meta.env.VITE_TMDB_IMAGE_BASE;

const formData = ref({
    id: data.value.id ?? '',
    series_id: data.value.series_id ?? '',
    season_number: data.value.season_number ?? '',
    description: data.value.description ?? '',
    thumbnail: data.value.thumbnail ?? '',
    tmdb_id: data.value.tmdb_id ?? '',
    vote_average: data.value.vote_average ?? '',
    air_date: data.value.air_date ?? '',
    release_year: data.value.release_year ?? '',
});

async function handleSubmit() {
    const editData = {
        id: formData.value.id,
        series_id: formData.value.series_id,
        season_number: formData.value.season_number,
        description: formData.value.description,
        thumbnail: formData.value.thumbnail,
        tmdb_id: formData.value.tmdb_id,
        vote_average: formData.value.vote_average,
        air_date: formData.value.air_date,
        release_year: formData.value.release_year,
    };

    try {
        const response = await axios.post('/season/edit', editData, {
            headers: {
                'Content-Type': 'application/json'
            }
        });

        const responseData = response.data;

        if (responseData.success) {
            showSuccess(responseData.message);
            Inertia.visit(`/series/season/${formData.value.series_id}`);
        } else {
            showError(responseData.message);
        }

    } catch (error) {
        if (error.response?.data?.message) {
            showError(error.response.data.message);
        } else {
            console.error('❌ Error saving season:', error);
            showError('Error saving season.');
        }
    }
}

async function handleTmdbImport() {
    if (!formData.value.tmdb_id || !formData.value.series_id || !formData.value.season_number) {
        showError('Please enter TMDB ID, Series ID, and Season Number first');
        return;
    }

    try {
        const response = await axios.get('/season/get_tmdb', {
            params: {
                tmdb_id: formData.value.tmdb_id,
                series_id: formData.value.series_id,
                season_number: formData.value.season_number
            }
        });
        const responseData = response.data;
        console.log(responseData);
        if (responseData.success) {
            // Update formData with imported data
            formData.value.tmdb_id = responseData.data.id;
            formData.value.description = responseData.data.overview;
            formData.value.air_date = responseData.data.air_date;
            formData.value.vote_average = Number(responseData.data.vote_average.toFixed(1));
            formData.value.thumbnail = responseData.data.poster_path ? tmdbBase + responseData.data.poster_path : '';

            // Extract year from air_date
            if (responseData.data.air_date) {
                formData.value.release_year = new Date(responseData.data.air_date).getFullYear();
            }
        } else {
            showError(responseData.data.status_message);
        }

    } catch (error) {
        if (error.response?.data?.message) {
            showError(error.response.data.message);
        } else {
            console.error('❌ Error importing from TMDB:', error);
            showError('Error importing from TMDB.');
        }
    }
}

const previewImage = (src) => {
    if (src) {
        window.open(src, '_blank');
    } else {
        showError('No image URL provided');
    }
};
</script>

<template>
    <Head title="Season Edit" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ __('Season Edit') }}
            </h2>
        </template>
        <div class="sm:px-6 lg:px-8">
            <div class="glass-card rounded-2xl px-6 py-8">
                <h1 class="text-2xl font-semibold text-gray-800 mb-8">{{ __('Season Edit') }}</h1>

                <form @submit.prevent="handleSubmit" class="space-y-6">

                    <!-- Row 1: Series ID, Season Number, TMDB ID with Import -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Series ID') }}</label>
                            <input v-model="formData.series_id" type="text"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Season Number') }}</label>
                            <input v-model="formData.season_number" type="number"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('TMDB ID') }}</label>
                            <div class="flex items-center gap-3">
                                <input v-model="formData.tmdb_id" type="text"
                                    class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">

                                <button type="button" @click="handleTmdbImport"
                                    :disabled="!formData.tmdb_id || !formData.series_id || !formData.season_number"
                                    class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-all shadow disabled:bg-gray-300 disabled:cursor-not-allowed">
                                    {{ __('Import') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Air Date, Release Year, Vote Average -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Air Date') }}</label>
                            <input v-model="formData.air_date" type="date"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Release Year') }}</label>
                            <input v-model="formData.release_year" type="number" min="1900" max="2100"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Vote Average') }}</label>
                            <input v-model="formData.vote_average" type="number" step="0.1" min="0" max="10"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>
                    </div>

                    <!-- Row 3: Description -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Description') }}</label>
                        <textarea v-model="formData.description" rows="5"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none"
                            placeholder="Enter season description...">
                        </textarea>
                    </div>

                    <!-- Row 4: Thumbnail Image -->
                    <div class="border-t pt-6 mt-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">{{ __('Season Thumbnail') }}</h3>

                        <div class="max-w-2xl">
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Thumbnail URL') }}</label>

                            <div class="flex items-center gap-3 mb-3">
                                <input v-model="formData.thumbnail" type="text" placeholder="Enter thumbnail image URL"
                                    class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">

                                <button type="button" @click="previewImage(formData.thumbnail)"
                                    :disabled="!formData.thumbnail"
                                    class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-all shadow disabled:bg-gray-300 disabled:cursor-not-allowed">
                                    {{ __('Preview') }}
                                </button>
                            </div>

                            <!-- Image Preview -->
                            <div v-if="formData.thumbnail" class="mt-3">
                                <img :src="formData.thumbnail" alt="Thumbnail Preview"
                                    class="h-48 w-auto rounded-md border border-gray-200 shadow-sm object-cover"
                                    @error="(e) => e.target.src = 'data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'200\' height=\'200\'%3E%3Crect fill=\'%23ddd\' width=\'200\' height=\'200\'/%3E%3Ctext fill=\'%23999\' x=\'50%25\' y=\'50%25\' dominant-baseline=\'middle\' text-anchor=\'middle\'%3EImage Error%3C/text%3E%3C/svg%3E'">
                            </div>
                        </div>
                    </div>

                    <!-- Save Button -->
                    <div class="flex justify-start pt-4">
                        <button type="submit"
                            class="px-12 py-3 bg-gradient-to-r from-primary-600 to-primary-500 text-white rounded-full font-medium hover:from-primary-700 hover:to-primary-600 transition-all shadow-lg">
                            {{ __('Save Season') }}
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Add any custom styles here if needed */
</style>
