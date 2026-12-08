<template>
  <div class="relative w-full shadow-lg">
    <swiper
      :modules="[Navigation, Pagination, Autoplay, A11y]"
      :slides-per-view="1"
      :space-between="0"
      navigation
      :pagination="{ clickable: true }"
      :autoplay="{ delay: 5000, disableOnInteraction: false }"
      loop
    >
      <swiper-slide v-for="(slide, index) in slides" :key="index">
        <div
          class="relative w-full h-64 md:h-96 overflow-hidden"
        >
          <img :src="slide.image" :srcset="slide.srcset" sizes="100vw" :alt="slide.alt" width="1920" height="640" :loading="index === 0 ? 'eager' : 'lazy'" :fetchpriority="index === 0 ? 'high' : 'auto'" decoding="async" class="absolute inset-0 h-full w-full object-cover" :class="slide.imagePosition || 'object-center'" />
          <div class="relative w-full h-full flex flex-col justify-center items-center bg-gradient-to-r from-slate-950/65 via-slate-950/40 to-slate-950/55 text-white p-4">
            <h2 class="text-2xl md:text-4xl font-bold mb-2 text-center">{{ slide.title }}</h2>
            <p class="text-md md:text-lg text-center">{{ slide.subtitle }}</p>
          </div>
          <span class="absolute bottom-3 right-4 rounded-full bg-black/30 px-3 py-1 text-xs text-white/80">情境示意</span>
        </div>
      </swiper-slide>
    </swiper>
  </div>
</template>

<script setup>
import { ref } from 'vue';
// 從 swiper/vue 引入 Swiper 元件
import { Swiper, SwiperSlide } from 'swiper/vue';
// 引入 Swiper 需要的模組
import { Navigation, Pagination, Autoplay, A11y } from 'swiper/modules';

// 引入 Swiper 的核心樣式
import 'swiper/css';
// 引入導航、分頁和自動播放的樣式
import 'swiper/css/navigation';
import 'swiper/css/pagination';
import 'swiper/css/autoplay';

const slides = ref([
  {
    image: '/brand/hero-explore-1920.webp',
    srcset: '/brand/hero-explore-960.webp 960w, /brand/hero-explore-1920.webp 1920w',
    alt: '城市公寓客廳與窗外綠意，AI 生成的租屋生活情境示意',
    title: '探索適合你的租屋選擇',
    subtitle: '依地點、預算與生活需求篩選物件，找到理想空間',
  },
  {
    image: '/brand/hero-favorites-1920.webp',
    srcset: '/brand/hero-favorites-960.webp 960w, /brand/hero-favorites-1920.webp 1920w',
    alt: '窗邊閱讀角落與植栽陽台，AI 生成的居家生活情境示意',
    imagePosition: 'object-[25%_center] md:object-center',
    title: '收藏喜歡的房源',
    subtitle: '登入後建立收藏清單，隨時回來查看物件詳情',
  },
  {
    image: '/brand/hero-listing-1920.webp',
    srcset: '/brand/hero-listing-960.webp 960w, /brand/hero-listing-1920.webp 1920w',
    alt: '備妥鑰匙的公寓玄關，AI 生成的物件刊登情境示意',
    imagePosition: 'object-left md:object-center',
    title: '刊登與管理你的物件',
    subtitle: '屋主可編輯物件資訊、上傳照片，集中管理刊登內容',
  },
]);
</script>

<style>
/* 覆寫 Swiper 導航按鈕的預設樣式，使其更符合專案風格 */
.swiper-button-next,
.swiper-button-prev {
  color: white !important; /* 將按鈕顏色設為白色 */
  background-color: rgba(0, 0, 0, 0.5); /* 半透明黑色背景 */
  border-radius: 50%; /* 圓形按鈕 */
  width: 40px !important;
  height: 40px !important;
}

.swiper-button-next::after,
.swiper-button-prev::after {
  font-size: 18px !important; /* 調整箭頭圖示的大小 */
  font-weight: bold;
}

/* 覆寫 Swiper 分頁圓點的樣式 */
.swiper-pagination-bullet {
  background-color: rgba(255, 255, 255, 0.8) !important; /* 分頁圓點顏色 */
}

.swiper-pagination-bullet-active {
  background-color: white !important; /* 當前分頁圓點的顏色 */
}
</style>
