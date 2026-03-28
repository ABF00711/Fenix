<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Inertia } from '@inertiajs/inertia'
import { showSuccess, showError } from '@/Utils/message'; // Import toast functions
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();
const { props } = usePage()
const user = props.auth.user


// Get data from backend
const { users } = usePage().props
const searchTerm = ref('');
const hoveredRow = ref(null);
const customers = ref(users || []); // Assuming users.list is passed from the backend
const showModal = ref(false);
const selectedServerId = ref(null);
console.log(customers.value);

const filteredCustomers = computed(() => {
  const term = searchTerm.value.toLowerCase();

  return customers.value.filter(customer => {
    const name = customer.name?.toLowerCase() || '';
    const email = customer.email?.toLowerCase() || '';
    const username = customer.username?.toLowerCase() || '';
    const phone = customer.phone?.toLowerCase() || '';

    return (
      name.includes(term) ||
      email.includes(term) ||
      username.includes(term) ||
      phone.includes(term)
    );
  });
});


const handleEdit = (id) => {   
    Inertia.visit('/customers/edit/' + id);
    // Add your edit logic here
};

const handleDelete = (id) => {
    
    selectedServerId.value = id;
    showModal.value = true;

};

const handleAddNew = () => {    
    Inertia.visit('/customers/create');
    // Add your add new customer logic here
};

async function confirmDelete() {
    try {
        const response = await axios.post(`/customers/delete/${selectedServerId.value}`);
        const data = response.data;

        if (data.success) {
            showSuccess(data.message); // ✅ show success toast

            // Remove deleted customer from list
            customers.value = customers.value.filter(
                row => row.user_id !== selectedServerId.value
            );

        } else {
            showError(data.message); // ❌ show error toast
        }

    } catch (error) {
        if (error.response?.data?.message) {
            showError(error.response.data.message);
        } else {
            console.error('❌ Error deleting user:', error);
            showError('Error deleting user.'); // ❌ generic error toast
        }
    } finally {
        showModal.value = false;
    }
}
</script>

<template>

    <Head title="Subscriber" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ __('Subscriber') }}
            </h2>
        </template>

        <div class="py-2">
            <div class="mx-auto  sm:px-6 lg:px-8">
                <div class="glass-card rounded-2xl overflow-hidden">

                    <div class="min-h-screen bg-gray-50">
                        <div class="mx-auto">
                            <div class="bg-white rounded-lg shadow-sm">
                                <!-- Header -->
                                <div class="flex justify-between items-center p-6 ">
                                    <h1 class="text-xl font-semibold text-gray-800">{{ __('CUSTOMER LIST') }}</h1>
                                    <div class="relative">
                                        <svg class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 w-5 h-5"
                                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                        </svg>
                                        <input type="text" placeholder="Search..." v-model="searchTerm"
                                            class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg w-64 focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                                    </div>
                                </div>

                                <!-- Table -->
                                <div class="overflow-x-auto px-6 py-4">
                                    <table class="w-full">
                                        <thead>
                                            <tr class="border-b border-gray-200">
                                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                                    {{ __('Name') }}</th>
                                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                                    {{ __('Email') }}</th>
                                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                                    {{ __('User Name') }}</th>                                                
                                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                                    {{ __('Phone No.') }}</th>
                                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                                    {{ __('Status') }}</th>
                                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                                    {{ __('End Date') }}</th>
                                                <th class="text-left px-6 py-4 text-sm font-semibold text-gray-700">
                                                    {{ __('Actions') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="customer in filteredCustomers" :key="customer.id"
                                                class="border-b border-gray-100 hover:bg-gray-50 transition-colors"
                                                @mouseenter="hoveredRow = customer.id" @mouseleave="hoveredRow = null">
                                                <td class="px-6 py-4 text-sm text-gray-800">{{ customer.name }}</td>
                                                <td class="px-6 py-4 text-sm text-gray-800">{{ customer.email }}
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-800">{{ customer.username }}
                                                </td>
                                                
                                                <td class="px-6 py-4 text-sm text-gray-800">{{ customer.phone }}
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-800"> 
                                                    <span
                                                        :class="customer.status ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'"
                                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full">
                                                        {{ customer.status ? 'Active' : 'Inactive' }}
                                                    </span>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-800">                                                   
                                                        <span v-if="customer.latest_subscription_end_date">
                                                            {{ new Date(customer.latest_subscription_end_date).toISOString().split('T')[0] }}
                                                        </span>
                                                        <span v-else>
                                                            N/A
                                                        </span>
                                                </td>

                                                <td class="px-6 py-4">
                                                    <div class="flex gap-2">
                                                        <button
                                                            class="p-2 text-gray-400 hover:text-gray-600 transition-colors"
                                                            title="Edit" @click="handleEdit(customer.user_id)">
                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                                viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                            </svg>
                                                        </button>
                                                        <button
                                                            class="p-2 text-gray-400 hover:text-red-500 transition-colors"
                                                            title="Delete" @click="handleDelete(customer.user_id)">
                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                                viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                            </svg>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Add New Button -->
                                <div class="flex justify-center p-8">
                                    <button
                                        class="px-8 py-3 bg-gradient-to-r from-primary-600 to-primary-500 text-white rounded-full font-medium hover:from-primary-700 hover:to-primary-600 transition-all shadow-lg"
                                        @click="handleAddNew">
                                        {{ __('Add New') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Modal Background -->
        <div v-if="showModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <!-- Modal Box -->
            <div class="bg-white rounded-2xl shadow-lg p-6 w-[90%] max-w-md animate-fade-in">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">
                    {{ __('Confirm Delete') }}
                </h2>
                <p class="text-gray-600 mb-6">
                    {{ __('Are you sure you want to delete this item? This action cannot be undone.') }}
                </p>

                <div class="flex justify-end space-x-3">
                    <button @click="showModal = false"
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



<style scoped>
/* Add any custom styles here if needed */
</style>
