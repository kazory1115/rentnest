<template>
  <div>
    <h4 class="text-md font-semibold text-gray-800 mb-3 flex items-center">
      <i :class="[icon, 'mr-3 text-gray-500']"></i>
      {{ title }}
    </h4>
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
      <label v-for="item in items" :key="item.id" class="cursor-pointer">
        <input
          type="checkbox"
          :value="item.id"
          :checked="modelValue.includes(item.id)"
          @change="handleChange"
          class="hidden"
        />
        <div
          class="px-3 py-2 text-center bg-white border rounded-lg text-sm font-medium transition-all duration-200 h-full flex items-center justify-center"
          :class="
            modelValue.includes(item.id)
              ? 'bg-teal-100 text-teal-800 border-teal-300 ring-2 ring-teal-200'
              : 'text-gray-700 hover:bg-gray-100 border-gray-300'
          "
        >
          {{ item.name }}
        </div>
      </label>
    </div>
  </div>
</template>

<script setup>
import { defineProps, defineEmits } from 'vue';

const props = defineProps({
  title: {
    type: String,
    required: true,
  },
  icon: {
    type: String,
    required: true,
  },
  items: {
    type: Array,
    required: true,
  },
  modelValue: {
    type: Array,
    required: true,
  },
});

const emit = defineEmits(['update:modelValue']);

const handleChange = (event) => {
  const { value, checked } = event.target;
  const numericValue = parseInt(value, 10);
  let newValue = [...props.modelValue];

  if (checked) {
    if (!newValue.includes(numericValue)) {
      newValue.push(numericValue);
    }
  } else {
    newValue = newValue.filter((item) => item !== numericValue);
  }

  emit('update:modelValue', newValue);
};
</script>

<style scoped>
/* Styles are handled by Tailwind CSS classes in the template */
</style>
