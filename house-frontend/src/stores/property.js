import { defineStore } from 'pinia';
import apiClient from '../api';

export const usePropertyStore = defineStore('property', {
  state: () => ({
    properties: [],
    pagination: {
      currentPage: 1,
      lastPage: 1,
      total: 0,
      perPage: 10,
    },
    filters: {
      city: '',
      district: '',
      type: '',
      min_price: null,
      max_price: null,
      category_id: null,
    },
    isLoading: false,
    error: null,
  }),
  actions: {
    async fetchProperties(page = 1) {
      this.isLoading = true;
      this.error = null;
      try {
        const params = {
          page,
          ...this.filters,
        };
        const response = await apiClient.get('/properties', { params });
        this.properties = response.data.data;
        this.pagination.currentPage = response.data.current_page;
        this.pagination.lastPage = response.data.last_page;
        this.pagination.total = response.data.total;
        this.pagination.perPage = response.data.per_page;
      } catch (error) {
        this.error = error.response?.data?.message || '載入物件失敗';
        console.error('Error fetching properties:', error);
      } finally {
        this.isLoading = false;
      }
    },
    setFilters(newFilters) {
      this.filters = { ...this.filters, ...newFilters };
      return this.fetchProperties(1); // 應用篩選後回到第一頁
    },
    clearFilters() {
      this.filters = {
        city: '',
        district: '',
        type: '',
        min_price: null,
        max_price: null,
        category_id: null,
      };
      return this.fetchProperties(1);
    },
  },
});
