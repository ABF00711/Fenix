<template>
  <!-- Mobile Menu Button (Hamburger) -->
  <button
    @click="isOpen = !isOpen"
    class="fixed top-20 left-4 z-50 md:hidden p-3 bg-gradient-to-br from-primary-600 to-primary-700 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 hover:scale-105"
  >
    <component :is="isOpen ? X : Menu" class="w-5 h-5" />
  </button>

  <!-- Overlay for mobile (when sidebar is open) -->
  <transition name="overlay">
    <div
      v-if="isOpen"
      @click="isOpen = false"
      class="fixed inset-0 bg-black bg-opacity-60 backdrop-blur-sm z-40 md:hidden"
    ></div>
  </transition>

  <!-- Sidebar -->
  <aside
    class="fixed top-16 w-72 overflow-y-auto bg-gradient-to-b from-slate-900 via-slate-800 to-slate-900 text-white shadow-2xl z-40 transition-transform duration-300 ease-in-out border-r border-slate-700"
    :class="[
      isOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0',
      'h-[calc(100vh-64px)]'
    ]"
  >
    <!-- Navigation Menu -->
    <nav class="w-full pb-6 pt-2">
      <ul class="space-y-1 px-3">
        <li v-for="section in menuData" :key="section.id" class="group">

          <!-- Parent WITH submenu -->
          <template v-if="section.items && section.items.length > 0">
            <div
              class="flex items-center justify-between p-3 cursor-pointer rounded-lg transition-all duration-200 hover:bg-slate-700/50 relative overflow-hidden"
              :class="isSectionActive(section) || !expandedSections[section.id] ? 'bg-slate-700/70' : ''"
              @click="toggleSection(section.id)"
            >
              <!-- Active gradient indicator -->
              <div
                v-if="isSectionActive(section)"
                class="absolute left-0 top-0 bottom-0 w-1 bg-gradient-to-b from-primary-400 to-primary-600"
              ></div>

              <div class="flex items-center gap-3 flex-1">
                <div class="p-2 rounded-lg transition-colors duration-200"
                     :class="isSectionActive(section) ? 'bg-primary-500/20' : 'bg-slate-800/50'">
                  <component :is="icons[section.icon]" class="w-5 h-5 text-white flex-shrink-0" />
                </div>
                <span class="text-white font-medium text-sm">
                  {{ __(section.title) }}
                </span>
              </div>

              <component
                :is="!expandedSections[section.id] ? ChevronUpIcon : ChevronDownIcon"
                class="w-4 h-4 text-slate-400 transition-transform duration-200 flex-shrink-0"
              />
            </div>

            <!-- Submenu Items -->
            <transition name="submenu">
              <ul v-if="!expandedSections[section.id]" class="ml-4 mt-1 space-y-0.5">
                <li v-for="item in section.items" :key="item.id">
                  <Link
                    :href="item.href"
                    class="flex items-center gap-2 px-3 py-2.5 rounded-lg transition-all duration-200 group/item relative overflow-hidden"
                    :class="isActive(item.href)
                      ? 'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-lg shadow-primary-500/30'
                      : 'text-slate-300 hover:bg-slate-700/50 hover:text-white'"
                    @click="handleMenuItemClick(section.id, item.id)"
                  >
                    <ChevronsRight class="w-3 h-3 flex-shrink-0 transition-transform group-hover/item:translate-x-0.5" />
                    <span class="text-sm font-medium">{{ __(item.title) }}</span>
                  </Link>
                </li>
              </ul>
            </transition>
          </template>

          <!-- Parent WITHOUT submenu -->
          <template v-else>
            <Link
              :href="section.href"
              class="flex items-center gap-3 px-3 py-3 rounded-lg transition-all duration-200 group/link relative overflow-hidden"
              :class="isActive(section.href)
                ? 'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-lg shadow-primary-500/30'
                : 'hover:bg-slate-700/50'"
              @click="closeMobileMenu"
            >
              <!-- Active gradient indicator -->
              <div
                v-if="isActive(section.href)"
                class="absolute left-0  top-0 bottom-0 w-1 bg-gradient-to-b from-primary-300 to-primary-700"
              ></div>

              <div class="p-2 rounded-lg transition-colors duration-200"
                   :class="isActive(section.href) ? 'bg-white/10' : 'bg-slate-800/50 group-hover/link:bg-slate-700'">
                <component :is="icons[section.icon]" class="w-5 h-5 text-white flex-shrink-0" />
              </div>
              <span class="text-white font-medium text-sm">{{ __(section.title) }}</span>
            </Link>
          </template>

        </li>
      </ul>
    </nav>

  </aside>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import {
  Home, UserCheck, UserPlus, Users, Coins, Search,
  Tv, TvMinimalPlay, PlayCircle, CheckSquare,
  X, Menu, ChevronDownIcon, ChevronUpIcon, ChevronsRight,Bell
} from 'lucide-vue-next'
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();
const { props } = usePage();
const page = usePage();
const currentUrl = ref(page.url.replace(/edit\/\d+$/, 'index'));

const user = props.auth.user

// Icon mapping
const icons = {
  Home,
  UserCheck,
  UserPlus,
  Users,
  Coins,
  Search,
  Tv,
  TvMinimalPlay,
  PlayCircle,
  CheckSquare,
  ChevronsRight,
  Menu,
  X,
  Bell
}

// State
const menuData = ref([])
const isOpen = ref(false)
const expandedSections = ref({})

// Check if route is active
const isActive = (href) => currentUrl.value === href;

// Toggle section expand/collapse
function toggleSection(sectionId) {
  expandedSections.value[sectionId] = !expandedSections.value[sectionId]
}

// Close mobile menu when clicking a link
function closeMobileMenu() {
  if (window.innerWidth < 768) {
    isOpen.value = false
  }
}

// Handle menu item click
function handleMenuItemClick(sectionId, itemId) {
  closeMobileMenu()
}

// Fetch menu data from API
async function fetchMenus() {
  try {
    const response = await fetch('/home/menu', {
      method: 'get',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document
          .querySelector('meta[name="csrf-token"]')
          ?.getAttribute('content')
      }
    })

    if (!response.ok) throw new Error('Failed to fetch menu')

    const data = await response.json()

    if (data.success) {
      menuData.value = data.data

      // Initialize expanded sections based on active state
      expandedSections.value = menuData.value.reduce((acc, section) => {
        acc[section.id] = !isSectionActive(section);
        return acc;
      }, {});
    }
  } catch (error) {
    console.error('❌ Error fetching menu:', error)
  }
}

// Check if section or any of its items is active
const isSectionActive = (section) => {
  if (section.href && isActive(section.href)) return true;
  if (section.items) {
    return section.items.some(item => isActive(item.href));
  }
  return false;
};

// Handle window resize
function handleResize() {
  if (window.innerWidth >= 768) {
    isOpen.value = true;
  } else {
    isOpen.value = false;
  }
}

onMounted(async () => {
  // Set initial sidebar state based on screen size
  isOpen.value = window.innerWidth >= 768;

  // Handle special URL case
  if (currentUrl.value === '/customers/create?type=demo') {
    currentUrl.value = '/customers/demo'
  }

  // Fetch menu data
  await fetchMenus();

  // Find and expand active section
  const foundSection = menuData.value.find(section => {
    if (section.href && section.href === currentUrl.value) {
      return true;
    }
    if (section.items) {
      return section.items.some(item => item.href === currentUrl.value);
    }
    return false;
  });

  if (foundSection) {
    expandedSections.value[foundSection.id] = false;
  }

  // Set active states
  menuData.value.forEach(section => {
    if (section.href && section.href === currentUrl.value) {
      section.active = true;
    } else if (section.items) {
      section.items.forEach(item => {
        if (item.href === currentUrl.value) {
          item.active = true;
          section.active = false;
        }
      });
    }
  });

  // Add resize listener
  window.addEventListener('resize', handleResize);
})

onUnmounted(() => {
  // Clean up resize listener
  window.removeEventListener('resize', handleResize);
})
</script>

<style scoped>
/* Overlay transitions */
.overlay-enter-active,
.overlay-leave-active {
  transition: opacity 0.3s ease;
}

.overlay-enter-from,
.overlay-leave-to {
  opacity: 0;
}

/* Submenu transitions */
.submenu-enter-active,
.submenu-leave-active {
  transition: all 0.3s ease;
}

.submenu-enter-from,
.submenu-leave-to {
  opacity: 0;
  transform: translateY(-10px);
}
</style>
