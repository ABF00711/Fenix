<template>

    <Head title="Episodes List"  <!-- Custom favicon -->
        <link rel="icon" type="image/png" href="/img/logo.png" />
    </Head>

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ __('Episodes List') }}
            </h2>
        </template>
        <div class="py-2">
            <div class="mx-auto sm:px-6 lg:px-8">
                <div class="glass-card rounded-2xl overflow-hidden">
                    <div class="min-h-screen">
                        <div class="mx-auto">
                            <div>
                                <!-- Header -->
                                <div
                                    class="flex flex-col sm:flex-row justify-between items-start sm:items-center p-4 sm:p-6 gap-4">
                                    <h1 class="text-lg sm:text-xl font-semibold text-gray-800">EPISODE LIST</h1>
                                    <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                                        <button @click="addEpisodeNumber()"
                                            class="flex-1 sm:flex-initial px-3 sm:px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 text-sm sm:text-base">
                                            <span class="hidden sm:inline">{{ __('Add Episode') }}</span>
                                            <span class="sm:hidden">{{ __('Add') }}</span>
                                        </button>
                                        <button @click="bulkDelete" :disabled="selectedItems.length === 0"
                                            class="flex-1 sm:flex-initial px-3 sm:px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg disabled:opacity-50 text-sm sm:text-base">
                                            <span class="hidden sm:inline">{{ __('Delete Selected') }}</span>
                                            <span class="sm:hidden">Delete ({{ selectedItems.length }})</span>
                                        </button>
                                        <button @click="goBack()"
                                            class="px-3 sm:px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">
                                            <ArrowBigLeftDash class="w-5 h-5 cursor-pointer" />
                                        </button>
                                    </div>
                                </div>

                                <!-- File Input -->
                                <input type="file" ref="fileInput" @change="changeFileInput" class="hidden"
                                    id="upload_file" />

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
                                                    {{ __('Title') }}</th>
                                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                                    {{ __('Uploaded Date') }}</th>
                                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                                    {{ __('Preview') }}</th>
                                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                                    {{ __('Action') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-if="episodes.length != 0" v-for="(item, index) in episodes"
                                                :key="item.videos_id"
                                                class="border-b border-gray-100 hover:bg-gray-50 transition-colors"
                                                @mouseenter="hoveredRow = item.id" @mouseleave="hoveredRow = null">
                                                <td class="px-4 py-2 text-sm text-gray-800">
                                                    <input type="checkbox" v-model="selectedItems" :value="item.id">
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-800">{{ item.episode_number }}
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-800">
                                                    <img v-if="item.still_path" :src="item.still_path.includes('://')
                                                        ? item.still_path
                                                        : `https://image.tmdb.org/t/p/w780${item.still_path}`" style="max-width: 64px"
                                                        :alt="`Episode ${item.episode_number}`" />
                                                    <img v-else src="/images/episode-placeholder.jpg" style="max-width: 64px"
                                                        :alt="`Episode ${item.episode_number}`" />

                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-800">{{ item.title }}
                                                </td>
                                                <td class="px-4 py-2 text-sm text-gray-800">{{ new
                                                    Date(item.updated_at).toISOString().split('T')[0] }}</td>
                                                <td class="px-6 py-4 text-sm text-gray-800">
                                                    <button @click="previewItem(item)"
                                                        class="relative group inline-flex items-center justify-center bg-green-500 hover:bg-green-600 text-white rounded-md p-2">
                                                        <Eye class="w-5 h-5" />
                                                        <span
                                                            class="absolute bottom-full mb-1 hidden group-hover:block bg-gray-800 text-white text-xs rounded py-1 px-2 whitespace-nowrap">
                                                            {{ __('Preview Episode') }}
                                                        </span>
                                                    </button>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-800">
                                                    <button @click="editItem(item)"
                                                        class="relative group inline-flex items-center justify-center
                                                        w-8 h-8  mr-2 bg-blue-500 hover:bg-blue-600 text-white rounded-md">
                                                        <SquarePen class="w-4 h-4" />
                                                    </button>
                                                    <button @click="deleteItem(item)"
                                                        class="relative group inline-flex items-center justify-center
                                                        w-8 h-8 bg-red-500 hover:bg-red-600 text-white rounded-md ml-2">
                                                        <Trash2 class="w-4 h-4" />
                                                    </button>
                                                    <button @click="uploadItem(item)"
                                                        class="relative group inline-flex items-center justify-center
                                                    w-8 h-8 bg-green-500 hover:bg-green-600 text-white rounded-md  ml-2">
                                                        <ChartCandlestick class="w-4 h-4" />
                                                    </button>
                                                </td>
                                            </tr>
                                            <tr v-else>
                                                <td colspan="7" class="text-center py-8">{{ __('No Episodes') }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Mobile/Tablet Card View -->
                                <div class="lg:hidden px-4 sm:px-6">
                                    <div v-if="episodes.length != 0" class="space-y-4">
                                        <div v-for="(item, index) in episodes" :key="item.videos_id"
                                            class="bg-white border border-gray-200 rounded-lg p-4 shadow-sm hover:shadow-md transition-shadow">

                                            <div class="flex items-start gap-4">
                                                <!-- Checkbox -->
                                                <input type="checkbox" v-model="selectedItems" :value="item.id"
                                                    class="mt-1">

                                                <!-- Thumbnail -->
                                                <img :src="item.still_path
                                                    ? `https://image.tmdb.org/t/p/w780${item.still_path}`
                                                    : '/images/episode-placeholder.jpg'"
                                                    :alt="`Episode ${item.episode_number}`"
                                                    class="w-24 h-16 sm:w-32 sm:h-20 object-cover rounded">

                                                <!-- Content -->
                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-start justify-between gap-2 mb-2">
                                                        <div class="flex-1">
                                                            <h3 class="font-bold text-gray-800 text-sm sm:text-base">
                                                                {{ __('Episode') }} {{ item.episode_number }}
                                                            </h3>
                                                            <p
                                                                class="text-gray-700 text-xs sm:text-sm mt-1 line-clamp-2">
                                                                {{ item.title }}
                                                            </p>
                                                            <p class="text-gray-500 text-xs mt-1">
                                                                {{ new Date(item.updated_at).toISOString().split('T')[0]
                                                                }}
                                                            </p>
                                                        </div>
                                                    </div>

                                                    <!-- Action Buttons -->
                                                    <div class="flex gap-2 mt-3">
                                                        <button @click="previewItem(item)"
                                                            class="flex-1 flex items-center justify-center gap-2 bg-green-500 hover:bg-green-600 text-white rounded-md px-3 py-2 text-xs sm:text-sm">
                                                            <Eye class="w-4 h-4" />
                                                            <span>{{ __('Preview') }}</span>
                                                        </button>
                                                        <button @click="uploadItem(item)"
                                                            class="flex items-center justify-center bg-blue-500 hover:bg-blue-600 text-white rounded-md px-3 py-2">
                                                            <ChartCandlestick class="w-4 h-4" />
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
                                        {{ __('No Episodes') }}
                                    </div>
                                </div>

                                <!-- Upload Progress Bar -->
                                <div v-if="uploadProgressBar > 0" class="mt-4 px-4 sm:px-6">
                                    <div class="bg-gray-200 rounded-full h-4 overflow-hidden max-w-md">
                                        <div class="bg-primary-600 h-full transition-all duration-200"
                                            :style="{ width: uploadProgressBar + '%' }"></div>
                                    </div>
                                    <p class="text-sm mt-1">{{ __('Uploading') }}: {{ uploadProgressBar }}%</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Video Preview Modal -->
        <div v-show="preview" class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 p-4">
            <div class="bg-gray-900 rounded-lg shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-hidden">
                <!-- Close Button -->
                <button @click="closePreview()"
                    class="absolute top-4 right-4 z-10 text-white hover:text-gray-300 bg-black bg-opacity-50 rounded-full p-2 transition-colors">
                    <svg class="h-5 w-5 sm:h-6 sm:w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
                <div class="max-h-[90vh]">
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
                                        class="w-12 h-12 sm:w-14 sm:h-14 border-4 border-t-transparent border-orange-400 rounded-full animate-spin">
                                    </div>
                                    <p
                                        class="text-sm sm:text-lg font-medium tracking-wide text-gray-200 px-4 text-center">
                                        ⏳ {{ __('Loading your episode magic...') }}
                                    </p>
                                </div>
                            </div>
                        </transition>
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
                    {{ __('Are you sure you want to delete') }} {{ selectedItems.length }} {{ __('episode(s)? This action cannot be undone.') }}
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

        <!-- Episode Number Modal -->
        <div v-if="showSettingEpisodeModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
            <!-- Modal Box -->
            <div class="bg-white rounded-2xl shadow-lg p-4 sm:p-6 w-full max-w-md animate-fade-in">
                <h2 class="text-lg sm:text-xl font-semibold text-gray-800 mb-3 sm:mb-4">
                    {{ __('Entry new episode number') }}
                </h2>
                <div class="mb-4 sm:mb-6">
                    <input v-model="episode_number" type="number" min="0" step="1"
                        class="w-full px-3 sm:px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent text-sm sm:text-base" />
                </div>

                <div class="flex justify-end space-x-3">
                    <button @click="showSettingEpisodeModal = false"
                        class="px-3 sm:px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100 text-sm sm:text-base">
                        {{ __('Cancel') }}
                    </button>
                    <button @click="openFileInput"
                        class="px-3 sm:px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700 text-sm sm:text-base">
                        {{ __('OK') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Upload Progress Overlay -->
        <div v-if="loading.show" class="upload-wrapper">
            <div class="upload-text">
                {{ __('Uploading') }}… {{ uploadProgressBar }}%
            </div>

            <div class="progress-bar">
                <div class="progress-fill" :style="{ width: uploadProgressBar + '%' }"></div>
            </div>
        </div>

        <FullPageLoader :show="loading.show" />
        <router-view />
    </AuthenticatedLayout>
</template>

<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router'
import { Inertia } from '@inertiajs/inertia'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowBigLeftDash, SquarePen, Eye, Trash2, Upload, ChartCandlestick, Trash } from 'lucide-vue-next'
import Hls from 'hls.js'
import { useLoadingStore } from '@/Utils/loading';
import FullPageLoader from '@/Components/FullPageLoader.vue';
import { showSuccess, showError } from '@/Utils/message'; // Import toast functions
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();
const isReady = ref(false)
// Get data from backend
const searchTerm = ref('');
const hoveredRow = ref(null);
const episodes = ref(usePage().props.seasons.episodes || []); // Assuming users.list is passed from the backend
const preview = ref(false);
const video = ref(null)
const video_mp4 = ref(null)   // for mp4
const mp4_url = ref("");
const video_type = ref('m3u8');
let hls = null
const videoSrc = ref('/m3u8-proxy') // Laravel route
const loading = useLoadingStore();
const selectedEpisode = ref(null);
const showDeleteModal = ref(false);
const file = ref(null)
const fileInput = ref(null)
const uploadProgressBar = ref(0)
const season = ref(usePage().props.seasons || null)
const showSettingEpisodeModal = ref(false)
const episode_number = ref(0)
const selectedItems = ref([]) // stores IDs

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
            current_video.src = ''  // optional, remove video URL
        }
    }

    preview.value = false
    isReady.value = false
}
const editItem = (item) => {
    Inertia.visit(`/episode/edit/${item.id}`);
}
const deleteItem = (item) => {
    selectedItems.value = []
    selectedEpisode.value = item;
    showDeleteModal.value = true;
    selectedItems.value.push(item.id)
}
const uploadItem = (episode) => {
    selectedEpisode.value = episode
    fileInput.value.click();
    // ✅ safely click the single hidden input

}
const openFileInput = () => {
    const exists = episodes.value.some(item => item.episode_number === episode_number.value);
    if (exists) {
        showError("The episode number already exists");
        return; // stop execution
    }
    showSettingEpisodeModal.value = false;
    fileInput.value.click();
}

const addEpisodeNumber = () => {
    showSettingEpisodeModal.value = true
}
// Preview episode
async function previewItem(episod) {
    try {
        const { data } = await axios.get(`/episode/detail`, { params: { id: episod.id } });

        const m = data.data;
        if (!m.video_url) {
            showError("Episode file not found.");
            return;
        }

        // HLS (.m3u8) playback
        if (m.source_type === 'm3u8') {
            const playlistRes = await axios.get(`/video/playlist`, {
                params: { filePath: m.video_url },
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

        } else if (m.source_type === 'mp4') {
            const mp4Res = await axios.get('/video/getmp4', {
                params: { filePath: m.video_url }
            });

            if (mp4Res.data.success) {
                mp4_url.value = mp4Res.data.url;
                video_type.value = 'mp4';
                isReady.value = true;
            }

            preview.value = true;
        }

    } catch (error) {
        console.error('❌ Error previewing episode:', error);
        showError(error.response?.data?.message || error.message);
    }
}

// Upload episode file (CHUNKED)
const changeFileInput = async (event) => {
    const uploadedFile = event.target.files[0];
    if (!uploadedFile) return;

    loading.show = true;
    uploadProgressBar.value = 0;

    const chunkSize = 450 * 1024 * 1024; // ✅ 2MB
    const totalChunks = Math.ceil(uploadedFile.size / chunkSize);
    let chunkIndex = 0;

    const uploadChunk = async () => {
        const start = chunkIndex * chunkSize;
        const end = Math.min(start + chunkSize, uploadedFile.size);
        const chunk = uploadedFile.slice(start, end);

        const formData = new FormData();
        formData.append('file', chunk);
        formData.append('name', uploadedFile.name);
        formData.append('chunk', chunkIndex);
        formData.append('chunks', totalChunks);

        if (selectedEpisode.value)
            formData.append('episode_id', selectedEpisode.value.id);

        formData.append('season_id', season.value.id);
        formData.append('episode_number', episode_number.value);

        try {
            await axios.post('/episode/upload', formData, {
                headers: { Accept: 'application/json' },
                onUploadProgress: (e) => {
                    // ✅ Per-chunk progress
                    const chunkProgress = Math.round((e.loaded / e.total) * 100);
                    const overallProgress =
                        Math.round(
                            ((chunkIndex + chunkProgress / 100) / totalChunks) * 100
                        );

                    uploadProgressBar.value = Math.min(overallProgress, 100);
                },
            });

            chunkIndex++;

            if (chunkIndex < totalChunks) {
                await uploadChunk();
            } else {
                loading.show = false;
                uploadProgressBar.value = 100;
                showSuccess('Upload completed successfully');
                window.location.reload();
            }
        } catch (error) {
            console.error('❌ Upload failed:', error);
            showError(error.response?.data?.message || error.message);
            loading.show = false;
        }
    };

    await uploadChunk();
};


// Delete episode
async function confirmDelete() {
    try {
        const { data } = await axios.post(`/episode/delete`, {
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
        showError(error.response?.data?.message || error.message);
    } finally {
        showDeleteModal.value = false;
    }
}
//Go Back Page
function goBack() {
    Inertia.visit(`/series/season/${season.value.series_id}`);
}
const isAllSelected = computed(() =>
    selectedItems.value.length === season.value.episodes.length
)

const toggleSelectAll = (e) => {
    selectedItems.value = e.target.checked
        ? season.value.episodes.map(s => s.id)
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

.upload-wrapper {
    width: 100%;
    margin-top: 12px;
}

.upload-text {
    font-size: 14px;
    margin-bottom: 6px;
    color: #555;
}

.progress-bar {
    width: 100%;
    height: 10px;
    background: #e5e7eb;
    border-radius: 5px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #3b82f6, #22c55e);
    width: 0%;
    transition: width 0.2s ease;
}

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
