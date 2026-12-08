<template>
  <div class="bg-slate-50 min-h-screen">
    <div class="container mx-auto px-4 md:px-6 py-8">
      <!-- Header -->
      <div class="mb-8">
        <h1
          class="text-4xl md:text-4xl font-bold text-slate-800 tracking-tight flex items-center"
        >
          <i class="fas fa-heart mr-2 text-red-300"></i>我的收藏
        </h1>
        <p class="mt-1 text-sm text-slate-600">
          您所收藏的物件列表，隨時回來看看！
        </p>
      </div>

      <LoadingSkeleton v-if="isLoading" variant="cards" label="收藏物件載入中" />
      <LoadError v-else-if="loadError" :message="loadError" @retry="fetchMyFavorites" />

      <div
        v-else-if="favoriteProperties.length === 0"
        class="text-center text-slate-500 py-16 bg-white rounded-2xl shadow-sm"
      >
        <div class="mb-4">
          <i class="fas fa-folder-open text-5xl text-slate-400"></i>
        </div>
        <h3 class="text-xl font-semibold text-slate-700">您的收藏夾是空的</h3>
        <p class="text-sm text-slate-500 mt-2">還沒有找到喜歡的物件嗎？</p>
        <router-link
          to="/"
          class="mt-4 inline-block px-6 py-2.5 bg-teal-500 text-white font-medium text-sm leading-tight uppercase rounded-full shadow-md hover:bg-teal-600 hover:shadow-lg focus:bg-teal-600 focus:shadow-lg focus:outline-none focus:ring-0 active:bg-teal-700 active:shadow-lg transition duration-150 ease-in-out"
          >去逛逛吧！</router-link
        >
      </div>

      <PropertyList
        v-else
        :properties="favoriteProperties"
        @favorite-toggled="handleFavoriteToggled"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import apiClient from '../../api';
import PropertyList from '../../components/PropertyList.vue';
import LoadingSkeleton from '../../components/common/LoadingSkeleton.vue';
import LoadError from '../../components/common/LoadError.vue';
import { useNotificationStore } from '../../stores/notification';

const favoriteProperties = ref([]);
const isLoading = ref(true);
const loadError = ref('');
const notificationStore = useNotificationStore();

const fetchMyFavorites = async () => {
  isLoading.value = true;
  loadError.value = '';
  try {
    const response = await apiClient.get('/my-favorites');
    favoriteProperties.value = response.data.data;
  } catch (error) {
    console.error('無法獲取收藏列表:', error);
    loadError.value = '收藏物件載入失敗，請重新載入。';
    notificationStore.showToastMessage('載入收藏列表失敗！', 'error');
  } finally {
    isLoading.value = false;
  }
};

const handleFavoriteToggled = (propertyId) => {
  console.log('MyFavoritesView: Received favorite-toggled for ID:', propertyId);
  // 從 favoriteProperties 列表中移除已取消收藏的物件
  favoriteProperties.value = favoriteProperties.value.filter(
    (p) => p.id !== propertyId
  );
};

onMounted(() => {
  fetchMyFavorites();
});
</script>

<style scoped>
/* MyFavoritesView styles */
</style>
