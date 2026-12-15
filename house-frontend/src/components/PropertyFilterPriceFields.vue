<template>
  <section class="price-fields">
    <h3 class="text-base font-semibold text-gray-700 mb-3">
      {{ priceConfig.label }} & 坪數
    </h3>
    <div class="space-y-4">
      <div>
        <label class="text-sm font-medium text-gray-600">{{
          priceConfig.rangeLabel
        }}</label>
        <div class="flex flex-wrap gap-2 my-2">
          <button
            v-for="range in priceConfig.presets"
            :key="range.label"
            @click="setPriceRange(range.value)"
            class="px-3 py-1.5 rounded-full border text-xs transition-colors"
            :class="
              isPriceRangeActive(range.value)
                ? 'rn-selected'
                : 'bg-white hover:bg-gray-100'
            "
          >
            {{ range.label }}
          </button>
        </div>
        <div class="space-y-3">
          <div class="flex items-center space-x-2">
            <div class="relative min-w-0 flex-1">
              <input
                type="number"
                v-model="minPriceInput"
                @change="updatePriceModel"
                placeholder="最低"
                class="min-w-0 w-full pl-3 pr-10 py-2 bg-white border-[var(--color-control-border)] rounded-lg shadow-sm text-center focus:ring-1 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)]"
              />
              <span
                class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-500 text-sm"
                >{{ priceConfig.unitName }}</span
              >
            </div>
            <span class="text-gray-500 font-semibold">-</span>
            <div class="relative min-w-0 flex-1">
              <input
                type="number"
                v-model="maxPriceInput"
                @change="updatePriceModel"
                placeholder="最高"
                class="min-w-0 w-full pl-3 pr-10 py-2 bg-white border-[var(--color-control-border)] rounded-lg shadow-sm text-center focus:ring-1 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)]"
              />
              <span
                class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-500 text-sm"
                >{{ priceConfig.unitName }}</span
              >
            </div>
          </div>
          <div class="mt-6 mr-2 pt-9 px-5">
            <Slider
              v-model="sliderPriceRange"
              :min="0"
              :max="priceConfig.sliderMax"
              :step="priceConfig.sliderStep"
              :format="priceConfig.format"
            />
          </div>
        </div>
      </div>
      <div>
        <label class="text-sm font-medium text-gray-600">坪數範圍</label>
        <div class="flex items-center space-x-3 mt-1">
          <input
            type="number"
            v-model.number="minArea"
            placeholder="最小"
            class="min-w-0 w-full px-3 py-2 bg-white border-[var(--color-control-border)] rounded-lg shadow-sm text-center focus:ring-1 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)]"
          />
          <span class="text-gray-500">-</span>
          <input
            type="number"
            v-model.number="maxArea"
            placeholder="最大"
            class="min-w-0 w-full px-3 py-2 bg-white border-[var(--color-control-border)] rounded-lg shadow-sm text-center focus:ring-1 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)]"
          />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import Slider from '@vueform/slider';

const props = defineProps({ categorySlug: String });
const priceRange = defineModel('priceRange', { type: Array, required: true });
const minArea = defineModel('minArea', { type: [Number, String] });
const maxArea = defineModel('maxArea', { type: [Number, String] });
const minPriceInput = ref(null);
const maxPriceInput = ref(null);

// --- 價格區間設定 ---

// 租金預設區間
const rentPricePresets = ref([
  { label: '1萬以下', value: [0, 10000] },
  { label: '1 - 2萬', value: [10000, 20000] },
  { label: '2 - 3萬', value: [20000, 30000] },
  { label: '3 - 5萬', value: [30000, 50000] },
  { label: '5萬以上', value: [50000, 99999999] },
]);

// 售價預設區間
const salePricePresets = ref([
  { label: '500萬以下', value: [0, 5000000] },
  { label: '500 - 1000萬', value: [5000000, 10000000] },
  { label: '1000 - 2000萬', value: [10000000, 20000000] },
  { label: '2000 - 4000萬', value: [20000000, 40000000] },
  { label: '4000萬以上', value: [40000000, 999999999] },
]);

// 頂讓金預設區間
const transferPricePresets = ref([
  { label: '50萬以下', value: [0, 500000] },
  { label: '50 - 100萬', value: [500000, 1000000] },
  { label: '100 - 200萬', value: [1000000, 2000000] },
  { label: '200 - 500萬', value: [2000000, 5000000] },
  { label: '500萬以上', value: [5000000, 999999999] },
]);

const priceConfig = computed(() => {
  switch (props.categorySlug) {
    case 'buy':
      return {
        presets: salePricePresets.value,
        label: '售價 (萬)',
        rangeLabel: '售價範圍',
        sliderMax: 50000000,
        sliderStep: 100000,
        unitName: '萬',
        unitMultiplier: 10000,
        format: (val) => `${Math.round(val / 10000)}萬`,
      };
    case 'transfer':
      return {
        presets: transferPricePresets.value,
        label: '頂讓金 (萬)',
        rangeLabel: '頂讓金範圍',
        sliderMax: 10000000,
        sliderStep: 50000,
        unitName: '萬',
        unitMultiplier: 10000,
        format: (val) => `${Math.round(val / 10000)}萬`,
      };
    default:
      return {
        presets: rentPricePresets.value,
        label: '租金 (NT$)',
        rangeLabel: '租金範圍',
        sliderMax: 100000,
        sliderStep: 1000,
        unitName: '元',
        unitMultiplier: 1,
        format: (val) => (val >= 100000 ? '10萬+' : `${val}`),
      };
  }
});

const sliderPriceRange = computed({
  get: () => {
    const [minimum, maximum] = priceRange.value;
    const limit = priceConfig.value.sliderMax;
    return [Math.min(minimum, limit), Math.min(maximum ?? limit, limit)];
  },
  set: ([minimum, maximum]) => {
    priceRange.value = [
      minimum,
      maximum === priceConfig.value.sliderMax ? null : maximum,
    ];
  },
});

// --- 方法 & 監聽 ---

function updatePriceModel() {
  const { unitMultiplier } = priceConfig.value;
  const min = Math.max(0, (Number(minPriceInput.value) || 0) * unitMultiplier);
  const max =
    maxPriceInput.value === '' || maxPriceInput.value === null
      ? null
      : Math.max(min, (Number(maxPriceInput.value) || 0) * unitMultiplier);
  priceRange.value = [min, max];
}

watch(
  priceRange,
  ([min, max]) => {
    const { unitMultiplier } = priceConfig.value;
    minPriceInput.value = min / unitMultiplier;
    maxPriceInput.value = max === null ? null : max / unitMultiplier;
  },
  { deep: true, immediate: true }
);

// 已啟用的篩選條件數量
function setPriceRange([min, max]) {
  priceRange.value = [min, max >= 99999999 ? null : max];
}

// 判斷價格區間是否被選取
function isPriceRangeActive(range) {
  return (
    priceRange.value[0] === range[0] &&
    priceRange.value[1] === (range[1] >= 99999999 ? null : range[1])
  );
}
</script>

<style src="@vueform/slider/themes/default.css"></style>
<style scoped>
.price-fields {
  --slider-connect-bg: var(--color-primary);
  --slider-tooltip-bg: var(--color-primary);
  --slider-handle-ring-color: var(--color-primary-soft);
}

:deep(.slider-handle) {
  background: var(--color-surface);
  border: 3px solid var(--color-primary);
}
</style>
