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
          <i class="fas fa-sign-in-alt mr-2" aria-hidden="true"></i>會員登入
        </h1>
        <form @submit.prevent="handleLogin">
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
              autocomplete="username"
              class="rn-input"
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
              autocomplete="current-password"
              class="rn-input"
              required
            />
          </div>
          <p v-if="submitError" class="rn-error-message mb-4 p-3" role="alert">
            <i class="fas fa-circle-exclamation mr-2" aria-hidden="true"></i
            >{{ submitError }}
          </p>
          <div class="flex flex-wrap items-center justify-between gap-4">
            <button type="submit" class="rn-primary" :disabled="isSubmitting">
              <i class="fas fa-sign-in-alt mr-2" aria-hidden="true"></i
              >{{ isSubmitting ? '登入中…' : '登入' }}
            </button>
            <router-link
              to="/register"
              class="rn-link inline-block align-baseline text-sm font-bold"
            >
              <i class="fas fa-user-plus mr-1" aria-hidden="true"></i>註冊新帳號
            </router-link>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import BrandLogo from '../../components/common/BrandLogo.vue';

const email = ref('');
const password = ref('');
const router = useRouter();
const route = useRoute();
const authStore = useAuthStore();
const isSubmitting = ref(false);
const submitError = ref('');

const handleLogin = async () => {
  if (isSubmitting.value) return;
  isSubmitting.value = true;
  submitError.value = '';
  try {
    await authStore.login(email.value, password.value);
    const redirect = route.query.redirect;
    if (
      typeof redirect === 'string' &&
      redirect.startsWith('/') &&
      !redirect.startsWith('//') &&
      router.resolve(redirect).meta.requiresAuth
    ) {
      await router.replace(redirect);
    } else if (authStore.isAdmin) {
      router.push('/admin'); // 管理員導向管理員儀表板
    } else {
      router.push(authStore.user.role === 'owner' ? '/dashboard' : '/');
    }
  } catch (error) {
    submitError.value =
      typeof error === 'string' ? error : error?.message || '登入失敗';
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<style scoped>
/* LoginView styles */
</style>
