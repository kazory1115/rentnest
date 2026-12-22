import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import { useAuthStore } from './stores/auth';
import { useAttributeStore } from './stores/attributes';

import Toast from 'vue-toastification';
import 'vue-toastification/dist/index.css'; // 引入樣式
import '@fortawesome/fontawesome-free/css/fontawesome.css';
import '@fortawesome/fontawesome-free/css/solid.css';
import '@fortawesome/fontawesome-free/css/regular.css';
import '@fortawesome/fontawesome-free/css/brands.css';

import './style.css';

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);

// 配置 vue-toastification
const toastOptions = {
  position: 'top-center', // 預設位置
  timeout: 3000, // 預設顯示時間
  closeOnClick: true,
  pauseOnFocusLoss: true,
  pauseOnHover: true,
  draggable: true,
  draggablePercent: 0.6,
  showCloseButtonOnHover: false,
  hideProgressBar: false,
  closeButton: 'button',
  icon: true,
  rtl: false,
};

app.use(Toast, toastOptions);

// 在 Pinia 實例被使用後，才能訪問 store
const authStore = useAuthStore();
const attributeStore = useAttributeStore();

// 在應用程式啟動時獲取用戶資訊和屬性資料
void authStore.restoreSession();
app.use(router);
attributeStore.fetchAttributes();

app.mount('#app');
