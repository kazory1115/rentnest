// house-frontend/src/composables/useImageUrl.js

import { ref } from 'vue';

export function useImageUrl() {
  const storageBaseUrl = import.meta.env.VITE_STORAGE_BASE_URL;

  /**
   * 拼接圖片的完整 URL
   * @param {string} imagePath - 圖片的相對路徑 (例如: 'properties/image.jpg')
   * @returns {string} 完整的圖片 URL
   */
  const getFullImageUrl = (imagePath) => {
    if (!imagePath) {
      return '/placeholder.svg'; // 如果沒有圖片路徑，返回預設佔位圖
    }
    // 檢查 imagePath 是否已經是完整的 URL (例如: 包含 http/https)
    if (imagePath.startsWith('http://') || imagePath.startsWith('https://')) {
      return imagePath;
    }
    // 拼接 storageBaseUrl 和圖片路徑
    return `${storageBaseUrl}${imagePath}`;
  };

  return {
    getFullImageUrl,
  };
}
