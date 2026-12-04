<template>
  <div class="min-h-screen bg-gray-100 font-sans antialiased flex flex-col">
    <Header />
    <main class="flex-grow">
      <router-view />
    </main>
    <Footer />
  </div>
</template>

<script setup>
import { onMounted } from 'vue';
import { useAuthStore } from './stores/auth';
import Header from './components/Header.vue';
import Footer from './components/Footer.vue';

// 在應用程式根元件掛載時，執行 auth store 的初始化 action
// 這會檢查 token 並獲取用戶資訊，確保狀態在渲染任何頁面前都已就緒
onMounted(() => {
  const authStore = useAuthStore();
  authStore.initializeAuth();
});
</script>

<style scoped>
/* No specific styles needed as Tailwind handles most styling */
</style>