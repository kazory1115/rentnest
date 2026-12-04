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
          class="w-full h-64 md:h-96 bg-cover bg-center"
          :style="{ backgroundImage: `url(${slide.image})` }"
        >
          <div class="w-full h-full flex flex-col justify-center items-center bg-black bg-opacity-50 text-white p-4">
            <h2 class="text-2xl md:text-4xl font-bold mb-2 text-center">{{ slide.title }}</h2>
            <p class="text-md md:text-lg text-center">{{ slide.subtitle }}</p>
          </div>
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
    image: 'https://images.unsplash.com/photo-1568605114967-8130f3a36994?q=80&w=2070&auto=format&fit=crop',
    title: '探索適合你的租屋選擇',
    subtitle: '依地點、預算與生活需求篩選物件，找到理想空間',
  },
  {
    image: 'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?q=80&w=1974&auto=format&fit=crop',
    title: '收藏喜歡的房源',
    subtitle: '登入後建立收藏清單，隨時回來查看物件詳情',
  },
  {
    image: 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?q=80&w=2070&auto=format&fit=crop',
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
