<template>
  <div class="relative">
    <button
      @click="isOpen = !isOpen"
      class="flex items-center gap-2 px-3 py-2 text-sm font-medium bg-slate-600 text-zinc-100 rounded-md hover:bg-slate-700 transition"
    >
      <Globe class="w-4 h-4" />
      <span class="uppercase">{{ currentLocale }}</span>
      <ChevronDown class="w-3 h-3" />
    </button>

    <!-- Dropdown -->
    <transition name="dropdown">
      <div
        v-if="isOpen"
        class="absolute right-0 mt-2 w-32 bg-white rounded-md shadow-lg z-50"
      >
        <div class="py-1">
          <button
            v-for="lang in languages"
            :key="lang.code"
            @click="changeLanguage(lang.code)"
            class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition"
            :class="{ 'bg-gray-100 font-semibold': currentLocale === lang.code }"
          >
            {{ lang.name }}
          </button>
        </div>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { Globe, ChevronDown } from 'lucide-vue-next';

const page = usePage();
const isOpen = ref(false);

const currentLocale = computed(() => page.props.locale || 'en');

const languages = [
  { code: 'en', name: 'English' },
  { code: 'es', name: 'Español' }
];

const changeLanguage = (locale) => {
  router.post('/language/switch', 
    { locale },
    {
      preserveState: true,
      preserveScroll: true,
      onSuccess: () => {
        isOpen.value = false;
      }
    }
  );
};
</script>

<style scoped>
.dropdown-enter-active,
.dropdown-leave-active {
  transition: all 0.2s ease;
}

.dropdown-enter-from,
.dropdown-leave-to {
  opacity: 0;
  transform: translateY(-10px);
}
</style>