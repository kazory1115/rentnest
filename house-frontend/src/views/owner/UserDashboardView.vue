<template>
  <div class="p-4 sm:p-6 lg:p-8 bg-slate-50 min-h-screen">
    <LoadingSkeleton v-if="isLoading" variant="table" :count="5" label="我的物件載入中" class="mx-auto max-w-7xl" />
    <LoadError v-else-if="loadError" :message="loadError" @retry="fetchMyProperties(pagination.currentPage)" />
    <div v-else class="max-w-7xl mx-auto">
      <!-- Header -->
      <div
        class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6"
      >
        <div>
          <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">
            <i class="fas fa-user-circle mr-2 text-slate-500"></i>我的儀表板
          </h1>
          <p class="mt-1 text-sm text-slate-600">
            管理您發布的租屋、買賣、頂讓物件。
          </p>
        </div>
        <router-link
          to="/my-properties/create"
          class="bg-teal-500 hover:bg-teal-600 text-white font-bold py-2 px-4 rounded-lg transition-colors shadow-sm hover:shadow-md flex items-center justify-center whitespace-nowrap"
        >
          <i class="fas fa-plus-circle mr-2"></i>
          <span>新增物件</span>
        </router-link>
      </div>

      <!-- Property List Card -->
      <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
        <MyPropertyList
          :properties="myProperties"
          @delete-property="handleDeleteProperty"
        />
      </div>

      <!-- Pagination -->
      <div class="mt-6">
        <Pagination
          v-if="pagination.lastPage > 1"
          :currentPage="pagination.currentPage"
          :lastPage="pagination.lastPage"
          @goToPage="handleGoToPage"
        />
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import apiClient from '../../api';
import MyPropertyList from '../../components/MyPropertyList.vue';
import LoadingSkeleton from '../../components/common/LoadingSkeleton.vue';
import LoadError from '../../components/common/LoadError.vue';
import Pagination from '../../components/Pagination.vue'; // 引入 Pagination 組件
import { useNotificationStore } from '../../stores/notification';

const myProperties = ref([]);
const isLoading = ref(true);
const loadError = ref('');
const pagination = ref({
  currentPage: 1,
  lastPage: 1,
});

const notificationStore = useNotificationStore();
const authStore = useAuthStore();
const router = useRouter();

const fetchMyProperties = async (page = 1) => {
  isLoading.value = true;
  loadError.value = '';
  try {
    // 假設後端有一個 /api/my-properties 路由，會回傳當前認證用戶的物件
    const response = await apiClient.get(`/my-properties?page=${page}`);
    myProperties.value = response.data.data; // 假設回傳的資料結構
    pagination.value.currentPage = response.data.current_page;
    pagination.value.lastPage = response.data.last_page;
  } catch (error) {
    console.error('Error fetching my properties:', error);
    loadError.value = '我的物件載入失敗，請重新載入。';
    notificationStore.showToastMessage('載入我的物件失敗！', 'error');
  } finally {
    isLoading.value = false;
  }
};

const handleGoToPage = (page) => {
  fetchMyProperties(page);
};

const handleDeleteProperty = async (propertyId) => {
  if (confirm('確定要刪除此物件嗎？')) {
    try {
      await apiClient.delete(`/properties/${propertyId}`);
      fetchMyProperties(pagination.value.currentPage); // 重新載入當前頁面
      notificationStore.showToastMessage('物件已刪除！', 'success');
    } catch (error) {
      console.error('Error deleting property:', error);
      notificationStore.showToastMessage('刪除失敗！', 'error');
    }
  }
};

onMounted(() => {
  // 在組件掛載時檢查用戶角色，如果不是屋主則導向首頁
  if (!authStore.user || (authStore.user.role !== 'owner' && !authStore.isAdmin)) {
    isLoading.value = false;
    router.push('/');
    return;
  }
  fetchMyProperties();
});
</script>

<style scoped>
/* UserDashboardView styles */
</style>
