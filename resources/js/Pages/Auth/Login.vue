<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff } from 'lucide-vue-next';
import { ref } from 'vue';
defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    username: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};

const showPassword = ref(false);

function togglePassword() {
    showPassword.value = !showPassword.value;
}
</script>

<template>
    <GuestLayout>

        <Head title="Log in" />
        <div>
            <div v-if="form.errors.login"
                class="bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-4">
                {{ form.errors.login }}
            </div>
            <form @submit.prevent="submit">
                <div class="mt-4">
                    <InputLabel for="username" value="Username" />

                    <TextInput id="username" type="text" class="mt-1 block w-full" v-model="form.username" required
                        autofocus autocomplete="username" />

                    <InputError class="mt-2" :message="form.errors.username" />
                </div>

                <div class="mt-6 relative">
                    <InputLabel for="password" value="Password" />

                    <div class="relative">
                        <TextInput :type="showPassword ? 'text' : 'password'" id="password"
                            class="mt-1 block w-full pr-10" v-model="form.password" required
                            autocomplete="current-password" />

                        <!-- Eye icon button -->
                        <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500"
                            @click="togglePassword">
                            <span v-if="showPassword">
                                <Eye />
                            </span>
                            <span v-else>
                                <EyeOff />
                            </span>
                        </button>
                    </div>

                    <InputError class="mt-2" :message="form.errors.password" />
                </div>

                <div class="mt-4  hidden">
                    <label class="flex items-center">
                        <Checkbox name="remember" v-model:checked="form.remember" />
                        <span class="ms-2 text-sm text-gray-600">Remember me</span>
                    </label>
                </div>

                <div class="mt-6 flex items-center justify-between">
                    <Link v-if="canResetPassword" :href="route('password.request')"
                        class="rounded-md text-sm hidden text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    Forgot your password?
                    </Link>
                    <Link v-if="canResetPassword" :href="route('register')"
                        class="rounded-md text-sm  text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    Sign up
                    </Link>
                    <PrimaryButton
                        class="ms-8"
                        :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                        Log in
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </GuestLayout>
</template>
