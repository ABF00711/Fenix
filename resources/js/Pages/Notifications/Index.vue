<template>

    <Head :title="__('Notifications')">
        <!-- Custom favicon -->
        <link rel="icon" type="image/png" href="/img/logo.png" />
    </Head>

    <AuthenticatedLayout :title="__('Notification')" :desc="__('NOTIFICATION LIST')">

        <div class="mx-auto">
            <div class="glass-card rounded-2xl overflow-hidden">

                <div class="mx-auto">
                    <div>
                        <!-- Header -->
                        <div class="flex justify-between items-center p-6 ">
                            <div>
                                <button @click="createItem"
                                    class="px-4 py-2 bg-gradient-to-r from-primary-600 to-primary-500 text-white rounded-lg font-medium hover:from-primary-700 hover:to-primary-600 transition-all shadow-lg">
                                    {{ __('Add Notification') }}
                                </button>
                            </div>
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
                        </div>

                        <!-- Table -->
                        <div class="overflow-x-auto px-6">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b border-gray-200">
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700">
                                            {{__('No')}}</th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700">
                                            {{__('Title (English)')}}</th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700">
                                            {{__('Title (Spanish)')}}</th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700">
                                            {{__('Active/Inactive')}}</th>
                                        <th class="text-left px-4 py-2 text-sm font-semibold text-gray-700">
                                            {{__('Action')}}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="notifications.length != 0" v-for="(notification, index) in notifications"
                                        :key="notification.id"
                                        class="border-b border-gray-100 hover:bg-gray-50 transition-colors"
                                        @mouseenter="hoveredRow = notification.id" @mouseleave="hoveredRow = null">
                                        <td class="px-4 py-2 text-sm text-gray-800">{{ index + 1 }}</td>
                                        <td class="px-4 py-2 text-gray-800">
                                            {{ notification.text_en }}
                                        </td>
                                        <td class="px-4 py-2 text-gray-800">
                                            {{ notification.text_es }}
                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-800">
                                            <button type="button"
                                                @click="notification.active = !notification.active; toggleActive(notification.id)"
                                                :class="[
                                                    'relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-orange-400 focus:ring-offset-2 align-bottom',
                                                    notification.active ? 'bg-green-500' : 'bg-gray-300'
                                                ]">
                                                <span :class="[
                                                    'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
                                                    notification.active ? 'translate-x-6' : 'translate-x-1'
                                                ]" />
                                            </button>
                                        </td>

                                        <td class="px-4 py-2 text-sm text-gray-800">
                                            <div class="relative group inline-block">
                                                <PencilIcon
                                                    class="w-5 h-5 text-gray-600 hover:text-primary-600 cursor-pointer"
                                                    @click="editItem(notification)" />
                                                <span
                                                    class="absolute bottom-full left-1/2 -translate-x-1/2 mb-1 hidden group-hover:block bg-gray-800 text-white text-xs rounded py-1 px-2 whitespace-nowrap z-10">
                                                    {{ __('Edit Notification') }}
                                                </span>
                                            </div>
                                            <div class="relative group inline-block ml-4">
                                                <TrashIcon
                                                    class="w-5 h-5 text-gray-600 hover:text-red-600 cursor-pointer"
                                                    @click="deleteItem(notification)" />
                                                <span
                                                    class="absolute bottom-full left-1/2 -translate-x-1/2 mb-1 hidden group-hover:block bg-gray-800 text-white text-xs rounded py-1 px-2 whitespace-nowrap z-10">
                                                    {{ __('Delete Notification') }}
                                                </span>
                                            </div>

                                        </td>


                                    </tr>
                                    <tr v-else>
                                        <td colspan="5" class="text-center my-5">{{ __('No Notifications') }}</td>
                                    </tr>
                                </tbody>
                            </table>

                        </div>
                    </div>
                    <div class="flex items-center justify-center space-x-2 my-4">
                        <!-- Previous Button -->
                        <button @click="pagination.current > 1 && pagination.current-- && searchResult()"
                            :disabled="pagination.current === 1" :class="[
                                'px-4 py-2 rounded-lg font-medium transition-all duration-300',
                                pagination.current === 1
                                    ? 'bg-gray-100 text-gray-400 cursor-not-allowed'
                                    : 'bg-white border-2 border-gray-300 text-gray-700 hover:border-primary-500 hover:text-primary-600 hover:shadow-md transform hover:-translate-x-1'
                            ]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 19l-7-7 7-7" />
                            </svg>
                        </button>

                        <!-- Page Numbers -->
                        <a v-for="page in getPageNumbers(pagination.current, pagination.total)" :key="page"
                            @click="typeof page === 'number' && (pagination.current = page) && searchResult()" :class="[
                                'px-4 py-2 rounded-lg font-medium transition-all duration-300',
                                pagination.current === page
                                    ? 'bg-gradient-to-r from-primary-600 to-indigo-600 text-white shadow-lg scale-110'
                                    : typeof page === 'number'
                                        ? 'bg-white border-2 border-gray-300 text-gray-700 hover:border-primary-500 hover:text-primary-600 hover:shadow-md transform hover:scale-105'
                                        : 'bg-white text-gray-400 cursor-default'
                            ]">
                            {{ page }}
                        </a>

                        <!-- Next Button -->
                        <button @click="pagination.current < pagination.total && pagination.current++ && searchResult()"
                            :disabled="pagination.current === pagination.total" :class="[
                                'px-4 py-2 rounded-lg font-medium transition-all duration-300',
                                pagination.current === pagination.total
                                    ? 'bg-gray-100 text-gray-400 cursor-not-allowed'
                                    : 'bg-white border-2 border-gray-300 text-gray-700 hover:border-primary-500 hover:text-primary-600 hover:shadow-md transform hover:translate-x-1'
                            ]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>
                </div>

            </div>
        </div>

        <!-- Delete Modal Background -->
        <div v-if="showDeleteModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <!-- Modal Box -->
            <div class="bg-white rounded-2xl shadow-lg p-6 w-[90%] max-w-md animate-fade-in">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">
                    {{ __('Confirm Delete') }}
                </h2>
                <p class="text-gray-600 mb-6">
                    {{ __('Are you sure you want to delete this notification? This action cannot be undone.') }}
                </p>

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
    </AuthenticatedLayout>
</template>

<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted } from 'vue';
import { Inertia } from '@inertiajs/inertia'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { TrashIcon, PencilIcon } from '@heroicons/vue/24/outline'
import { showSuccess, showError } from '@/Utils/message';
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();

// Get data from backend
const searchTerm = ref('');
const hoveredRow = ref(null);
const notification_list = usePage().props.notification_list?.data || [];
const notifications = ref(notification_list);
const current_page = usePage().props.notification_list?.current_page || 1;
const total_page = usePage().props.notification_list?.last_page || 1;
const pagination = ref({ current: current_page, total: total_page });
const selectedNotification = ref(null);
const showDeleteModal = ref(false);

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

const searchResult = () => {
    if (pagination.value.current && searchTerm.value) {
        fetchNotifications('?page=' + pagination.value.current + '&search=' + searchTerm.value);
    }
    else if (!pagination.value.current && searchTerm.value != '') {
        fetchNotifications('?page=1&search=' + searchTerm.value);
    }
    else if (pagination.value.current && !searchTerm.value) {
        fetchNotifications('?page=' + pagination.value.current + '&search=""');
    }
}

async function fetchNotifications(param) {
    try {
        const response = await axios.get(`/notifications/search${param}`);
        const data = response.data;

        // Update reactive state
        notifications.value = data.notification_list.data;
        pagination.value = {
            current: data.notification_list.current_page,
            total: data.notification_list.last_page
        };

    } catch (error) {
        if (error.response?.data?.message) {
            console.error('❌ Error fetching notifications:', error.response.data.message);
        } else {
            console.error('❌ Error fetching notifications:', error);
        }
    }
}

async function toggleActive(id) {
    try {
        const response = await axios.post('/notifications/toggle-active', {
            notification_id: id
        });

        const data = response.data;

        if (data.success) {
            showSuccess(data.message);
        } else {
            showError(data.message);
        }

    } catch (error) {
        if (error.response?.data?.message) {
            showError(error.response.data.message);
        } else {
            console.error('❌ Error toggling active status:', error);
            showError('Error changing active status.');
        }
    }
}

async function confirmDelete() {
    try {
        const response = await axios.post(
            '/notifications/delete/' + selectedNotification.value.id,
            {},
            {
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document
                        .querySelector('meta[name="csrf-token"]')
                        ?.getAttribute('content')
                }
            }
        );

        const data = response.data;

        if (data.success) {
            showSuccess(data.message);
            searchResult();
            showDeleteModal.value = false;
        } else {
            showError(data.message);
        }
    } catch (error) {
        if (error.response && error.response.data && error.response.data.message) {
            showError(error.response.data.message);
        } else {
            showError(error.message);
        }
    }

    showDeleteModal.value = false;
}

const deleteItem = (item) => {
    selectedNotification.value = item;
    showDeleteModal.value = true;
}

const editItem = (item) => {
    Inertia.visit('/notifications/edit/' + item.id);
}

const createItem = () => {
    Inertia.visit('/notifications/create');
}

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
