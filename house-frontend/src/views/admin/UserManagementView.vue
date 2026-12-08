<template>
  <div class="p-4 sm:p-6 lg:p-8 bg-slate-50 min-h-screen">
    <LoadingSkeleton v-if="isLoading" variant="table" :count="5" label="使用者管理載入中" class="mx-auto max-w-7xl" />
    <LoadError v-else-if="loadError" :message="loadError" @retry="fetchUsers" />
    <div v-else class="max-w-7xl mx-auto">
      <!-- Header -->
      <div
        class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6"
      >
        <div>
          <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">
            <i class="fas fa-users-cog mr-2 text-slate-500"></i>用戶管理
          </h1>
          <p class="mt-1 text-sm text-slate-600">
            管理、新增或編輯系統中的所有使用者。
          </p>
        </div>
        <router-link
          to="/admin/users/create"
          class="bg-teal-500 hover:bg-teal-600 text-white font-bold py-2 px-4 rounded-lg transition-colors shadow-sm hover:shadow-md flex items-center justify-center whitespace-nowrap"
        >
          <i class="fas fa-user-plus mr-2"></i>
          <span>新增用戶</span>
        </router-link>
      </div>

      <!-- User List Card -->
      <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
        <UserList
          :users="users"
          @edit-user="handleEditUser"
          @delete-user="handleDeleteUser"
        />
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import apiClient from '../../api';
import UserList from '../../components/UserList.vue';
import LoadingSkeleton from '../../components/common/LoadingSkeleton.vue';
import LoadError from '../../components/common/LoadError.vue';
import { useNotificationStore } from '../../stores/notification';

const users = ref([]);
const isLoading = ref(true);
const loadError = ref('');
const router = useRouter();
const notificationStore = useNotificationStore();

const fetchUsers = async () => {
  isLoading.value = true;
  loadError.value = '';
  try {
    const response = await apiClient.get('/admin/users');
    users.value = response.data;
  } catch (error) {
    console.error('Error fetching users:', error);
    loadError.value = '使用者列表載入失敗，請重新載入。';
    notificationStore.showToastMessage('載入用戶列表失敗！', 'error');
  } finally {
    isLoading.value = false;
  }
};

const handleEditUser = (userId) => {
  router.push(`/admin/users/edit/${userId}`);
};

const handleDeleteUser = async (userId) => {
  if (confirm('確定要刪除此用戶嗎？')) {
    try {
      await apiClient.delete(`/admin/users/${userId}`);
      fetchUsers(); // 重新載入列表
      notificationStore.showToastMessage('用戶已刪除！', 'success');
    } catch (error) {
      console.error('Error deleting user:', error);
      notificationStore.showToastMessage('刪除失敗！', 'error');
    }
  }
};

onMounted(() => {
  fetchUsers();
});
</script>

<style scoped>
/* UserManagementView styles */
</style>
