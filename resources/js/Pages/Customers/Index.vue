<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import Modal from '@/Components/Modal.vue';
import { Head, usePage, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { showSuccess, showError } from '@/Utils/message';
import { useTranslation } from '@/Utils/i18n';
import { Plus, Edit, Trash2, X } from 'lucide-vue-next';

const { __ } = useTranslation();
const { props } = usePage();
const page = usePage();
const user = props.auth.user;

// Parse URL parameters
const queryString = page.url.split('?')[1];
const params = new URLSearchParams(queryString);
const page_type = params.get('type') ?? 'all';

// Get data from backend
const { users } = usePage().props;
const customers = ref(users || []);
const showModal = ref(false);
const selectedItems = ref([]);
const selectedCustomerId = ref(null);
const selectedCustomer = computed(() => {
    return customers.value.find(c => c.user_id === selectedCustomerId.value);
});

// DataTable configuration
const columns = computed(() => [
    { key: 'index', label: __('No'), sortable: false, width: 'sm' },
    { key: 'username', label: __('User Name'), sortable: true },
    { key: 'parent_member', label: __('Manager Name'), sortable: false },
    { key: 'status', label: __('Status'), sortable: true, width: 'sm' },
    { key: 'latest_subscription_end_date', label: __('End Date'), sortable: true, width: 'md' },
]);

const searchKeys = ['username', 'email', 'phone'];

// Methods
const handleEdit = (id) => {
    Inertia.visit('/customers/edit/' + id);
};

const handleDelete = (id) => {
    selectedItems.value = [id];
    showModal.value = true;
};

const handleBulkDelete = () => {
    if (selectedItems.value.length > 0) {
        showModal.value = true;
    }
};

const handleAddNew = () => {
    Inertia.visit('/customers/create');
};

const handleSelectionChange = (selected) => {
    selectedItems.value = selected.map(item => item.user_id);
};

async function confirmDelete() {
    try {
        const response = await axios.post('/customers/delete', {
            ids: selectedItems.value
        });
        const data = response.data;
        if (data.success) {
            showSuccess(data.message);
            customers.value = customers.value.filter(row => !selectedItems.value.includes(row.user_id));
            selectedItems.value = [];
            showModal.value = false;
        } else {
            showError(data.message);
        }
    } catch (error) {
        if (error.response?.data?.message) {
            showError(error.response.data.message);
        }
        showModal.value = false;
    }
}

// Format data for table
const tableData = computed(() => {
    return customers.value.map((customer, index) => ({
        ...customer,
        index: index + 1
    }));
});
</script>

<template>
    <Head :title="__('Users')">
        <link rel="icon" type="image/png" href="/img/logo.png" />
    </Head>

    <AuthenticatedLayout :title="__('Users')" :desc="__('Manage all users and their subscriptions')">
        <!-- Action Bar -->
        <div class="mb-6 flex justify-between items-center">
            <div class="flex gap-3">
                <!-- Delete Selected Button -->
                <button
                    v-if="selectedItems.length > 0"
                    @click="handleBulkDelete"
                    class="px-4 py-2 rounded-lg bg-gradient-to-r from-primary-600 to-primary-500 text-white hover:from-primary-700 hover:to-primary-600 transition-all shadow-lg flex items-center gap-2"
                >
                    <Trash2 class="w-4 h-4" />
                    {{ __('Delete Selected') }} ({{ selectedItems.length }})
                </button>

                <!-- Filter Badges -->
                <Link
                    v-if="user.role === 'admin'"
                    :href="'/customers/index'"
                    class="px-4 py-2 rounded-lg text-sm font-medium transition-all"
                    :class="page_type === 'all'
                        ? 'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-lg'
                        : 'bg-white text-gray-700 hover:bg-gray-50 border border-gray-200'"
                >
                    {{ __('All Users') }}
                </Link>
                <Link
                    :href="'/customers/index?type=test'"
                    class="px-4 py-2 rounded-lg text-sm font-medium transition-all"
                    :class="page_type === 'test'
                        ? 'bg-gradient-to-r from-purple-600 to-purple-500 text-white shadow-lg'
                        : 'bg-white text-gray-700 hover:bg-gray-50 border border-gray-200'"
                >
                    {{ __('Demo') }}
                </Link>
            </div>

            <PrimaryButton
                variant="gradient"
                @click="handleAddNew"
            >
                <template #icon>
                    <Plus class="w-4 h-4" />
                </template>
                {{ __('Add New User') }}
            </PrimaryButton>
        </div>

        <!-- DataTable -->
        <DataTable
            :columns="columns"
            :data="tableData"
            :search-keys="searchKeys"
            :search-placeholder="__('Search by username, email, or phone...')"
            :empty-message="__('No users found')"
            row-key="user_id"
            :per-page="15"
            selectable
            @selection-change="handleSelectionChange"
        >
            <!-- Custom cell for username -->
            <template #cell-username="{ row }">
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-primary-500 to-primary-600 flex items-center justify-center text-white font-bold text-sm mr-3">
                        {{ row.username.charAt(0).toUpperCase() }}
                    </div>
                    <div>
                        <div class="font-medium text-gray-900">{{ row.username }}</div>
                        <div class="text-xs text-gray-500" v-if="row.email">{{ row.email }}</div>
                    </div>
                </div>
            </template>

            <!-- Custom cell for parent_member -->
            <template #cell-parent_member="{ row }">
                <span v-if="row.parent_member" class="text-gray-700">
                    {{ row.parent_member.username }}
                </span>
                <span v-else class="text-gray-400 italic">N/A</span>
            </template>

            <!-- Custom cell for status -->
            <template #cell-status="{ row }">
                <Badge
                    :variant="row.status ? 'success' : 'error'"
                    :text="row.status ? __('Active') : __('Inactive')"
                />
            </template>

            <!-- Custom cell for end date -->
            <template #cell-latest_subscription_end_date="{ row }">
                <span v-if="row.latest_subscription_end_date" class="text-gray-700">
                    {{ new Date(row.latest_subscription_end_date).toLocaleDateString() }}
                </span>
                <span v-else class="text-gray-400 italic">N/A</span>
            </template>

            <!-- Row actions -->
            <template #row-actions="{ row }">
                <div class="flex gap-2 justify-end">
                    <button
                        @click="handleEdit(row.user_id)"
                        class="p-2 rounded-lg text-gray-600 hover:bg-blue-50 hover:text-blue-600 transition-all duration-200"
                        :title="__('Edit')"
                    >
                        <Edit class="w-4 h-4" />
                    </button>
                    <button
                        @click="handleDelete(row.user_id)"
                        class="p-2 rounded-lg text-gray-600 hover:bg-red-50 hover:text-red-600 transition-all duration-200"
                        :title="__('Delete')"
                    >
                        <Trash2 class="w-4 h-4" />
                    </button>
                </div>
            </template>
        </DataTable>

        <!-- Delete Confirmation Modal -->
        <Modal :show="showModal" @close="showModal = false">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-bold text-gray-900">
                        {{ __('Confirm Delete') }}
                    </h2>
                    <button
                        @click="showModal = false"
                        class="p-1 rounded-lg hover:bg-gray-100 transition-colors"
                    >
                        <X class="w-5 h-5 text-gray-500" />
                    </button>
                </div>

                <p class="text-gray-600 mb-6">
                    <span v-if="selectedItems.length > 1">
                        {{ __('Are you sure you want to delete') }} <span class="font-semibold text-red-600">{{ selectedItems.length }}</span> {{ __('users') }}?
                    </span>
                    <span v-else>
                        {{ __('Are you sure you want to delete') }}
                        <span class="font-semibold text-red-600">{{ selectedCustomer?.username }}</span>?
                    </span>
                    {{ __('This action cannot be undone.') }}
                </p>

                <div class="flex justify-end gap-3">
                    <button
                        @click="showModal = false"
                        class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 transition-colors"
                    >
                        {{ __('Cancel') }}
                    </button>
                    <button
                        @click="confirmDelete"
                        class="px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700 transition-colors"
                    >
                        {{ __('Delete') }}
                    </button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Custom styles if needed */
</style>

