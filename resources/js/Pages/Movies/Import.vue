<template>

    <Head :title="__('Search and Import')"  <!-- Custom favicon -->
        <link rel="icon" type="image/png" href="/img/logo.png" />
    </Head>

    <AuthenticatedLayout :title="__('Search and Import')" :desc="__('Search and Import')">

        <div class="mx-auto">
            <div class="glass-card rounded-2xl overflow-hidden">
                <div class="mx-auto">

                    <!-- Header - Responsive Search Controls -->
                    <div
                        class="flex flex-col sm:flex-row items-stretch sm:items-center w-full sm:w-auto max-w-3xl mx-auto mt-4 sm:mt-8 px-4 sm:px-0 gap-2 sm:gap-0">
                        <!-- Search Type Dropdown -->
                        <select v-model="search_type" @change="changeSearchTypeOption"
                            class="px-3 sm:px-4 py-2 border bg-white rounded-md sm:rounded-none sm:rounded-l-md text-sm sm:text-base focus:outline-none focus:ring-2 focus:ring-red-500">
                            <option value="MovieByTitle" selected>{{ __('Movie By Title') }}</option>
                            <option value="PopularMovies">{{ __('Popular Movies') }}</option>
                            <option value="TopRatedMovies">{{ __('Top Rated Movies') }}</option>
                            <option value="MovieShowsbyYear">{{ __('Movie Shows by Year') }}</option>
                            <option value="UncommingMovies">{{ __('Upcoming Movies') }}</option>
                            <option value="TVShowsByTitle">{{ __('TV Shows By Title') }}</option>
                            <option value="PopularTVShows">{{ __('Popular TV Shows') }}</option>
                            <option value="TopRatedTVShows">{{ __('Top Rated TV Shows') }}</option>
                            <option value="OnTheAirTVShows">{{ __('On The Air TV Shows') }}</option>
                            <option value="TVShowsbyYear">{{ __('TV Shows by Year') }}</option>
                        </select>

                        <!-- Search Input (Title) -->
                        <input v-if="search_type === 'MovieByTitle' || search_type === 'TVShowsByTitle'" type="text"
                            :placeholder="__('Search...')" v-model="search_str" @keyup.enter="getMovieDataFromTmdb"
                            class="border sm:border-t sm:border-b sm:border-l-0 sm:border-r-0 border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500 flex-1 rounded-md sm:rounded-none text-sm sm:text-base" />
                        <!-- Search Input (Year) -->
                        <input v-if="search_type === 'MovieShowsbyYear' || search_type === 'TVShowsbyYear'"
                            type="number" :placeholder="__('From year...')" v-model="search_year"
                            @keyup.enter="getMovieDataFromTmdb"
                            class="border sm:border-t sm:border-b sm:border-l-0 sm:border-r-0 border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500 flex-1 rounded-md sm:rounded-none text-sm sm:text-base" />


                        <!-- Search Button -->
                        <button @click="getMovieDataFromTmdb"
                            class="bg-red-500 text-white px-4 py-2 rounded-md sm:rounded-l-none sm:rounded-r-md hover:bg-red-600 transition-colors font-medium text-sm sm:text-base whitespace-nowrap">
                            {{ __('SEARCH') }}
                        </button>
                    </div>

                    <!-- Desktop Table View (Hidden on Mobile) -->
                    <div class="hidden md:block overflow-x-auto px-4 sm:px-6 py-4">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left px-4 py-4 text-sm font-semibold text-gray-700 w-[5%]">{{
                                        __('No') }}</th>
                                    <th class="text-left px-4 py-4 text-sm font-semibold text-gray-700 w-[10%]">{{
                                        __('Thumbnail') }}</th>
                                    <th class="text-left px-4 py-4 text-sm font-semibold text-gray-700 w-[15%]">{{
                                        __('Title') }}</th>
                                    <th class="text-left px-4 py-4 text-sm font-semibold text-gray-700 w-[45%]">{{
                                        __('Description') }}</th>
                                    <th class="text-left px-4 py-4 text-sm font-semibold text-gray-700 w-[10%]">{{
                                        __('Status') }}</th>
                                    <th class="text-left px-4 py-4 text-sm font-semibold text-gray-700 w-[15%]">{{
                                        __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="movies.length !== 0" v-for="(movie, index) in movies" :key="movie.id"
                                    class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                                    <td class="px-4 py-4 text-sm text-gray-800">{{ index + 1 }}</td>
                                    <td class="px-4 py-4">
                                        <img v-if="movie.poster_path"
                                            :src="`https://image.tmdb.org/t/p/w154${movie.poster_path}`"
                                            class="w-16 h-auto rounded" :alt="movie.title || movie.name" />
                                        <img v-else-if="movie.backdrop_path"
                                            :src="`https://image.tmdb.org/t/p/w154${movie.backdrop_path}`"
                                            class="w-16 h-auto rounded" :alt="movie.title || movie.name" />
                                        <img v-else
                                            src="https://play-lh.googleusercontent.com/XXqfqs9irPSjphsMPcC-c6Q4-FY5cd8klw4IdI2lof_Ie-yXaFirqbNDzK2kJ808WXJk=w240-h480-rw"
                                            class="w-16 h-auto rounded" :alt="movie.title || movie.name" />
                                    </td>
                                    <td class="px-4 py-4 text-sm text-gray-800 font-medium">
                                        {{ movie.title ?? movie.name ?? 'Untitled' }}
                                    </td>
                                    <td class="px-4 py-4 text-sm text-gray-600">
                                        {{ movie.overview || 'No description available' }}
                                    </td>
                                    <td class="px-4 py-4 text-sm">
                                        <button v-if="movie.exist"
                                            class="inline-flex items-center justify-center bg-green-500 hover:bg-green-600 text-white rounded-md p-2 transition">
                                            <CircleCheckBig class="w-5 h-5" />
                                        </button>
                                    </td>
                                    <td class="px-4 py-4 text-sm">
                                        <button v-if="!movie.exist" @click="importMovie(movie)"
                                            class="px-3 py-1.5 text-sm font-medium bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition">
                                            {{ __('Import') }}
                                        </button>
                                        <span v-else
                                            class="inline-block px-3 py-1.5 text-sm font-medium bg-green-100 text-green-700 rounded-lg">
                                            {{ __('Imported') }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-else>
                                    <td colspan="6" class="text-center py-8 text-gray-500">
                                        {{ __('No Movies Found') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Card View (Hidden on Desktop) -->
                    <div class="md:hidden px-4 py-4 space-y-4">
                        <div v-if="movies.length !== 0" v-for="(movie, index) in movies" :key="movie.id"
                            class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden hover:shadow-md transition">
                            <div class="flex gap-4 p-4">
                                <!-- Thumbnail -->
                                <div class="flex-shrink-0">
                                    <img v-if="movie.poster_path"
                                        :src="`https://image.tmdb.org/t/p/w154${movie.poster_path}`"
                                        class="w-20 h-28 object-cover rounded" :alt="movie.title || movie.name" />
                                    <img v-else-if="movie.backdrop_path"
                                        :src="`https://image.tmdb.org/t/p/w154${movie.backdrop_path}`"
                                        class="w-20 h-28 object-cover rounded" :alt="movie.title || movie.name" />
                                    <img v-else
                                        src="https://play-lh.googleusercontent.com/XXqfqs9irPSjphsMPcC-c6Q4-FY5cd8klw4IdI2lof_Ie-yXaFirqbNDzK2kJ808WXJk=w240-h480-rw"
                                        class="w-20 h-28 object-cover rounded" :alt="movie.title || movie.name" />
                                </div>

                                <!-- Content -->
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-start justify-between gap-2 mb-2">
                                        <h3 class="font-semibold text-gray-900 text-sm line-clamp-2">
                                            {{ movie.title ?? movie.name ?? 'Untitled' }}
                                        </h3>
                                        <span v-if="movie.exist"
                                            class="flex-shrink-0 inline-flex items-center justify-center bg-green-500 text-white rounded-md p-1.5">
                                            <CircleCheckBig class="w-4 h-4" />
                                        </span>
                                    </div>

                                    <p class="text-xs text-gray-600 line-clamp-3 mb-3">
                                        {{ movie.overview || 'No description available' }}
                                    </p>

                                    <div class="flex items-center gap-2">
                                        <button v-if="!movie.exist" @click="importMovie(movie)"
                                            class="px-3 py-1.5 text-xs font-medium bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition">
                                            {{ __('Import') }}
                                        </button>
                                        <span v-else
                                            class="inline-block px-3 py-1.5 text-xs font-medium bg-green-100 text-green-700 rounded-lg">
                                            {{ __('Imported') }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="text-center py-8 text-gray-500">
                            {{ __('No Movies Found') }}
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div class="flex items-center justify-center space-x-1 sm:space-x-2 mb-4 px-4 flex-wrap gap-y-2">
                        <!-- Previous Button -->
                        <button @click="pagination.current > 1 && pagination.current-- && getMovieDataFromTmdb()"
                            :disabled="pagination.current === 1" :class="[
                                'px-2 sm:px-4 py-2 rounded-lg font-medium transition-all duration-300 flex-shrink-0',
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
                            @click="typeof page === 'number' && (pagination.current = page) && getMovieDataFromTmdb()"
                            :class="[
                                'px-2 sm:px-4 py-2 rounded-lg font-medium transition-all duration-300 text-sm sm:text-base flex-shrink-0',
                                pagination.current === page
                                    ? 'bg-gradient-to-r from-primary-600 to-indigo-600 text-white shadow-lg scale-110'
                                    : typeof page === 'number'
                                        ? 'bg-white border-2 border-gray-300 text-gray-700 hover:border-primary-500 hover:text-primary-600 hover:shadow-md transform hover:scale-105 cursor-pointer'
                                        : 'bg-white text-gray-400 cursor-default'
                            ]">
                            {{ page }}
                        </a>

                        <!-- Next Button -->
                        <button
                            @click="pagination.current < pagination.total && pagination.current++ && getMovieDataFromTmdb()"
                            :disabled="pagination.current === pagination.total" :class="[
                                'px-2 sm:px-4 py-2 rounded-lg font-medium transition-all duration-300 flex-shrink-0',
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

        <!-- Import Modal -->
        <div v-if="showImportModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
            @click.self="!isImporting && (showImportModal = false)">
            <div class="bg-white rounded-2xl shadow-lg p-6 w-full max-w-md animate-fade-in">
                <h2 class="text-lg sm:text-xl font-semibold text-gray-800 mb-4">
                    {{ isImporting ? __('Importing...') : __('Confirm Import') }}
                </h2>
                <div class="flex flex-col items-center justify-center mb-6">
                    <template v-if="isImporting">
                        <svg class="animate-spin h-6 w-6 text-red-600 mr-2" xmlns="http://www.w3.org/2000/svg"
                            fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                            </circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <p class="text-sm sm:text-base text-gray-600">{{ __('Importing item, please wait...') }}</p>
                    </template>
                    <template v-else>
                        <p class="text-sm sm:text-base text-gray-600 text-center mb-4">
                            {{ isMovie ?
                                'Please select a single video file for this movie.' :
                                'Please select multiple episode files or a folder for this TV series.'
                            }}
                        </p>

                        <!-- File selection buttons for TV series -->
                        <!-- <div v-if="!isMovie && selectedFiles.length === 1110"  class="hidden sm:flex space-x-4 mb-4">
                            <button
                                @click="openSeriesFilesDialog"
                                class="px-4 py-2 text-sm bg-blue-100 hover:bg-blue-200 text-blue-700 rounded-lg transition"
                            >
                                Select Files
                            </button>
                            <button
                                @click="openSeriesFolderDialog"
                                class="px-4 py-2 text-sm bg-primary-100 hover:bg-primary-200 text-primary-700 rounded-lg transition"
                            >
                                Select Folder
                            </button>
                        </div> -->

                        <!-- File selection info -->
                        <div v-if="selectedFiles.length > 0" class="w-full mb-4 p-3 bg-gray-50 rounded-lg">
                            <p class="text-sm font-medium text-gray-700 mb-2">
                                {{ __('Selected:') }} {{ selectedFiles.length }} {{ __('file(s)') }}
                            </p>
                            <div class="max-h-32 overflow-y-auto space-y-1">
                                <p v-for="(file, index) in selectedFiles" :key="index"
                                    class="text-xs text-gray-600 truncate">
                                    {{ file.name }}
                                </p>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex justify-end space-x-3">
                    <button @click="closeModal" :disabled="isImporting"
                        class="px-4 py-2 text-sm sm:text-base rounded-lg border border-gray-300 hover:bg-gray-100 disabled:opacity-50 transition">
                        {{ __('Cancel') }}
                    </button>

                    <button v-if="isMovie || selectedFiles.length > 0" @click="confirmImport" :disabled="isImporting"
                        class="px-4 py-2 text-sm sm:text-base rounded-lg bg-red-600 text-white hover:bg-red-700 disabled:opacity-50 transition">
                        {{ isImporting ? 'Importing...' : (selectedFiles.length === 0 ? 'Select Files' : 'Import') }}
                    </button>

                    <button v-else @click="confirmImportWithoutFiles" :disabled="isImporting"
                        class="px-4 py-2 text-sm sm:text-base rounded-lg bg-red-600 text-white hover:bg-red-700 disabled:opacity-50 transition">
                        {{ __('Confirm') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Hidden File Inputs -->
        <!-- Single file input for movies -->
        <input type="file" ref="movieFileInput" @change="handleMovieFileSelect" class="hidden" accept="video/*" />

        <!-- Multiple files input for TV series (files only) -->
        <input type="file" ref="seriesFilesInput" @change="handleSeriesFileSelect" class="hidden" multiple
            accept="video/*" />

        <!-- Folder input for TV series (folder selection) -->
        <input type="file" ref="seriesFolderInput" @change="handleSeriesFileSelect" class="hidden" webkitdirectory
            directory />
    </AuthenticatedLayout>
</template>

<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted } from 'vue';
import { Inertia } from '@inertiajs/inertia'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { CircleCheckBig } from 'lucide-vue-next'
import { showSuccess, showError } from '@/Utils/message';
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();
const isReady = ref(false)
const hoveredRow = ref(null);
const movies = ref([]);
const search_type = ref("MovieByTitle")
const search_str = ref("");
const search_year = ref("");
const current_page = ref(1);
const total_page = ref(1);
const total_numbers = ref(0);
const pagination = ref({ current: current_page, total: total_page });
const selectedItem = ref(null);
const showImportModal = ref(false);
const isImporting = ref(false);
const selectedFiles = ref([]);
const movieFileInput = ref(null);
const seriesFilesInput = ref(null);
const seriesFolderInput = ref(null);

// Determine if selected item is a movie or TV series
const isMovie = computed(() => {
    if (!selectedItem.value) return true;

    // Check if it's a TV show based on search type or media_type
    const isTVShow = selectedItem.value.media_type === 'tv' ||
        search_type.value.includes('TVShows') ||
        search_type.value.includes('TVShow');

    return !isTVShow;
});

const getPageNumbers = (current, total, maxVisible = 5) => {
    const pages = [];

    if (total <= maxVisible + 2) {
        for (let i = 1; i <= total; i++) {
            pages.push(i);
        }
    } else {
        pages.push(1);

        let start = Math.max(2, current - Math.floor(maxVisible / 2));
        let end = Math.min(total - 1, start + maxVisible - 1);

        if (end === total - 1) {
            start = Math.max(2, end - maxVisible + 1);
        }

        if (start > 2) {
            pages.push('...');
        }

        for (let i = start; i <= end; i++) {
            pages.push(i);
        }

        if (end < total - 1) {
            pages.push('...');
        }

        pages.push(total);
    }

    return pages;
};

const changeSearchTypeOption = () => {
    current_page.value = 1;
    total_page.value = 1;
    search_str.value = "";
    search_year.value = "";
}

const getMovieDataFromTmdb = async () => {
    if ((search_type.value === 'MovieByTitle' || search_type.value === 'TVShowsByTitle') && !search_str.value) {
        showError('Enter search key');
        return;
    }

    if ((search_type.value === 'MovieShowsbyYear' || search_type.value === 'TVShowsbyYear') && !search_year.value) {
        showError('Enter year');
        return;
    }

    const formData = new FormData();
    formData.append('type', search_type.value);
    formData.append('search_str', search_str.value);
    formData.append('search_year', search_year.value);
    formData.append('page', pagination.value.current);

    try {
        const response = await axios.post('/movie_vod/tmdb_data', formData, {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        });

        const data = response.data;

        if (data.success) {
            movies.value = data.data.results;
            current_page.value = data.data.page;
            total_page.value = data.data.total_pages;
            total_numbers.value = data.data.total_results;
            pagination.value.current = data.data.page;
            pagination.value.total = data.data.total_pages;
        }

    } catch (error) {
        if (error.response?.data?.message) {
            showError(error.response.data.message);
        } else {
            console.error('❌ Error fetching data:', error);
            showError('Error fetching data.');
        }
    }
}

const importMovie = (movie) => {
    selectedItem.value = movie;
    selectedFiles.value = [];
    showImportModal.value = true;
}

const handleMovieFileSelect = (event) => {
    const files = event.target.files;
    if (files && files.length > 0) {
        selectedFiles.value = [files[0]]; // Only take the first file for movies
    }
}

const handleSeriesFileSelect = (event) => {
    const files = event.target.files;
    if (files && files.length > 0) {
        selectedFiles.value = Array.from(files);
    }
}

const openSeriesFilesDialog = () => {
    seriesFilesInput.value?.click();
}

const openSeriesFolderDialog = () => {
    seriesFolderInput.value?.click();
}

const closeModal = () => {
    showImportModal.value = false;
    selectedFiles.value = [];
    if (movieFileInput.value) movieFileInput.value.value = '';
    if (seriesFilesInput.value) seriesFilesInput.value.value = '';
    if (seriesFolderInput.value) seriesFolderInput.value.value = '';
}

const confirmImportWithoutFiles = async () => {
    if (!selectedItem.value) {
        showError('Select item to import');
        return;
    }

    isImporting.value = true;

    try {
        const formData = new FormData();
        formData.append('id', selectedItem.value.id);
        formData.append('type', selectedItem.value.media_type);
        formData.append('is_movie', isMovie.value ? '1' : '0');

        const response = await axios.post('/movie_vod/import_movie', formData, {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        });

        const data = response.data;

        if (data.success) {
            showSuccess('Imported Successfully');
            closeModal();
            getMovieDataFromTmdb();
        } else {
            showError(data.message || 'Error importing data');
        }

    } catch (error) {
        if (error.response?.data?.message) {
            showError(error.response.data.message);
        } else {
            console.error('❌ Error importing data:', error);
            showError('Error importing data');
        }
    } finally {
        isImporting.value = false;
    }
}

const confirmImport = async () => {
    if (!selectedItem.value) {
        showError('Select Movie');
        return;
    }

    // If no files selected yet, open file dialog
    if (selectedFiles.value.length === 0) {
        if (isMovie.value) {
            movieFileInput.value?.click();
        } else {
            // For TV series, show the buttons in the modal instead
            return;
        }
        return;
    }

    // Validate file selection
    if (isMovie.value && selectedFiles.value.length !== 1) {
        showError('Please select exactly one video file for the movie');
        return;
    }

    if (!isMovie.value && selectedFiles.value.length === 0) {
        showError('Please select episode files for the TV series');
        return;
    }

    isImporting.value = true;

    try {
        const formData = new FormData();
        formData.append('id', selectedItem.value.id);
        formData.append('type', selectedItem.value.media_type);
        formData.append('is_movie', isMovie.value ? '1' : '0');

        // Append file(s)
        if (isMovie.value) {
            formData.append('video_file', selectedFiles.value[0]);
        } else {
            // For TV series, append all files
            selectedFiles.value.forEach((file, index) => {
                formData.append(`episode_files[${index}]`, file);
            });
        }

        const response = await axios.post('/movie_vod/import_movie', formData, {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        });

        const data = response.data;

        if (data.success) {
            showSuccess('Imported Successfully');
            closeModal();
            getMovieDataFromTmdb();
        } else {
            showError(data.message || 'Error importing data');
        }

    } catch (error) {
        if (error.response?.data?.message) {
            showError(error.response.data.message);
        } else {
            console.error('❌ Error importing data:', error);
            showError('Error importing data');
        }
    } finally {
        isImporting.value = false;
    }
}
</script>

<style scoped>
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

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.line-clamp-3 {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

@keyframes fade-in {
    from {
        opacity: 0;
        transform: scale(0.95);
    }

    to {
        opacity: 1;
        transform: scale(1);
    }
}

.animate-fade-in {
    animation: fade-in 0.2s ease-out;
}
</style>
