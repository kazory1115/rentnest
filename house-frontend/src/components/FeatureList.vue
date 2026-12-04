<template>
  <div v-if="items && items.length > 0" class="bg-white/80 backdrop-blur-sm border border-slate-200/80 rounded-2xl shadow-sm">
    <div class="flex items-center p-4 border-b border-slate-200/80 text-slate-500">
      <i :class="icon" class="mr-2"></i>
      <h3 class="text-lg font-semibold text-slate-700">{{ title }}</h3>
    </div>
    <div class="p-4 sm:p-6">
      <div class="flex flex-wrap gap-2">
        <span 
          v-for="item in items" 
          :key="item.id" 
          class="bg-slate-100 text-slate-700 text-sm font-medium px-3 py-1.5 rounded-full border border-slate-200/80"
        >
          {{ item.name }}
        </span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { defineProps } from 'vue';

defineProps({
  title: { type: String, required: true },
  icon: { type: String, required: true },
  items: { type: Array, default: () => [] },
});
</script>

<style scoped>
/* All styles are handled by Tailwind utility classes in the template. */
</style>
