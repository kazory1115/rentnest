<template>
  <div class="rn-interactive mb-8">
    <ImageGallery v-if="galleryImages.length" :images="galleryImages" />
    <div
      v-else
      class="rn-empty aspect-video rounded-2xl flex flex-col gap-3 items-center justify-center"
    >
      <i class="fas fa-image text-5xl text-slate-400"></i>
      <p class="text-slate-500">尚未提供照片</p>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import ImageGallery from './ImageGallery.vue';
import { useImageUrl } from '../composables/useImageUrl';

const props = defineProps({ images: { type: Array, default: () => [] } });
const { getFullImageUrl } = useImageUrl();
const galleryImages = computed(() =>
  (props.images ?? []).map((image) => ({
    ...image,
    image_path: getFullImageUrl(image.image_path),
  }))
);
</script>
