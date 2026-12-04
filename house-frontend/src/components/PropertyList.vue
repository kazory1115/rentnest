<template>
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <PropertyCard
      v-for="property in properties"
      :key="property.id"
      :property="property"
      :show-category-tag="showCategoryTag"
      @favorite-toggled="handleFavoriteToggled"
    />
  </div>
</template>

<script setup>
import { defineProps, defineEmits } from 'vue';
import PropertyCard from './PropertyCard.vue';

const props = defineProps({
  properties: {
    type: Array,
    required: true,
  },
  showCategoryTag: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['favorite-toggled']);

const handleFavoriteToggled = (propertyId) => {
  emit('favorite-toggled', propertyId);
};
</script>

<style scoped>
/* PropertyList styles */
</style>
