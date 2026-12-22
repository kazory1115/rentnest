import { defineStore } from 'pinia';
import apiClient from '../api';
import { searchApiParams } from '../utils/propertySearch';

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
    fieldErrors: {},
    requestVersion: 0,
  }),
  actions: {
    async fetchProperties(page = 1) {
      const version = ++this.requestVersion;
      this.isLoading = true;
      this.error = null;
      this.fieldErrors = {};
      try {
        const params = searchApiParams(this.filters, page);
        const response = await apiClient.get('/properties', {
          params: { ...params, view: 'card' },
        });
        if (version !== this.requestVersion) return;
        this.properties = response.data.data;
        this.pagination.currentPage = response.data.current_page;
        this.pagination.lastPage = response.data.last_page;
        this.pagination.total = response.data.total;
        this.pagination.perPage = response.data.per_page;
      } catch (error) {
        if (version !== this.requestVersion) return;
        this.error = error.response?.data?.message || '載入物件失敗';
        if (error.response?.status === 422)
          this.fieldErrors = error.response.data?.errors ?? {};
        console.error('Error fetching properties:', error);
      } finally {
        if (version === this.requestVersion) this.isLoading = false;
      }
    },
    search(filters, page) {
      this.filters = { ...filters };
      return this.fetchProperties(page);
    },
    invalidateSearch() {
      this.requestVersion++;
      this.isLoading = false;
      this.error = null;
      this.fieldErrors = {};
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
