<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Inertia } from '@inertiajs/inertia'
import { showSuccess, showError } from '@/Utils/message';
import { useAuthStore } from '@/Utils/auth'
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();
const auth = useAuthStore()
const data = ref(usePage().props.data);
const tmdbBase = import.meta.env.VITE_TMDB_IMAGE_BASE;

const formData = ref({
    imdbid: data.value.imdbid ?? '',
    tmdb_id: data.value.tmdbid ?? '',
    title: data.value.title ?? '',
    original_title: data.value.original_title ?? '',
    description: data.value.description ?? '',
    stars: data.value.actors ?? '',
    director: data.value.director ?? '',
    writer: data.value.writer ?? '',
    rating: data.value.rating ?? '',
    release: data.value.release ?? '',
    country: data.value.countries ?? '',
    genre: data.value.genre ?? '',
    genre_names: data.value.genre_names ?? '',
    runtime: data.value.runtime ?? '',
    video_quality: data.value.video_quality ?? '',
    is_paid: data.value.is_paid ?? '',
    enable_download: data.value.enable_download ?? '',
    total_rating: data.value.total_rating ?? '',
    today_view: data.value.today_view ?? '',
    weekly_view: data.value.weekly_view ?? '',
    monthly_view: data.value.monthly_view ?? '',
    thumbnail: data.value.thumbnail ?? '',
    bg_url: data.value.bg_url ?? '',
    card_url: data.value.card_url ?? '',
    trailler_youtube_source: data.value.trailler_youtube_source ?? '',
    vote_average: data.value.vote_average ?? '',
});

async function handleSubmit() {
    const editData = {
        id: data.value.videos_id,
        title: formData.value.title,
        original_title: formData.value.original_title,
        tmdb_id: formData.value.tmdb_id,
        imdbid: formData.value.imdbid,
        description: formData.value.description,
        genre: formData.value.genre,
        release: formData.value.release,
        video_quality: formData.value.video_quality,
        is_paid: formData.value.is_paid,
        enable_download: formData.value.enable_download,
        trailler_youtube_source: formData.value.trailler_youtube_source,
        card_url: formData.value.card_url,
        bg_url: formData.value.bg_url,
    };

    try {
        const response = await axios.post('/movie_vod/edit', editData, {
            headers: {
                'Content-Type': 'application/json'
            }
        });

        const responseData = response.data;

        if (responseData.success) {
            showSuccess(responseData.message);
            
            // Redirect to movie list page after successful save
            Inertia.visit(`/movie_vod/index?order=desc&page=1&search=${formData.value.title}&sort=release`);
        } else {
            showError(responseData.message);
        }

    } catch (error) {
        if (error.response?.data?.message) {
            showError(error.response.data.message);
        } else {
            console.error('❌ Error saving video:', error);
            showError('Error saving video.');
        }
    }
}

async function handleTmdbImport() {
    if (!formData.value.tmdb_id) {
        showError('Please enter TMDB ID first');
        return;
    }

    try {
        const response = await axios.get('/movie_vod/get_tmdb', {
            params: {
                tmdb_id: formData.value.tmdb_id
            }
        });
       const responseData = response.data;       

        if (responseData.success) {
            if(responseData.data.success === false){
                showError(responseData.data.status_message);
                return;
            }
            showSuccess(responseData.message);
            // Update formData with imported data
            formData.value.tmdbid = responseData.data.id;
            formData.value.imdbid = responseData.data.imdb_id;
            formData.value.title = responseData.data.title;
            formData.value.original_title = responseData.data.original_title;
            formData.value.description = responseData.data.overview;
            formData.value.genre = responseData.data.genres.map(g => g.id).join(',');
            formData.value.genre_names = responseData.data.genres.map(g => g.name).join(', ');
            formData.value.country = responseData.data.production_countries;
            formData.value.release = responseData.data.release_date;
            formData.value.runtime = responseData.data.runtime;
            formData.value.vote_average = Number(responseData.data.vote_average.toFixed(1));
            formData.value.stars = responseData.data.credits.cast.slice(0, 5).map(c => ({ actor_name: c.name }));
            formData.value.card_url = responseData.data.poster_path ? tmdbBase + responseData.data.poster_path : '';
            formData.value.bg_url = responseData.data.backdrop_path ? tmdbBase + responseData.data.backdrop_path : '';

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

    <Head title="Movie Edit" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ __('Movie Edit') }}
            </h2>
        </template>
        <div class="sm:px-6 lg:px-8">
            <div class="glass-card rounded-2xl px-6 py-8">
                <h1 class="text-2xl font-semibold text-gray-800 mb-8">{{ __('Movie Edit') }}</h1>
                <form @submit.prevent="handleSubmit" class="space-y-6">
                    <!-- Row 1: Title and IDs with Import Buttons -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Title') }}</label>
                            <input v-model="formData.title" type="text"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('IMDB ID') }}</label>
                            <div class="flex items-center gap-3">
                                <input v-model="formData.imdbid" type="text"
                                    class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">

                                <button type="button" @click="handleImdbImport" :disabled="!formData.imdbid"
                                    class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-all shadow disabled:bg-gray-300 disabled:cursor-not-allowed">
                                    {{ __('Import') }}
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('TMDB ID') }}</label>
                            <div class="flex items-center gap-3">
                                <input v-model="formData.tmdb_id" type="text"
                                    class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">

                                <button type="button" @click="handleTmdbImport" :disabled="!formData.tmdb_id"
                                    class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-all shadow disabled:bg-gray-300 disabled:cursor-not-allowed">
                                    {{ __('Import') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Genre and Release -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Genre') }}</label>
                            <input v-model="formData.genre_names" type="text" disabled
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Release Date') }}</label>
                            <input v-model="formData.release" type="date"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>
                    </div>

                    <!-- Row 3: Stars -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Stars') }}</label>
                        <textarea :value="formData.stars.map(a => a.actor_name).join(', ')" disabled rows="3"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                </textarea>
                    </div>

                    <!-- Row 4: Country and Video Quality -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Country') }}</label>
                            <input :value="formData.country.map(a => a.name).join(', ')" disabled type="text"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Video Quality') }}</label>
                            <input v-model="formData.video_quality" type="text"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>
                    </div>

                    <!-- Row 5: Trailer and Toggles -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Trailer (YouTube)') }}</label>
                            <input v-model="formData.trailler_youtube_source" type="text"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div class="flex items-center space-x-8 mt-6">
                            <div class="flex items-center space-x-3">
                                <label class="block text-sm font-medium text-gray-700">{{ __('Download') }}</label>
                                <button type="button" @click="formData.enable_download = !formData.enable_download"
                                    :class="[
                                        'relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:ring-2 focus:ring-orange-400 focus:ring-offset-2',
                                        formData.enable_download ? 'bg-green-500' : 'bg-gray-300'
                                    ]">
                                    <span :class="[
                                        'inline-block h-4 w-4 transform bg-white rounded-full transition-transform',
                                        formData.enable_download ? 'translate-x-6' : 'translate-x-1'
                                    ]"></span>
                                </button>
                            </div>

                            <div class="flex items-center space-x-3">
                                <label class="block text-sm font-medium text-gray-700">{{ __('Paid') }}</label>
                                <button type="button" @click="formData.is_paid = !formData.is_paid" :class="[
                                    'relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:ring-2 focus:ring-orange-400 focus:ring-offset-2',
                                    formData.is_paid ? 'bg-green-500' : 'bg-gray-300'
                                ]">
                                    <span :class="[
                                        'inline-block h-4 w-4 transform bg-white rounded-full transition-transform',
                                        formData.is_paid ? 'translate-x-6' : 'translate-x-1'
                                    ]"></span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Row 6: Description -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Description') }}</label>
                        <textarea v-model="formData.description" rows="4"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                </textarea>
                    </div>

                    <!-- Row 7: Image Links -->
                    <div class="border-t pt-6 mt-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">{{ __('Images') }}</h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Thumbnail Image Link -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Thumbnail Image URL') }}</label>

                                <div class="flex items-center gap-3 mb-3">
                                    <input v-model="formData.card_url" type="text"
                                        placeholder="Enter thumbnail image URL"
                                        class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">

                                    <button type="button" @click="previewImage(formData.card_url)"
                                        :disabled="!formData.card_url"
                                        class="px-4 py-2 bg-purple-500 text-white rounded-lg hover:bg-purple-600 transition-all shadow disabled:bg-gray-300 disabled:cursor-not-allowed">
                                        {{ __('Preview') }}
                                    </button>
                                </div>

                                <!-- Image Preview -->
                                <div v-if="formData.card_url" class="mt-3">
                                    <img :src="formData.card_url" alt="Thumbnail Preview"
                                        class="h-40 w-auto rounded-md border border-gray-200 shadow-sm object-cover"
                                        @error="(e) => e.target.src = 'data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'200\' height=\'200\'%3E%3Crect fill=\'%23ddd\' width=\'200\' height=\'200\'/%3E%3Ctext fill=\'%23999\' x=\'50%25\' y=\'50%25\' dominant-baseline=\'middle\' text-anchor=\'middle\'%3EImage Error%3C/text%3E%3C/svg%3E'">
                                </div>
                            </div>

                            <!-- Poster Image Link -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Backdrop Image URL</label>

                                <div class="flex items-center gap-3 mb-3">
                                    <input v-model="formData.bg_url" type="text" placeholder="Enter backdrop image URL"
                                        class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">

                                    <button type="button" @click="previewImage(formData.bg_url)"
                                        :disabled="!formData.bg_url"
                                        class="px-4 py-2 bg-purple-500 text-white rounded-lg hover:bg-purple-600 transition-all shadow disabled:bg-gray-300 disabled:cursor-not-allowed">
                                        {{ __('Preview') }}
                                    </button>
                                </div>

                                <!-- Image Preview -->
                                <div v-if="formData.bg_url" class="mt-3">
                                    <img :src="formData.bg_url" alt="Backdrop Preview"
                                        class="h-40 w-auto rounded-md border border-gray-200 shadow-sm object-cover"
                                        @error="(e) => e.target.src = 'data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'200\' height=\'200\'%3E%3Crect fill=\'%23ddd\' width=\'200\' height=\'200\'/%3E%3Ctext fill=\'%23999\' x=\'50%25\' y=\'50%25\' dominant-baseline=\'middle\' text-anchor=\'middle\'%3EImage Error%3C/text%3E%3C/svg%3E'">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Save Button -->
                    <div class="flex justify-start pt-4">
                        <button type="submit"
                            class="px-12 py-3 bg-gradient-to-r from-primary-600 to-primary-500 text-white rounded-full font-medium hover:from-primary-700 hover:to-primary-600 transition-all shadow-lg">
                            {{ __('Save Movie') }}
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