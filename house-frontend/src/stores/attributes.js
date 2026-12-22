// house-frontend/src/stores/attributes.js
// 這個 Pinia Store 用於管理應用程式中所有房產相關的屬性資料，
// 例如房屋特色、傢俱、設備、分類、類型等，並提供獲取這些資料的方法。
import { defineStore } from 'pinia';
import apiClient from '../api';

const pendingRequests = new WeakMap();

export const useAttributeStore = defineStore('attributes', {
  state: () => ({
    // 房屋特色列表
    features: [],
    // 傢俱列表
    furniture: [],
    // 設備列表
    amenities: [],
    // 生活機能列表
    living_conveniences: [],
    // 交通選項列表
    transportation_options: [],
    // 房產分類列表
    propertyCategories: [],
    // 房產類型列表
    propertyTypes: [],
    // 身份要求列表
    identity_requirements: [],
    // 資料是否正在載入中
    isLoading: false,
    hasLoaded: false,
    // 載入時發生的錯誤訊息
    error: null,
  }),
  actions: {
    /**
     * 從後端 API 獲取所有房產相關的屬性資料。
     * 這些資料用於表單的下拉選單或多選框選項。
     */
    fetchAttributes() {
      return this.ensureAttributes();
    },
    ensureAttributes({ force = false } = {}) {
      // Pinia DevTools can wrap each action receiver while preserving its state.
      const state = this.$state;
      const pending = pendingRequests.get(state);
      if (pending) return pending.promise;
      if (this.hasLoaded && !force) return Promise.resolve();

      const request = {};
      // An invalidation can redirect existing callers to a newer request.
      request.promise = new Promise((resolve) => {
        request.finish = resolve;
      });
      Promise.resolve().then(async () => {
        try {
          if (pendingRequests.get(state) !== request) return;
          const { data } = await apiClient.get('/attributes');
          if (pendingRequests.get(state) !== request) return;
          this.$patch({
            features: data.features || [],
            furniture: data.furniture || [],
            amenities: data.amenities || [],
            living_conveniences: data.living_conveniences || [],
            transportation_options: data.transportation_options || [],
            propertyCategories: data.property_categories || [],
            propertyTypes: data.property_types || [],
            identity_requirements: data.identity_requirements || [],
            hasLoaded: true,
          });
        } catch (error) {
          if (pendingRequests.get(state) !== request) return;
          this.error = error.response?.data?.message || '載入屬性資料失敗';
          console.error('Error fetching attributes:', error);
        } finally {
          if (pendingRequests.get(state) === request) {
            pendingRequests.delete(state);
            this.isLoading = false;
            request.finish();
          }
        }
      });
      pendingRequests.set(state, request);
      this.$patch({ isLoading: true, hasLoaded: false, error: null });
      return request.promise;
    },
    invalidateAttributes() {
      const state = this.$state;
      const pending = pendingRequests.get(state);
      if (pending) {
        // A request that started before the update cannot populate the cache.
        pendingRequests.delete(state);
        pending.finish(this.ensureAttributes());
        return;
      }

      this.hasLoaded = false;
    },
  },
});
