<template>
  <div class="rn-container py-4">
    <h1 class="text-3xl font-bold mb-4">
      <i class="fas fa-user-edit mr-2"></i
      >{{ $route.params.id ? '編輯用戶' : '新增用戶' }}
    </h1>
    <UserForm />
  </div>
</template>

<script setup>
import { onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import UserForm from '../../components/UserForm.vue';

const router = useRouter();
const authStore = useAuthStore();

onMounted(() => {
  // 在組件掛載時檢查用戶角色，如果不是管理員則導向首頁
  if (!authStore.isAdmin) {
    router.push('/');
  }
});
</script>

<style scoped>
/* UserFormView styles */
</style>
