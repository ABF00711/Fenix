<template>

    <Head>
        <title>{{ __('Movies') }}</title>
        <!-- Custom favicon -->
        <link rel="icon" type="image/png" href="/img/logo.png" />
    </Head>

    <AuthenticatedLayout :title="__('Movies')" :desc="__('Manage your movie library')">
        <div class="mx-auto">
            <div class="glass-card rounded-2xl overflow-hidden">
                <div class="mx-auto">
                    <div>
                        <!-- Header -->
                        <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center p-4 lg:p-6 gap-4">

                            <div class="flex flex-col sm:flex-row gap-3 sm:items-center">
                                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                    <span class="text-sm font-medium whitespace-nowrap">
                                        {{ __('Language:') }}
                                    </span>
                                    <select name="language" v-model="searchLanguage" @change="searchResult('search')"
                                        id="language"
                                        class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                                        <option value="" selected>{{ __('All') }}</option>
                                        <option value="eng">{{ __('English') }}</option>
                                        <option value="spa">{{ __('Spanish') }}</option>
                                    </select>
                                </div>
                                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                    <span class="text-sm font-medium whitespace-nowrap">
                                        {{ __('Search:') }}
                                    </span>
                                    <div class="flex">
                                        <input type="text" :placeholder="__('Search...')" v-model="searchTerm"
                                            @keyup.enter="searchResult('search')"
                                            class="flex-1 min-w-0 pl-3 pr-4 py-2 border border-gray-300 rounded-l-lg sm:w-64 focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                                    </div>
                                    <button @click="searchResult('search')"
                                        class="bg-gradient-to-r from-primary-600 to-primary-500 text-white px-4 py-2 rounded-r-md hover:from-primary-700 hover:to-primary-600 transition-all shadow-lg whitespace-nowrap">
                                        {{ __('SEARCH') }}
                                    </button>
                                </div>
                                <button v-if="selectedMovies.length" @click="bulkDelete"
                                    class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-all flex items-center gap-2">
                                    <Trash2 class="w-4 h-4" />
                                    {{ __('Delete Selected') }} ({{ selectedMovies.length }})
                                </button>
                            </div>

                            <div class="flex items-center justify-between lg:justify-end gap-2">
                                <span
                                    class="px-2 sm:px-4 py-2 sm:py-4 text-sm lg:text-base inline-flex leading-5 font-semibold">
                                    {{ str_search_title }}
                                </span>
                                <span :class="movies ? 'bg-gradient-to-r from-green-500 to-green-600 text-white' : 'bg-gradient-to-r from-red-500 to-red-600 text-white'"
                                    class="px-4 sm:px-6 py-2 text-sm lg:text-base inline-flex leading-5 font-bold rounded-full shadow-lg">
                                    {{ total_movies }}
                                </span>
                            </div>
                        </div>

                        <!-- Table for Desktop -->
                        <div class="hidden lg:block overflow-x-auto px-6">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b border-gray-200">
                                        <th width="3%">
                                            <input type="checkbox" v-model="selectAll" @change="toggleSelectAll" />
                                        </th>

                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700" width="5%">
                                            {{ __('No') }}</th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700" width="10%">
                                            {{ __('Thumbnail') }}</th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700 cursor-pointer select-none"
                                            width="20%" @click="sort('title')">
                                            {{ __('Name') }}
                                            <span v-if="sortField === 'title'">
                                                <ChevronUp v-if="sortDirection === 'asc'"
                                                    class="w-5 h-5 inline-block" />
                                                <ChevronDown v-else class="w-5 h-5 inline-block" />

                                            </span>
                                        </th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700" width="8%">
                                            {{ __('Views') }}</th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700" width="7%">
                                            {{ __('Rating') }}</th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700 cursor-pointer select-none"
                                            width="10%" @click="sort('created_at')">
                                            {{ __('Uploaded Date') }}
                                            <span v-if="sortField === 'created_at'">
                                                <ChevronUp v-if="sortDirection === 'asc'"
                                                    class="w-5 h-5 inline-block" />
                                                <ChevronDown v-else class="w-5 h-5 inline-block" />

                                            </span>
                                        </th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700 cursor-pointer select-none"
                                            width="15%" @click="sort('release')">
                                            {{ __('Released Year') }}
                                            <span v-if="sortField === 'release'">
                                                <ChevronUp v-if="sortDirection === 'asc'"
                                                    class="w-5 h-5 inline-block" />
                                                <ChevronDown v-else class="w-5 h-5 inline-block" />
                                            </span>
                                        </th>

                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700" width="10%">
                                            {{ __('Preview') }}</th>

                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700" width="15%">
                                            {{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="movies.length != 0" v-for="(movie, index) in movies"
                                        :key="movie.videos_id"
                                        class="border-b border-gray-100 hover:bg-gray-50 transition-colors"
                                        @mouseenter="hoveredRow = movie.id" @mouseleave="hoveredRow = null">
                                        <td class="px-4 py-2">
                                            <input type="checkbox" :value="movie.videos_id"
                                                :checked="selectedMovies.includes(movie.videos_id)"
                                                @change="toggleSelect(movie.videos_id)" />
                                        </td>

                                        <td class="px-4 py-2 text-sm text-gray-800">{{ index + 1 }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-800">
                                            <img :src="movie.card_url" style="max-width: 64px" :alt="`${movie.title}`"
                                                class="lazy" />
                                        </td>
                                        <td class="px-4 py-2 text-gray-800"><b>{{ movie.title }}</b> <span>{{
                                            movie.released_year ? `(${movie.released_year})` : '' }}</span>
                                            <br>
                                            <br>
                                            <div class="flex" v-if="movie.audio_tracks">
                                                <img v-for="(lang, i) in movie.audio_tracks.split(',')" :key="i"
                                                    :src="`/img/${lang}.png`" alt="" class="w-6"
                                                    :class="{ 'ml-1': i !== 0 }">
                                            </div>

                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-800">{{ movie.views }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-800">
                                            {{ movie.rating != null ? Number(movie.rating).toFixed(1) : 'N/A' }}
                                        </td>

                                        <td class="px-4 py-2 text-sm text-gray-800">{{ new
                                            Date(movie.updated_at).toISOString().split('T')[0] }}</td>
                                        <td class="px-4 py-2 text-gray-800">{{ movie.released_year }}
                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-800">
                                            <button @click="previewItem(movie)" v-if="movie.video_url"
                                                class="relative group inline-flex items-center justify-center bg-green-500 hover:bg-green-600 text-white rounded-md p-2">
                                                <Eye class="w-5 h-5" />
                                                <span
                                                    class="absolute bottom-full mb-1 hidden group-hover:block bg-gray-800 text-white text-xs rounded py-1 px-2 whitespace-nowrap">
                                                    {{ __('Preview Movie') }}
                                                </span>
                                            </button>
                                        </td>

                                        <td class="px-4 py-2 text-sm text-gray-800">
                                            <button @click="editItem(movie)" class="relative group inline-flex items-center justify-center
                                                        w-8 h-8 bg-blue-500 hover:bg-blue-600 text-white rounded-md">
                                                <SquarePen class="w-4 h-4" />
                                            </button>

                                            <button @click="deleteItem(movie)"
                                                class="relative group inline-flex items-center justify-center
                                                        w-8 h-8 bg-red-500 hover:bg-red-600 text-white rounded-md ml-2">
                                                <Trash2 class="w-4 h-4" />
                                            </button>
                                            <button v-if="movie.video_url" @click="uploadItem(movie)"
                                                class="relative group inline-flex items-center justify-center
                                                    w-8 h-8 bg-green-500 hover:bg-green-600 text-white rounded-md  ml-2">
                                                <ChartCandlestick class="w-4 h-4" />
                                            </button>

                                            <button v-else @click="uploadItem(movie)"
                                                class="relative group inline-flex items-center justify-center
                                                    w-8 h-8 bg-green-500 hover:bg-green-600 text-white rounded-md  ml-2">
                                                <Upload class="w-4 h-4" />
                                            </button>

                                        </td>


                                    </tr>
                                    <tr v-else>
                                        <td colspan="8" class="text-center my-5">{{ __('No Movies') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Card View for Mobile/Tablet -->
                        <div class="lg:hidden px-4 space-y-4">
                            <div v-if="movies.length != 0" v-for="(movie, index) in movies" :key="movie.videos_id"
                                class="bg-white border border-gray-200 rounded-lg p-4 shadow-sm hover:shadow-md transition-shadow">

                                <div class="flex gap-4">
                                    <!-- Thumbnail -->
                                    <div class="flex-shrink-0">
                                        <img :src="movie.card_url" :alt="movie.title"
                                            class="w-20 h-28 sm:w-24 sm:h-32 object-cover rounded" />
                                    </div>

                                    <!-- Content -->
                                    <div class="flex-1 min-w-0">
                                        <h3 class="font-bold text-gray-900 text-sm sm:text-base mb-1">
                                            {{ movie.title }}
                                            <span class="text-gray-600 text-xs sm:text-sm">
                                                {{ movie.released_year ? `(${movie.released_year})` : '' }}
                                            </span>
                                        </h3>
                                        <div class="space-y-1 text-xs sm:text-sm text-gray-600">
                                            <div>
                                                <span class="font-semibold">{{ __('Views:') }}</span> {{ movie.views }}
                                            </div>
                                            <div v-if="movie.rating">
                                                <span class="font-semibold">{{ __('Rating:') }}</span> {{ movie.rating
                                                    != null ? Number(movie.rating).toFixed(1) : 'N/A' }}
                                            </div>
                                        </div>
                                        <div class="space-y-1 text-xs sm:text-sm text-gray-600">
                                            <div>
                                                <span class="font-semibold">{{ __('Uploaded:') }}</span>
                                                {{ new Date(movie.updated_at).toISOString().split('T')[0] }}
                                            </div>
                                            <div v-if="movie.released_year">
                                                <span class="font-semibold">{{ __('Year:') }}</span> {{
                                                    movie.released_year }}
                                            </div>
                                        </div>


                                        <!-- Language Flags -->
                                        <div class="flex gap-1 mt-2" v-if="movie.audio_tracks">
                                            <img v-for="(lang, i) in movie.audio_tracks.split(',')" :key="i"
                                                :src="`/img/${lang}.png`" alt="" class="w-5 h-5">
                                        </div>
                                    </div>
                                </div>

                                <!-- Actions -->
                                <div class="flex gap-2 mt-4 pt-4 border-t border-gray-200">
                                    <button @click="previewItem(movie)"
                                        class="flex-1 flex items-center justify-center gap-2 bg-green-500 hover:bg-green-600 text-white rounded-md py-2 text-sm font-medium transition-colors">
                                        <Eye class="w-4 h-4" />
                                        <span>{{ __('Preview') }}</span>
                                    </button>
                                    <button @click="editItem(movie)"
                                        class="flex items-center justify-center w-10 h-10 bg-blue-500 hover:bg-blue-600 text-white rounded-md transition-colors">
                                        <SquarePen class="w-4 h-4" />
                                    </button>
                                    <button @click="deleteItem(movie)"
                                        class="flex items-center justify-center w-10 h-10 bg-red-500 hover:bg-red-600 text-white rounded-md transition-colors">
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                    <button @click="uploadItem(movie)"
                                        class="flex items-center justify-center w-10 h-10 bg-green-500 hover:bg-green-600 text-white rounded-md transition-colors">
                                        <Upload v-if="!movie.video_url" class="w-4 h-4" />
                                        <ChartCandlestick v-else class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>

                            <div v-else class="text-center py-12 text-gray-500">
                                {{ __('No Movies') }}
                            </div>
                        </div>

                        <!-- File Input & Upload Progress -->
                        <div class="px-4 lg:px-6 pb-4">
                            <input type="file" ref="fileInput" @change="changeFileInput" class="hidden"
                                id="upload_file" />
                            <div v-if="uploadProgress > 0" class="mt-4 w-full max-w-md">
                                <div class="bg-gray-200 rounded-full h-4 overflow-hidden">
                                    <div class="bg-primary-600 h-full transition-all duration-200"
                                        :style="{ width: uploadProgress + '%' }"></div>
                                </div>
                                <p class="text-sm mt-1">{{ __('Uploading:') }} {{ uploadProgress }}%</p>
                            </div>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div class="flex items-center justify-center space-x-1 sm:space-x-2 my-4 px-2">
                        <!-- Previous Button -->
                        <button @click="pagination.current > 1 && pagination.current-- && searchResult('page')"
                            :disabled="pagination.current === 1" :class="[
                                'p-2 sm:px-4 sm:py-2 rounded-lg font-medium transition-all duration-300',
                                pagination.current === 1
                                    ? 'bg-gray-100 text-gray-400 cursor-not-allowed'
                                    : 'bg-white border-2 border-gray-300 text-gray-700 hover:border-primary-500 hover:text-primary-600 hover:shadow-md transform hover:-translate-x-1'
                            ]">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 19l-7-7 7-7" />
                            </svg>
                        </button>

                        <!-- Page Numbers -->
                        <a v-for="page in getPageNumbers(pagination.current, pagination.total)" :key="page"
                            @click="typeof page === 'number' && (pagination.current = page) && searchResult('page')"
                            :class="[
                                'px-3 py-1 sm:px-4 sm:py-2 rounded-lg font-medium transition-all duration-300 text-sm sm:text-base',
                                pagination.current === page
                                    ? 'bg-gradient-to-r from-primary-600 to-indigo-600 text-white shadow-lg scale-110'
                                    : typeof page === 'number'
                                        ? 'bg-white border-2 border-gray-300 text-gray-700 hover:border-primary-500 hover:text-primary-600 hover:shadow-md transform hover:scale-105'
                                        : 'bg-white text-gray-400 cursor-default'
                            ]">
                            {{ page }}
                        </a>

                        <!-- Next Button -->
                        <button
                            @click="pagination.current < pagination.total && pagination.current++ && searchResult('page')"
                            :disabled="pagination.current === pagination.total" :class="[
                                'p-2 sm:px-4 sm:py-2 rounded-lg font-medium transition-all duration-300',
                                pagination.current === pagination.total
                                    ? 'bg-gray-100 text-gray-400 cursor-not-allowed'
                                    : 'bg-white border-2 border-gray-300 text-gray-700 hover:border-primary-500 hover:text-primary-600 hover:shadow-md transform hover:translate-x-1'
                            ]">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>
                </div>

            </div>
        </div>

        <!-- Preview Modal -->
        <div v-show="preview"
            class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 p-2 sm:p-4">
            <div
                class="bg-gray-900 rounded-lg shadow-2xl w-full max-w-4xl max-h-[95vh] sm:max-h-[90vh] overflow-hidden">
                <!-- Close Button -->
                <button @click="closePreview()"
                    class="absolute top-2 right-2 sm:top-4 sm:right-4 z-10 text-white hover:text-gray-300 bg-black bg-opacity-50 rounded-full p-2 transition-colors">
                    <svg class="h-5 w-5 sm:h-6 sm:w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <div class="max-h-[95vh] sm:max-h-[90vh]">
                    <!-- Video Player Section -->
                    <div class="relative bg-black aspect-video">
                        <video v-if="video_type == 'm3u8'" v-show="isReady" ref="video"
                            class="w-full h-full rounded shadow-lg" controls autoplay muted></video>

                        <video v-if="video_type == 'mp4'" v-show="isReady" :src="mp4_url" ref="video_mp4"
                            class="w-full h-full rounded shadow-lg" controls autoplay muted></video>
                        <transition name="fade">
                            <div v-if="!isReady"
                                class="absolute inset-0 flex flex-col items-center justify-center bg-black/70 text-white">
                                <div class="flex flex-col items-center space-y-4 animate-pulse">
                                    <!-- Spinner -->
                                    <div
                                        class="w-10 h-10 sm:w-14 sm:h-14 border-4 border-t-transparent border-orange-400 rounded-full animate-spin">
                                    </div>
                                    <p
                                        class="text-sm sm:text-lg font-medium tracking-wide text-gray-200 px-4 text-center">
                                        ⏳ {{ __('Loading your movie magic...') }}
                                    </p>
                                </div>
                            </div>
                        </transition>
                    </div>
                    <!-- Movie Information -->
                    <div hidden class="p-4 sm:p-6 bg-gray-900 text-white overflow-y-auto max-h-[30vh]">
                        <!-- Title and Actions -->
                        <div class="flex justify-between items-start mb-4">
                            <div class="flex-1">
                                <h2 class="text-xl sm:text-3xl font-bold mb-2">{{ movie_detail.title || '' }}</h2>
                                <div
                                    class="flex flex-wrap items-center gap-2 sm:gap-4 text-xs sm:text-sm text-gray-400">
                                    <span class="text-green-500 font-semibold">{{ movie_detail.rating || 'N/A' }}</span>
                                    <span>{{ movie_detail.year || '' }}</span>
                                    <span>{{ movie_detail.duration || '' }}</span>
                                    <span v-if="movie_detail.quality" class="px-2 py-0.5 bg-gray-700 rounded text-xs">{{
                                        movie_detail.quality
                                    }}</span>
                                </div>
                            </div>

                        </div>

                        <!-- Description -->
                        <p class="text-sm sm:text-base text-gray-300 mb-6 leading-relaxed">
                            {{ movie_detail.description || 'No description available.' }}
                        </p>

                        <!-- Movie Details Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 mb-6">

                            <!-- Director -->
                            <div>
                                <h3 class="text-xs sm:text-sm font-semibold text-gray-400 mb-2">Director</h3>
                                <p class="text-sm sm:text-base text-white">{{ movie_detail.director || 'N/A' }}</p>
                            </div>

                            <!-- Genre -->
                            <div>
                                <h3 class="text-xs sm:text-sm font-semibold text-gray-400 mb-2">Genre</h3>
                                <div class="text-sm sm:text-base flex flex-wrap gap-2">
                                    {{ movie_detail.genre || '' }}
                                </div>
                            </div>


                        </div>

                        <!-- Additional Info -->
                        <div class="border-t border-gray-700 pt-6">
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-center">
                                <div>
                                    <p class="text-lg sm:text-2xl font-bold text-white">{{ movie_detail.views || 0 }}
                                    </p>
                                    <p class="text-xs text-gray-400 mt-1">{{ __('Views') }}</p>
                                </div>
                                <div>
                                    <p class="text-lg sm:text-2xl font-bold text-white">{{ movie_detail.rating || 'N/A'
                                        }}</p>
                                    <p class="text-xs text-gray-400 mt-1">{{ __('Rating') }}</p>
                                </div>
                                <div>
                                    <p class="text-lg sm:text-2xl font-bold text-white">{{ movie_detail.year || 'N/A' }}
                                    </p>
                                    <p class="text-xs text-gray-400 mt-1">{{ __('Release Date') }}</p>
                                </div>
                                <div>
                                    <p class="text-lg sm:text-2xl font-bold text-white">{{ movie_detail.duration ||
                                        'N/A' }}</p>
                                    <p class="text-xs text-gray-400 mt-1">{{ __('Duration') }}</p>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        <!-- Delete Modal Background -->
        <div v-if="showDeleteModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
            <!-- Modal Box -->
            <div class="bg-white rounded-2xl shadow-lg p-4 sm:p-6 w-full max-w-md animate-fade-in">
                <h2 class="text-lg sm:text-xl font-semibold text-gray-800 mb-3 sm:mb-4">
                    {{ __('Confirm Delete') }}
                </h2>
                <p class="text-sm sm:text-base text-gray-600 mb-4 sm:mb-6">
                    {{ __('Are you sure you want to delete this item? This action cannot be undone.') }}
                </p>

                <div class="flex justify-end space-x-3">
                    <button @click="showDeleteModal = false"
                        class="px-3 py-2 sm:px-4 text-sm sm:text-base rounded-lg border border-gray-300 hover:bg-gray-100">
                        {{ __('Cancel') }}
                    </button>
                    <button @click="confirmDelete"
                        class="px-3 py-2 sm:px-4 text-sm sm:text-base rounded-lg bg-red-600 text-white hover:bg-red-700">
                        {{ __('Delete') }}
                    </button>
                </div>
            </div>
        </div>




        <FullPageLoader :show="loading.show" />
        <router-view />
    </AuthenticatedLayout>
</template>

<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Inertia } from '@inertiajs/inertia'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useLoadingStore } from '@/Utils/loading';
import FullPageLoader from '@/Components/FullPageLoader.vue';
import "flag-icons/css/flag-icons.min.css";
import { onMounted } from 'vue';
const { props } = usePage()
const user = props.auth.user
import { SquarePen, ChevronUp, ChevronDown, Eye, Trash2, Upload, ChartCandlestick } from 'lucide-vue-next'
import Hls from 'hls.js'
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();
const isReady = ref(false)
import { showSuccess, showError } from '@/Utils/message'; // Import toast functions
const site_url = 'https://reseller.g-media.digital';
// Get data from backend
const searchTerm = ref('');
const searchLanguage = ref('');
const hoveredRow = ref(null);
const movie_list = usePage().props.movie_list.data || [];
const movies = ref(movie_list); // Assuming users.list is passed from the backend
const current_page = usePage().props.movie_list.current_page;
const total_page = usePage().props.movie_list.last_page;
const total_movies = ref(usePage().props.movie_list.total.toLocaleString() || '0');
const str_search_title = ref(__('Total Movies: '))
const preview = ref(false);
const pagination = ref({ current: current_page, total: total_page });
const video = ref(null)
const video_mp4 = ref(null)   // for mp4
const mp4_url = ref("");
const video_type = ref('m3u8');
let hls = null
const videoSrc = ref('/m3u8-proxy') // Laravel route
const movie_detail = ref({
    title: '',
    rating: '',
    year: '',
    duration: '',
    quality: '',
    description: '',
    cast: '',
    director: '',
    genre: '',
    language: ''
})
const selectedMovie = ref(null);
const showDeleteModal = ref(false);
const file = ref(null)
const fileInput = ref(null)
const uploadProgress = ref(0)
const loading = useLoadingStore();
const sortField = ref('release')
const sortDirection = ref('desc')
const selectedMovies = ref([])
const selectAll = ref(false)

// const router = useRouter()
const getPageNumbers = (current, total, maxVisible = 5) => {
    const pages = [];

    if (total <= maxVisible + 2) {
        // Show all pages if total is small
        for (let i = 1; i <= total; i++) {
            pages.push(i);
        }
    } else {
        // Always show first page
        pages.push(1);

        let start = Math.max(2, current - Math.floor(maxVisible / 2));
        let end = Math.min(total - 1, start + maxVisible - 1);

        // Adjust start if we're near the end
        if (end === total - 1) {
            start = Math.max(2, end - maxVisible + 1);
        }

        // Add ellipsis at start if needed
        if (start > 2) {
            pages.push('...');
        }

        // Add middle pages
        for (let i = start; i <= end; i++) {
            pages.push(i);
        }

        // Add ellipsis at end if needed
        if (end < total - 1) {
            pages.push('...');
        }

        // Always show last page
        pages.push(total);
    }

    return pages;
};

const searchResult = (type = 'search') => {
    const params = new URLSearchParams();

    // Set page number
    if (type === 'search') {
        params.set('page', '1');
        pagination.value.current = 1;
    } else {
        params.set('page', pagination.value.current.toString());
    }

    // Add search term if exists
    if (searchTerm.value) {
        params.set('search', searchTerm.value);
    }

    // Add language filter if exists
    if (searchLanguage.value) {
        params.set('language', searchLanguage.value);
    }

    // Add sorting
    params.set('sort', sortField.value);
    params.set('order', sortDirection.value);

    // Navigate to the URL with parameters
    Inertia.get(`/movie_vod/index?${params.toString()}`, {}, {
        preserveState: true,
        preserveScroll: true,
        only: ['movie_list'],
        onSuccess: (page) => {
            movies.value = page.props.movie_list.data;
            pagination.value = {
                current: page.props.movie_list.current_page,
                total: page.props.movie_list.last_page
            };
            total_movies.value = page.props.movie_list.total?.toLocaleString() ?? '0';

            if (type === 'page') {
                str_search_title.value = searchTerm.value ? "Search result: " : "Total movies: ";
            } else {
                str_search_title.value = searchTerm.value ? "Search result: " : "Total movies: ";
            }
        }
    });
};

async function fetchMovies(param, type = 'search') {
    try {
        const response = await axios.get(`/movie_vod/search${param}`);
        const data = response.data;

        movies.value = data.movie_list.data;
        pagination.value = {
            current: data.movie_list.current_page,
            total: data.movie_list.last_page
        };

        const params_str = new URLSearchParams(param.substring(1));
        const search = params_str.get('search');

        if (type === 'page') {
            str_search_title.value = search ? "Search result: " : "Total movies: ";
        } else {
            str_search_title.value = "Search result: ";
        }

        total_movies.value = data.movie_list.total?.toLocaleString() ?? '0';

    } catch (error) {
        if (error.response?.data?.message) {
            console.error('❌ Error fetching movies:', error.response.data.message);
        } else {
            console.error('❌ Error fetching movies:', error);
        }
    }
}

async function previewItem(movie) {
    try {
        const { data } = await axios.get(`/movie_vod/detail`, {
            params: { id: movie.videos_id }
        });

        const m = data.movie;

        if (!m) {
            showError("Movie not found");
            return;
        }

        movie_detail.value = {
            title: m.title,
            rating: m.total_rating,
            year: m.release,
            quality: m.video_quality,
            description: m.description,
            duration: m.runtime,
            genre: m.genre,
            director: m.director
        };

        if (!m.video_file) {
            showError("Video file not found.");
            return;
        }

        if (m.video_file.source_type === 'm3u8') {
            const playlistRes = await axios.get(`/video/playlist`, {
                params: { filePath: m.video_file.file_url },
                responseType: 'blob'
            });

            videoSrc.value = URL.createObjectURL(playlistRes.data);
            video_type.value = 'm3u8';

            if (Hls.isSupported()) {
                hls = new Hls();
                hls.loadSource(videoSrc.value);
                hls.attachMedia(video.value);

                hls.on(Hls.Events.MANIFEST_PARSED, () => {
                    console.log('✅ Manifest parsed, waiting for first segment...');
                });

                hls.on(Hls.Events.FRAG_BUFFERED, () => {
                    if (!isReady.value) {
                        isReady.value = true;
                        video.value.play().catch(err => console.warn('Autoplay blocked:', err));
                    }
                });

                hls.on(Hls.Events.ERROR, (event, errData) => {
                    console.error('❌ HLS error:', errData);
                });

            } else if (video.value.canPlayType('application/vnd.apple.mpegurl')) {
                video.value.src = videoSrc.value;
                video.value.addEventListener('loadeddata', () => {
                    isReady.value = true;
                    video.value.play();
                });
            } else {
                showError('HLS not supported in this browser');
                return;
            }

            preview.value = true;

        } else if (m.video_file.source_type === 'mp4') {
            const mp4Res = await axios.get(`/video/getmp4`, {
                params: { filePath: m.video_file.file_url }
            });

            if (mp4Res.data.success) {
                mp4_url.value = mp4Res.data.url;
                video_type.value = 'mp4';
                isReady.value = true;
            }

            preview.value = true;
        }

    } catch (error) {
        console.error('❌ Error previewing movie:', error);
        showError(error.response?.data?.message || error.message || 'An error occurred');
    }
}

const closePreview = () => {
    if (video_type.value === 'm3u8') {
        const current_video = video.value
        if (current_video) {
            current_video.pause()
            current_video.currentTime = 0
            current_video.src = ''
        }
        if (hls) {
            hls.stopLoad()
            hls.destroy()
            hls = null
        }
    }
    else if (video_type.value === 'mp4') {
        const current_video = video_mp4.value
        if (current_video) {
            current_video.pause()
            current_video.currentTime = 0
            current_video.src = ''
        }
    }

    preview.value = false
    isReady.value = false
}

async function confirmDelete() {
    try {
        const { data } = await axios.post(`/movie_vod/delete`, {
            ids: selectedMovies.value
        });

        if (data.success) {
            showSuccess(data.message);
            selectedMovies.value = []
            selectAll.value = false
            searchResult('page');
            showDeleteModal.value = false;
        } else {
            showError(data.message);
        }
    } catch (error) {
        console.error('❌ Error deleting movie:', error);
        showError(error.response?.data?.message || error.message || 'Error deleting movie');
    } finally {
        showDeleteModal.value = false;
    }
}

const deleteItem = (item) => {
    selectedMovies.value = [];
    selectedMovies.value.push(item.videos_id)
    showDeleteModal.value = true;
}

const editItem = (item) => {
    Inertia.visit('/movie_vod/edit/' + item.videos_id);
}

const uploadItem = (movie) => {
    selectedMovie.value = movie
    fileInput.value.click()
}

const changeFileInput = async (event) => {
    file.value = event.target.files[0];
    if (!file.value) return;

    const formData = new FormData();
    formData.append('file', file.value);
    formData.append('movie_id', selectedMovie.value.videos_id);
    loading.show = true;

    try {
        const { data } = await axios.post('/movie_vod/upload', formData, {
            headers: {
                'Accept': 'application/json'
            }
        });
        if (data.success) {
            showSuccess(data.message);
            searchResult('page');
        } else {
            showError(data.message);
            searchResult();
        }

        file.value = null;
    } catch (error) {
        console.error('❌ Error uploading file:', error);
        showError(error.response?.data?.message || 'Error uploading file');
    } finally {
        loading.show = false;
    }
};

const sort = (field) => {
    if (sortField.value === field) {
        sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortField.value = field;
        sortDirection.value = 'asc';
    }
    searchResult('search');
};
const toggleSelectAll = () => {
    if (selectAll.value) {
        selectedMovies.value = movies.value.map(m => m.videos_id)
    } else {
        selectedMovies.value = []
    }
}

const toggleSelect = (id) => {
    const index = selectedMovies.value.indexOf(id)
    if (index > -1) {
        selectedMovies.value.splice(index, 1)
    } else {
        selectedMovies.value.push(id)
    }
    selectAll.value = selectedMovies.value.length === movies.value.length
}
const bulkDelete = () => {
    if (user.role != 'admin') {
        showError('Managers are not allowed to delete customers.') // ❌ show error toast
        return;
    }
    showDeleteModal.value = true;
};

onMounted(() => {
    const urlParams = new URLSearchParams(window.location.search);

    // Set initial values from URL
    if (urlParams.has('search')) {
        searchTerm.value = urlParams.get('search');
    }
    if (urlParams.has('language')) {
        searchLanguage.value = urlParams.get('language');
    }
    if (urlParams.has('sort')) {
        sortField.value = urlParams.get('sort');
    }
    if (urlParams.has('order')) {
        sortDirection.value = urlParams.get('order');
    }
});
</script>


<style scoped>
/* Remove arrows from number input */
input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.6s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
