import { defineStore } from 'pinia';
import apiClient from '../api';
import { useFavoriteStore } from './favorite';

const sessionRequests = new WeakMap();

function requestsFor(store) {
  // Pinia DevTools may use a separate store proxy for each action.
  const state = store.$state;
  if (!sessionRequests.has(state)) {
    sessionRequests.set(state, { revision: 0, loginAttempt: 0, restore: null });
  }
  return sessionRequests.get(state);
}

function invalidateRequests(store) {
  const requests = requestsFor(store);
  requests.revision++;
  requests.restore = null;
}

function clearSession(store) {
  invalidateRequests(store);
  store.sessionStatus = 'anonymous';
  store.user = null;
  store.token = null;
  localStorage.removeItem('jwt_token');
  useFavoriteStore().clearFavorites();
}

export const useAuthStore = defineStore('auth', {
  state: () => {
    const token = localStorage.getItem('jwt_token');
    return {
      user: null,
      token,
      sessionStatus: token ? 'unverified' : 'anonymous',
    };
  },
  getters: {
    isAuthenticated: (state) => state.sessionStatus === 'verified',
    isLoggedIn: (state) => state.sessionStatus === 'verified',
    isAuthReady: (state) =>
      state.sessionStatus !== 'unverified' &&
      state.sessionStatus !== 'verifying',
    isAdmin: (state) =>
      state.sessionStatus === 'verified' && state.user?.role === 'admin',
  },
  actions: {
    initializeAuth() {
      return this.restoreSession();
    },

    fetchUser() {
      return this.restoreSession({ retry: true });
    },

    restoreSession({ retry = false } = {}) {
      const requests = requestsFor(this);
      if (requests.restore) return requests.restore;
      if (
        this.sessionStatus !== 'unverified' &&
        !(retry && this.sessionStatus === 'retryable')
      ) {
        return Promise.resolve(this.sessionStatus);
      }

      const revision = requests.revision;
      this.sessionStatus = 'verifying';
      requests.restore = apiClient
        .get('/user')
        .then(
          (response) => {
            if (requests.revision !== revision) return this.sessionStatus;
            if (typeof response.data?.role === 'string') {
              this.user = response.data;
              this.sessionStatus = 'verified';
              void useFavoriteStore().fetchFavorites();
            } else {
              this.sessionStatus = 'retryable';
            }
            return this.sessionStatus;
          },
          (error) => {
            if (requests.revision === revision) {
              if (error.response?.status === 401) {
                clearSession(this);
              } else {
                this.sessionStatus = 'retryable';
              }
            }
            return this.sessionStatus;
          }
        )
        .finally(() => {
          if (requests.revision === revision) requests.restore = null;
        });
      return requests.restore;
    },

    register(name, email, password, password_confirmation, role) {
      return this.authenticate(
        '/register',
        { name, email, password, password_confirmation, role },
        '註冊失敗'
      );
    },

    login(email, password) {
      return this.authenticate('/login', { email, password }, '登入失敗');
    },

    async authenticate(endpoint, credentials, fallbackMessage) {
      const requests = requestsFor(this);
      const attempt = ++requests.loginAttempt;
      let response;
      try {
        response = await apiClient.post(endpoint, credentials);
      } catch (error) {
        if (requests.loginAttempt === attempt) this.clearAuth();
        throw error.response?.data?.message || fallbackMessage;
      }
      if (requests.loginAttempt !== attempt) throw fallbackMessage;

      invalidateRequests(this);
      const favorites = useFavoriteStore();
      favorites.clearFavorites();
      this.token = response.data.access_token;
      this.user = response.data.user;
      localStorage.setItem('jwt_token', this.token);
      this.sessionStatus = 'verified';
      await favorites.fetchFavorites();
      if (requests.loginAttempt !== attempt) throw fallbackMessage;
      return response.data;
    },

    async logout() {
      const token = this.token;
      this.clearAuth();
      if (!token) return;
      try {
        await apiClient.post('/logout', undefined, {
          headers: { Authorization: `Bearer ${token}` },
        });
      } catch (error) {
        console.error('登出失敗:', error);
      }
    },

    clearAuth() {
      requestsFor(this).loginAttempt++;
      clearSession(this);
    },

    async updateUser(userData) {
      const requests = requestsFor(this);
      const revision = requests.revision;
      try {
        const response = await apiClient.put('/user', userData);
        if (requests.revision === revision) this.user = response.data.user;
        return response.data;
      } catch (error) {
        throw error.response?.data?.message || '更新失敗';
      }
    },
  },
});
