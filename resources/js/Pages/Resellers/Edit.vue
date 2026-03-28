<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { SquarePen, PlusCircle, Trash2, RotateCcw, Save, X } from 'lucide-vue-next'
import { Inertia } from '@inertiajs/inertia'
import { showSuccess, showError } from '@/Utils/message'; // Import toast functions
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();
const flagEdit = ref(false);
const user = ref(usePage().props.user);
const credits = ref(usePage().props.credits);
const showAddCreditModal = ref(false);
const showResetPasswordModal = ref(false);
const addCreditData = ref({
    user_id: '',
    credit: 12,
});

const resetPasswordUser = ref({
    user_id: '',
    username: '',
    password: "12345678",
});
const formData = ref({
    user_id: user.value.user_id || '',
    name: user.value.name || '',
    password: user.value.password || '',
    username: user.value.username || '',
    email: user.value.email || '',
    phone: user.value.phone || '',
    credit: user.value.credit || '',
    status: user.value.status,
    role: user.value.role,
    is_manager: user.value.is_manager,
});
const handleAddCredit = (item) => {
    addCreditData.user_id = item.user_id;
    showAddCreditModal.value = true;
}

const handleResetPassword = (item) => {
    resetPasswordUser.value.user_id = item.user_id;
    resetPasswordUser.value.username = item.username;
    showResetPasswordModal.value = true;
}
// Update reseller
async function handleSubmit() {
    try {
        const { data } = await axios.post(`/resellers/update/${user.value.user_id}`, formData.value, {
            headers: { 'Content-Type': 'application/json' }
        });

        if (data.success) {
            showSuccess(data.message); // ✅ show success toast
            flagEdit.value = false;
            if (formData.value.role === 'subreseller') Inertia.visit('/subresellers/index/');
        } else {
            showError(data.message); // ❌ show error toast
        }

    } catch (error) {
        if (error.response?.data?.errors) {
            console.error('Validation errors:', error.response.data.errors);
        } else {
            console.error('❌ Error saving user:', error);
        }
        showError('Error saving user.'); // ❌ show error toast
    }
}

// Add credit to reseller
async function confirmAddCredit() {
    addCreditData.value.user_id = formData.value.user_id;

    // Validate that credit is a multiple of 12
    if (addCreditData.value.credit % 12 !== 0) {
        showError(__('Credit must be a multiple of 12'));
        return;
    }

    try {
        const { data } = await axios.post('/resellers/add/credit', addCreditData.value, {
            headers: { 'Content-Type': 'application/json' }
        });

        if (data.success) {
            formData.value.credit = Number(formData.value.credit) + Number(addCreditData.value.credit);
            showSuccess(data.message); // ✅ show success toast
            showAddCreditModal.value = false;
        } else {
            showError(data.message); // ❌ show error toast
        }

    } catch (error) {
        showError(error.response?.data?.message || error.message); // ❌ show error toast
    }
}

// Reset reseller password
async function confirmResetPassword() {
    try {
        const { data } = await axios.post('/resellers/reset/password', resetPasswordUser.value, {
            headers: { 'Content-Type': 'application/json' }
        });

        if (data.success) {
            showSuccess(data.message); // ✅ show success toast
            showResetPasswordModal.value = false;
        } else {
            showError(data.message); // ❌ show error toast
        }

    } catch (error) {
        showError(error.response?.data?.message || error.message); // ❌ show error toast
    } finally {
        showModal.value = false;
    }
}


const goToPrev = () => {
    Inertia.visit('/resellers/index/');
}
const handleEdit = () => {
    flagEdit.value = true;
}
</script>

<template>

    <Head title="Reseller" <!-- Custom favicon -->
        <link rel="icon" type="image/png" href="/img/logo.png" />
    </Head>

    <AuthenticatedLayout :title="__('Reseller')" :desc="__('Edit Reseller Details')">
        <div class="mx-auto">
            <div class="glass-card rounded-2xl overflow-hidden">
                <div class="p-6 items-center">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                    {{ __('User Name') }}</th>
                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                    {{ __('Email') }}</th>
                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                    {{ __('Password') }}</th>
                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                    {{ __('Balance') }}</th>
                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                    {{ __('Status') }}</th>
                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                    {{ __('Role') }}</th>
                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                    {{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors"
                                @mouseenter="hoveredRow = formData.user_id" @mouseleave="hoveredRow = null">
                                <td v-if="!flagEdit" class="px-6 py-4 text-lg text-gray-800">{{ formData.username }}
                                </td>
                                <td v-else class="px-6 py-4 text-sm text-gray-800">
                                    <input v-model="formData.username" type="text"
                                        class="w-50 px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                                </td>
                                <td v-if="!flagEdit" class="px-6 py-4 text-lg text-gray-800">{{ formData.email || '-' }}
                                </td>
                                <td v-else class="px-6 py-4 text-sm text-gray-800">
                                    <input v-model="formData.email" type="email"
                                        class="w-50 px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                                </td>
                                <td v-if="!flagEdit && formData.password.length > 5"
                                    class="px-6 py-4 text-lg text-gray-800">
                                    ******
                                </td>

                                <td v-else-if="!flagEdit" class="px-6 py-4 text-lg text-gray-400">
                                    *****
                                </td>

                                <td v-else class="px-6 py-4 text-sm text-gray-800">
                                    <input v-model="formData.password" type="password"
                                        class="w-50 px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                                </td>

                                <td class="px-6 py-4 text-lg text-gray-800">{{ Math.floor(formData.credit) }}
                                </td>
                                <td v-if="!flagEdit" class="px-6 py-4 text-lg text-gray-800">
                                    <span
                                        :class="formData.status ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full">
                                        {{ formData.status ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td v-else class="px-6 py-4 text-sm text-gray-800">
                                    <button type="button" @click="formData.status = !formData.status" :class="[
                                        'relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-orange-400 focus:ring-offset-2 align-bottom',
                                        formData.status ? 'bg-green-500' : 'bg-gray-300'
                                    ]">
                                        <span :class="[
                                            'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
                                            formData.status ? 'translate-x-6' : 'translate-x-1'
                                        ]" />
                                    </button>
                                </td>

                                <td v-if="!flagEdit" class="px-6 py-4 text-lg text-gray-800 capitalize">
                                    {{ formData.role }}
                                </td>
                                <td v-else class="px-6 py-4 text-sm text-gray-800">
                                    <select v-model="formData.role" class="px-4 py-2 border bg-white w-48">
                                        <option value="reseller">{{ __('Reseller') }}</option>
                                        <option value="subreseller">{{ __('Sub reseller') }}</option>
                                    </select>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex gap-2" v-if="!flagEdit">
                                        <button class="p-2 text-gray-400 hover:text-gray-600 transition-colors"
                                            title="Edit" @click="handleEdit(formData.user_id)">
                                            <SquarePen class="w-5 h-5" />
                                        </button>

                                        <button class="p-2 text-gray-400 hover:text-gray-600 transition-colors"
                                            title="Add Credit" @click="handleAddCredit(formData)">
                                            <PlusCircle class="w-5 h-5" />
                                        </button>
                                        <button class="p-2 text-gray-400 hover:text-gray-600 transition-colors"
                                            title="Reset Password" @click="handleResetPassword(formData)">
                                            <RotateCcw class="w-5 h-5" />
                                        </button>

                                    </div>
                                    <div class="flex gap-2" v-else>
                                        <button class="p-2 text-gray-400 hover:text-gray-600 transition-colors"
                                            title="Save" @click="handleSubmit">
                                            <Save class="w-6 h-6 text-green-500 hover:text-green-600 cursor-pointer" />
                                        </button>
                                        <button class="p-2 text-gray-400 hover:text-gray-600 transition-colors"
                                            title="Cancel" @click="flagEdit = false">
                                            <X class="w-6 h-6 text-red-500 hover:text-red-600 cursor-pointer" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="w-full mt-10">
                        <span :class="formData.credit > 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                            class="px-4 py-4 inline-flex  leading-5 font-semibold rounded-full">
                            {{ __('CREDIT HISTORY') }}
                        </span>
                    </div>
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                    {{ __('No') }}</th>
                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                    {{ __('Date') }}</th>
                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                    {{ __('Amount') }}</th>
                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                    {{ __('Note') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(credit, index) in credits" :key="credit.id"
                                class="border-b border-gray-100 hover:bg-gray-50 transition-colors"
                                @mouseenter="hoveredRow = credit.id" @mouseleave="hoveredRow = null">
                                <td class="px-6 py-4 text-sm text-gray-800">{{ index + 1 }}</td>
                                <td class="px-6 py-4 text-sm text-gray-800">{{ new
                                    Date(credit.created_at).toLocaleString() || '' }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-800">{{ Math.floor(credit.amount) }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-800">
                                </td>

                            </tr>
                        </tbody>
                    </table>
                </div>


            </div>
        </div>
        <!-- Add Credit Modal Background -->
        <div v-if="showAddCreditModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <!-- Modal Box -->
            <div class="bg-white rounded-2xl shadow-lg p-6 w-[90%] max-w-md animate-fade-in">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">
                    {{ __('Add Credit to') }} <span class="text-red-600 text-2xl">{{ formData.username || '' }}</span>
                </h2>
                <p class="text-gray-600 mb-6">
                    <input v-model="addCreditData.credit" type="number" min="12" step="12"
                        class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                </p>

                <div class="flex justify-end space-x-3">
                    <button @click="showAddCreditModal = false"
                        class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100">
                        {{ __('Cancel') }}
                    </button>
                    <button @click="confirmAddCredit"
                        class="px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700">
                        {{ __('Add') }}
                    </button>
                </div>
            </div>
        </div>


        <!-- Reset Password Modal Background -->
        <div v-if="showResetPasswordModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <!-- Modal Box -->
            <div class="bg-white rounded-2xl shadow-lg p-6 w-[90%] max-w-md animate-fade-in">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">
                    {{ __('Reset password of') }} <span class="text-red-600 text-2xl">{{ resetPasswordUser.username ||
                        ''
                        }}</span>
                </h2>
                <p class="text-gray-600 mb-6">
                    <input v-model="resetPasswordUser.password" type="text"
                        class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                </p>

                <div class="flex justify-end space-x-3">
                    <button @click="showResetPasswordModal = false"
                        class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100">
                        {{ __('Cancel') }}
                    </button>
                    <button @click="confirmResetPassword"
                        class="px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700">
                        {{ __('Reset') }}
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>



<style scoped>
/* Add any custom styles here if needed */
</style>
