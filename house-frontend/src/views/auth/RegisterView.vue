<template>
  <div class="rn-page rn-interactive flex min-h-screen items-center py-8">
    <div class="rn-container">
      <div class="rn-surface mx-auto max-w-md rounded-2xl p-6 shadow-sm sm:p-8">
        <router-link
          to="/"
          class="mb-7 flex justify-center"
          aria-label="RentNest 首頁"
          ><BrandLogo :size="36"
        /></router-link>
        <h1 class="text-2xl font-bold mb-6 text-center">
          <i class="fas fa-user-plus mr-2" aria-hidden="true"></i>會員註冊
        </h1>
        <form @submit.prevent="handleRegister">
          <div class="mb-6">
            <label class="block text-gray-700 text-sm font-bold mb-2"
              >您的身份:</label
            >
            <div class="flex flex-wrap gap-2">
              <button
                type="button"
                :class="{ 'rn-selected': role === 'seeker' }"
                :aria-pressed="role === 'seeker'"
                @click="role = 'seeker'"
                class="rn-secondary flex-1"
              >
                房客 (尋找物件)
              </button>
              <button
                type="button"
                :class="{ 'rn-selected': role === 'owner' }"
                :aria-pressed="role === 'owner'"
                @click="role = 'owner'"
                class="rn-secondary flex-1"
              >
                屋主 (發布物件)
              </button>
            </div>
          </div>
          <div class="mb-4">
            <label for="name" class="block text-gray-700 text-sm font-bold mb-2"
              >姓名:</label
            >
            <input
              type="text"
              id="name"
              v-model="name"
              class="rn-input"
              required
            />
          </div>
          <div class="mb-4">
            <label
              for="email"
              class="block text-gray-700 text-sm font-bold mb-2"
              >Email:</label
            >
            <input
              type="email"
              id="email"
              v-model="email"
              class="rn-input"
              required
            />
          </div>
          <div class="mb-4">
            <label
              for="password"
              class="block text-gray-700 text-sm font-bold mb-2"
              >密碼:</label
            >
            <input
              type="password"
              id="password"
              v-model="password"
              class="rn-input"
              required
            />
          </div>
          <div class="mb-6">
            <label
              for="password_confirmation"
              class="block text-gray-700 text-sm font-bold mb-2"
              >確認密碼:</label
            >
            <input
              type="password"
              id="password_confirmation"
              v-model="password_confirmation"
              class="rn-input"
              required
            />
          </div>
          <div class="flex flex-wrap items-center justify-between gap-4">
            <button type="submit" class="rn-primary" :disabled="isSubmitting">
              <i class="fas fa-user-plus mr-2" aria-hidden="true"></i>註冊
            </button>
            <router-link
              to="/login"
              class="rn-link inline-block align-baseline text-sm font-bold"
            >
              <i class="fas fa-sign-in-alt mr-1" aria-hidden="true"></i
              >已有帳號？登入
            </router-link>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import { useNotificationStore } from '../../stores/notification';
import BrandLogo from '../../components/common/BrandLogo.vue';

const name = ref('');
const email = ref('');
const password = ref('');
const password_confirmation = ref('');
const role = ref('seeker'); // 預設為房客
const router = useRouter();
const authStore = useAuthStore();
const notificationStore = useNotificationStore();

const isSubmitting = ref(false);
const handleRegister = async () => {
  if (isSubmitting.value) return;
  isSubmitting.value = true;
  try {
    await authStore.register(
      name.value,
      email.value,
      password.value,
      password_confirmation.value,
      role.value
    );
    notificationStore.showToastMessage('註冊成功，已登入', 'success');
    await router.replace(authStore.user.role === 'owner' ? '/dashboard' : '/');
  } catch (error) {
    notificationStore.showToastMessage(
      typeof error === 'string' ? error : error?.message || '註冊失敗',
      'error'
    );
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<style scoped>
/* RegisterView styles */
</style>
