<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye,EyeOff } from 'lucide-vue-next';
import { ref } from 'vue';

const showPassword = ref(false);
const showConfirmPassword = ref(false);


const form = useForm({
    username: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
function togglePassword() {
  showPassword.value = !showPassword.value;
}

function toggleConfirmPassword() {
  showConfirmPassword.value = !showConfirmPassword.value;
}
</script>

<template>
    <GuestLayout>

        <Head title="Register" />
        <form @submit.prevent="submit">
            <!-- Username -->
            <div>
                <InputLabel for="name" value="Username" />

                <TextInput id="username" type="text" class="mt-1 block w-full" v-model="form.username" required
                    autofocus autocomplete="name" />

                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <!-- Password -->
            <div class="mt-4 relative">
                <InputLabel for="password" value="Password" />

                <div class="relative">
                    <TextInput :type="showPassword ? 'text' : 'password'" id="password" class="mt-1 block w-full pr-10"
                        v-model="form.password" required autocomplete="new-password" />

                    <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500"
                        @click="togglePassword">
                        <span v-if="showPassword"><Eye/></span>
                        <span v-else><EyeOff/></span>
                    </button>
                </div>

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <!-- Confirm Password -->
            <div class="mt-4 relative">
                <InputLabel for="password_confirmation" value="Confirm Password" />

                <div class="relative">
                    <TextInput :type="showConfirmPassword ? 'text' : 'password'" id="password_confirmation"
                        class="mt-1 block w-full pr-10" v-model="form.password_confirmation" required
                        autocomplete="new-password" />

                    <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500"
                        @click="toggleConfirmPassword">
                        <span v-if="showConfirmPassword"><Eye/></span>
                        <span v-else><EyeOff/></span>
                    </button>
                </div>

                <InputError class="mt-2" :message="form.errors.password_confirmation" />
            </div>

            <!-- Footer -->
            <div class="mt-4 flex items-center justify-end">
                <Link :href="route('login')"
                    class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                Already registered?
                </Link>

                <PrimaryButton  class="ms-8" :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Register
                </PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
