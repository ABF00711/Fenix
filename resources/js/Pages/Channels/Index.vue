<template>

    <Head :title="__('Channels')">
        <link rel="icon" type="image/png" href="/img/logo.png" />
    </Head>

    <AuthenticatedLayout :title="__('Channels')" :desc="__('Manage your live TV channels')">

        <div class="mx-auto">
            <div class="glass-card rounded-2xl overflow-hidden">
                <div class="mx-auto">
                    <div>
                        <!-- Header -->
                        <div class="flex flex-wrap justify-between items-center gap-4 p-6">
                            <div class="flex items-center gap-3">
                                <div class="relative">
                                    <svg class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 w-5 h-5"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                    <input type="text" :placeholder="__('Search...')" v-model="searchTerm"
                                        @keyup.enter="searchResult"
                                        class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg w-64 focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                                </div>

                                <!-- Bulk Delete Button -->
                                <button v-if="selectedItems.length > 0"
                                    @click="showBulkDeleteModal = true"
                                    class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-primary-600 to-primary-500 text-white rounded-lg hover:shadow-lg transition-all duration-300 font-medium text-sm">
                                    <TrashIcon class="w-4 h-4" />
                                    {{ __('Delete') }} ({{ selectedItems.length }})
                                </button>
                            </div>

                            <!-- Import M3U Button -->
                            <button @click="showImportModal = true"
                                class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-primary-600 to-primary-500 text-white rounded-lg hover:shadow-lg transition-all duration-300 font-medium text-sm">
                                <ArrowDownTrayIcon class="w-5 h-5" />
                                {{ __('Import M3U') }}
                            </button>
                        </div>

                        <!-- Table -->
                        <div class="overflow-x-auto px-6">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b border-gray-200">
                                        <th class="px-4 py-2">
                                            <input type="checkbox" :checked="allSelected" @change="toggleSelectAll"
                                                class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer" />
                                        </th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700">{{ __('No') }}</th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700">{{ __('Logo') }}</th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700">{{ __('Name') }}</th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700">{{ __('Disable/Enable') }}</th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700">{{ __('Preview') }}</th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="channels.length != 0" v-for="(channel, index) in channels"
                                        :key="channel.live_tv_id"
                                        class="border-b border-gray-100 hover:bg-gray-50 transition-colors"
                                        :class="{ 'bg-orange-50': selectedItems.includes(channel.live_tv_id) }">
                                        <td class="px-4 py-2">
                                            <input type="checkbox" :value="channel.live_tv_id" v-model="selectedItems"
                                                class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer" />
                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-800">{{ ((pagination.current - 1) * 10) + index + 1 }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-800">
                                            <img v-if="channel.logo"
                                                :src="getLogoUrl(channel.logo)"
                                                loading="lazy" class="w-12 h-12 object-contain rounded"
                                                @error="($event) => $event.target.style.display='none'" />
                                            <span v-else class="text-gray-400 text-xs">No logo</span>
                                        </td>
                                        <td class="px-4 py-2 text-gray-800">{{ channel.name }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-800">
                                            <button type="button"
                                                @click="channel.publication = !channel.publication; changePublishOption(channel.live_tv_id)"
                                                :class="[
                                                    'relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-orange-400 focus:ring-offset-2 align-bottom',
                                                    channel.publication ? 'bg-green-500' : 'bg-gray-300'
                                                ]">
                                                <span :class="[
                                                    'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
                                                    channel.publication ? 'translate-x-6' : 'translate-x-1'
                                                ]" />
                                            </button>
                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-800">
                                            <EyeIcon class="w-5 h-5 text-gray-600 hover:text-purple-600 cursor-pointer"
                                                @click="previewItem(channel)" />
                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-800">
                                            <div class="flex items-center gap-3">
                                                <div class="relative group inline-block">
                                                    <PencilIcon
                                                        class="w-5 h-5 text-gray-600 hover:text-purple-600 cursor-pointer"
                                                        @click="editItem(channel)" />
                                                    <span class="absolute bottom-full left-1/2 -translate-x-1/2 mb-1 hidden group-hover:block bg-gray-800 text-white text-xs rounded py-1 px-2 whitespace-nowrap z-10">
                                                        {{ __('Edit') }}
                                                    </span>
                                                </div>
                                                <div class="relative group inline-block">
                                                    <TrashIcon
                                                        class="w-5 h-5 text-gray-600 hover:text-red-600 cursor-pointer"
                                                        @click="deleteItem(channel)" />
                                                    <span class="absolute bottom-full left-1/2 -translate-x-1/2 mb-1 hidden group-hover:block bg-gray-800 text-white text-xs rounded py-1 px-2 whitespace-nowrap z-10">
                                                        {{ __('Delete') }}
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr v-else>
                                        <td colspan="6" class="text-center py-8 text-gray-500">{{ __('No channels found') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div class="flex items-center justify-center space-x-2 my-4">
                        <button @click="pagination.current > 1 && pagination.current-- && searchResult()"
                            :disabled="pagination.current === 1" :class="[
                                'px-4 py-2 rounded-lg font-medium transition-all duration-300',
                                pagination.current === 1
                                    ? 'bg-gray-100 text-gray-400 cursor-not-allowed'
                                    : 'bg-white border-2 border-gray-300 text-gray-700 hover:border-purple-500 hover:text-purple-600 hover:shadow-md transform hover:-translate-x-1'
                            ]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </button>

                        <a v-for="page in getPageNumbers(pagination.current, pagination.total)" :key="page"
                            @click="typeof page === 'number' && (pagination.current = page) && searchResult()" :class="[
                                'px-4 py-2 rounded-lg font-medium transition-all duration-300 cursor-pointer',
                                pagination.current === page
                                    ? 'bg-gradient-to-r from-purple-600 to-indigo-600 text-white shadow-lg scale-110'
                                    : typeof page === 'number'
                                        ? 'bg-white border-2 border-gray-300 text-gray-700 hover:border-purple-500 hover:text-purple-600 hover:shadow-md transform hover:scale-105'
                                        : 'bg-white text-gray-400 cursor-default'
                            ]">
                            {{ page }}
                        </a>

                        <button @click="pagination.current < pagination.total && pagination.current++ && searchResult()"
                            :disabled="pagination.current === pagination.total" :class="[
                                'px-4 py-2 rounded-lg font-medium transition-all duration-300',
                                pagination.current === pagination.total
                                    ? 'bg-gray-100 text-gray-400 cursor-not-allowed'
                                    : 'bg-white border-2 border-gray-300 text-gray-700 hover:border-purple-500 hover:text-purple-600 hover:shadow-md transform hover:translate-x-1'
                            ]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div v-if="showDeleteModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-2xl shadow-lg p-6 w-[90%] max-w-md animate-fade-in">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">{{ __('Confirm Delete') }}</h2>
                <p class="text-gray-600 mb-6">{{ __('Are you sure you want to delete this item? This action cannot be undone.') }}</p>
                <div class="flex justify-end space-x-3">
                    <button @click="showDeleteModal = false"
                        class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100">
                        {{ __('Cancel') }}
                    </button>
                    <button @click="confirmDelete" class="px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700">
                        {{ __('Delete') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Bulk Delete Modal -->
        <div v-if="showBulkDeleteModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-2xl shadow-lg p-6 w-[90%] max-w-md animate-fade-in">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">{{ __('Confirm Delete') }}</h2>
                <p class="text-gray-600 mb-6">
                    {{ __('Are you sure you want to delete') }} <strong>{{ selectedItems.length }}</strong> {{ __('channels? This action cannot be undone.') }}
                </p>
                <div class="flex justify-end space-x-3">
                    <button @click="showBulkDeleteModal = false"
                        class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100">
                        {{ __('Cancel') }}
                    </button>
                    <button @click="confirmBulkDelete" class="px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700">
                        {{ __('Delete') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Import M3U Modal -->
        <div v-if="showImportModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-2xl shadow-lg p-6 w-[90%] max-w-lg animate-fade-in">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">{{ __('Import M3U Playlist') }}</h2>
                <p class="text-gray-600 mb-4 text-sm">{{ __('Enter the URL of an M3U playlist to import channels.') }}</p>

                <input type="text" v-model="importUrl"
                    placeholder="http://example.com/playlist.m3u"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent mb-4" />

                <div v-if="importStatus" class="mb-4 p-3 rounded-lg text-sm"
                    :class="importStatus.success ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700'">
                    {{ importStatus.message }}
                </div>

                <div v-if="importing" class="mb-4 flex items-center gap-3">
                    <svg class="animate-spin h-5 w-5 text-primary-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span class="text-gray-600">{{ __('Importing channels... This may take a moment.') }}</span>
                </div>

                <div class="flex justify-end space-x-3">
                    <button @click="closeImportModal"
                        class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100" :disabled="importing">
                        {{ __('Cancel') }}
                    </button>
                    <button @click="importChannels"
                        :disabled="importing || !importUrl"
                        class="px-4 py-2 rounded-lg bg-gradient-to-r from-primary-600 to-primary-500 text-white hover:shadow-lg transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                        {{ importing ? __('Importing...') : __('Import') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Preview Modal -->
        <div v-if="showPreviewModal" class="fixed inset-0 bg-black/80 flex items-center justify-center z-50" @click.self="closePreview">
            <div class="bg-gray-900 rounded-2xl shadow-2xl w-[90%] max-w-4xl overflow-hidden">
                <!-- Header -->
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-700">
                    <div class="flex items-center gap-3">
                        <img v-if="previewChannel?.logo"
                            :src="getLogoUrl(previewChannel.logo)"
                            class="w-8 h-8 object-contain rounded"
                            @error="($event) => $event.target.style.display='none'" />
                        <h3 class="text-white font-semibold text-lg">{{ previewChannel?.name }}</h3>
                    </div>
                    <button @click="closePreview" class="text-gray-400 hover:text-white transition-colors">
                        <XMarkIcon class="w-6 h-6" />
                    </button>
                </div>

                <!-- Video Player -->
                <div class="relative bg-black aspect-video">
                    <video ref="videoPlayer" class="w-full h-full" controls autoplay
                        @error="onVideoError">
                        Your browser does not support the video tag.
                    </video>

                    <!-- Loading overlay -->
                    <div v-if="videoLoading" class="absolute inset-0 flex items-center justify-center bg-black/60">
                        <svg class="animate-spin h-12 w-12 text-primary-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>

                    <!-- Error overlay -->
                    <div v-if="videoError" class="absolute inset-0 flex flex-col items-center justify-center bg-black/80 px-6 text-center">
                        <svg class="w-12 h-12 text-yellow-500 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4.5c-.77-.833-2.694-.833-3.464 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z" />
                        </svg>
                        <p class="text-white font-semibold mb-1">{{ __('Unable to play this channel') }}</p>
                        <p class="text-gray-400 text-sm mb-4">{{ videoError }}</p>
                        <a :href="previewChannel?.url" target="_blank"
                            class="px-5 py-2 bg-gradient-to-r from-primary-600 to-primary-500 text-white rounded-lg hover:shadow-lg transition-all text-sm font-medium">
                            {{ __('Open in external player') }}
                        </a>
                    </div>
                </div>

                <!-- Stream URL info -->
                <div class="px-6 py-3 border-t border-gray-700">
                    <div class="flex items-center gap-2">
                        <span class="text-gray-400 text-xs">URL:</span>
                        <span class="text-gray-300 text-xs truncate flex-1">{{ previewChannel?.url }}</span>
                        <button @click="copyUrl(previewChannel?.url)"
                            class="text-gray-400 hover:text-white transition-colors text-xs px-2 py-1 rounded border border-gray-600 hover:border-gray-400">
                            {{ copied ? __('Copied!') : __('Copy') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>

<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed, nextTick, onBeforeUnmount } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { EyeIcon, TrashIcon, PencilIcon, ArrowDownTrayIcon, XMarkIcon } from '@heroicons/vue/24/outline';
import Hls from 'hls.js';
import mpegts from 'mpegts.js';
import { showSuccess, showError } from '@/Utils/message';
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();

// Data from backend
const searchTerm = ref('');
const channel_list = usePage().props.channel_list.data || [];
const channels = ref(channel_list);
const current_page = usePage().props.channel_list.current_page;
const total_page = usePage().props.channel_list.last_page;
const pagination = ref({ current: current_page, total: total_page });

// Bulk selection
const selectedItems = ref([]);
const showBulkDeleteModal = ref(false);

const allSelected = computed(() =>
    channels.value.length > 0 && channels.value.every(c => selectedItems.value.includes(c.live_tv_id))
);

function toggleSelectAll() {
    if (allSelected.value) {
        selectedItems.value = [];
    } else {
        selectedItems.value = channels.value.map(c => c.live_tv_id);
    }
}

// Delete modal
const selectedChannel = ref(null);
const showDeleteModal = ref(false);

// Import modal
const showImportModal = ref(false);
const importUrl = ref('');
const importing = ref(false);
const importStatus = ref(null);

// Preview modal
const showPreviewModal = ref(false);
const previewChannel = ref(null);
const videoPlayer = ref(null);
const videoLoading = ref(false);
const videoError = ref(null);
const copied = ref(false);
let hls = null;
let mpegtsPlayer = null;

function getLogoUrl(logo) {
    if (!logo) return '';
    if (logo.startsWith('http://')) {
        return `/iptv/logo?url=${encodeURIComponent(logo)}`;
    }
    return logo;
}

const getPageNumbers = (current, total, maxVisible = 5) => {
    const pages = [];
    if (total <= maxVisible + 2) {
        for (let i = 1; i <= total; i++) pages.push(i);
    } else {
        pages.push(1);
        let start = Math.max(2, current - Math.floor(maxVisible / 2));
        let end = Math.min(total - 1, start + maxVisible - 1);
        if (end === total - 1) start = Math.max(2, end - maxVisible + 1);
        if (start > 2) pages.push('...');
        for (let i = start; i <= end; i++) pages.push(i);
        if (end < total - 1) pages.push('...');
        pages.push(total);
    }
    return pages;
};

const searchResult = () => {
    if (pagination.value.current && searchTerm) {
        fetchChannels('?page=' + pagination.value.current + '&search=' + searchTerm.value);
    } else if (!pagination.value.current && searchTerm.value != '') {
        fetchChannels('?page=1&search=' + searchTerm.value);
    } else if (pagination.value.current && !searchTerm) {
        fetchChannels('?page=' + pagination.value.current + '&search=');
    }
};

async function fetchChannels(param) {
    try {
        const response = await axios.get(`/channels/search${param}`);
        const data = response.data;
        channels.value = data.channel_list.data;
        pagination.value = {
            current: data.channel_list.current_page,
            total: data.channel_list.last_page
        };
        // Clear selection when results change
        selectedItems.value = [];
    } catch (error) {
        console.error('Error fetching channels:', error);
    }
}

// Preview
async function previewItem(channel) {
    previewChannel.value = channel;
    showPreviewModal.value = true;
    videoLoading.value = true;
    videoError.value = null;

    await nextTick();
    playVideo(channel.url);
}

function playVideo(url) {
    if (!url || !videoPlayer.value) {
        videoError.value = 'No stream URL available';
        videoLoading.value = false;
        return;
    }

    cleanupHls();

    const isM3u8 = url.includes('.m3u8');
    const isRawTs = url.endsWith('.ts') || url.includes('/live/') || url.includes('output=ts');

    if (isRawTs && mpegts.isSupported()) {
        mpegtsPlayer = mpegts.createPlayer({
            type: 'mpegts',
            isLive: true,
            url: url,
        }, {
            enableWorker: false,

            // Pre-buffering: acumular 512 KB antes de entregar datos al decodificador
            // Esto da un colchón de datos para que no se trabe apenas arranca
            stashInitialSize: 512,

            // Limpieza automática del buffer ya reproducido
            autoCleanupSourceBuffer: true,
            autoCleanupMaxBackwardDuration: 15,
            autoCleanupMinBackwardDuration: 8,

            // Desactivar latency chasing — NO queremos estar pegados al live
            // Queremos ir retrasados a propósito para tener buffer de sobra
            liveBufferLatencyChasing: false,
        });

        mpegtsPlayer.attachMediaElement(videoPlayer.value);
        mpegtsPlayer.load();

        // NO reproducir inmediatamente — esperar a tener suficiente buffer
        // Esto es lo que hace YouTube: acumula varios segundos antes de dar play
        const BUFFER_GOAL = 3; // segundos de buffer antes de arrancar
        let playStarted = false;

        const checkBuffer = () => {
            if (playStarted) return;
            const video = videoPlayer.value;
            if (!video) return;

            if (video.buffered.length > 0) {
                const buffered = video.buffered.end(0) - video.currentTime;
                if (buffered >= BUFFER_GOAL) {
                    playStarted = true;
                    videoLoading.value = false;
                    video.play().catch(() => {});
                    return;
                }
            }
            requestAnimationFrame(checkBuffer);
        };

        videoPlayer.value.addEventListener('loadedmetadata', () => {
            checkBuffer();
        }, { once: true });

        // Fallback: si después de 12s no arranca, reproducir con lo que haya
        setTimeout(() => {
            if (!playStarted && videoPlayer.value) {
                playStarted = true;
                videoLoading.value = false;
                videoPlayer.value.play().catch(() => {});
            }
        }, 12000);

        mpegtsPlayer.on(mpegts.Events.ERROR, (errorType, errorDetail) => {
            videoLoading.value = false;
            videoError.value = 'Stream error: ' + errorDetail;
            cleanupHls();
        });

    } else if (isM3u8 && Hls.isSupported()) {
        hls = new Hls({
            enableWorker: false,
            lowLatencyMode: false,

            // Buffer de pre-carga: acumular 5s como mínimo antes de permitir play
            maxBufferLength: 15,           // descargar hasta 15s adelante
            maxMaxBufferLength: 30,        // límite absoluto 30s
            maxBufferSize: 30 * 1000 * 1000, // 30 MB

            // Ir retrasado del live para tener colchón
            liveSyncDurationCount: 4,      // 4 segmentos atrás del live edge
            liveMaxLatencyDurationCount: 8,

            // Reintentos ante fallos de red
            fragLoadingMaxRetry: 4,
            manifestLoadingMaxRetry: 3,
        });

        hls.loadSource(url);
        hls.attachMedia(videoPlayer.value);

        // Esperar a que haya suficiente buffer antes de reproducir
        const HLS_BUFFER_GOAL = 3; // segundos
        let hlsPlayStarted = false;

        hls.once(Hls.Events.MANIFEST_PARSED, () => {
            // No dar play todavía — esperar buffer
            const checkHlsBuffer = () => {
                if (hlsPlayStarted) return;
                const video = videoPlayer.value;
                if (!video) return;

                if (video.buffered.length > 0) {
                    const buffered = video.buffered.end(0) - video.currentTime;
                    if (buffered >= HLS_BUFFER_GOAL) {
                        hlsPlayStarted = true;
                        videoLoading.value = false;
                        video.play().catch(() => {});
                        return;
                    }
                }
                requestAnimationFrame(checkHlsBuffer);
            };
            checkHlsBuffer();

            // Fallback: si después de 10s no hay suficiente buffer, reproducir igual
            setTimeout(() => {
                if (!hlsPlayStarted && videoPlayer.value) {
                    hlsPlayStarted = true;
                    videoLoading.value = false;
                    videoPlayer.value.play().catch(() => {});
                }
            }, 10000);
        });

        hls.on(Hls.Events.ERROR, (event, data) => {
            if (data.fatal) {
                videoLoading.value = false;
                videoError.value = 'Stream unavailable or unsupported format';
                cleanupHls();
            }
        });

    } else if (videoPlayer.value.canPlayType('application/vnd.apple.mpegurl') && isM3u8) {
        // Native HLS (Safari)
        videoPlayer.value.src = url;
        videoPlayer.value.load();
        videoPlayer.value.play().catch(() => {});
        videoLoading.value = false;

    } else {
        // MP4 or other native browser formats
        videoPlayer.value.src = url;
        videoPlayer.value.load();

        videoPlayer.value.addEventListener('canplay', () => {
            videoLoading.value = false;
        }, { once: true });
        videoPlayer.value.addEventListener('error', () => {
            videoLoading.value = false;
            videoError.value = 'Cannot play this format in browser';
        }, { once: true });
        videoPlayer.value.play().catch(() => {});
    }
}

function onVideoError() {
    videoLoading.value = false;
    if (!videoError.value) {
        videoError.value = 'Video playback failed';
    }
}

function cleanupHls() {
    if (mpegtsPlayer) {
        mpegtsPlayer.pause();
        mpegtsPlayer.unload();
        mpegtsPlayer.detachMediaElement();
        mpegtsPlayer.destroy();
        mpegtsPlayer = null;
    }
    if (hls) {
        hls.stopLoad();
        hls.detachMedia();
        hls.destroy();
        hls = null;
    }
}

function closePreview() {
    cleanupHls();
    if (videoPlayer.value) {
        videoPlayer.value.pause();
        videoPlayer.value.removeAttribute('src');
        videoPlayer.value.load(); // forces browser to release network connection
    }
    showPreviewModal.value = false;
    previewChannel.value = null;
    videoError.value = null;
    videoLoading.value = false;
}

function copyUrl(url) {
    if (!url) return;
    navigator.clipboard.writeText(url).then(() => {
        copied.value = true;
        setTimeout(() => { copied.value = false; }, 2000);
    });
}

// Publish toggle
async function changePublishOption(id) {
    try {
        const response = await axios.post('/channels/publish', { channel_id: id });
        const data = response.data;
        if (data.success) showSuccess(data.message);
        else showError(data.message);
    } catch (error) {
        showError(error.response?.data?.message || 'Error changing publish option.');
    }
}

// Bulk delete
async function confirmBulkDelete() {
    try {
        const response = await axios.post('/channels/bulk-delete', { ids: selectedItems.value });
        const data = response.data;
        if (data.success) {
            showSuccess(data.message);
            selectedItems.value = [];
            searchResult();
        } else {
            showError(data.message);
        }
    } catch (error) {
        showError(error.response?.data?.message || error.message);
    }
    showBulkDeleteModal.value = false;
}

// Delete
const deleteItem = (item) => {
    selectedChannel.value = item;
    showDeleteModal.value = true;
};

async function confirmDelete() {
    try {
        const response = await axios.post('/channels/delete/' + selectedChannel.value.live_tv_id);
        const data = response.data;
        if (data.success) {
            showSuccess(data.message);
            searchResult();
        } else {
            showError(data.message);
        }
    } catch (error) {
        showError(error.response?.data?.message || error.message);
    }
    showDeleteModal.value = false;
}

// Edit
const editItem = (item) => {
    Inertia.visit('/channels/edit/' + item.live_tv_id);
};

// Import M3U
async function importChannels() {
    if (!importUrl.value) return;

    importing.value = true;
    importStatus.value = null;

    try {
        const response = await axios.post('/channels/import-m3u', { url: importUrl.value });
        const data = response.data;

        if (data.success) {
            importStatus.value = { success: true, message: data.message };
            showSuccess(data.message);
            searchResult();
        } else {
            importStatus.value = { success: false, message: data.message };
        }
    } catch (error) {
        const msg = error.response?.data?.message || 'Import failed';
        importStatus.value = { success: false, message: msg };
        showError(msg);
    } finally {
        importing.value = false;
    }
}

function closeImportModal() {
    if (importing.value) return;
    showImportModal.value = false;
    importUrl.value = '';
    importStatus.value = null;
}

onBeforeUnmount(() => {
    closePreview();
});
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.6s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
