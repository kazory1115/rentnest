<template>
  <div class="rn-surface rn-interactive rounded-xl p-4 shadow-sm sm:p-6">
    <h3 class="text-xl font-semibold text-gray-900 mb-6 flex items-center">
      <i class="fas fa-images mr-3 text-[var(--color-primary)]"></i>
      房屋照片
      <span class="text-sm text-gray-500 ml-2">(第一張將作為封面)</span>
    </h3>
    <div>
      <div
        v-if="images.length > 0"
        class="relative w-full overflow-hidden rounded-lg shadow-inner bg-gray-100 p-4"
      >
        <swiper
          :modules="[Navigation, Pagination, A11y]"
          :slides-per-view="1"
          :space-between="10"
          navigation
          :pagination="{ clickable: true }"
          loop
          @swiper="setSwiper"
        >
          <swiper-slide
            v-for="(image, index) in images"
            :key="image.id || index"
          >
            <div class="relative aspect-video">
              <img
                :src="image.source"
                alt="Property Image"
                class="w-full h-full object-cover rounded-md"
              />
              <button
                type="button"
                @click="$emit('remove', index)"
                class="absolute top-2 right-2 bg-red-500/80 text-white rounded-full w-6 h-6 flex items-center justify-center text-sm leading-none z-10 backdrop-blur-sm hover:bg-red-600 transition-colors"
              >
                <i class="fas fa-times"></i>
              </button>
            </div>
          </swiper-slide>
        </swiper>
      </div>
      <div class="mt-4 text-center">
        <label for="images" class="rn-secondary rn-file-trigger cursor-pointer">
          <i class="fas fa-upload mr-2"></i>
          {{ images.length > 0 ? '新增更多圖片' : '選擇圖片' }}
        </label>
        <input
          type="file"
          id="images"
          @change="selectImages"
          multiple
          accept=".jpg,.jpeg,.png,.gif,.bmp,.webp,.heic,.heif,.tif,.tiff"
          class="sr-only"
        />
        <p class="text-xs text-gray-500 mt-2">
          最多可上傳 5 張圖片，每張不可超過 5MB。
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { watch } from 'vue';
import { Swiper, SwiperSlide } from 'swiper/vue';
import { Navigation, Pagination, A11y } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';

const props = defineProps({ images: { type: Array, required: true } });
const emit = defineEmits(['select', 'remove']);
let swiperInstance;

function setSwiper(instance) {
  swiperInstance = instance;
}

function selectImages({ target }) {
  emit('select', Array.from(target.files));
  target.value = '';
}

watch(
  () => props.images.length,
  (length, previousLength) => {
    if (!swiperInstance || !length) return;
    swiperInstance.update();
    swiperInstance.slideTo(
      length > previousLength
        ? length - 1
        : Math.min(swiperInstance.realIndex, length - 1)
    );
  },
  { flush: 'post' }
);
</script>
<style scoped>
.rn-file-trigger:has(+ input:focus-visible) {
  outline: 2px solid var(--color-focus);
  outline-offset: 3px;
}
/* Swiper button overrides */
:deep(.swiper-button-next),
:deep(.swiper-button-prev) {
  color: white !important;
  background-color: rgba(0, 0, 0, 0.4);
  border-radius: 50%;
  width: 40px !important;
  height: 40px !important;
  transition: background-color 0.2s;
}
:deep(.swiper-button-next:hover),
:deep(.swiper-button-prev:hover) {
  background-color: rgba(0, 0, 0, 0.6);
}

:deep(.swiper-button-next::after),
:deep(.swiper-button-prev::after) {
  font-size: 16px !important;
  font-weight: bold;
}

/* Swiper pagination overrides */
:deep(.swiper-pagination-bullet) {
  background-color: rgba(255, 255, 255, 0.7) !important;
  opacity: 1;
}

:deep(.swiper-pagination-bullet-active) {
  background-color: white !important;
}
</style>
