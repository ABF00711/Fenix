<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    class="btn"
    :class="[sizeClass, variantClass, { 'opacity-50 cursor-not-allowed': disabled || loading }]"
  >
    <!-- Loading Spinner -->
    <svg
      v-if="loading"
      class="spinner w-4 h-4"
      viewBox="0 0 24 24"
      fill="none"
    />
    
    <!-- Icon slot -->
    <span v-if="$slots.icon && !loading" class="flex-shrink-0">
      <slot name="icon" />
    </span>

    <!-- Default content -->
    <span>
      <slot />
    </span>
  </button>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  type: {
    type: String,
    default: 'submit'
  },
  variant: {
    type: String,
    default: 'gradient',
    validator: (value) => ['primary', 'gradient'].includes(value)
  },
  size: {
    type: String,
    default: 'md',
    validator: (value) => ['sm', 'md', 'lg', 'xl'].includes(value)
  },
  disabled: {
    type: Boolean,
    default: false
  },
  loading: {
    type: Boolean,
    default: false
  }
});

const variantClass = computed(() => {
  return props.variant === 'gradient' ? 'btn-gradient' : 'btn-primary';
});

const sizeClass = computed(() => {
  const sizes = {
    sm: 'px-3 py-1.5 text-xs',
    md: 'px-4 py-2 text-sm',
    lg: 'px-6 py-3 text-base',
    xl: 'px-8 py-4 text-lg'
  };
  return sizes[props.size];
});
</script>

<style scoped>
/* Button styles are defined in design-system.css */
</style>

