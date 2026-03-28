<template>
  <span 
    class="badge"
    :class="variantClass"
  >
    <slot name="icon" />
    <span>{{ text }}</span>
  </span>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  text: {
    type: String,
    required: true
  },
  variant: {
    type: String,
    default: 'info',
    validator: (value) => ['success', 'warning', 'error', 'info', 'purple'].includes(value)
  }
});

const variantClass = computed(() => {
  return `badge-${props.variant}`;
});
</script>

<style scoped>
/* Badge styles are defined in design-system.css */
</style>
