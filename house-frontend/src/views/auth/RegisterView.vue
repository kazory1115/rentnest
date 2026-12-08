<template>
  <div class="flex items-center justify-center min-h-screen bg-gray-100">
    <div class="p-8 px-10 bg-white rounded-lg shadow-md w-full max-w-md">
      <router-link to="/" class="mb-7 flex justify-center" aria-label="RentNest 首頁"><BrandLogo :size="36" /></router-link>
      <h1 class="text-2xl font-bold mb-6 text-center">
        <i class="fas fa-user-plus mr-2"></i>會員註冊
      </h1>
      <form @submit.prevent="handleRegister">
        <div class="mb-6">
          <label class="block text-gray-700 text-sm font-bold mb-2"
            >您的身份:</label
          >
          <div class="flex rounded-lg border border-teal-400 overflow-hidden">
            <button
              type="button"
              :class="{
                'bg-teal-400 text-white': role === 'seeker',
                'bg-white text-teal-600': role !== 'seeker',
              }"
              @click="role = 'seeker'"
              class="flex-1 py-2 px-4 text-center font-semibold transition-colors"
            >
              房客 (尋找物件)
            </button>
            <button
              type="button"
              :class="{
                'bg-teal-400 text-white': role === 'owner',
                'bg-white text-teal-600': role !== 'owner',
              }"
              @click="role = 'owner'"
              class="flex-1 py-2 px-4 text-center font-semibold transition-colors"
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
            class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-teal-400 focus:border-transparent"
            required
          />
        </div>
        <div class="mb-4">
          <label for="email" class="block text-gray-700 text-sm font-bold mb-2"
            >Email:</label
          >
          <input
            type="email"
            id="email"
            v-model="email"
            class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-teal-400 focus:border-transparent"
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
            class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-teal-400 focus:border-transparent"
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
            class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-teal-400 focus:border-transparent"
            required
          />
        </div>
        <div class="flex items-center justify-between">
          <button
            type="submit"
            class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline"
          >
            <i class="fas fa-user-plus mr-2"></i>註冊
          </button>
          <router-link
            to="/login"
            class="inline-block align-baseline font-bold text-sm text-teal-400 hover:text-teal-700"
          >
            <i class="fas fa-sign-in-alt mr-1"></i>已有帳號？登入
          </router-link>
        </div>
      </form>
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

const handleRegister = async () => {
  try {
    await authStore.register(
      name.value,
      email.value,
      password.value,
      password_confirmation.value,
      role.value
    );
    notificationStore.showToastMessage('註冊成功，請登入', 'success');
    router.push('/login'); // 註冊成功後導向登入頁
  } catch (error) {
    notificationStore.showToastMessage(error.message || '註冊失敗', 'error');
  }
};
</script>

<style scoped>
/* RegisterView styles */
</style>
