import { defineStore } from 'pinia';
import { useToast } from 'vue-toastification';

/**
 * @description 通知 Store，用於管理應用程式中的 Toast 提示訊息。
 *              此 Store 內部使用 `vue-toastification` 套件來顯示通知。
 */
export const useNotificationStore = defineStore('notification', {
  actions: {
    /**
     * @description 顯示一個 Toast 提示訊息。
     * @param {string} message - 要顯示的訊息內容。
     * @param {'success' | 'error'} [type='success'] - 訊息類型，可以是 'success' (成功) 或 'error' (錯誤)。
     */
    showToastMessage(message, type = 'success') {
      const toast = useToast(); // 獲取 vue-toastification 的實例

      // 共用的選項，用於隱藏進度條
      const options = {
        hideProgressBar: true,
        timeout: 1000, // 這裡設定自動關閉的時間 (毫秒)
      };

      // 根據訊息類型呼叫對應的 Toast 方法
      if (type === 'success') {
        toast.success(message, options);
      } else {
        toast.error(message, options);
      }
    },
  },
});
