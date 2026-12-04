<template>
  <div
    class="relative w-full overflow-hidden rounded-2xl shadow-lg border border-slate-200/60"
  >
    <!-- Swiper Carousel -->
    <swiper
      :modules="[Navigation, Pagination, A11y]"
      :slides-per-view="1"
      :space-between="0"
      navigation
      :pagination="{ clickable: true }"
      loop
      class="cursor-pointer"
    >
      <swiper-slide
        v-for="(image, index) in images"
        :key="image.id"
        @click="openLightbox(index)"
      >
        <img
          :src="image.image_path"
          alt="Property Image"
          class="w-full flex-shrink-0 object-cover aspect-[16/9] bg-slate-100"
        />
      </swiper-slide>
    </swiper>

    <!-- Lightbox Overlay -->
    <transition name="fade">
      <div
        v-if="isLightboxOpen"
        @click.self="closeLightbox"
        class="fixed inset-0 bg-black/80 z-50 flex items-center justify-center p-4"
      >
        

        <!-- Main Image Container -->
        <div
          @click.stop
          class="relative flex items-center justify-center"
        >
          <img
            :src="images[selectedIndex].image_path"
            alt="Lightbox Image"
            class="max-w-full max-h-full object-contain select-none"
            @click.stop=""
          />
        </div>

        <!-- Prev/Next Buttons -->
        <button
          @click.stop="prevImage"
          class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-800 text-2xl p-4 bg-white/30 rounded-full hover:bg-white/50 transition-colors shadow-md w-14 h-14 flex items-center justify-center"
        >
          <i class="fas fa-chevron-left"></i>
        </button>
        <button
          @click.stop="nextImage"
          class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-800 text-2xl p-4 bg-white/30 rounded-full hover:bg-white/50 transition-colors shadow-md w-14 h-14 flex items-center justify-center"
        >
          <i class="fas fa-chevron-right"></i>
        </button>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { ref, onUnmounted, defineProps, onMounted } from 'vue';
import { Swiper, SwiperSlide } from 'swiper/vue';
import { Navigation, Pagination, A11y } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';

const props = defineProps({
  images: { type: Array, required: true, default: () => [] },
});

const isLightboxOpen = ref(false);
const selectedIndex = ref(0);

const openLightbox = (index) => {
  selectedIndex.value = index;
  isLightboxOpen.value = true;
  document.body.style.overflow = 'hidden'; // Prevent scrolling
};

const closeLightbox = () => {
  isLightboxOpen.value = false;
  document.body.style.overflow = ''; // Restore scrolling
};

const nextImage = () => {
  selectedIndex.value = (selectedIndex.value + 1) % props.images.length;
};

const prevImage = () => {
  selectedIndex.value =
    (selectedIndex.value - 1 + props.images.length) % props.images.length;
};

const handleKeydown = (e) => {
  if (!isLightboxOpen.value) return;
  if (e.key === 'Escape') closeLightbox();
  if (e.key === 'ArrowRight') nextImage();
  if (e.key === 'ArrowLeft') prevImage();
};

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown);
  document.body.style.overflow = ''; // Ensure scrolling is restored if component is unmounted while lightbox is open
});

onMounted(() => {
  window.addEventListener('keydown', handleKeydown);
});
</script>

<style>
/* Unscoped styles to override Swiper defaults */
.swiper-button-next,
.swiper-button-prev {
  color: white !important;
  background-color: rgba(0, 0, 0, 0.3);
  border-radius: 50%;
  width: 44px !important;
  height: 44px !important;
  transition: background-color 0.2s ease;
}

.swiper-button-next:hover,
.swiper-button-prev:hover {
  background-color: rgba(0, 0, 0, 0.5);
}

.swiper-button-next::after,
.swiper-button-prev::after {
  font-size: 18px !important;
  font-weight: bold;
}

.swiper-pagination-bullet {
  background-color: rgba(255, 255, 255, 0.7) !important;
  width: 8px !important;
  height: 8px !important;
  transition: background-color 0.2s ease;
}

.swiper-pagination-bullet-active {
  background-color: white !important;
  transform: scale(1.2);
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
