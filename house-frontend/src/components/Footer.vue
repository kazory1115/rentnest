<template>
  <footer class="bg-[#241735] text-white py-8 text-center">
    <div class="container mx-auto px-4 space-y-3">
      <router-link to="/" class="inline-flex items-center justify-center" aria-label="RentNest 首頁"><BrandLogo inverse :size="38" /></router-link>
      <p class="text-sm font-medium">租屋探索與刊登平台</p>
      <p class="text-xs text-slate-300">個人全端作品 · 展示資料為虛構，非實際房源或交易服務</p>
    </div>
  </footer>
</template>

<script setup>
import BrandLogo from './common/BrandLogo.vue';
</script>

<style scoped>
/* 可加一些自訂樣式 */
</style>
