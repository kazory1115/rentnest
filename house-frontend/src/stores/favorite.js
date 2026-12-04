import { defineStore } from 'pinia';
import { ref } from 'vue';
import apiClient from '../api';
import { useNotificationStore } from './notification';

export const useFavoriteStore = defineStore('favorite', () => {
  const favoriteIds = ref(new Set());
  const notificationStore = useNotificationStore();

  // 檢查物件是否在收藏列表中
  const isFavorite = (propertyId) => {
    return favoriteIds.value.has(propertyId);
  };

  // 從後端獲取使用者收藏列表，並更新本地狀態
  const fetchFavorites = async () => {
    try {
      // 呼叫後端 /my-favorites API
      const response = await apiClient.get('/my-favorites');
      // 從回傳的物件列表中，只取出 ID，並存入一個 Set 中以便快速查找
      const ids = response.data.data.map(p => p.id);
      favoriteIds.value = new Set(ids);
    } catch (error) {
      // 錯誤處理：清空本地收藏，避免髒數據
      favoriteIds.value.clear();
      console.error('無法獲取收藏列表:', error);
    }
  };

  // 切換一個物件的收藏狀態 (新增/移除)
  const toggleFavorite = async (property) => {
    const propertyId = property.id;
    const currentlyFavorite = isFavorite(propertyId);

    try {
      if (currentlyFavorite) {
        // 如果當前已收藏，則呼叫後端 API 進行刪除
        await apiClient.delete(`/properties/${propertyId}/favorite`);
        // 同時更新本地狀態，從 Set 中移除 ID
        favoriteIds.value.delete(propertyId);
        notificationStore.showToastMessage('已從收藏移除', 'info');
      } else {
        // 如果當前未收藏，則呼叫後端 API 進行新增
        await apiClient.post(`/properties/${propertyId}/favorite`);
        // 同時更新本地狀態，將 ID 加入 Set
        favoriteIds.value.add(propertyId);
        notificationStore.showToastMessage('已加入收藏！', 'success');
      }
    } catch (error) {
      console.error('切換收藏狀態失敗:', error);
      notificationStore.showToastMessage('操作失敗，請稍後再試', 'error');
    }
  };

  // 清空收藏列表 (登出時使用)
  const clearFavorites = () => {
    favoriteIds.value.clear();
  };

  return {
    favoriteIds,
    isFavorite,
    fetchFavorites,
    toggleFavorite,
    clearFavorites,
  };
});
