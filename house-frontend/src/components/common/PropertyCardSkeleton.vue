<template>
  <div
    aria-hidden="true"
    class="flex h-48 overflow-hidden rounded-2xl bg-white shadow-sm"
  >
    <SkeletonBlock class="h-full w-2/5 shrink-0 rounded-none" />
    <div class="flex flex-1 flex-col justify-between p-4">
      <div class="space-y-3">
        <SkeletonBlock class="h-5 w-5/6" />
        <SkeletonBlock class="h-3 w-2/3" />
        <SkeletonBlock class="h-3 w-4/5" />
      </div>
      <div class="flex items-center justify-between gap-4">
        <SkeletonBlock class="h-6 w-24" />
        <SkeletonBlock class="h-8 w-8 rounded-full" />
      </div>
    </div>
  </div>
</template>

<script setup>
import SkeletonBlock from './SkeletonBlock.vue';
</script>
