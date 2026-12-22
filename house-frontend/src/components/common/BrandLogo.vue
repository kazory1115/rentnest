<template>
  <picture class="brand-logo">
    <source :srcset="asset.webp" type="image/webp" />
    <img
      :src="asset.png"
      :width="asset.width"
      :height="asset.height"
      :alt="decorative ? '' : 'RentNest'"
      :aria-hidden="decorative || undefined"
      :style="{ height: `${size}px` }"
      decoding="async"
    />
  </picture>
</template>

<script setup>
import { computed } from 'vue';
import assets from '../../assets/brand.json';

const props = defineProps({
  compact: { type: Boolean, default: false },
  inverse: { type: Boolean, default: false },
  decorative: { type: Boolean, default: false },
  size: { type: Number, default: 42 },
});

const asset = computed(
  () =>
    assets[
      props.compact ? 'symbol' : props.inverse ? 'wordmark-inverse' : 'wordmark'
    ]
);
</script>

<style scoped>
.brand-logo {
  display: inline-flex;
  align-items: center;
  vertical-align: middle;
  max-width: 100%;
  flex-shrink: 0;
}
.brand-logo img {
  display: block;
  width: auto;
  max-width: 100%;
  object-fit: contain;
}
</style>
