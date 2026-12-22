<template>
  <div class="min-h-screen bg-gray-100 font-sans antialiased flex flex-col">
    <Header />
    <main class="flex-grow">
      <router-view v-slot="{ Component }">
        <component :is="Component" v-if="canRenderRoute" />
        <LoadError
          v-else-if="auth.sessionStatus === 'retryable'"
          class="mx-auto my-8 max-w-xl"
          message="目前無法驗證登入狀態。請確認網路連線後再試。"
          @retry="retrySession"
        />
        <p
          v-else-if="auth.sessionStatus === 'verifying'"
          role="status"
          class="p-8 text-center"
        >
          正在驗證登入狀態…
        </p>
      </router-view>
    </main>
    <Footer />
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from './stores/auth';
import { protectedRouteRedirect } from './router';
import Header from './components/Header.vue';
import Footer from './components/Footer.vue';
import LoadError from './components/common/LoadError.vue';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const canRenderRoute = computed(
  () =>
    !route.meta.requiresAuth ||
    (auth.isAuthenticated && !protectedRouteRedirect(route, auth))
);

async function retrySession() {
  const requestedPath = route.fullPath;
  await auth.restoreSession({ retry: true });
  if (route.fullPath !== requestedPath) return;
  const redirect = protectedRouteRedirect(route, auth);
  if (redirect) await router.replace(redirect);
}
</script>

<style scoped>
/* No specific styles needed as Tailwind handles most styling */
</style>
