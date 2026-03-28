<template>
  <div 
    class="card"
    :class="[variantClass, interactiveClass]"
    @click="handleClick"
  >
    <!-- Header Slot -->
    <div v-if="$slots.header" class="card-header mb-4">
      <slot name="header" />
    </div>

    <!-- Default Content -->
    <div class="card-body">
      <slot />
    </div>

    <!-- Footer Slot -->
    <div v-if="$slots.footer" class="card-footer mt-4 pt-4 border-t border-gray-200">
      <slot name="footer" />
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  variant: {
    type: String,
    default: 'default',
    validator: (value) => ['default', 'elevated', 'bordered', 'glass'].includes(value)
  },
  interactive: {
    type: Boolean,
    default: false
  }
});

const emit = defineEmits(['click']);

const variantClass = computed(() => {
  const classes = {
    default: '',
    elevated: 'card-elevated',
    bordered: 'card-bordered',
    glass: 'glass-card'
  };
  return classes[props.variant] || '';
});

const interactiveClass = computed(() => {
  return props.interactive ? 'card-interactive' : '';
});

const handleClick = (event) => {
  if (props.interactive) {
    emit('click', event);
  }
};
</script>

<style scoped>
/* Card styles are defined in design-system.css */
.card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}
</style>
