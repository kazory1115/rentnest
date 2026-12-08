<template>
  <div class="p-4 sm:p-6 lg:p-8 bg-slate-50 min-h-screen">
    <LoadingSkeleton v-if="isLoading" variant="table" :count="5" label="物件管理載入中" class="mx-auto max-w-7xl" />
    <LoadError v-else-if="loadError" :message="loadError" @retry="fetchAllProperties(pagination.currentPage)" />
    <div v-else class="max-w-7xl mx-auto">
      <!-- Header -->
      <div
        class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6"
      >
        <div>
          <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">
            <i class="fas fa-tasks mr-2 text-slate-500"></i>物件管理
          </h1>
          <p class="mt-1 text-sm text-slate-600">
            管理所有租屋、買賣、頂讓物件。
          </p>
        </div>
        <router-link
          to="/admin/properties/create"
          class="bg-teal-500 hover:bg-teal-600 text-white font-bold py-2 px-4 rounded-lg transition-colors shadow-sm hover:shadow-md flex items-center justify-center whitespace-nowrap"
        >
          <i class="fas fa-plus-circle mr-2"></i>
          <span>新增物件</span>
        </router-link>
      </div>

      <!-- Property List Card -->
      <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
        <AdminPropertyList
          :properties="allProperties"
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
import apiClient from '../../api';
import AdminPropertyList from '../../components/AdminPropertyList.vue';
import LoadingSkeleton from '../../components/common/LoadingSkeleton.vue';
import LoadError from '../../components/common/LoadError.vue';
import Pagination from '../../components/Pagination.vue'; // 引入 Pagination 組件
import { useNotificationStore } from '../../stores/notification';

const allProperties = ref([]);
const isLoading = ref(true);
const loadError = ref('');
const pagination = ref({
  currentPage: 1,
  lastPage: 1,
});

const notificationStore = useNotificationStore();

const fetchAllProperties = async (page = 1) => {
  isLoading.value = true;
  loadError.value = '';
  try {
    const response = await apiClient.get(`/properties?page=${page}`);
    allProperties.value = response.data.data;
    pagination.value.currentPage = response.data.current_page;
    pagination.value.lastPage = response.data.last_page;
  } catch (error) {
    console.error('Error fetching all properties:', error);
    loadError.value = '物件列表載入失敗，請重新載入。';
    notificationStore.showToastMessage('載入物件列表失敗！', 'error');
  } finally {
    isLoading.value = false;
  }
};

const handleGoToPage = (page) => {
  fetchAllProperties(page);
};

const handleDeleteProperty = async (propertyId) => {
  if (confirm('確定要刪除此物件嗎？')) {
    try {
      await apiClient.delete(`/properties/${propertyId}`);
      fetchAllProperties(pagination.value.currentPage); // 重新載入當前頁面
      notificationStore.showToastMessage('物件已刪除！', 'success');
    } catch (error) {
      console.error('Error deleting property:', error);
      notificationStore.showToastMessage('刪除失敗！', 'error');
    }
  }
};

onMounted(() => {
  fetchAllProperties();
});
</script>

<style scoped>
/* DashboardView styles */
</style>
