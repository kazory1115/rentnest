<template>
  <nav
    v-if="lastPage > 1"
    class="rn-interactive pagination"
    aria-label="Pagination"
  >
    <div class="pagination-controls">
      <button
        type="button"
        aria-label="上一頁"
        data-page="prev"
        :disabled="currentPage === 1"
        @click="goToPage(currentPage - 1)"
      >
        <i class="fas fa-chevron-left" aria-hidden="true"></i>
      </button>
      <template v-for="(page, index) in pages" :key="index">
        <span v-if="page === '...'" aria-hidden="true">...</span>
        <button
          v-else
          type="button"
          :data-page="page"
          :aria-current="page === currentPage ? 'page' : undefined"
          @click="goToPage(page)"
        >
          {{ page }}
        </button>
      </template>
      <button
        type="button"
        aria-label="下一頁"
        data-page="next"
        :disabled="currentPage === lastPage"
        @click="goToPage(currentPage + 1)"
      >
        <i class="fas fa-chevron-right" aria-hidden="true"></i>
      </button>
    </div>
  </nav>
</template>

<script setup>
import { computed } from 'vue';

defineOptions({ name: 'AppPagination' });

const props = defineProps({
  currentPage: { type: Number, required: true },
  lastPage: { type: Number, required: true },
  maxVisibleButtons: { type: Number, default: 7 },
});

const emit = defineEmits(['goToPage']);

const goToPage = (page) => {
  if (page >= 1 && page <= props.lastPage && page !== props.currentPage) {
    emit('goToPage', page);
  }
};

const pages = computed(() => {
  if (props.lastPage <= 1) return [];
  if (props.lastPage <= props.maxVisibleButtons) {
    return Array.from({ length: props.lastPage }, (_, i) => i + 1);
  }
  const sideButtons = Math.floor((props.maxVisibleButtons - 3) / 2);
  const startEllipsis = props.currentPage > sideButtons + 2;
  const endEllipsis = props.currentPage < props.lastPage - (sideButtons + 1);
  let pages = [1];
  if (startEllipsis) pages.push('...');
  let startRange = startEllipsis ? props.currentPage - sideButtons : 2;
  let endRange = endEllipsis
    ? props.currentPage + sideButtons
    : props.lastPage - 1;
  if (!startEllipsis) endRange = props.maxVisibleButtons - 2;
  if (!endEllipsis) startRange = props.lastPage - (props.maxVisibleButtons - 3);
  for (let i = startRange; i <= endRange; i++) pages.push(i);
  if (endEllipsis) pages.push('...');
  pages.push(props.lastPage);
  return pages;
});
</script>

<style scoped>
.pagination {
  display: flex;
  justify-content: center;
  max-width: 100%;
}
.pagination-controls {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 0.2rem;
  padding: 0.3rem;
  border-radius: 1rem;
  border: 1px solid var(--color-border);
  background: var(--color-surface-muted);
}
.pagination-controls :is(button, span) {
  display: grid;
  align-items: center;
  justify-items: center;
  min-width: 2.3rem;
  height: 2.3rem;
  border-radius: 0.65rem;
  color: var(--color-text-muted);
  font-size: 0.875rem;
  font-weight: 650;
}
.pagination-controls button:hover:not(:disabled) {
  background: var(--color-primary-soft);
  color: var(--color-primary-hover);
}
.pagination-controls button[aria-current='page'] {
  color: var(--color-on-primary);
  background: var(--color-primary);
}
.pagination-controls button[aria-current='page']:hover {
  color: var(--color-on-primary);
  background: var(--color-primary-hover);
}
.pagination-controls button:disabled {
  color: var(--color-disabled);
  background: var(--color-disabled-surface);
  cursor: not-allowed;
}
</style>
