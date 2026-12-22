import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

// Route-level lazy loading keeps admin, map and form dependencies out of the
// initial public bundle.
const HomeView = () => import('../views/public/HomeView.vue');
const PropertyListView = () => import('../views/public/PropertyListView.vue');
const PropertyDetailView = () =>
  import('../views/public/PropertyDetailView.vue');
const LoginView = () => import('../views/auth/LoginView.vue');
const RegisterView = () => import('../views/auth/RegisterView.vue');
const PropertyManagementView = () =>
  import('../views/admin/PropertyManagementView.vue');
const UserProfileView = () => import('../views/shared/UserProfileView.vue');
const PropertyFormView = () => import('../views/owner/PropertyFormView.vue');
const UserManagementView = () =>
  import('../views/admin/UserManagementView.vue');
const UserFormView = () => import('../views/admin/UserFormView.vue');
const UserDashboardView = () => import('../views/owner/UserDashboardView.vue');
const MyFavoritesView = () => import('../views/shared/MyFavoritesView.vue');

const routes = [
  {
    path: '/',
    name: 'Home',
    component: HomeView,
  },
  {
    path: '/category',
    name: 'All',
    component: PropertyListView,
    props: { categorySlug: '' },
  },
  {
    path: '/category/rent',
    name: 'Rentals',
    component: PropertyListView,
    props: { categorySlug: 'rent' },
  },
  {
    path: '/category/buy',
    name: 'Sales',
    component: PropertyListView,
    props: { categorySlug: 'buy' },
  },
  {
    path: '/category/transfer',
    name: 'Transfers',
    component: PropertyListView,
    props: { categorySlug: 'transfer' },
  },
  {
    path: '/category/:categorySlug',
    name: 'Category',
    component: PropertyListView,
    props: true,
  },
  {
    path: '/property/:id',
    name: 'PropertyDetail',
    component: PropertyDetailView,
    props: true,
  },
  {
    path: '/login',
    name: 'Login',
    component: LoginView,
  },
  {
    path: '/register',
    name: 'Register',
    component: RegisterView,
  },
  // 普通使用者儀表板路由
  {
    path: '/dashboard',
    name: 'UserDashboard',
    component: UserDashboardView,
    meta: { requiresAuth: true, requiresOwner: true },
  },
  {
    path: '/profile',
    name: 'UserProfile',
    component: UserProfileView,
    meta: { requiresAuth: true },
  },
  {
    path: '/my-favorites',
    name: 'MyFavorites',
    component: MyFavoritesView,
    meta: { requiresAuth: true },
  },
  {
    path: '/my-properties/create',
    name: 'CreateMyProperty',
    component: PropertyFormView,
    meta: { requiresAuth: true, requiresOwner: true },
  },
  {
    path: '/my-properties/edit/:id',
    name: 'EditMyProperty',
    component: PropertyFormView,
    props: true,
    meta: { requiresAuth: true, requiresOwner: true },
  },
  // 後台管理路由，使用 SidebarLayout
  {
    path: '/admin',
    meta: { requiresAuth: true, requiresAdmin: true },
    children: [
      {
        path: '', // /admin 的預設子路由，指向物件管理儀表板
        name: 'AdminPropertyManagement',
        component: PropertyManagementView,
      },
      {
        path: 'properties/create',
        name: 'AdminCreateProperty',
        component: PropertyFormView,
      },
      {
        path: 'properties/edit/:id',
        name: 'AdminEditProperty',
        component: PropertyFormView,
        props: true,
      },
      {
        path: 'users',
        name: 'AdminUserManagement',
        component: UserManagementView,
        meta: { requiresAdmin: true },
      },
      {
        path: 'users/create',
        name: 'AdminCreateUser',
        component: UserFormView,
      },
      {
        path: 'users/edit/:id',
        name: 'AdminEditUser',
        component: UserFormView,
        props: true,
      },
    ],
  },
];

// 建立 Vue Router 實例，設定路由歷史模式與路由表
const router = createRouter({
  history: createWebHistory('/'), // 設定 base 路徑
  routes, // 路由定義
});

export function protectedRouteRedirect(route, auth) {
  if (auth.sessionStatus === 'anonymous') {
    return { name: 'Login', query: { redirect: route.fullPath } };
  }
  if (
    auth.isAuthenticated &&
    ((route.meta.requiresAdmin && !auth.isAdmin) ||
      (route.meta.requiresOwner &&
        auth.user?.role !== 'owner' &&
        !auth.isAdmin))
  ) {
    return { name: 'Home' };
  }
}

router.beforeEach(async (to) => {
  if (!to.meta.requiresAuth) return;
  const auth = useAuthStore();
  await auth.restoreSession();
  return protectedRouteRedirect(to, auth);
});

export default router;
