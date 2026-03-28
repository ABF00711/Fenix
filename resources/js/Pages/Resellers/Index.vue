<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Badge from '@/Components/Badge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import Modal from '@/Components/Modal.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { showSuccess, showError } from '@/Utils/message';
import { useTranslation } from '@/Utils/i18n';
import { Plus, Edit, Trash2, DollarSign, KeyRound, X } from 'lucide-vue-next';

const { __ } = useTranslation();
const { props } = usePage();
const user = props.auth.user;

// Get data from backend
const { users } = usePage().props;
const resellers = ref(users || []);
const showDeleteModal = ref(false);
const showAddCreditModal = ref(false);
const showResetPasswordModal = ref(false);
const selectedItems = ref([]);
const selectedReseller = ref(null);

const addCreditData = ref({
    user_id: '',
    credit: 12,
});

const resetPasswordUser = ref({
    user_id: '',
    username: '',
    password: '12345678',
});

// DataTable configuration
const columns = computed(() => [
    { key: 'index', label: __('No'), sortable: false, width: 'sm' },
    { key: 'username', label: __('User Name'), sortable: true },
    { key: 'role', label: __('Permission'), sortable: false, width: 'md' },
    { key: 'credit', label: __('Balance'), sortable: true, width: 'sm' },
    { key: 'status', label: __('Status'), sortable: true, width: 'sm' },
]);

const searchKeys = ['username', 'email'];

// Format data for table
const tableData = computed(() => {
    return resellers.value.map((reseller, index) => ({
        ...reseller,
        index: index + 1,
        role: 'Reseller'
    }));
});

// Methods
const handleEdit = (id) => {
    Inertia.visit('/resellers/edit/' + id);
};

const handleDelete = (id) => {
    selectedItems.value = [id];
    showDeleteModal.value = true;
};

const handleBulkDelete = () => {
    if (selectedItems.value.length > 0) {
        showDeleteModal.value = true;
    }
};

const handleAddCredit = (item) => {
    selectedReseller.value = item;
    addCreditData.value.user_id = item.user_id;
    addCreditData.value.credit = 12;
    showAddCreditModal.value = true;
};

const handleResetPassword = (item) => {
    selectedReseller.value = item;
    resetPasswordUser.value.user_id = item.user_id;
    resetPasswordUser.value.username = item.username;
    resetPasswordUser.value.password = '12345678';
    showResetPasswordModal.value = true;
};

const handleAddNew = () => {
    Inertia.visit('/resellers/create');
};

const handleSelectionChange = (selected) => {
    selectedItems.value = selected.map(item => item.user_id);
};

// Delete reseller(s)
async function confirmDelete() {
    try {
        const { data } = await axios.post('/resellers/delete', {
            ids: selectedItems.value
        });

        if (data.success) {
            showSuccess(data.message);
            resellers.value = resellers.value.filter(row => !selectedItems.value.includes(row.user_id));
            selectedItems.value = [];
            showDeleteModal.value = false;
        } else {
            showError(data.message);
        }
    } catch (error) {
        showError(error.response?.data?.message || error.message);
    } finally {
        showDeleteModal.value = false;
    }
}

// Add credit to reseller
async function confirmAddCredit() {
    // Validate that credit is a multiple of 12
    if (addCreditData.value.credit % 12 !== 0) {
        showError(__('Credit must be a multiple of 12'));
        return;
    }

    try {
        const { data } = await axios.post('/resellers/add/credit', addCreditData.value);

        if (data.success) {
            resellers.value.forEach(row => {
                if (row.user_id === selectedReseller.value.user_id) {
                    row.credit = Number(row.credit) + Number(addCreditData.value.credit);
                }
            });
            showSuccess(data.message);
            showAddCreditModal.value = false;
        } else {
            showError(data.message);
        }
    } catch (error) {
        showError(error.response?.data?.message || error.message);
    }
}

// Reset reseller password
async function confirmResetPassword() {
    try {
        const { data } = await axios.post('/resellers/reset/password', resetPasswordUser.value);

        if (data.success) {
            showSuccess(data.message);
            showResetPasswordModal.value = false;
        } else {
            showError(data.message);
        }
    } catch (error) {
        showError(error.response?.data?.message || error.message);
    }
}

// Toggle reseller status
async function handleStatusToggle(reseller) {
    // Check if reseller has credits
    if (reseller.credit <= 0 && !reseller.status) {
        showError(__('Cannot activate reseller without credits'));
        return;
    }

    try {
        const newStatus = !reseller.status;
        const { data } = await axios.post('/resellers/update/status', {
            user_id: reseller.user_id,
            status: newStatus ? 1 : 0
        });

        if (data.success) {
            // Update in the reactive array
            const index = resellers.value.findIndex(r => r.user_id === reseller.user_id);
            if (index !== -1) {
                resellers.value[index].status = newStatus;
            }
        } else {
            showError(data.message);
        }
    } catch (error) {
        showError(error.response?.data?.message || error.message);
    }
}
</script>

<template>
    <Head :title="__('Reseller')">
        <link rel="icon" type="image/png" href="/img/logo.png" />
    </Head>

    <AuthenticatedLayout :title="__('Reseller')" :desc="__('Manage resellers and their credits')">
        <!-- Action Bar -->
        <div class="mb-6 flex justify-between items-center">
            <div class="flex gap-3">
                <button
                    v-if="selectedItems.length > 0"
                    @click="handleBulkDelete"
                    class="px-4 py-2 rounded-lg bg-gradient-to-r from-primary-600 to-primary-500 text-white hover:from-primary-700 hover:to-primary-600 transition-all shadow-lg flex items-center gap-2"
                >
                    <Trash2 class="w-4 h-4" />
                    {{ __('Delete Selected') }} ({{ selectedItems.length }})
                </button>
            </div>

            <PrimaryButton variant="gradient" @click="handleAddNew">
                <template #icon>
                    <Plus class="w-4 h-4" />
                </template>
                {{ __('Add New Reseller') }}
            </PrimaryButton>
        </div>

        <!-- DataTable -->
        <DataTable
            :columns="columns"
            :data="tableData"
            :search-keys="searchKeys"
            :search-placeholder="__('Search by username or email...')"
            :empty-message="__('No resellers found')"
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

            <!-- Custom cell for role -->
            <template #cell-role="{ row }">
                <Badge variant="info" :text="row.role" />
            </template>

            <!-- Custom cell for credit -->
            <template #cell-credit="{ row }">
                <span class="font-semibold text-gray-900">{{ Math.floor(row.credit) }}</span>
            </template>

            <!-- Custom cell for status -->
            <template #cell-status="{ row }">
                <div class="flex items-center gap-3">
                    <Badge
                        :variant="row.status ? 'success' : 'error'"
                        :text="row.status ? __('Active') : __('Inactive')"
                    />
                    <button
                        @click="handleStatusToggle(row)"
                        :disabled="row.credit <= 0 && !row.status"
                        :class="[
                            'relative inline-flex h-6 w-11 items-center rounded-full transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2',
                            row.status ? 'bg-green-500 focus:ring-green-500' : 'bg-red-500 focus:ring-red-500',
                            row.credit <= 0 && !row.status ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer hover:opacity-90'
                        ]"
                        :title="row.credit <= 0 && !row.status ? __('No credits available') : (row.status ? __('Deactivate') : __('Activate'))"
                    >
                        <span
                            :class="[
                                'inline-block h-4 w-4 transform rounded-full bg-white transition-transform duration-200',
                                row.status ? 'translate-x-6' : 'translate-x-1'
                            ]"
                        />
                    </button>
                </div>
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
                        @click="handleAddCredit(row)"
                        class="p-2 rounded-lg text-gray-600 hover:bg-green-50 hover:text-green-600 transition-all duration-200"
                        :title="__('Add Credit')"
                    >
                        <DollarSign class="w-4 h-4" />
                    </button>
                    <button
                        @click="handleResetPassword(row)"
                        class="p-2 rounded-lg text-gray-600 hover:bg-orange-50 hover:text-orange-600 transition-all duration-200"
                        :title="__('Reset Password')"
                    >
                        <KeyRound class="w-4 h-4" />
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
        <Modal :show="showDeleteModal" @close="showDeleteModal = false">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-bold text-gray-900">
                        {{ __('Confirm Delete') }}
                    </h2>
                    <button @click="showDeleteModal = false" class="p-1 rounded-lg hover:bg-gray-100 transition-colors">
                        <X class="w-5 h-5 text-gray-500" />
                    </button>
                </div>

                <p class="text-gray-600 mb-6">
                    {{ __('Are you sure you want to delete') }}
                    <span class="font-semibold text-red-600">{{ selectedItems.length }}</span>
                    {{ __('reseller(s)') }}?
                    {{ __('This action cannot be undone.') }}
                </p>

                <div class="flex justify-end gap-3">
                    <button
                        @click="showDeleteModal = false"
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

        <!-- Add Credit Modal -->
        <Modal :show="showAddCreditModal" @close="showAddCreditModal = false">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-bold text-gray-900">
                        {{ __('Add Credit') }}
                    </h2>
                    <button @click="showAddCreditModal = false" class="p-1 rounded-lg hover:bg-gray-100 transition-colors">
                        <X class="w-5 h-5 text-gray-500" />
                    </button>
                </div>

                <p class="text-gray-600 mb-4">
                    {{ __('Add Credit to') }}
                    <span class="font-semibold text-primary-600">{{ selectedReseller?.username }}</span>
                </p>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Credit Amount') }}</label>
                    <input
                        v-model="addCreditData.credit"
                        type="number"
                        min="12"
                        step="12"
                        class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:border-primary-500 focus:ring-2 focus:ring-primary-500 focus:ring-opacity-20 transition-all"
                    />
                </div>

                <div class="flex justify-end gap-3">
                    <button
                        @click="showAddCreditModal = false"
                        class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 transition-colors"
                    >
                        {{ __('Cancel') }}
                    </button>
                    <button
                        @click="confirmAddCredit"
                        class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700 transition-colors"
                    >
                        {{ __('Add Credit') }}
                    </button>
                </div>
            </div>
        </Modal>

        <!-- Reset Password Modal -->
        <Modal :show="showResetPasswordModal" @close="showResetPasswordModal = false">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-bold text-gray-900">
                        {{ __('Reset Password') }}
                    </h2>
                    <button @click="showResetPasswordModal = false" class="p-1 rounded-lg hover:bg-gray-100 transition-colors">
                        <X class="w-5 h-5 text-gray-500" />
                    </button>
                </div>

                <p class="text-gray-600 mb-4">
                    {{ __('Reset password of') }}
                    <span class="font-semibold text-primary-600">{{ resetPasswordUser.username }}</span>
                </p>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('New Password') }}</label>
                    <input
                        v-model="resetPasswordUser.password"
                        type="text"
                        class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:border-primary-500 focus:ring-2 focus:ring-primary-500 focus:ring-opacity-20 transition-all"
                    />
                </div>

                <div class="flex justify-end gap-3">
                    <button
                        @click="showResetPasswordModal = false"
                        class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 transition-colors"
                    >
                        {{ __('Cancel') }}
                    </button>
                    <button
                        @click="confirmResetPassword"
                        class="px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition-colors"
                    >
                        {{ __('Reset Password') }}
                    </button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Custom styles if needed */
</style>
