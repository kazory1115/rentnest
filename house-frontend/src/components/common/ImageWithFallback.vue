<template>
  <img :src="currentSrc" @error="onImageError" :alt="alt" />
</template>

<script>
export default {
  props: {
    src: {
      type: String,
      required: true, // 原始圖片路徑
    },
    alt: {
      type: String,
      default: 'Image', // 圖片的替代文字
    },
  },
  data() {
    return {
      currentSrc: this.src, // 用於動態綁定的圖片路徑
      defaultImage: '/placeholder.svg', // 預設圖片路徑
    };
  },
  watch: {
    // 當父組件傳入的 src 改變時，更新 currentSrc
    src(newSrc) {
      this.currentSrc = newSrc;
    },
  },
  methods: {
    onImageError() {
      // 當圖片載入失敗時，將 currentSrc 設置為預設圖片
      this.currentSrc = this.defaultImage;
      // 防止預設圖片也載入失敗時造成無限循環
      this.$el.onerror = null;
    },
  },
};
</script>

<style scoped>
/* 您可以為圖片添加樣式 */
img {
  max-width: 100%;
  height: auto;
  display: block; /* 避免圖片下方有額外空間 */
}
</style>
