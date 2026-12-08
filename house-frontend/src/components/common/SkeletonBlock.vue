<template>
  <div aria-hidden="true" class="skeleton-block rounded-lg"></div>
</template>

<style scoped>
.skeleton-block {
  background: linear-gradient(100deg, #e2e8f0 20%, #f1f5f9 45%, #e2e8f0 70%);
  background-size: 220% 100%;
  animation: skeleton-shimmer 1.8s ease-in-out infinite;
}

@keyframes skeleton-shimmer {
  from { background-position: 100% 0; }
  to { background-position: -100% 0; }
}

@media (prefers-reduced-motion: reduce) {
  .skeleton-block { animation: none; }
}
</style>
