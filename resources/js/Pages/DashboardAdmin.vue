<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Header from '@/Layouts/Header.vue';
import { ref, onMounted, computed } from 'vue';
import Chart from 'chart.js/auto';
import { Head, usePage } from '@inertiajs/vue3';
import { Home, UserCheck, UserPlus, Users, Coins, Search, Clapperboard, Tv, TvMinimalPlay, PlayCircle, CheckSquare, X, ChevronDownIcon, ChevronUpIcon, ChevronsRight, UserPlus2 } from 'lucide-vue-next'
const animateStats = ref(false);
const revenueChart = ref(null);
const subscriptionChart = ref(null);
import { Inertia } from '@inertiajs/inertia'
import { useTranslation } from '@/Utils/i18n';

const { __ } = useTranslation();
const homeData = ref(usePage().props.data || []);
const { props } = usePage()
const user = props.auth.user

console.log(user);


// Icons as SVG strings
const icons = {
  users: '<component :is="User" class="w-5 h-5 text-white" />',
  creditCard: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>',
  alertCircle: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
  dollarSign: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
  checkCircle: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
  clock: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
  activity: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg>'
};

// Sample data - replace with your Laravel API data
const stats = ref({
  totalUsers: homeData.value.users,
  totalResellers: homeData.value.resellers,
  totalSubresellers: homeData.value.subresellers,
  activeAccounts: homeData.value.activate_users,
  expiringSoon: homeData.value.expire_soon_count,
  expiredUsers: homeData.value.expired_users,
  trialAccounts: homeData.value.trial_users,
  totalMovies: homeData.value.total_movies,
  totalSeries: homeData.value.total_series,
});

const mainStats = computed(() => [
  {
    title: 'Total Users',
    value: stats.value.totalUsers.toLocaleString(),
    color: 'bg-blue-500',
    page: '/customers/index',
    icon: icons.users
  },
  {
    title: 'Total Resellers',
    value: stats.value.totalResellers.toLocaleString(),
    color: 'bg-purple-600',
    page: '/resellers/index',
    icon: icons.users
  },
  {
    title: 'Total Subresellers',
    value: stats.value.totalSubresellers,
    color: 'bg-purple-500',
    page: '/subresellers/index',
    icon: icons.users
  }
]);

const accountStats = ref([
  {
    type: 'active',
    label: 'Active Accounts',
    count: stats.value.activeAccounts,
    percentage: (100 * stats.value.activeAccounts / (stats.value.totalUsers)).toFixed(0),
    icon: icons.checkCircle,
    page: '/customers/index',
    bgColor: 'bg-green-100',
    iconColor: 'text-green-600',
    barColor: 'bg-green-500'
  },
  {
    type: 'trial',
    label: 'Trial Accounts',
    count: stats.value.trialAccounts,
    percentage: (100 * stats.value.trialAccounts / (stats.value.totalUsers)).toFixed(0),
    icon: icons.activity,
    page: '/customers/demo',
    bgColor: 'bg-purple-100',
    iconColor: 'text-purple-600',
    barColor: 'bg-purple-500'
  }
]);

const mediaDatas = computed(() => [
  {
    title: 'Total Movies',
    value: stats.value.totalMovies.toLocaleString(),
    color: 'bg-blue-500',
    page: '/movie_vod/index',
    icon: icons.users
  },
  {
    title: 'Total Series',
    value: stats.value.totalSeries.toLocaleString(),
    color: 'bg-purple-600',
    page: '/series/index',
    icon: icons.users
  }
]);

const goToPage = (page) => { 
  Inertia.visit(page);
}



const initCharts = () => {
  // Revenue Chart  
  // Subscription Chart
  if (subscriptionChart.value) {
    new Chart(subscriptionChart.value, {
      type: 'doughnut',
      data: {
        labels: ['Active', 'Expired', 'Trial'],
        datasets: [{
          data: [stats.value.activeAccounts, stats.value.expiredUsers, stats.value.trialAccounts],
          backgroundColor: ['#10b981', '#f59e0b', '#8b5cf6'],
          borderWidth: 0,
          hoverOffset: 10
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: 'bottom',
            labels: {
              padding: 20,
              font: {
                size: 12
              }
            }
          },
          tooltip: {
            backgroundColor: 'white',
            titleColor: '#1f2937',
            bodyColor: '#6b7280',
            borderColor: '#e5e7eb',
            borderWidth: 1,
            padding: 12
          }
        }
      }
    });
  }
};

// Fetch data from Laravel API
const fetchDashboardData = async () => {
  try {
    // Uncomment and modify this to use your Laravel API
    // const response = await fetch('/api/dashboard/stats');
    // const data = await response.json();
    // stats.value = data;
  } catch (error) {
    console.error('Error fetching dashboard data:', error);
  }
};

onMounted(() => {
  animateStats.value = true;
  initCharts();
  fetchDashboardData();
});


</script>

<template>
  <AuthenticatedLayout title="Dashboard" desc="">

    <!-- Stats Grid - Main Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
      <!-- Total Users Card -->
      <div 
        @click="goToPage('/customers/index')"
        class="glass-card rounded-2xl p-6 cursor-pointer hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 relative overflow-hidden group"
        :class="animateStats ? 'animate-fade-in' : 'opacity-0'"
        style="transition-delay: 0ms"
      >
        <div class="relative flex items-center justify-between">
          <div>
            <p class="text-gray-500 text-sm font-medium mb-1">{{ __('Total Users') }}</p>
            <p class="text-4xl font-bold text-gray-800">{{ stats.totalUsers.toLocaleString() }}</p>
          </div>
          <div class="p-4 bg-blue-100 rounded-xl group-hover:scale-110 transition-transform">
            <Users class="w-8 h-8 text-blue-600" />
          </div>
        </div>
      </div>

      <!-- Total Resellers Card -->
      <div 
        @click="goToPage('/resellers/index')"
        class="glass-card rounded-2xl p-6 cursor-pointer hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 relative overflow-hidden group"
        :class="animateStats ? 'animate-fade-in' : 'opacity-0'"
        style="transition-delay: 100ms"
      >
        <div class="relative flex items-center justify-between">
          <div>
            <p class="text-gray-500 text-sm font-medium mb-1">{{ __('Total Resellers') }}</p>
            <p class="text-4xl font-bold text-gray-800">{{ stats.totalResellers.toLocaleString() }}</p>
          </div>
          <div class="p-4 bg-purple-100 rounded-xl group-hover:scale-110 transition-transform">
            <UserCheck class="w-8 h-8 text-purple-600" />
          </div>
        </div>
      </div>

      <!-- Total Subresellers Card -->
      <div 
        @click="goToPage('/subresellers/index')"
        class="glass-card rounded-2xl p-6 cursor-pointer hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 relative overflow-hidden group"
        :class="animateStats ? 'animate-fade-in' : 'opacity-0'"
        style="transition-delay: 200ms"
      >
        <div class="relative flex items-center justify-between">
          <div>
            <p class="text-gray-500 text-sm font-medium mb-1">{{ __('Total Sub Resellers') }}</p>
            <p class="text-4xl font-bold text-gray-800">{{ stats.totalSubresellers.toLocaleString() }}</p>
          </div>
          <div class="p-4 bg-indigo-100 rounded-xl group-hover:scale-110 transition-transform">
            <UserPlus class="w-8 h-8 text-indigo-600" />
          </div>
        </div>
      </div>
    </div>

    <!-- Account Status Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
      <!-- Active Accounts -->
      <div 
        @click="goToPage('/customers/index')"
        class="glass-card rounded-2xl p-6 cursor-pointer hover:shadow-xl transition-all duration-300 hover:-translate-y-1"
        :class="animateStats ? 'animate-fade-in' : 'opacity-0'"
        style="transition-delay: 300ms"
      >
        <div class="flex items-center mb-4">
          <div class="p-3 rounded-xl bg-green-100 mr-4">
            <div class="w-6 h-6 text-green-600" v-html="icons.checkCircle"></div>
          </div>
          <div class="flex-1">
            <p class="text-sm text-gray-500 font-medium">{{ __('Active Accounts') }}</p>
            <p class="text-3xl font-bold text-gray-800">{{ stats.activeAccounts.toLocaleString() }}</p>
          </div>
          <div class="text-right">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
              {{ ((100 * stats.activeAccounts) / (stats.totalUsers || 1)).toFixed(0) }}%
            </span>
          </div>
        </div>
        <div class="w-full bg-gray-200 rounded-full h-2.5 overflow-hidden">
          <div 
            class="h-2.5 rounded-full bg-gradient-to-r from-green-400 to-green-600 transition-all duration-1000"
            :style="{ width: ((100 * stats.activeAccounts) / (stats.totalUsers || 1)) + '%' }"
          ></div>
        </div>
      </div>

      <!-- Trial Accounts -->
      <div 
        @click="goToPage('/customers/demo')"
        class="glass-card rounded-2xl p-6 cursor-pointer hover:shadow-xl transition-all duration-300 hover:-translate-y-1"
        :class="animateStats ? 'animate-fade-in' : 'opacity-0'"
        style="transition-delay: 400ms"
      >
        <div class="flex items-center mb-4">
          <div class="p-3 rounded-xl bg-purple-100 mr-4">
            <div class="w-6 h-6 text-purple-600" v-html="icons.activity"></div>
          </div>
          <div class="flex-1">
            <p class="text-sm text-gray-500 font-medium">{{ __('Trial Accounts') }}</p>
            <p class="text-3xl font-bold text-gray-800">{{ stats.trialAccounts.toLocaleString() }}</p>
          </div>
          <div class="text-right">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">
              {{ ((100 * stats.trialAccounts) / (stats.totalUsers || 1)).toFixed(0) }}%
            </span>
          </div>
        </div>
        <div class="w-full bg-gray-200 rounded-full h-2.5 overflow-hidden">
          <div 
            class="h-2.5 rounded-full bg-gradient-to-r from-purple-400 to-purple-600 transition-all duration-1000"
            :style="{ width: ((100 * stats.trialAccounts) / (stats.totalUsers || 1)) + '%' }"
          ></div>
        </div>
      </div>
    </div>

    <!-- Media Content Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
      <!-- Total Movies -->
      <div 
        @click="goToPage('/movie_vod/index')"
        class="glass-card rounded-2xl p-6 cursor-pointer hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 relative overflow-hidden group"
        :class="animateStats ? 'animate-fade-in' : 'opacity-0'"
        style="transition-delay: 500ms"
      >
        <div class="relative flex items-center justify-between">
          <div>
            <p class="text-gray-500 text-sm font-medium mb-1">{{ __('Total Movies') }}</p>
            <p class="text-4xl font-bold text-gray-800">{{ stats.totalMovies.toLocaleString() }}</p>
          </div>
          <div class="p-4 bg-orange-100 rounded-xl group-hover:scale-110 transition-transform">
            <PlayCircle class="w-8 h-8 text-orange-600" />
          </div>
        </div>
      </div>

      <!-- Total Series -->
      <div 
        @click="goToPage('/series/index')"
        class="glass-card rounded-2xl p-6 cursor-pointer hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 relative overflow-hidden group"
        :class="animateStats ? 'animate-fade-in' : 'opacity-0'"
        style="transition-delay: 600ms"
      >
        <div class="relative flex items-center justify-between">
          <div>
            <p class="text-gray-500 text-sm font-medium mb-1">{{ __('Total Series') }}</p>
            <p class="text-4xl font-bold text-gray-800">{{ stats.totalSeries.toLocaleString() }}</p>
          </div>
          <div class="p-4 bg-pink-100 rounded-xl group-hover:scale-110 transition-transform">
            <Tv class="w-8 h-8 text-pink-600" />
          </div>
        </div>
      </div>
    </div>

    <!-- Chart Section -->
    <div class="grid grid-cols-1 lg:grid-cols-1 gap-6">
      <!-- Subscription Distribution Chart -->
      <div 
        class="glass-card rounded-2xl p-6"
        :class="animateStats ? 'animate-fade-in' : 'opacity-0'"
        style="transition-delay: 700ms"
      >
        <h3 class="text-xl font-bold text-gray-800 mb-6">{{ __('Account Distribution') }}</h3>
        <div class="relative h-80">
          <canvas ref="subscriptionChart"></canvas>
        </div>
      </div>
    </div>

  </AuthenticatedLayout>
</template>
