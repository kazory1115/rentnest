<template>
  <header class="border-b border-[#eae1ee] bg-white text-[#352243]">
    <div class="rn-container flex min-h-16 items-center justify-between gap-6">
      <router-link
        to="/"
        class="text-2xl font-bold flex items-center"
        aria-label="RentNest｜租屋探索與刊登平台 首頁"
      >
        <BrandLogo :size="42" />
      </router-link>
      <!-- Desktop Navigation -->
      <nav
        class="hidden lg:block"
        v-if="authStore.isAuthReady"
        aria-label="主要導覽"
      >
        <ul class="flex items-center gap-5 text-sm font-semibold">
          <li v-for="item in visibleItems" :key="item.label">
            <router-link
              v-if="!item.action"
              :to="item.to"
              class="whitespace-nowrap hover:text-purple-700 focus-visible:outline-purple-700"
            >
              <i :class="[item.icon, 'mr-1']" aria-hidden="true"></i
              >{{ item.label }}
            </router-link>
            <button
              v-else
              @click="handleClick(item)"
              class="whitespace-nowrap hover:text-purple-700 focus-visible:outline-purple-700"
            >
              <i :class="[item.icon, 'mr-1']" aria-hidden="true"></i>
              {{ item.action === 'chooseMean' ? switchMenuLabel : item.label }}
            </button>
          </li>
        </ul>
      </nav>
      <LoadingSkeleton
        v-else
        variant="navigation"
        :count="4"
        label="選單載入中"
        class="hidden lg:block"
      />
      <div class="flex items-center gap-2 lg:hidden">
        <router-link
          to="/my-favorites"
          class="grid size-10 place-items-center rounded-lg hover:bg-purple-50"
          aria-label="我的收藏"
          @click="closeSidebar"
          ><i class="far fa-heart text-xl" aria-hidden="true"></i
        ></router-link>
        <button
          type="button"
          @click="toggleSidebar"
          class="grid size-10 place-items-center rounded-lg hover:bg-purple-50"
          aria-label="導覽選單"
          aria-controls="mobile-navigation"
          :aria-expanded="isSidebarOpen"
        >
          <i class="fas fa-bars text-xl" aria-hidden="true"></i>
        </button>
      </div>
    </div>
  </header>

  <!-- Mobile Sidebar -->
  <aside
    v-show="isSidebarOpen"
    id="mobile-navigation"
    class="fixed inset-y-0 right-0 z-30 w-64 overflow-y-auto space-y-6 bg-[#241735] px-3 py-7 text-white shadow-2xl lg:hidden"
    @keydown.esc="closeSidebar"
  >
    <div class="my-4 flex items-center justify-between px-4">
      <router-link to="/" aria-label="RentNest 首頁" @click="closeSidebar"
        ><BrandLogo inverse :size="36"
      /></router-link>
      <button
        type="button"
        class="grid size-9 place-items-center rounded hover:bg-purple-900"
        aria-label="關閉導覽選單"
        @click="closeSidebar"
      >
        ×
      </button>
    </div>
    <nav v-if="authStore.isAuthReady" aria-label="手機導覽">
      <template v-for="item in visibleItems" :key="item.label">
        <router-link
          v-if="!item.action"
          :to="item.to"
          class="block py-2.5 px-4 hover:bg-purple-900 rounded"
          @click="closeSidebar"
        >
          <i :class="[item.icon, 'mr-1']" aria-hidden="true"></i
          >{{ item.label }}
        </router-link>
        <button
          v-else
          @click="handleClick(item)"
          class="block w-full text-left py-2.5 px-4 hover:bg-purple-900 rounded"
        >
          <i :class="[item.icon, 'mr-1']" aria-hidden="true"></i>
          {{ item.action === 'chooseMean' ? switchMenuLabel : item.label }}
        </button>
      </template>
    </nav>
    <LoadingSkeleton
      v-else
      variant="navigation"
      :count="4"
      label="選單載入中"
      class="px-4"
    />
  </aside>

  <!-- Overlay -->
  <div
    v-if="isSidebarOpen"
    @click="toggleSidebar"
    class="fixed inset-0 z-20 bg-black/50 lg:hidden"
  ></div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import LoadingSkeleton from './common/LoadingSkeleton.vue';
import BrandLogo from './common/BrandLogo.vue';

defineOptions({ name: 'AppHeader' });

const authStore = useAuthStore(); // 引入 Pinia 的用戶狀態管理器
const router = useRouter(); // 引入 Vue Router

const isSidebarOpen = ref(false); // 手機版側邊欄是否開啟
const isShowFrontMean = ref(false); // 是否顯示前台選單 (針對 admin/owner 角色)

// 選單項目定義
const menuItems = [
  // --- Universal ---
  {
    label: '個人資料',
    icon: 'fas fa-user-circle',
    to: '/profile',
    show: (auth) => auth.isAuthenticated,
  },
  // --- Backend Menu Items (for admin/owner) ---
  {
    label: '用戶管理',
    icon: 'fas fa-users-cog',
    to: '/admin/users',
    show: (auth, isShow) => auth.isAuthenticated && auth.isAdmin && !isShow,
  },
  {
    label: '我的物件',
    icon: 'fas fa-th-list',
    to: '/dashboard',
    show: (auth, isShow) =>
      auth.isAuthenticated && auth.user?.role === 'owner' && !isShow,
  },
  {
    label: '物件管理',
    icon: 'fas fa-tasks',
    to: '/admin',
    show: (auth, isShow) => auth.isAuthenticated && auth.isAdmin && !isShow,
  },
  // --- Frontend Menu Items ---
  {
    label: '租屋',
    icon: 'fas fa-building',
    to: '/category/rent',
    show: (auth, isShow) =>
      (auth.isAuthenticated && isShow) ||
      auth.user?.role === 'seeker' ||
      !auth.isAuthenticated,
  },
  {
    label: '買屋',
    icon: 'fas fa-handshake',
    to: '/category/buy',
    show: (auth, isShow) =>
      (auth.isAuthenticated && isShow) ||
      auth.user?.role === 'seeker' ||
      !auth.isAuthenticated,
  },
  {
    label: '頂讓',
    icon: 'fas fa-exchange-alt',
    to: '/category/transfer',
    show: (auth, isShow) =>
      (auth.isAuthenticated && isShow) ||
      auth.user?.role === 'seeker' ||
      !auth.isAuthenticated,
  },
  {
    label: '我的收藏',
    icon: 'fas fa-heart',
    to: '/my-favorites',
    show: () => true,
  },
  {
    label: '刊登物件',
    icon: 'fas fa-plus',
    to: (auth) =>
      auth.isAdmin ? '/admin/properties/create' : '/my-properties/create',
    show: (auth) =>
      !auth.isAuthenticated || auth.isAdmin || auth.user?.role === 'owner',
  },
  // --- Actions ---
  {
    label: '切換選單', // Label is dynamically replaced in the template
    icon: 'fas fa-exchange-alt',
    action: 'chooseMean',
    show: (auth) =>
      auth.isAuthenticated && (auth.user?.role === 'owner' || auth.isAdmin),
  },
  {
    label: '登入',
    icon: 'fas fa-sign-in-alt',
    to: '/login',
    show: (auth) => !auth.isAuthenticated,
  },
  {
    label: '登出',
    icon: 'fas fa-sign-out-alt',
    action: 'logout',
    show: (auth) => auth.isAuthenticated,
  },
];

// 計算屬性：根據當前用戶狀態和視圖模式，過濾出需要顯示的選單項目
const visibleItems = computed(() => {
  // 只有在驗證就緒後才計算選單項目
  return authStore.isAuthReady
    ? menuItems
        .filter((item) => item.show(authStore, isShowFrontMean.value))
        .map((item) =>
          typeof item.to === 'function'
            ? { ...item, to: item.to(authStore) }
            : item
        )
    : [];
});

// 計算屬性：動態生成「切換選單」按鈕的文字
const switchMenuLabel = computed(() =>
  isShowFrontMean.value ? '後台管理' : '返回前台'
);

// 關閉手機版側邊欄
const closeSidebar = () => {
  isSidebarOpen.value = false;
};

// 切換手機版側邊欄的顯示狀態
const toggleSidebar = () => {
  isSidebarOpen.value = !isSidebarOpen.value;
};

// 切換前/後台選單 (給 admin/owner 使用)
const chooseMean = () => {
  // 切換選單的顯示狀態
  isShowFrontMean.value = !isShowFrontMean.value;

  // 根據新的狀態進行頁面跳轉：
  // true (顯示前台選單) -> 前往首頁
  // false (顯示後台選單) -> 前往個人資料頁 (後台的預設頁面)
  router.push(isShowFrontMean.value ? '/' : '/profile');

  // 在手機模式下，點擊後關閉側邊欄
  closeSidebar();
};

// 處理用戶登出
const handleLogout = async () => {
  await authStore.logout();
  router.push('/login');
  closeSidebar(); // 登出後關閉側邊欄
};

// 處理選單中帶有 action 的項目點擊事件
const handleClick = (item) => {
  if (item.action === 'logout') {
    handleLogout();
  } else if (item.action === 'chooseMean') {
    chooseMean();
  }
  // 在手機模式下，點擊後總是關閉側邊欄
  if (isSidebarOpen.value) {
    closeSidebar();
  }
};

// 處理瀏覽器視窗大小變更事件
const handleResize = () => {
  if (window.innerWidth >= 1024) {
    closeSidebar();
  }
};

// 元件掛載時執行的生命週期鉤子
onMounted(() => {
  window.addEventListener('resize', handleResize);
});

// 元件卸載前執行的生命週期鉤子
onBeforeUnmount(() => {
  window.removeEventListener('resize', handleResize);
});
</script>
