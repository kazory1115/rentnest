<template>
  <div class="flex items-center justify-center min-h-screen bg-gray-100">
    <div class="p-8 px-10 bg-white rounded-lg shadow-md w-full max-w-md">
      <router-link to="/" class="mb-7 flex justify-center" aria-label="RentNest 首頁"><BrandLogo :size="36" /></router-link>
      <h1 class="text-2xl font-bold mb-6 text-center">
        <i class="fas fa-sign-in-alt mr-2"></i>會員登入
      </h1>
      <form @submit.prevent="handleLogin">
        <div class="mb-4">
          <label for="email" class="block text-gray-700 text-sm font-bold mb-2"
            >Email:</label
          >
          <input
            type="email"
            id="email"
            v-model="email"
            class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
            required
          />
        </div>
        <div class="mb-6">
          <label
            for="password"
            class="block text-gray-700 text-sm font-bold mb-2"
            >密碼:</label
          >
          <input
            type="password"
            id="password"
            v-model="password"
            class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 mb-3 leading-tight focus:outline-none focus:shadow-outline"
            required
          />
        </div>
        <div class="flex items-center justify-between">
          <button
            type="submit"
            class="bg-teal-400 hover:bg-teal-600 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline"
          >
            <i class="fas fa-sign-in-alt mr-2"></i>登入
          </button>
          <router-link
            to="/register"
            class="inline-block align-baseline font-bold text-sm text-teal-400 hover:text-teal-700"
          >
            <i class="fas fa-user-plus mr-1"></i>註冊新帳號
          </router-link>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import { useNotificationStore } from '../../stores/notification';
import BrandLogo from '../../components/common/BrandLogo.vue';

const email = ref('');
const password = ref('');
const router = useRouter();
const route = useRoute();
const authStore = useAuthStore();
const notificationStore = useNotificationStore();

const handleLogin = async () => {
  try {
    await authStore.login(email.value, password.value);
    const redirect = route.query.redirect;
    if (typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//') && router.resolve(redirect).meta.requiresAuth) {
      await router.replace(redirect);
    } else if (authStore.isAdmin) {
      router.push('/admin'); // 管理員導向管理員儀表板
    } else {
      router.push('/dashboard'); // 普通使用者導向普通使用者儀表板
    }
  } catch (error) {
    notificationStore.showToastMessage(typeof error === 'string' ? error : error.message || '登入失敗', 'error');
  }
};
</script>

<style scoped>
/* LoginView styles */
</style>
