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
const tmdbBase = import.meta.env.VITE_TMDB_IMAGE_BASE



const formData = ref({
    id: data.value.id ?? '',
    title: data.value.title ?? '',
    seo_title: data.value.seo_title ?? '',
    slug: data.value.slug ?? '',
    description: data.value.description ?? '',
    genre: data.value.genre ?? '',
    genre_names: data.value.genre_names ?? '',
    country: data.value.country ?? '',
    countries: data.value.countries ?? [],
    poster: data.value.poster ?? '',
    thumbnail: data.value.thumbnail ?? '',
    backdrop: data.value.backdrop ?? '',
    card_url: data.value.card_url ?? '',
    bg_url: data.value.bg_url ?? '',
    stars: data.value.stars ?? '',
    actors: data.value.actors ?? '',
    director: data.value.director ?? '',
    writer: data.value.writer ?? '',
    cover: data.value.cover ?? '',
    language: data.value.language ?? '',
    imdb_id: data.value.imdb_id ?? '',
    tmdb_id: data.value.tmdb_id ?? '',
    publication: data.value.publication ?? '',
    first_air_date: data.value.first_air_date ?? '',
    last_air_date: data.value.last_air_date ?? '',
    vote_average: data.value.vote_average ?? '',
    rating: data.value.rating ?? '',
    release: data.value.release ?? '',
    has_season: data.value.has_season ?? false,
});

async function handleSubmit() {
    const editData = {
        id: formData.value.id,
        title: formData.value.title,
        seo_title: formData.value.seo_title,
        slug: formData.value.slug,
        description: formData.value.description,
        genre: formData.value.genre,
        country: formData.value.country,
        countries: formData.value.countries,
        poster: formData.value.poster,
        thumbnail: formData.value.thumbnail,
        backdrop: formData.value.backdrop,
        card_url: formData.value.card_url,
        bg_url: formData.value.bg_url,
        stars: formData.value.stars,
        actors: formData.value.actors,
        director: formData.value.director,
        writer: formData.value.writer,
        cover: formData.value.cover,
        language: formData.value.language,
        imdb_id: formData.value.imdb_id,
        tmdb_id: formData.value.tmdb_id,
        publication: formData.value.publication,
        first_air_date: formData.value.first_air_date,
        last_air_date: formData.value.last_air_date,
        vote_average: formData.value.vote_average,
        rating: formData.value.rating,
        release: formData.value.release,
        has_season: formData.value.has_season,
    };

    try {
        const response = await axios.post('/series/edit', editData, {
            headers: {
                'Content-Type': 'application/json'
            }
        });

        const responseData = response.data;

        if (responseData.success) {
            showSuccess(responseData.message);
            Inertia.visit(`/series/index?order=desc&page=1&search=${formData.value.title}&sort=release`);
        } else {
            showError(responseData.message);
        }

    } catch (error) {
        if (error.response?.data?.message) {
            showError(error.response.data.message);
        } else {
            console.error('❌ Error saving series:', error);
            showError('Error saving series.');
        }
    }
}
async function handleTmdbImport() {
    try {
        const response = await axios.get('/series/get_tmdb', {
            params: {
                tmdb_id: formData.value.tmdb_id
            }
        });

        const responseData = response.data;
       console.log(responseData);

        if (responseData.success) {
            showSuccess(responseData.message);
            // Update formData with imported data
            formData.value.tmdb_id = responseData.data.id;
            formData.value.imdb_id = responseData.data.external_ids.imdb_id;
            formData.value.title = responseData.data.name;
            formData.value.original_title = responseData.data.original_name;
            formData.value.seo_title = responseData.data.name;
            formData.value.description = responseData.data.overview;
            formData.value.slug = responseData.data.name.toLowerCase().replace(/ /g, '-').replace(/[^\w-]+/g, '');
            formData.value.genre = responseData.data.genres.map(g => g.id).join(',');
            formData.value.genre_names = responseData.data.genres.map(g => g.name).join(', ');
            formData.value.countries = responseData.data.production_countries;
            formData.value.countriy = responseData.data.production_countries.map(c => c.iso_3166_1).join(',');
            formData.value.stars = responseData.data.credits.cast;
            formData.value.actors = responseData.data.credits.cast.slice(0, 5).map(c => ({ actor_name: c.name, id: c.id }));
            formData.value.first_air_date = responseData.data.first_air_date;
            formData.value.last_air_date = responseData.data.last_air_date;
            formData.value.vote_average = Number(responseData.data.vote_average.toFixed(1));
            formData.value.card_url = responseData.data.poster_path? tmdbBase + responseData.data.poster_path:'';
            formData.value.bg_url   = responseData.data.backdrop_path? tmdbBase + responseData.data.backdrop_path:'';
        } else {
            showError(responseData.message);
        }

    } catch (error) {
        if (error.response?.data?.message) {
            showError(error.response.data.message);
        } else {
            console.error('❌ Error saving series:', error);
            showError('Error saving series.');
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

    <Head title="Series Edit" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ __('Series Edit') }}
            </h2>
        </template>
        <div class="sm:px-6 lg:px-8">
            <div class="glass-card rounded-2xl px-6 py-8">
                <h1 class="text-2xl font-semibold text-gray-800 mb-8">{{ __('Series Edit') }}</h1>

                <form @submit.prevent="handleSubmit" class="space-y-6">

                    <!-- Row 1: Basic Info -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Title') }}</label>
                            <input v-model="formData.title" type="text"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('SEO Title') }}</label>
                            <input v-model="formData.seo_title" type="text"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Slug') }}</label>
                            <input v-model="formData.slug" type="text"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>
                    </div>

                    <!-- Row 2: IDs -->
                    <!-- Row 2: IDs with Import Buttons -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('IMDB ID') }}</label>
                            <div class="flex items-center gap-3">
                                <input v-model="formData.imdb_id" type="text"
                                    class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">

                                <button type="button" @click="handleImdbImport" :disabled="!formData.imdb_id"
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

                    <!-- Row 3: Genre, Country, Language -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Genre') }}</label>
                            <input v-model="formData.genre_names" type="text" placeholder="Comma-separated genre names"
                                disabled="true"
                                class="w-full  px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Country') }}</label>
                            <input :value="formData.countries.map(a => a.name).join(', ')" type="text" disabled="true"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>


                    </div>

                    <!-- Row 4: Dates and Ratings -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('First Air Date') }}</label>
                            <input v-model="formData.first_air_date" type="date"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Last Air Date') }}</label>
                            <input v-model="formData.last_air_date" type="date"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Vote Average') }}</label>
                            <input v-model="formData.vote_average" type="number" step="0.1"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                        </div>
                    </div>
                    <!-- Row 6: Stars -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Stars') }}</label>
                        <textarea :value="formData.actors.map(a => a.actor_name).join(', ')" rows="2"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                </textarea>
                    </div>


                    <!-- Row 8: Description -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Description') }}</label>
                        <textarea v-model="formData.description" rows="4"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">
                </textarea>
                    </div>

                    <!-- Row 9: Image Links Section -->
                    <div class="border-t pt-6 mt-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">{{ __('Images') }}</h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Thumbnail Image -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Thumbnail URL') }}</label>

                                <div class="flex items-center gap-3 mb-3">
                                    <input v-model="formData.card_url" type="text"
                                        placeholder="Enter thumbnail image URL"
                                        class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">

                                    <button type="button" @click="previewImage(formData.card_url)"
                                        :disabled="!formData.card_url"
                                        class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-all shadow disabled:bg-gray-300 disabled:cursor-not-allowed">
                                        {{ __('Preview') }}
                                    </button>
                                </div>

                                <div v-if="formData.card_url" class="mt-3">
                                    <img :src="formData.card_url" alt="Thumbnail Preview"
                                        class="h-40 w-auto rounded-md border border-gray-200 shadow-sm object-cover"
                                        @error="(e) => e.target.src = 'data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'200\' height=\'200\'%3E%3Crect fill=\'%23ddd\' width=\'200\' height=\'200\'/%3E%3Ctext fill=\'%23999\' x=\'50%25\' y=\'50%25\' dominant-baseline=\'middle\' text-anchor=\'middle\'%3EImage Error%3C/text%3E%3C/svg%3E'">
                                </div>
                            </div>

                            <!-- Backdrop Image -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Backdrop URL</label>

                                <div class="flex items-center gap-3 mb-3">
                                    <input v-model="formData.bg_url" type="text" placeholder="Enter backdrop image URL"
                                        class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-400 focus:outline-none">

                                    <button type="button" @click="previewImage(formData.bg_url)"
                                        :disabled="!formData.bg_url"
                                        class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-all shadow disabled:bg-gray-300 disabled:cursor-not-allowed">
                                        {{ __('Preview') }}
                                    </button>
                                </div>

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
                            {{ __('Save Series') }}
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
