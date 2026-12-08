<template>
  <div role="alert" class="rounded-2xl border border-slate-200 bg-white px-6 py-12 text-center">
    <p class="font-medium text-slate-700">{{ message }}</p>
    <button v-if="retryable" type="button" class="mt-5 rounded-lg bg-teal-500 px-5 py-2.5 font-medium text-white hover:bg-teal-600" @click="$emit('retry')">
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
