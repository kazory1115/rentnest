import { defineStore } from 'pinia';
import { ref } from 'vue';
import apiClient from '../api';
import { useNotificationStore } from './notification';

export const useFavoriteStore = defineStore('favorite', () => {
  const favoriteIds = ref(new Set());
  const pendingIds = ref(new Set());
  const sessionVersion = ref(0);
  const notificationStore = useNotificationStore();
  let idsLoaded = false;
  let pendingFetch;

  const isFavorite = (propertyId) => favoriteIds.value.has(propertyId);
  const isToggling = (propertyId) => pendingIds.value.has(propertyId);

  const fetchFavorites = () => {
    if (pendingFetch) return pendingFetch.promise;

    const request = { changes: new Map() };
    pendingFetch = request;
    request.promise = apiClient
      .get('/my-favorites/ids')
      .then(({ data }) => {
        if (pendingFetch !== request) return false;
        const ids = new Set(data.ids);
        // A refresh may have started before a concurrent write reached the server.
        for (const [id, added] of request.changes) {
          if (added) ids.add(id);
          else ids.delete(id);
        }
        favoriteIds.value = ids;
        idsLoaded = true;
        return true;
      })
      .catch((error) => {
        if (pendingFetch !== request) return false;
        console.error('無法獲取收藏列表:', error);
        return false;
      })
      .finally(() => {
        if (pendingFetch === request) pendingFetch = undefined;
      });
    return request.promise;
  };

  const ensureFavorites = () =>
    idsLoaded ? Promise.resolve(true) : fetchFavorites();

  const toggleFavorite = async (property) => {
    const propertyId = property.id;
    if (isToggling(propertyId)) return false;

    const version = sessionVersion.value;
    pendingIds.value.add(propertyId);
    try {
      const ready = await ensureFavorites();
      if (sessionVersion.value !== version) return false;
      if (!ready) {
        notificationStore.showToastMessage(
          '收藏狀態載入失敗，請稍後再試',
          'error'
        );
        return false;
      }

      const currentlyFavorite = isFavorite(propertyId);
      const path = `/properties/${propertyId}/favorite`;
      if (currentlyFavorite) await apiClient.delete(path);
      else await apiClient.post(path);

      if (sessionVersion.value !== version) return false;
      pendingFetch?.changes.set(propertyId, !currentlyFavorite);
      if (currentlyFavorite) {
        favoriteIds.value.delete(propertyId);
        notificationStore.showToastMessage('已從收藏移除', 'info');
      } else {
        favoriteIds.value.add(propertyId);
        notificationStore.showToastMessage('已加入收藏！', 'success');
      }
      return true;
    } catch (error) {
      if (sessionVersion.value !== version) return false;
      console.error('切換收藏狀態失敗:', error);
      notificationStore.showToastMessage('操作失敗，請稍後再試', 'error');
      return false;
    } finally {
      if (sessionVersion.value === version) pendingIds.value.delete(propertyId);
    }
  };

  const clearFavorites = () => {
    pendingFetch = undefined;
    idsLoaded = false;
    favoriteIds.value.clear();
    pendingIds.value.clear();
    sessionVersion.value++;
  };

  return {
    favoriteIds,
    sessionVersion,
    isFavorite,
    isToggling,
    fetchFavorites,
    ensureFavorites,
    toggleFavorite,
    clearFavorites,
  };
});
