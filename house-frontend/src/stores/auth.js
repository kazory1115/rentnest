import { defineStore } from 'pinia';
import apiClient from '../api';
import { useFavoriteStore } from './favorite';

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null, // 儲存使用者資訊，包含 role
    token: localStorage.getItem('jwt_token') || null,
    isAuthenticated: !!localStorage.getItem('jwt_token'),
    isAuthReady: false, // 新增：用於追蹤驗證狀態是否已就緒
  }),
  getters: {
    isLoggedIn: (state) => state.isAuthenticated,
    isAdmin: (state) => state.user && state.user.role === 'admin',
  },
  actions: {
    // 在應用程式啟動時，檢查本地 token 並獲取用戶資訊
    async initializeAuth() {
      try {
        if (this.token) {
          // 如果 token 存在，就嘗試獲取用戶資訊來驗證它
          await this.fetchUser();
        }
      } catch (error) {
        // fetchUser 內部已經處理了錯誤（例如，清除無效的 token），所以這裡不用多做處理
        console.error('Authentication initialization failed.', error);
      } finally {
        // 無論成功或失敗，最後都要將 isAuthReady 設為 true，以解除 UI 的等待狀態
        this.isAuthReady = true;
      }
    },

    async register(name, email, password, password_confirmation, role) {
      try {
        const response = await apiClient.post('/register', {
          name,
          email,
          password,
          password_confirmation,
          role, // 新增 role 參數
        });
        // 註冊成功後，自動登入並儲存 token
        this.token = response.data.access_token;
        this.user = response.data.user;
        this.isAuthenticated = true;
        localStorage.setItem('jwt_token', this.token);
        // 登入後獲取收藏列表
        const favoriteStore = useFavoriteStore();
        await favoriteStore.fetchFavorites();
        return response.data;
      } catch (error) {
        this.clearAuth();
        throw error.response?.data?.message || '註冊失敗';
      }
    },
    async login(email, password) {
      try {
        const response = await apiClient.post('/login', {
          email,
          password,
        });
        this.token = response.data.access_token;
        this.user = response.data.user;
        this.isAuthenticated = true;
        localStorage.setItem('jwt_token', this.token);
        // 登入後獲取收藏列表
        const favoriteStore = useFavoriteStore();
        await favoriteStore.fetchFavorites();
        return response.data;
      } catch (error) {
        this.clearAuth();
        throw error.response?.data?.message || '登入失敗';
      }
    },
    async logout() {
      try {
        await apiClient.post('/logout');
      } catch (error) {
        console.error('登出失敗:', error);
      } finally {
        this.clearAuth();
      }
    },
    async fetchUser() {
      if (!this.token) {
        this.clearAuth();
        return;
      }
      try {
        const response = await apiClient.get('/user');
        this.user = response.data;
        this.isAuthenticated = true;
        // 獲取用戶資訊後，也獲取收藏列表
        const favoriteStore = useFavoriteStore();
        await favoriteStore.fetchFavorites();
      } catch (error) {
        console.error('獲取用戶資訊失敗:', error);
        this.clearAuth();
        // 拋出錯誤，讓呼叫它的地方可以捕獲
        throw error;
      }
    },
    clearAuth() {
      this.user = null;
      this.token = null;
      this.isAuthenticated = false;
      localStorage.removeItem('jwt_token');
      // 登出時清空收藏列表
      const favoriteStore = useFavoriteStore();
      favoriteStore.clearFavorites();
    },
    async updateUser(userData) {
      try {
        const response = await apiClient.put('/user', userData);
        this.user = response.data.user;
        return response.data;
      } catch (error) {
        throw error.response?.data?.message || '更新失敗';
      }
    },
  },
});
