<template>
  <div
    v-if="show"
    class="fixed inset-0 bg-black flex flex-col justify-center items-center z-50"
    :style="{ backgroundColor: `rgba(0,0,0,${opacity})` }"
  >
    <div
      class="flex flex-col items-center justify-center"
      :style="{ width: spinnerSize + 'px' }"
    >
      <!-- Spinner -->
      <div class="relative">
        <span
          class="block animate-spin rounded-full border-4 border-t-transparent border-teal-400 shadow-2xl"
          :style="{ width: spinnerSize + 'px', height: spinnerSize + 'px' }"
        ></span>
        <span
          class="absolute inset-0 rounded-full border-4 border-teal-200 opacity-30"
        ></span>
      </div>

      <!-- Loading Text -->
      <div
        v-if="!$slots.default"
        class="text-white text-xl font-semibold tracking-wide drop-shadow-xl animate-pulse text-center mt-3"
      >
        {{ message }}
      </div>
      <slot></slot>
    </div>
  </div>
</template>

<script setup>
defineProps({
  show: { type: Boolean, default: true },
  message: { type: String, default: 'Loading...' },
  opacity: { type: Number, default: 0.7 },
  spinnerSize: { type: Number, default: 80 }, // 預設 80px
});
</script>

<style scoped>
/* 移除 fadeIn 動畫，保留基本樣式 */
</style>
