// house-frontend/src/stores/attributes.js
// 這個 Pinia Store 用於管理應用程式中所有房產相關的屬性資料，
// 例如房屋特色、傢俱、設備、分類、類型等，並提供獲取這些資料的方法。
import { defineStore } from 'pinia';
import apiClient from '../api';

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
    // 載入時發生的錯誤訊息
    error: null,
  }),
  actions: {
    /**
     * 從後端 API 獲取所有房產相關的屬性資料。
     * 這些資料用於表單的下拉選單或多選框選項。
     */
    async fetchAttributes() {
      this.isLoading = true;
      this.error = null;
      try {
        // 發送 API 請求獲取所有屬性資料
        const response = await apiClient.get('/attributes');
        const data = response.data;

        // 將獲取到的資料賦值給 Store 的對應狀態
        this.features = data.features || [];
        this.furniture = data.furniture || [];
        this.amenities = data.amenities || [];
        this.living_conveniences = data.living_conveniences || [];
        this.transportation_options = data.transportation_options || [];
        this.propertyCategories = data.property_categories || [];
        this.propertyTypes = data.property_types || [];
        this.identity_requirements = data.identity_requirements || [];

      } catch (error) {
        // 處理錯誤情況
        this.error = error.response?.data?.message || '載入屬性資料失敗';
        console.error('Error fetching attributes:', error);
      } finally {
        // 無論成功或失敗，都將載入狀態設為 false
        this.isLoading = false;
      }
    },
  },
});
