<template>
  <div
    role="status"
    aria-live="polite"
    aria-busy="true"
    :aria-label="label"
    :data-skeleton="variant"
  >
    <span class="sr-only">{{ label }}</span>
    <div aria-hidden="true">
      <template
        v-if="
          variant === 'cards' || variant === 'listing' || variant === 'home'
        "
      >
        <div
          v-for="section in variant === 'home' ? 2 : 1"
          :key="section"
          :class="{ 'mb-12': variant === 'home' }"
        >
          <div v-if="variant !== 'cards'" class="mb-8 space-y-3">
            <SkeletonBlock class="h-9 w-48" />
            <SkeletonBlock class="h-4 w-64 max-w-full" />
          </div>
          <div
            v-if="variant === 'listing'"
            class="mb-8 flex items-center justify-between rounded-2xl bg-white p-4"
          >
            <SkeletonBlock class="h-10 w-24" />
            <SkeletonBlock class="h-4 w-32" />
          </div>
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            <PropertyCardSkeleton v-for="index in count" :key="index" />
          </div>
        </div>
      </template>

      <template v-else-if="variant === 'table'">
        <div class="mb-6 flex items-center justify-between gap-6">
          <div class="space-y-3">
            <SkeletonBlock class="h-8 w-40" /><SkeletonBlock
              class="h-4 w-56 max-w-full"
            />
          </div>
          <SkeletonBlock class="h-10 w-28" />
        </div>
        <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
          <div class="hidden grid-cols-6 gap-6 bg-slate-100 p-5 md:grid">
            <SkeletonBlock v-for="column in 6" :key="column" class="h-3 w-16" />
          </div>
          <div
            v-for="row in count"
            :key="row"
            class="grid grid-cols-2 items-center gap-5 border-b border-slate-100 p-5 md:grid-cols-6"
          >
            <div class="col-span-2 flex items-center gap-4 md:col-span-1">
              <SkeletonBlock class="h-12 w-12 shrink-0" />
              <div class="w-full space-y-2">
                <SkeletonBlock class="h-4 w-full" /><SkeletonBlock
                  class="h-3 w-2/3"
                />
              </div>
            </div>
            <SkeletonBlock
              v-for="column in 5"
              :key="column"
              class="h-4 w-3/4"
            />
          </div>
        </div>
      </template>

      <template v-else-if="variant === 'detail'">
        <div class="space-y-7">
          <div class="flex justify-between">
            <SkeletonBlock class="h-5 w-24" /><SkeletonBlock
              class="h-8 w-32 rounded-full"
            />
          </div>
          <SkeletonBlock class="h-10 w-3/4" />
          <SkeletonBlock class="aspect-video w-full rounded-2xl" />
          <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
              <div class="grid grid-cols-3 gap-5 rounded-2xl bg-white p-6">
                <SkeletonBlock v-for="index in 6" :key="index" class="h-12" />
              </div>
              <div class="space-y-4 rounded-2xl bg-white p-6">
                <SkeletonBlock class="h-6 w-32" /><SkeletonBlock
                  v-for="line in 4"
                  :key="line"
                  class="h-4 w-full"
                />
              </div>
            </div>
            <div class="space-y-5 rounded-2xl bg-white p-6">
              <SkeletonBlock class="h-10 w-2/3" /><SkeletonBlock
                class="h-14 w-14 rounded-full"
              /><SkeletonBlock class="h-5 w-3/4" /><SkeletonBlock
                class="h-12 w-full"
              />
            </div>
          </div>
        </div>
      </template>

      <template v-else-if="variant === 'profile' || variant === 'form'">
        <div class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">
          <div
            v-if="variant === 'profile'"
            class="mb-8 flex items-center gap-5 border-b border-slate-100 pb-6"
          >
            <SkeletonBlock class="h-16 w-16 shrink-0 rounded-full" />
            <div class="space-y-3">
              <SkeletonBlock class="h-6 w-40" /><SkeletonBlock
                class="h-4 w-56 max-w-full"
              />
            </div>
          </div>
          <div v-else class="mb-8 space-y-3">
            <SkeletonBlock class="h-7 w-36" /><SkeletonBlock
              class="h-4 w-56 max-w-full"
            />
          </div>
          <div class="grid gap-6 md:grid-cols-2">
            <div v-for="field in count" :key="field" class="space-y-3">
              <SkeletonBlock class="h-4 w-24" /><SkeletonBlock
                class="h-11 w-full"
              />
            </div>
          </div>
          <div class="mt-6 space-y-3">
            <SkeletonBlock class="h-4 w-24" /><SkeletonBlock
              class="h-28 w-full"
            />
          </div>
          <SkeletonBlock class="mt-8 ml-auto h-11 w-36" />
        </div>
      </template>

      <div v-else-if="variant === 'navigation'" class="flex flex-wrap gap-4">
        <SkeletonBlock
          v-for="item in count"
          :key="item"
          class="h-5 w-16 opacity-70"
        />
      </div>

      <div
        v-else-if="variant === 'map'"
        class="relative h-80 overflow-hidden rounded-xl bg-slate-100"
      >
        <div class="grid h-full grid-cols-3 gap-4 p-4">
          <SkeletonBlock v-for="tile in 6" :key="tile" class="h-full" />
        </div>
        <SkeletonBlock
          class="absolute left-1/2 top-1/2 h-10 w-10 -translate-x-1/2 -translate-y-1/2 rounded-full"
        />
      </div>
    </div>
  </div>
</template>

<script setup>
import SkeletonBlock from './SkeletonBlock.vue';
import PropertyCardSkeleton from './PropertyCardSkeleton.vue';

defineProps({
  variant: {
    type: String,
    default: 'cards',
    validator: (value) =>
      [
        'cards',
        'listing',
        'home',
        'table',
        'detail',
        'profile',
        'form',
        'navigation',
        'map',
      ].includes(value),
  },
  count: { type: Number, default: 6 },
  label: { type: String, default: '資料載入中' },
});
</script>
