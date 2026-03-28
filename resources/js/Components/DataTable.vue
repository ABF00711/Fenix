<template>
  <div class="glass-card rounded-2xl overflow-hidden">
    <!-- Table Header with Search and Actions -->
    <div class="p-6 border-b border-gray-200 bg-gradient-to-r from-slate-50 to-white">
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <!-- Search Input -->
        <div class="relative flex-1 max-w-md">
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="searchPlaceholder"
            class="w-full pl-10 pr-4 py-2.5 rounded-lg border border-gray-300 focus:border-primary-500 focus:ring-2 focus:ring-primary-500 focus:ring-opacity-20 transition-all"
          />
          <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" />
        </div>

        <!-- Action Buttons Slot -->
        <div v-if="$slots.actions" class="flex gap-2">
          <slot name="actions" />
        </div>
      </div>

      <!-- Filters Slot -->
      <div v-if="$slots.filters" class="mt-4 pt-4 border-t border-gray-200">
        <slot name="filters" />
      </div>
    </div>

    <!-- Table -->
    <div class="overflow-x-auto">
      <table class="w-full">
        <thead class="bg-gray-50 border-b border-gray-200">
          <tr>
            <!-- Checkbox for Select All -->
            <th v-if="selectable" class="px-6 py-3 text-left">
              <input
                type="checkbox"
                :checked="isAllSelected"
                @change="toggleSelectAll"
                class="w-4 h-4 text-primary-600 border-gray-300 rounded focus:ring-primary-500"
              />
            </th>

            <!-- Column Headers -->
            <th
              v-for="column in columns"
              :key="column.key"
              class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider cursor-pointer hover:bg-gray-100 transition-colors"
              :class="{ 'w-32': column.width === 'sm', 'w-48': column.width === 'md' }"
              @click="column.sortable !== false ? toggleSort(column.key) : null"
            >
              <div class="flex items-center gap-2">
                <span>{{ column.label }}</span>
                <div v-if="column.sortable !== false" class="flex flex-col">
                  <ChevronUp 
                    class="w-3 h-3 -mb-1"
                    :class="sortKey === column.key && sortOrder === 'asc' ? 'text-primary-600' : 'text-gray-400'"
                  />
                  <ChevronDown 
                    class="w-3 h-3"
                    :class="sortKey === column.key && sortOrder === 'desc' ? 'text-primary-600' : 'text-gray-400'"
                  />
                </div>
              </div>
            </th>

            <!-- Actions Column -->
            <th v-if="$slots.actions || actions" class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
              Actions
            </th>
          </tr>
        </thead>

        <tbody class="bg-white divide-y divide-gray-200">
          <!-- Loading State -->
          <tr v-if="loading">
            <td :colspan="totalColumns" class="px-6 py-12 text-center">
              <div class="flex items-center justify-center">
                <div class="spinner w-8 h-8 border-4"></div>
                <span class="ml-3 text-gray-500">Loading...</span>
              </div>
            </td>
          </tr>

          <!-- Empty State -->
          <tr v-else-if="!filteredData.length">
            <td :colspan="totalColumns" class="px-6 py-12 text-center text-gray-500">
              <div class="flex flex-col items-center">
                <Search class="w-12 h-12 text-gray-300 mb-3" />
                <p class="text-lg font-medium">{{ emptyMessage }}</p>
              </div>
            </td>
          </tr>

          <!-- Data Rows -->
          <tr
            v-else
            v-for="(row, index) in paginatedData"
            :key="row[rowKey] || index"
            class="hover:bg-gray-50 transition-colors"
          >
            <!-- Checkbox -->
            <td v-if="selectable" class="px-6 py-4">
              <input
                type="checkbox"
                :checked="isSelected(row)"
                @change="toggleSelect(row)"
                class="w-4 h-4 text-primary-600 border-gray-300 rounded focus:ring-primary-500"
              />
            </td>

            <!-- Data Cells -->
            <td
              v-for="column in columns"
              :key="column.key"
              class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
            >
              <slot :name="`cell-${column.key}`" :row="row" :value="row[column.key]">
                {{ row[column.key] }}
              </slot>
            </td>

            <!-- Actions -->
            <td v-if="$slots['row-actions']" class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
              <slot name="row-actions" :row="row" />
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div v-if="!loading && filteredData.length" class="px-6 py-4 border-t border-gray-200 bg-gray-50">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <!-- Results Info -->
        <div class="text-sm text-gray-700">
          Showing <span class="font-medium">{{ startIndex + 1 }}</span> to 
          <span class="font-medium">{{ Math.min(endIndex, filteredData.length) }}</span> of 
          <span class="font-medium">{{ filteredData.length }}</span> results
        </div>

        <!-- Pagination Controls -->
        <div class="flex items-center gap-2">
          <button
            @click="goToPage(currentPage - 1)"
            :disabled="currentPage === 1"
            class="px-3 py-1.5 rounded-lg border border-gray-300 text-sm font-medium hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
          >
            Previous
          </button>

          <button
            v-for="page in visiblePages"
            :key="page"
            @click="goToPage(page)"
            class="px-3 py-1.5 rounded-lg border text-sm font-medium transition-colors"
            :class="page === currentPage 
              ? 'bg-primary-600 text-white border-primary-600' 
              : 'border-gray-300 hover:bg-gray-100'"
          >
            {{ page }}
          </button>

          <button
            @click="goToPage(currentPage + 1)"
            :disabled="currentPage === totalPages"
            class="px-3 py-1.5 rounded-lg border border-gray-300 text-sm font-medium hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
          >
            Next
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { Search, ChevronUp, ChevronDown } from 'lucide-vue-next';

const props = defineProps({
  columns: {
    type: Array,
    required: true,
    // Format: [{ key: 'name', label: 'Name', sortable: true, width: 'md' }]
  },
  data: {
    type: Array,
    required: true
  },
  rowKey: {
    type: String,
    default: 'id'
  },
  perPage: {
    type: Number,
    default: 10
  },
  searchPlaceholder: {
    type: String,
    default: 'Search...'
  },
  searchKeys: {
    type: Array,
    default: () => []
    // Keys to search in, e.g., ['name', 'email']
  },
  selectable: {
    type: Boolean,
    default: false
  },
  loading: {
    type: Boolean,
    default: false
  },
  emptyMessage: {
    type: String,
    default: 'No data found'
  }
});

const emit = defineEmits(['selection-change']);

// State
const searchQuery = ref('');
const sortKey = ref('');
const sortOrder = ref('asc'); // 'asc' or 'desc'
const currentPage = ref(1);
const selectedRows = ref([]);

// Computed
const totalColumns = computed(() => {
  let count = props.columns.length;
  if (props.selectable) count++;
  return count;
});

const filteredData = computed(() => {
  let result = [...props.data];

  // Search
  if (searchQuery.value && props.searchKeys.length) {
    const query = searchQuery.value.toLowerCase();
    result = result.filter(row => {
      return props.searchKeys.some(key => {
        const value = String(row[key] || '').toLowerCase();
        return value.includes(query);
      });
    });
  }

  // Sort
  if (sortKey.value) {
    result.sort((a, b) => {
      const aVal = a[sortKey.value];
      const bVal = b[sortKey.value];
      
      if (aVal === bVal) return 0;
      
      const comparison = aVal > bVal ? 1 : -1;
      return sortOrder.value === 'asc' ? comparison : -comparison;
    });
  }

  return result;
});

const totalPages = computed(() => Math.ceil(filteredData.value.length / props.perPage));

const startIndex = computed(() => (currentPage.value - 1) * props.perPage);
const endIndex = computed(() => startIndex.value + props.perPage);

const paginatedData = computed(() => {
  return filteredData.value.slice(startIndex.value, endIndex.value);
});

const visiblePages = computed(() => {
  const pages = [];
  const maxVisible = 5;
  let start = Math.max(1, currentPage.value - Math.floor(maxVisible / 2));
  let end = Math.min(totalPages.value, start + maxVisible - 1);

  if (end - start < maxVisible - 1) {
    start = Math.max(1, end - maxVisible + 1);
  }

  for (let i = start; i <= end; i++) {
    pages.push(i);
  }

  return pages;
});

const isAllSelected = computed(() => {
  return paginatedData.value.length && paginatedData.value.every(row => isSelected(row));
});

// Methods
function toggleSort(key) {
  if (sortKey.value === key) {
    sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortKey.value = key;
    sortOrder.value = 'asc';
  }
}

function goToPage(page) {
  if (page >= 1 && page <= totalPages.value) {
    currentPage.value = page;
  }
}

function isSelected(row) {
  return selectedRows.value.some(r => r[props.rowKey] === row[props.rowKey]);
}

function toggleSelect(row) {
  const index = selectedRows.value.findIndex(r => r[props.rowKey] === row[props.rowKey]);
  if (index > -1) {
    selectedRows.value.splice(index, 1);
  } else {
    selectedRows.value.push(row);
  }
  emit('selection-change', selectedRows.value);
}

function toggleSelectAll() {
  if (isAllSelected.value) {
    // Deselect all on current page
    paginatedData.value.forEach(row => {
      const index = selectedRows.value.findIndex(r => r[props.rowKey] === row[props.rowKey]);
      if (index > -1) {
        selectedRows.value.splice(index, 1);
      }
    });
  } else {
    // Select all on current page
    paginatedData.value.forEach(row => {
      if (!isSelected(row)) {
        selectedRows.value.push(row);
      }
    });
  }
  emit('selection-change', selectedRows.value);
}

// Reset page when filtered data changes
watch(filteredData, () => {
  currentPage.value = 1;
});
</script>

<style scoped>
/* Additional styles if needed */
</style>
