<template>

    <Head title="Series Detail"  <!-- Custom favicon -->
        <link rel="icon" type="image/png" href="/img/logo.png" />
    </Head>

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Series Detail
            </h2>
        </template>
        <div class="py-2">
            <div class="mx-auto sm:px-6 lg:px-8">
                <div class="glass-card rounded-2xl overflow-hidden">
                    <div class="min-h-screen">
                        <div class="mx-auto">
                            <div>
                                <!-- Header -->
                                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center p-4 sm:p-6 gap-4">
                                    <h1 class="text-lg sm:text-xl font-semibold text-gray-800">SEASON LIST</h1>
                                    <div class="flex items-center space-x-2 sm:space-x-4 w-full sm:w-auto">
                                        <button @click="bulkDelete" :disabled="selectedItems.length === 0"
                                            class="flex-1 sm:flex-initial px-3 sm:px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-md disabled:opacity-50 text-sm sm:text-base">
                                            {{ __('Delete') }} ({{ selectedItems.length }})
                                        </button>

                                        <button @click="goBack()"
                                            class="px-3 sm:px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">
                                            <ArrowBigLeftDash class="w-5 h-5 sm:w-6 sm:h-6 cursor-pointer" />
                                        </button>
                                    </div>
                                </div>

                                <!-- Desktop Table View (hidden on mobile) -->
                                <div class="hidden lg:block overflow-x-auto px-6 py-4">
                                    <table class="w-full">
                                        <thead>
                                            <tr class="border-b border-gray-200">
                                                <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700">
                                                    <input type="checkbox" @change="toggleSelectAll"
                                                        :checked="isAllSelected">
                                                </th>
                                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                                    {{ __('Number') }}</th>
                                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                                    {{ __('Thumbnail') }}</th>
                                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                                    {{ __('Release Year') }}</th>
                                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                                    {{ __('View Episode') }}</th>

                                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                                    {{ __('Action') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-if="seasons.length != 0" v-for="(item, index) in seasons"
                                                :key="item.videos_id"
                                                class="border-b border-gray-100 hover:bg-gray-50 transition-colors"
                                                @mouseenter="hoveredRow = item.id" @mouseleave="hoveredRow = null">
                                                <td class="px-4 py-2 text-sm text-gray-800">
                                                    <input type="checkbox" v-model="selectedItems" :value="item.id">
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-800">{{ item.season_number }}
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-800">
                                                    <img :src="item.thumbnail ?? series.bg_url" style="max-width: 64px"
                                                        :alt="`${item.season_number}`" />
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-800">{{ item.release_year }}
                                                </td>

                                                <td class="px-6 py-4 text-sm text-gray-800">
                                                    <button @click="previewItem(item)"
                                                        class="relative group inline-flex items-center justify-center bg-green-500 hover:bg-green-600 text-white rounded-md p-2">
                                                        <Eye class="w-5 h-5" />
                                                        <span
                                                            class="absolute bottom-full mb-1 hidden group-hover:block bg-gray-800 text-white text-xs rounded py-1 px-2 whitespace-nowrap">
                                                            {{ __('View Episode') }}
                                                        </span>
                                                    </button>

                                                </td>

                                                <td class="px-6 py-4 text-sm text-gray-800">
                                                    <button @click="editItem(item)" class="relative group inline-flex items-center justify-center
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
                                                <td colspan="6" class="text-center py-8">{{ __('No Seasons') }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Mobile/Tablet Card View -->
                                <div class="lg:hidden px-4 sm:px-6">
                                    <div v-if="seasons.length != 0" class="space-y-4">
                                        <div v-for="(item, index) in seasons" :key="item.videos_id"
                                            class="bg-white border border-gray-200 rounded-lg p-4 shadow-sm hover:shadow-md transition-shadow">

                                            <div class="flex items-start gap-4">
                                                <!-- Checkbox -->
                                                <input type="checkbox" v-model="selectedItems" :value="item.id"
                                                    class="mt-1">

                                                <!-- Thumbnail -->
                                                <img :src="item.thumbnail ?? series.bg_url" :alt="`Season ${item.season_number}`"
                                                    class="w-20 h-28 sm:w-24 sm:h-32 object-cover rounded">

                                                <!-- Content -->
                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-start justify-between gap-2 mb-2">
                                                        <div class="flex-1">
                                                            <h3 class="font-bold text-gray-800 text-base sm:text-lg">
                                                                {{ __('Season') }} {{ item.season_number }}
                                                            </h3>
                                                            <p v-if="item.release_year" class="text-gray-600 text-sm mt-1">
                                                                {{ __('Released') }}: {{ item.release_year }}
                                                            </p>
                                                        </div>
                                                    </div>

                                                    <!-- Action Buttons -->
                                                    <div class="flex gap-2 mt-3">
                                                        <button @click="previewItem(item)"
                                                            class="flex-1 flex items-center justify-center gap-2 bg-green-500 hover:bg-green-600 text-white rounded-md px-3 py-2 text-sm">
                                                            <Eye class="w-4 h-4" />
                                                            <span>{{ __('View Episodes') }}</span>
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
                                        {{ __('No Seasons') }}
                                    </div>
                                </div>

                                <!-- File Input -->
                                <input type="file" ref="fileInput" @change="changeFileInput" class="hidden"
                                    id="upload_file" />
                                <div v-if="uploadProgress > 0" class="mt-4 px-4 sm:px-6">
                                    <div class="bg-gray-200 rounded-full h-4 overflow-hidden max-w-md">
                                        <div class="bg-primary-600 h-full transition-all duration-200"
                                            :style="{ width: uploadProgress + '%' }"></div>
                                    </div>
                                    <p class="text-sm mt-1">{{ __('Uploading') }}: {{ uploadProgress }}%</p>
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
                    {{ __('Are you sure you want to delete') }} {{ selectedItems.length }} {{ __('season(s)') }}? {{ __('This action cannot be undone.') }}
                </p>

                <div class="flex justify-end space-x-3">
                    <button @click="showDeleteModal = false"
                        class="px-3 sm:px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100 text-sm sm:text-base">
                        {{ __('Cancel') }}
                    </button>
                    <button @click="confirmDelete" class="px-3 sm:px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700 text-sm sm:text-base">
                        {{ __('Delete') }}
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

import { Inertia } from '@inertiajs/inertia'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { SquarePen, ChevronUp, ArrowBigLeftDash, Eye, Trash2, Upload, ChartCandlestick } from 'lucide-vue-next'
import { showSuccess, showError } from '@/Utils/message'; // Import toast functions
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();

// Get data from backend
const searchTerm = ref('');
const hoveredRow = ref(null);
const series = ref(usePage().props.series || {})
const seasons = ref(usePage().props.series.seasons || []); // Assuming users.list is passed from the backend


const selectedSeason = ref(null);
const showDeleteModal = ref(false);
const fileInput = ref(null)
const uploadProgress = ref(0)
const selectedItems = ref([]) // stores IDs
async function previewItem(item) {
    Inertia.visit(`/series/episode/${item.id}`);
}

const deleteItem = (item) => {
    selectedItems.value = []
    selectedSeason.value = item;
    showDeleteModal.value = true;
    selectedItems.value.push(item.id)
}
const editItem = (item) => {
    Inertia.visit(`/season/edit/${item.id}`);
}
// Delete series
async function confirmDelete() {
    try {
        const { data } = await axios.post(`/season/delete`, {
            ids: selectedItems.value
        });
        if (data.success) {
            showSuccess(data.message);
            window.location.reload();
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
function goBack() {
    Inertia.visit(`/series/index`);
}

const isAllSelected = computed(() =>
    selectedItems.value.length === series.value.seasons.length
)

const toggleSelectAll = (e) => {
    selectedItems.value = e.target.checked
        ? series.value.seasons.map(s => s.id)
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
</style>
