<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Inertia } from '@inertiajs/inertia'
import { showSuccess, showError } from '@/Utils/message'; // Import toast functions
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();
const formData = ref({
    name: '',
    username: '',
    email: '',
    password: '',
    phone: '',
    credit: 0,
    credit_year:1,
    active: true
});

const handleSubmit = async () => {
    try {
        const { data } = await axios.post('/resellers/store', formData.value, {
            headers: {
                'Content-Type': 'application/json'
            }
        });

        if (data.success) {
            showSuccess(data.message); // ✅ show success toast
            Inertia.visit('/resellers/index');
        } else {
            showError(data.message); // ❌ show error toast
        }
    } catch (error) {
        // Laravel validation errors
        if (error.response?.data?.errors) {
            const errors = error.response.data.errors;
            if (errors.username?.length) showError(errors.username[0]);
            else if (errors.password?.length) showError(errors.password[0]);
            return;
        }

        console.error('❌ Error saving user:', error);
        showError('Error saving user.'); // ❌ show error toast
    }
};


const changeCreditsOption = (type) =>{
    if(type == 'month') formData.value.credit_year = Math.floor(formData.value.credit/12)
    else formData.value.credit = formData.value.credit_year*12
}

</script>

<template>

    <Head title="Reseller" />

    <AuthenticatedLayout :title="__('Reseller')" :desc="__('Add a new reseller')">
        <div class="mx-auto">
            <div class="glass-card rounded-2xl overflow-hidden">
                <div class="px-6 py-8 my-4 items-center">
                    <form @submit.prevent="handleSubmit">
                        <div class="">
                            <!-- Row 1 -->
                            <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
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
                            <!-- Row 4 -->
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        {{__('CREDIT')}}
                                    </label>
                                    <input v-model="formData.credit" type="number" min="0"  @change="changeCreditsOption('month')" step="12"
                                        class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent" />
                                </div>

                            </div>
                            <!-- Row 5 -->
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        {{__('ACTIVE')}}
                                    </label>
                                    <button type="button" @click="formData.active = !formData.active" :class="[
                                        'relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-orange-400 focus:ring-offset-2 align-bottom',
                                        formData.active ? 'bg-green-500' : 'bg-gray-300'
                                    ]">
                                        <span :class="[
                                            'inline-block h-4 w-4 transform rounded-full bg-white transition-transform',
                                            formData.active ? 'translate-x-6' : 'translate-x-1'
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


            </div>
        </div>
    </AuthenticatedLayout>
</template>



<style scoped>
/* Add any custom styles here if needed */
</style>
