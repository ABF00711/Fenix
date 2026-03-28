<script setup>
import { ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import Sidebar from '@/Components/Layout/SideBar.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
import { Link } from '@inertiajs/vue3';
import { ChevronDownIcon } from 'lucide-vue-next';
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();
const showingNavigationDropdown = ref(false);

const props = defineProps({
  title: {
    type: String,
    default: ""
  },
  desc: {
    type: String,
    default: ""
  },
});

const title = props.title;
const desc = props.desc;
</script>

<style>
/* For Chrome, Edge, Safari */
::-webkit-scrollbar {
  width: 10px;
}

::-webkit-scrollbar-track {
  background: #e5e5e5;
  border-radius: 10px;
}

::-webkit-scrollbar-thumb {
  background: #9a9a9a;
  border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
  background: #7a7a7a;
}

/* Firefox */
* {
  scrollbar-width: thin;
  scrollbar-color: #9a9a9a #e5e5e5;
}
</style>

<template>
  <div class="bg-gray-100 min-h-screen">
    <!-- Top Navigation Bar -->
    <nav class="sticky top-0 z-50 w-full bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 shadow-xl border-b border-slate-700">
      <div class="mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex h-20 justify-between items-center">
          <!-- Logo -->
          <div class="flex">
            <!-- Logo -->
            <div class="flex items-center">
              <Link :href="route('dashboard')">
                <ApplicationLogo class="h-12 sm:h-20 lg:h-24 w-auto mt-2 sm:mt-2 px-2 sm:px-12 sm:py-2 transition-all duration-200 hover:scale-105" />
              </Link>
            </div>

            <!-- Navigation Title -->
            <div class="hidden sm:flex items-center sm:ms-10">
            </div>
          </div>

          <!-- Desktop User Dropdown & Language Switcher -->
          <div class="hidden sm:flex sm:items-center gap-3">
            <!-- Language Switcher -->
            <LanguageSwitcher />
            
            <!-- User Dropdown -->
            <div class="relative ms-3">
              <Dropdown align="right" width="48">
                <template #trigger>
                  <span class="inline-flex rounded-md">
                    <button type="button"
                      class="inline-flex items-center rounded-xl border border-slate-600 px-4 py-2.5 text-sm font-medium bg-slate-700 text-zinc-100 leading-4 transition-all duration-200 ease-in-out hover:bg-slate-600 hover:border-slate-500 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 focus:ring-offset-slate-900 shadow-lg hover:shadow-xl">
                      <div class="w-8 h-8 rounded-full bg-gradient-to-br from-primary-500 to-primary-600 flex items-center justify-center mr-2 text-white font-bold">
                        {{ $page.props.auth.user.username.charAt(0).toUpperCase() }}
                      </div>
                      {{ $page.props.auth.user.username }}
                      <ChevronDownIcon class="w-4 h-4 ml-2" />
                    </button>
                  </span>
                </template>

                <template #content>
                  <DropdownLink :href="route('profile.edit')">
                    {{ __('Profile') }}
                  </DropdownLink>
                  <DropdownLink :href="route('logout')" method="post" as="button">
                    {{ __('Log Out') }}
                  </DropdownLink>
                </template>
              </Dropdown>
            </div>
          </div>

          <!-- Mobile User Dropdown & Language Switcher -->
          <div class="flex sm:hidden items-center gap-2">
            <!-- Language Switcher -->
            <LanguageSwitcher />
            
            <!-- User Dropdown -->
            <Dropdown align="right" width="48">
              <template #trigger>
                <button type="button"
                  class="inline-flex items-center rounded-xl border border-slate-600 px-3 py-2 text-sm font-medium bg-slate-700 text-zinc-100 transition-all duration-200 ease-in-out hover:bg-slate-600">
                  <div class="w-7 h-7 rounded-full bg-gradient-to-br from-primary-500 to-primary-600 flex items-center justify-center text-white font-bold text-xs">
                    {{ $page.props.auth.user.username.charAt(0).toUpperCase() }}
                  </div>
                </button>
              </template>

              <template #content>
                <div class="px-4 py-2 border-b border-gray-200">
                  <div class="text-sm font-medium text-gray-800">
                    {{ $page.props.auth.user.username }}
                  </div>
                </div>
                <DropdownLink :href="route('profile.edit')">
                  {{ __('Profile') }}
                </DropdownLink>
                <DropdownLink :href="route('logout')" method="post" as="button">
                  {{ __('Log Out') }}
                </DropdownLink>
              </template>
            </Dropdown>
          </div>
        </div>
      </div>
    </nav>

    <!-- Main Layout Container -->
    <div class="flex">
      <!-- Sidebar Component -->
      <Sidebar />

      <!-- Main Content Area -->
      <main class="flex-1 w-full md:ml-72">
        <div class="md:rounded-tl-[24px] bg-gray-100 min-h-[calc(100vh-64px)]">
          <div class="p-4 sm:p-6">
            <!-- Page Heading -->
            <div class="mb-4">
              <h1 class="text-2xl sm:text-4xl font-bold text-gray-800 mb-2">{{ __(title) }}</h1>
              <p class="text-sm sm:text-base text-gray-500">{{ __(desc) }}</p>
            </div>

            <!-- Page Content Slot -->
            <slot />
          </div>
        </div>
      </main>
    </div>
  </div>
</template>