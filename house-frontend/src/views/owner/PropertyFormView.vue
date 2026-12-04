<template>
  <div class="bg-slate-50 min-h-screen">
    <div class="container mx-auto p-4 sm:p-6 lg:p-8">
      <!-- Use a larger max-width to reduce side margins -->
      <div class="max-w-7xl mx-auto">
        <!-- Header (left-aligned, consistent with other pages) -->
        <div class="mb-6 md:mb-8">
          <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">
            <!-- Gray icon -->
            <i class="fas fa-home mr-2 text-slate-500"></i>
            {{ $route.params.id ? '編輯物件' : '刊登新物件' }}
          </h1>
          <p class="mt-2 text-sm text-slate-600">
            請填寫以下表單，提供您物件的詳細資訊。
          </p>
        </div>

        <!-- Property Form Card -->
        <div class="bg-white rounded-2xl shadow-lg p-4 sm:p-6 lg:p-8">
          <PropertyForm :key="formKey" @updated="handleUpdate" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import PropertyForm from '../../components/PropertyForm.vue';
import { useNotificationStore } from '../../stores/notification';

const notificationStore = useNotificationStore();
const formKey = ref(0);
const router = useRouter();
const authStore = useAuthStore();

const handleUpdate = () => {
  formKey.value++;
  notificationStore.showToastMessage('物件更新成功！', 'success');
};

onMounted(() => {
  // 在組件掛載時檢查用戶角色，如果不是屋主或管理員則導向首頁
  if (
    !authStore.user ||
    (authStore.user.role !== 'owner' && !authStore.isAdmin)
  ) {
    router.push('/');
  }
});
</script>

<style scoped>
/* PropertyFormView styles */
</style>
