<template>
  <div role="alert" class="rn-error-message rounded-2xl px-6 py-12 text-center">
    <p class="font-medium">
      <i class="fas fa-circle-exclamation mr-2" aria-hidden="true"></i
      >{{ message }}
    </p>
    <button
      v-if="retryable"
      type="button"
      class="rn-secondary mt-5"
      @click="$emit('retry')"
    >
      重新載入
    </button>
  </div>
</template>

<script setup>
defineProps({
  message: { type: String, default: '載入失敗，請稍後再試。' },
  retryable: { type: Boolean, default: true },
});
defineEmits(['retry']);
</script>
