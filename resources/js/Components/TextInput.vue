<script setup>
import { onMounted, ref, computed } from 'vue';

const model = defineModel({
    type: String,
    required: true,
});

const props = defineProps({
    error: {
        type: String,
        default: ''
    },
    prefixIcon: {
        type: Boolean,
        default: false
    },
    suffixIcon: {
        type: Boolean,
        default: false
    }
});

const input = ref(null);
const isFocused = ref(false);

const inputClasses = computed(() => {
    const baseClasses = 'w-full px-4 py-2.5 rounded-lg border transition-all duration-200 focus:outline-none focus:ring-2 bg-white/50 backdrop-blur-sm';
    const normalClasses = 'border-gray-300 focus:border-primary-500 focus:ring-primary-500 focus:ring-opacity-20 hover:border-primary-400';
    const errorClasses = 'border-red-500 focus:border-red-500 focus:ring-red-500 focus:ring-opacity-20';
    const iconPadding = props.prefixIcon ? 'pl-10' : props.suffixIcon ? 'pr-10' : '';
    
    return `${baseClasses} ${props.error ? errorClasses : normalClasses} ${iconPadding}`;
});

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <div class="relative">
        <!-- Prefix Icon Slot -->
        <div v-if="$slots.prefix" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">
            <slot name="prefix" />
        </div>

        <input
            :class="inputClasses"
            v-model="model"
            ref="input"
            @focus="isFocused = true"
            @blur="isFocused = false"
        />

        <!-- Suffix Icon Slot -->
        <div v-if="$slots.suffix" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">
            <slot name="suffix" />
        </div>

        <!-- Error Message -->
        <p v-if="error" class="mt-1 text-sm text-red-600">
            {{ error }}
        </p>
    </div>
</template>

<style scoped>
input:hover {
    border-color: var(--gray-400);
}
</style>

