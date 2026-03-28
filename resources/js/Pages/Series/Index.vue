<template>

    <Head :title="__('Series')" >
        <link rel="icon" type="image/png" href="/img/logo.png" />
    </Head>

    <AuthenticatedLayout :title="__('Series')" :desc="__('Manage your TV series library')">
        <div class="mx-auto">
            <div class="glass-card rounded-2xl overflow-hidden">
                <div class="mx-auto">
                    <div>
                        <!-- Header -->
                        <div
                            class="flex flex-col sm:flex-row justify-between items-start sm:items-center px-4 sm:px-6 py-4 gap-4">
                            <div class="flex w-full sm:w-auto">
                                <div class="relative flex-1 sm:flex-initial">
                                    <svg class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 w-5 h-5"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                    <input type="text" :placeholder="__('Search...')" v-model="searchTerm"
                                        @keyup.enter="searchResult('search')"
                                        class="pl-10 pr-4 py-2 border border-gray-300 rounded-l-lg w-full sm:w-64 focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                                </div>
                                <!-- Search Button -->
                                <button @click="searchResult('search')"
                                    class="bg-gradient-to-r from-primary-600 to-primary-500 text-white px-4 py-2 rounded-r-md hover:from-primary-700 hover:to-primary-600 transition-all shadow-lg whitespace-nowrap">
                                    {{ __('SEARCH') }}
                                </button>
                            </div>
                            <div class="relative flex items-center gap-2">
                                <span
                                    class="px-2 sm:px-4 py-2 sm:py-4 inline-flex leading-5 font-semibold text-sm sm:text-base">
                                    {{ str_search_title }}
                                </span>
                                <span :class="series ? 'bg-gradient-to-r from-green-500 to-green-600 text-white' : 'bg-gradient-to-r from-red-500 to-red-600 text-white'"
                                    class="px-3 sm:px-6 py-2 inline-flex leading-5 font-bold rounded-full shadow-lg text-sm sm:text-base">
                                    {{ total_series }}
                                </span>
                            </div>
                        </div>
                        <div class="flex justify-end px-4 sm:px-6 py-4">
                            <button @click="bulkDelete" :disabled="selectedItems.length === 0"
                                class="px-3 sm:px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg disabled:opacity-50 text-sm sm:text-base flex items-center gap-2 transition-all">
                                <Trash2 class="w-4 h-4" />
                                {{ __('Delete Selected') }} ({{ selectedItems.length }})
                            </button>
                        </div>

                        <!-- Desktop Table View (hidden on mobile) -->
                        <div class="hidden lg:block overflow-x-auto px-6">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b border-gray-200">
                                        <th width="5%" class="text-left px-4 py-2 text-sm font-semibold text-gray-700">
                                            <input type="checkbox" @change="toggleSelectAll" :checked="isAllSelected">
                                        </th>
                                        <th width="5%" class="text-left px-4 py-2 text-sm font-semibold text-gray-700">
                                            {{ __('No') }}</th>
                                        <th width="10%" class="text-left px-4 py-2 text-sm font-semibold text-gray-700">
                                            {{ __('Thumbnail') }}</th>
                                        <th width="20%"
                                            class="text-left px-4 py-2 text-sm font-semibold text-gray-700 cursor-pointer select-none"
                                            @click="sort('title')">
                                            {{ __('Name') }}
                                            <span v-if="sortField === 'title'">
                                                <ChevronUp v-if="sortDirection === 'asc'"
                                                    class="w-5 h-5 inline-block" />
                                                <ChevronDown v-else class="w-5 h-5 inline-block" />

                                            </span>
                                        </th>
                                        <th width="10%" class="text-left px-4 py-2 text-sm font-semibold text-gray-700">
                                            {{ __('Views') }}</th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700">
                                            {{ __('Rating') }}</th>
                                        <th width="10%"
                                            class="text-left px-4 py-2 text-sm font-semibold text-gray-700 cursor-pointer select-none"
                                            @click="sort('created_at')">
                                            {{ __('Uploaded Date') }}
                                            <span v-if="sortField === 'created_at'">
                                                <ChevronUp v-if="sortDirection === 'asc'"
                                                    class="w-5 h-5 inline-block" />
                                                <ChevronDown v-else class="w-5 h-5 inline-block" />

                                            </span>
                                        </th>
                                        <th width="10%"
                                            class="text-left px-4 py-2 text-sm font-semibold text-gray-700 cursor-pointer select-none"
                                            @click="sort('release')">
                                            {{ __('Released Year') }}
                                            <span v-if="sortField === 'release'">
                                                <ChevronUp v-if="sortDirection === 'asc'"
                                                    class="w-5 h-5 inline-block" />
                                                <ChevronDown v-else class="w-5 h-5 inline-block" />
                                            </span>
                                        </th>
                                        <th width="10%" class="text-left px-4 py-2 text-sm font-semibold text-gray-700">
                                            {{ __('View Season') }}</th>

                                        <th width="10%" class="text-left px-4 py-2 text-sm font-semibold text-gray-700">
                                            {{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="series.length != 0" v-for="(item, index) in series" :key="item.videos_id"
                                        class="border-b border-gray-100 hover:bg-gray-50 transition-colors"
                                        @mouseenter="hoveredRow = item.id" @mouseleave="hoveredRow = null">
                                        <td class="px-4 py-2 text-sm text-gray-800">
                                            <input type="checkbox" v-model="selectedItems" :value="item.id">
                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-800">{{ (pagination.current - 1) * 10 +
                                            index +
                                            1 }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-800">
                                            <img :src="item.card_url" style="max-width: 64px" :alt="`${item.title}`"
                                                class="lazy" />
                                        </td>
                                        <td class="px-4 py-2 text-gray-800"><b>{{ item.title || item.original_title
                                                }}</b>
                                            <span>{{
                                                item.released_year ? `(${item.released_year})` : '' }}</span>

                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-800">{{ item.views }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-800">{{ item.vote_average }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-800">{{ new
                                            Date(item.updated_at).toISOString().split('T')[0] }}</td>
                                        <td class="px-4 py-2 text-gray-800">{{ item.released_year }}
                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-800">
                                            <button @click="previewItem(item)"
                                                class="relative group inline-flex items-center justify-center bg-green-500 hover:bg-green-600 text-white rounded-md p-2">
                                                <EyeIcon class="w-5 h-5" />
                                                <span
                                                    class="absolute bottom-full mb-1 hidden group-hover:block bg-gray-800 text-white text-xs rounded py-1 px-2 whitespace-nowrap">
                                                    {{ __('View Season') }}
                                                </span>
                                            </button>
                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-800">
                                            <button @click="editItem(item)"
                                                class="relative group inline-flex items-center justify-center
                                                        w-8 h-8  mr-2 bg-blue-500 hover:bg-blue-600 text-white rounded-md">
                                                <SquarePen class="w-4 h-4" />
                                            </button>
                                            <button @click="deleteItem(item)" class="relative group inline-flex items-center justify-center
                                                        w-8 h-8 bg-red-500 hover:bg-red-600 text-white rounded-md">
                                                <Trash2 class="w-4 h-4" />
                                            </button>
                                        </td>
                                    </tr>
                                    <tr v-else>
                                        <td colspan="8" class="text-center my-5">{{ __('No Movies') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Mobile/Tablet Card View -->
                        <div class="lg:hidden px-4 sm:px-6">
                            <div v-if="series.length != 0" class="space-y-4">
                                <div v-for="(item, index) in series" :key="item.videos_id"
                                    class="bg-white border border-gray-200 rounded-lg p-4 shadow-sm hover:shadow-md transition-shadow">

                                    <div class="flex items-start gap-4">
                                        <!-- Checkbox -->
                                        <input type="checkbox" v-model="selectedItems" :value="item.id" class="mt-1">

                                        <!-- Thumbnail -->
                                        <img :src="item.card_url" :alt="item.title"
                                            class="w-20 h-28 sm:w-24 sm:h-32 object-cover rounded">

                                        <!-- Content -->
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-start justify-between gap-2 mb-2">
                                                <div class="flex-1">
                                                    <h3
                                                        class="font-bold text-gray-800 text-sm sm:text-base line-clamp-2">
                                                        {{ item.title || item.original_title }}
                                                    </h3>
                                                    <p v-if="item.released_year"
                                                        class="text-gray-600 text-xs sm:text-sm">
                                                        {{ item.released_year }}
                                                    </p>
                                                </div>
                                                <span class="text-xs text-gray-500 shrink-0">
                                                    #{{ (pagination.current - 1) * 10 + index + 1 }}
                                                </span>
                                            </div>
                                            <div class="text-xs sm:text-sm text-gray-600 mb-3">
                                                <p>{{ __('Views') }}: {{ item.views }}</p>
                                            </div>
                                            <div class="text-xs sm:text-sm text-gray-600 mb-3">
                                                <p>{{ __('Rating') }}: {{ item.vote_average }}</p>
                                            </div>
                                            <div class="text-xs sm:text-sm text-gray-600 mb-3">
                                                <p>{{ __('Uploaded') }}: {{ new
                                                    Date(item.updated_at).toISOString().split('T')[0] }}</p>
                                            </div>

                                            <!-- Action Buttons -->
                                            <div class="flex gap-2">
                                                <button @click="previewItem(item)"
                                                    class="flex-1 flex items-center justify-center gap-2 bg-green-500 hover:bg-green-600 text-white rounded-md px-3 py-2 text-sm">
                                                    <EyeIcon class="w-4 h-4" />
                                                    <span class="hidden sm:inline">{{ __('View Season') }}</span>
                                                </button>
                                                <button @click="deleteItem(item)"
                                                    class="flex items-center justify-center bg-red-500 hover:bg-red-600 text-white rounded-md px-3 py-2">
                                                    <Trash2 class="w-4 h-4" />
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="text-center py-8 text-gray-500">
                                {{ __('No Movies') }}
                            </div>
                        </div>

                        <!-- File Input -->
                        <input type="file" ref="fileInput" @change="changeFileInput" class="hidden" id="upload_file" />
                        <div v-if="uploadProgress > 0" class="mt-4 px-4 sm:px-6">
                            <div class="bg-gray-200 rounded-full h-4 overflow-hidden max-w-md">
                                <div class="bg-primary-600 h-full transition-all duration-200"
                                    :style="{ width: uploadProgress + '%' }"></div>
                            </div>
                            <p class="text-sm mt-1">{{ __('Uploading') }}: {{ uploadProgress }}%</p>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div class="flex items-center justify-center space-x-1 sm:space-x-2 my-4 px-2">
                        <!-- Previous Button -->
                        <button @click="pagination.current > 1 && pagination.current-- && searchResult('page')"
                            :disabled="pagination.current === 1" :class="[
                                'px-2 sm:px-4 py-2 rounded-lg font-medium transition-all duration-300',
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
                                'px-2 sm:px-4 py-2 rounded-lg font-medium transition-all duration-300 text-sm sm:text-base',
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
                                'px-2 sm:px-4 py-2 rounded-lg font-medium transition-all duration-300',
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

        <!-- Delete Modal Background -->
        <div v-if="showDeleteModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
            <!-- Modal Box -->
            <div class="bg-white rounded-2xl shadow-lg p-4 sm:p-6 w-full max-w-md animate-fade-in">
                <h2 class="text-lg sm:text-xl font-semibold text-gray-800 mb-3 sm:mb-4">
                    {{ __('Confirm Delete') }}
                </h2>
                <p class="text-sm sm:text-base text-gray-600 mb-4 sm:mb-6">
                    {{ __('Are you sure you want to delete') }} {{ selectedItems.length }} {{ __('item(s)') }}? {{
                        __('This action cannot be undone.') }}
                </p>

                <div class="flex justify-end space-x-3">
                    <button @click="showDeleteModal = false"
                        class="px-3 sm:px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100 text-sm sm:text-base">
                        {{ __('Cancel') }}
                    </button>
                    <button @click="confirmDelete"
                        class="px-3 sm:px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700 text-sm sm:text-base">
                        {{ __('Delete') }}
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
// Replace the entire <script setup> section in your Series page with this:

import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted } from 'vue';
import { Inertia } from '@inertiajs/inertia'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { EyeIcon, TrashIcon } from '@heroicons/vue/24/outline'
import { SquarePen, ChevronUp, ChevronDown, Eye, Trash2, Upload, ChartCandlestick } from 'lucide-vue-next'
import { showSuccess, showError } from '@/Utils/message';
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();
// Get data from backend
const searchTerm = ref('');
const hoveredRow = ref(null);
const series = ref(usePage().props.series.data || []);
const current_page = usePage().props.series.current_page;
const total_page = usePage().props.series.last_page;
const pagination = ref({ current: current_page, total: total_page });
const total_series = ref(usePage().props.series.total.toLocaleString() || '0');
const str_search_title = ref(__('Total Series: '))
const selectedSeries = ref(null);
const showDeleteModal = ref(false);
const sortField = ref('release')
const sortDirection = ref('desc')
const selectedItems = ref([])

// Initialize from URL parameters on mount
onMounted(() => {
    const urlParams = new URLSearchParams(window.location.search);

    if (urlParams.has('search')) {
        searchTerm.value = urlParams.get('search');
    }
    if (urlParams.has('sort')) {
        sortField.value = urlParams.get('sort');
    }
    if (urlParams.has('order')) {
        sortDirection.value = urlParams.get('order');
    }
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

// Updated searchResult function using Inertia.get with URL parameters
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

    // Add sorting
    params.set('sort', sortField.value);
    params.set('order', sortDirection.value);
    // Navigate to the URL with parameters
    Inertia.get(`/series/index?${params.toString()}`, {}, {
        preserveState: true,
        preserveScroll: true,
        only: ['series'],
        onSuccess: (page) => {
            series.value = page.props.series.data;
            pagination.value = {
                current: page.props.series.current_page,
                total: page.props.series.last_page
            };
            total_series.value = page.props.series.total?.toLocaleString() ?? '0';
            str_search_title.value = searchTerm.value ? "Search result: " : "Total series: ";
        }
    });
};

function previewItem(item) {
    Inertia.visit(`/series/season/${item.id}`);
}

// Delete series
async function confirmDelete() {
    try {
        const { data } = await axios.post('/series/delete', {
            ids: selectedItems.value
        });
        if (data.success) {
            showSuccess(data.message);
            searchResult('page');
            showDeleteModal.value = false;
            selectedItems.value = []
        } else {
            showError(data.message);
        }

    } catch (error) {
        console.error('❌ Error deleting series:', error);
        showError(error.response?.data?.message || error.message);
    } finally {
        showDeleteModal.value = false;
    }
}

const deleteItem = (item) => {
    selectedItems.value = []
    selectedSeries.value = item;
    showDeleteModal.value = true;
    selectedItems.value.push(item.id)
}

const editItem = (item) => {
    Inertia.visit(`/series/edit/${item.id}`);
}

const sort = (field) => {
    if (sortField.value === field) {
        sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc'
    } else {
        sortField.value = field
        sortDirection.value = 'asc'
    }
    searchResult('search')
}

const isAllSelected = computed(() =>
    selectedItems.value.length === series.value.length
)

const toggleSelectAll = (e) => {
    selectedItems.value = e.target.checked
        ? series.value.map(s => s.id)
        : []
}

const bulkDelete = () => {
    showDeleteModal.value = true
}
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

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
