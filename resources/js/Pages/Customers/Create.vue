<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Header from '@/Layouts/Header.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Inertia } from '@inertiajs/inertia'
import { showSuccess, showError } from '@/Utils/message'; // Import toast functions
import { useAuthStore } from '@/Utils/auth'
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();
const page = usePage()
const queryString = page.url.split('?')[1]  // "type=demo"
const params = new URLSearchParams(queryString)
const page_type =params.get('type') ?? 'user'
const auth = useAuthStore()
const userRole = page.props.auth.user.role;

// Roles disponibles según el rol del usuario autenticado
const availableRoles = computed(() => {
    if (userRole === 'admin') {
        return [
            { value: 'client', label: 'Client' },
            { value: 'demo', label: 'Demo' },
            { value: 'reseller', label: 'Reseller' },
            { value: 'subreseller', label: 'Subreseller' },
        ];
    } else if (userRole === 'reseller') {
        return [
            { value: 'client', label: 'Client' },
            { value: 'demo', label: 'Demo' },
            { value: 'subreseller', label: 'Subreseller' },
        ];
    } else if (userRole === 'subreseller') {
        return [
            { value: 'demo', label: 'Demo' },
        ];
    }
    return [];
});


const formData = ref({
    name: '',
    username: '',
    email: '',
    password: '',
    duration: page_type == 'user'? 12:0,
    phone: '',
    credit:0,
    role: page_type == 'user' ? 'client' : 'demo',
    // start_date : new Date().toISOString().split('T')[0],
    status: true
});

const title_user = page_type == 'user' ? __('User') : __('Demo')
const titie_desc = page_type == 'user' ? __('Add a New User') : __('Add a New Demo')


import axios from '@/axios';

async function handleSubmit() {
    try {
        // Si el rol es subreseller, usar la ruta de subresellers
        const endpoint = formData.value.role === 'subreseller'
            ? '/subresellers/store'
            : '/customers/store';

        // Preparar datos según el endpoint
        const dataToSend = formData.value.role === 'subreseller'
            ? {
                name: formData.value.name,
                username: formData.value.username,
                email: formData.value.email,
                password: formData.value.password,
                phone: formData.value.phone,
                credit: formData.value.credit,
                active: formData.value.status
            }
            : formData.value;

        const response = await axios.post(endpoint, dataToSend);

        if (response.data.success) {
            showSuccess(response.data.message);
            if (formData.value.role === 'subreseller') {
                Inertia.visit('/subresellers/index');
            } else if (page_type == 'user') {
                Inertia.visit('/customers/index');
            } else {
                Inertia.visit('/customers/demo');
            }
        } else {
            showError(response.data.message);
        }
    } catch (error) {
        if (error.response?.status === 422) {
            const errors = error.response.data.errors;
            if (errors.username?.length) showError(errors.username[0]);
            if (errors.password?.length) showError(errors.password[0]);
        } else {
            showError("Error saving user.");
        }
    }
}

</script>
<template>

    <Head :title="__('Demo')" />
<AuthenticatedLayout :title="title_user" :desc="titie_desc" >

        <div class="glass-card rounded-2xl px-6 py-8">
            <form @submit.prevent="handleSubmit">
                <div class="">
                    <!-- Row 1 -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{__('USERNAME')}}
                            </label>
                            <input v-model="formData.username" type="text"
                                class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{__('PASSWORD')}}
                            </label>
                            <div class="relative">
                                <input v-model="formData.password" type="text"
                                    class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                            </div>
                        </div>
                    </div>
                    <!-- Row 2 -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{__('Role')}}
                            </label>
                            <select v-model="formData.role"
                                class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                                <option v-for="r in availableRoles" :key="r.value" :value="r.value">{{ r.label }}</option>
                            </select>
                        </div>
                        <div v-if="page_type == 'user' || formData.role === 'subreseller'">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{__('CREDIT')}}
                            </label>
                            <input v-model="formData.credit" type="number" min="0"   step="12"
                                class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                        </div>
                    </div>
                    <!-- Row 5 -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                {{__('Active')}}
                            </label>
                            <button type="button" @click="formData.status = !formData.status" :class="[
                                'relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-orange-400 focus:ring-offset-2 align-bottom',
                                formData.status ? 'bg-green-500' : 'bg-gray-300'
                            ]">
                                <span :class="[
                                    'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
                                    formData.status ? 'translate-x-6' : 'translate-x-1'
                                ]" />
                            </button>
                            <span class="ml-3 text-sm font-medium text-gray-700"></span>
                        </div>
                    </div>
                </div>
                <!-- Save Button -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                    <button type="submit"
                        class="px-16 py-3 bg-gradient-to-r from-primary-600 to-primary-500 text-white rounded-full font-medium hover:from-primary-700 hover:to-primary-600 transition-all shadow-lg">
                        {{__('Save')}}
                    </button>
                </div>
            </form>
        </div>


    </AuthenticatedLayout>
</template>



<style scoped>
/* Add any custom styles here if needed */
</style>
