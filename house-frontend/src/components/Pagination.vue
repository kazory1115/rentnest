<template>
  <nav v-if="lastPage > 1" class="flex justify-center" aria-label="Pagination">
    <div
      ref="containerRef"
      class="relative inline-flex items-center space-x-1 sm:space-x-2 bg-slate-100/80 p-1 rounded-full border border-slate-200/80"
    >
      <!-- Sliding Indicator -->
      <span
        class="absolute top-1 bottom-1 bg-teal-500 rounded-full shadow-lg shadow-teal-500/30 transition-all duration-300 ease-in-out"
        :style="indicatorStyle"
      ></span>

      <!-- Prev Button -->
      <button
        @click="goToPage(currentPage - 1)"
        :disabled="currentPage === 1"
        data-page="prev"
        :class="[
          'relative z-10 flex items-center justify-center w-8 h-8 sm:w-9 sm:h-9 rounded-full font-semibold text-sm transition-colors duration-200',
          currentPage === 1
            ? 'text-slate-300 cursor-not-allowed'
            : 'text-slate-500 hover:text-teal-500',
        ]"
      >
        <i class="fas fa-chevron-left"></i>
      </button>

      <!-- Page Numbers -->
      <template v-for="(page, index) in pages" :key="index">
        <span
          v-if="page === '...'"
          class="relative z-10 flex items-center justify-center w-8 h-8 sm:w-9 sm:h-9 text-slate-400"
          >...</span
        >
        <button
          v-else
          @click="goToPage(page)"
          :data-page="page"
          :class="[
            'relative z-10 flex items-center justify-center w-8 h-8 sm:w-9 sm:h-9 rounded-full font-semibold text-sm transition-colors duration-200',
            page === currentPage
              ? 'text-white cursor-default'
              : 'text-slate-500 hover:text-teal-500',
          ]"
        >
          {{ page }}
        </button>
      </template>

      <!-- Next Button -->
      <button
        @click="goToPage(currentPage + 1)"
        :disabled="currentPage === lastPage"
        data-page="next"
        :class="[
          'relative z-10 flex items-center justify-center w-8 h-8 sm:w-9 sm:h-9 rounded-full font-semibold text-sm transition-colors duration-200',
          currentPage === lastPage
            ? 'text-slate-300 cursor-not-allowed'
            : 'text-slate-500 hover:text-teal-500',
        ]"
      >
        <i class="fas fa-chevron-right"></i>
      </button>
    </div>
  </nav>
</template>

<script setup>
import {
  ref,
  defineProps,
  defineEmits,
  computed,
  watch,
  onMounted,
  nextTick,
} from 'vue';

const props = defineProps({
  currentPage: { type: Number, required: true },
  lastPage: { type: Number, required: true },
  maxVisibleButtons: { type: Number, default: 7 },
});

const emit = defineEmits(['goToPage']);

const containerRef = ref(null);
const indicatorStyle = ref({ left: '0px', width: '0px', opacity: 0 });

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

const updateIndicatorPosition = () => {
  if (!containerRef.value) return;
  const activeButton = containerRef.value.querySelector(
    `button[data-page="${props.currentPage}"]`
  );
  if (activeButton) {
    indicatorStyle.value = {
      left: `${activeButton.offsetLeft}px`,
      width: `${activeButton.offsetWidth}px`,
      opacity: 1,
    };
  } else {
    indicatorStyle.value.opacity = 0;
  }
};

onMounted(() => {
  // Use a timeout to ensure the DOM has settled after any initial renders.
  setTimeout(() => {
    nextTick(updateIndicatorPosition);
  }, 100);
});

watch(
  () => props.currentPage,
  () => {
    nextTick(updateIndicatorPosition);
  }
);
</script>

<style scoped>
/* All styles are now in the template's class attributes to support Tailwind CDN. */
</style>
