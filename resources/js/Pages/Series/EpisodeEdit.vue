<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import { showSuccess, showError } from '@/Utils/message';
import { useAuthStore } from '@/Utils/auth';
import { Inertia } from '@inertiajs/inertia'
const auth = useAuthStore();
const data = ref(usePage().props.data);
const tmdbBase = import.meta.env.VITE_TMDB_IMAGE_BASE;
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();
const formData = ref({
    id: data.value.id ?? '',
    series_id: data.value.series_id ?? '',
    season_id: data.value.season_id ?? '',
    tmdb_id: data.value.tmdb_id ?? '',
    episode_number: data.value.episode_number ?? '',
    title: data.value.title ?? '',
    description: data.value.description ?? '',
    source_type: data.value.source_type ?? '',
    video_url: data.value.video_url ?? '',
    run_time: data.value.run_time ?? '',
    vote_average: data.value.vote_average ?? '',
    still_path: data.value.still_path ?? '',
    cover: data.value.cover ?? '',
    subtitles: data.value.subtitles ?? '',
    audio_tracks: data.value.audio_tracks ?? '',
    subtitle_tracks: data.value.subtitle_tracks ?? '',
    release_date: data.value.release_date ?? '',
});

async function handleSubmit() {
    const editData = {
        id: formData.value.id,
        series_id: formData.value.series_id,
        season_id: formData.value.season_id,
        tmdb_id: formData.value.tmdb_id,
        episode_number: formData.value.episode_number,
        title: formData.value.title,
        description: formData.value.description,
        source_type: formData.value.source_type,
        video_url: formData.value.video_url,
        run_time: formData.value.run_time,
        vote_average: formData.value.vote_average,
        still_path: formData.value.still_path,
        cover: formData.value.cover,
        subtitles: formData.value.subtitles,
        audio_tracks: formData.value.audio_tracks,
        subtitle_tracks: formData.value.subtitle_tracks,
        release_date: formData.value.release_date,
    };

    try {
        const response = await axios.post('/episode/edit', editData, {
            headers: {
                'Content-Type': 'application/json'
            }
        });

        const responseData = response.data;

        if (responseData.success) {
            showSuccess(responseData.message);
            Inertia.visit(`/series/episode/${formData.value.season_id}`);
        } else {
            showError(responseData.message);
        }

    } catch (error) {
        if (error.response?.data?.message) {
            showError(error.response.data.message);
        } else {
            console.error('❌ Error saving episode:', error);
            showError('Error saving episode.');
        }
    }
}

async function handleTmdbImport() {
    if (!formData.value.series_id || !formData.value.season_id || !formData.value.episode_number) {
        showError('Please enter TMDB ID, Series ID, Season ID, and Episode Number first');
        return;
    }

    try {
        const response = await axios.get('/episode/get_tmdb', {
            params: {
                tmdb_id: formData.value.tmdb_id,
                series_id: formData.value.series_id,
                season_id: formData.value.season_id,
                episode_number: formData.value.episode_number
            }
        });

        const responseData = response.data;

        if (responseData.success) {
            showSuccess(responseData.message);
            // Update formData with imported data
            formData.value.tmdb_id = responseData.data.id;
            formData.value.title = responseData.data.name;
            formData.value.description = responseData.data.overview;
            formData.value.vote_average = Number(responseData.data.vote_average.toFixed(1));
            formData.value.release_date = responseData.data.air_date;
            formData.value.run_time = responseData.data.runtime;
            formData.value.cover = responseData.data.still_path ? tmdbBase + responseData.data.still_path : '';
            formData.value.still_path = responseData.data.still_path;
        } else {
            showError(responseData.message);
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
    <Head title="Episode Edit" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ __('Episode Edit') }}
            </h2>
        </template>
        <div class="sm:px-6 lg:px-8">
            <div class="glass-card rounded-2xl px-6 py-8">
                <h1 class="text-2xl font-semibold text-gray-800 mb-8">{{ __('Episode Edit') }}</h1>

                <form @submit.prevent="handleSubmit" class="space-y-6">

                    <!-- Row 1: IDs with Import Button -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Series ID') }}</label>
                            <input v-model="formData.series_id" type="text"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Season ID') }}</label>
                            <input v-model="formData.season_id" type="text"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Episode Number') }}</label>
                            <input v-model="formData.episode_number" type="number"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('TMDB ID') }}</label>
                            <div class="flex items-center gap-3">
                                <input v-model="formData.tmdb_id" type="text"
                                    class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">

                                <button type="button" @click="handleTmdbImport"
                                    :disabled="!formData.series_id || !formData.season_id || !formData.episode_number"
                                    class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-all shadow disabled:bg-gray-300 disabled:cursor-not-allowed whitespace-nowrap">
                                    {{ __('Import') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Title -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Title</label>
                        <input v-model="formData.title" type="text"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                    </div>

                    <!-- Row 3: Description -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Description') }}</label>
                        <textarea v-model="formData.description" rows="4"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none"
                            placeholder="Enter episode description...">
                        </textarea>
                    </div>

                    <!-- Row 4: Video Info -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Source Type') }}</label>
                            <input v-model="formData.source_type" type="text" placeholder="e.g., YouTube, Vimeo, Direct"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Run Time (minutes)') }}</label>
                            <input v-model="formData.run_time" type="number"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Vote Average') }}</label>
                            <input v-model="formData.vote_average" type="number" step="0.1" min="0" max="10"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>
                    </div>

                    <!-- Row 5: Video URL -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Video URL') }}</label>
                        <input v-model="formData.video_url" type="text" placeholder="Enter video URL"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                    </div>

                    <!-- Row 6: Release Date -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Release Date') }}</label>
                            <input v-model="formData.release_date" type="date"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>
                    </div>

                    <!-- Row 7: Audio & Subtitle Tracks -->
                    <div class="border-t pt-6 mt-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">{{ __('Media Tracks') }}</h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Audio Tracks') }}</label>
                                <textarea v-model="formData.audio_tracks" rows="3"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                    placeholder="Enter audio tracks info (e.g., English, Spanish, French)">
                                </textarea>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Subtitle Tracks') }}</label>
                                <textarea v-model="formData.subtitle_tracks" rows="3"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none"
                                    placeholder="Enter subtitle tracks info (e.g., English, Spanish, French)">
                                </textarea>
                            </div>
                        </div>

                    </div>

                    <!-- Row 8: Still Image -->
                    <div class="border-t pt-6 mt-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">{{ __('Episode Still Image') }}</h3>

                        <div class="max-w-2xl">
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Still Path URL') }}</label>

                            <div class="flex items-center gap-3 mb-3">
                                <input v-model="formData.cover" type="text" placeholder="Enter still image URL"
                                    class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">

                                <button type="button" @click="previewImage(formData.cover)"
                                    :disabled="!formData.cover"
                                    class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-all shadow disabled:bg-gray-300 disabled:cursor-not-allowed">
                                    Preview
                                </button>
                            </div>

                            <!-- Image Preview -->
                            <div v-if="formData.cover" class="mt-3">
                                <img :src="formData.cover" alt="Still Preview"
                                    class="h-48 w-auto rounded-md border border-gray-200 shadow-sm object-cover"
                                    @error="(e) => e.target.src = 'data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'200\' height=\'200\'%3E%3Crect fill=\'%23ddd\' width=\'200\' height=\'200\'/%3E%3Ctext fill=\'%23999\' x=\'50%25\' y=\'50%25\' dominant-baseline=\'middle\' text-anchor=\'middle\'%3EImage Error%3C/text%3E%3C/svg%3E'">
                            </div>
                        </div>
                    </div>

                    <!-- Save Button -->
                    <div class="flex justify-start pt-4">
                        <button type="submit"
                            class="px-12 py-3 bg-gradient-to-r from-primary-600 to-primary-500 text-white rounded-full font-medium hover:from-primary-700 hover:to-primary-600 transition-all shadow-lg">
                            {{ __('Save Episode') }}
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
