<template>
  <div ref="root" class="relative" @keydown.esc="dismiss">
    <button
      type="button"
      ref="trigger"
      :aria-expanded="open"
      @click.stop="open = !open"
      class="w-full px-4 py-2.5 bg-white border border-[var(--color-control-border)] rounded-lg shadow-sm focus:ring-2 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)] text-left flex justify-between items-center"
    >
      <span
        class="truncate"
        :class="{
          'text-gray-500': districts.length === 0 && cities.length === 0,
        }"
      >
        {{ locationSelectionSummary }}
      </span>
      <i
        class="fas fa-chevron-down text-gray-400 transition-transform"
        :class="{ 'rotate-180': open }"
      ></i>
    </button>
    <transition name="modal-fade">
      <div
        v-if="open"
        @click.stop
        class="location-options absolute z-20 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-xl flex"
        style="height: 300px"
      >
        <!-- Left Panel: Cities -->
        <div class="w-1/3 border-r border-gray-200 overflow-y-auto">
          <ul>
            <li v-for="loc in taiwanLocations" :key="loc.name">
              <button
                type="button"
                :aria-pressed="activeCity === loc.name"
                @click="activeCity = loc.name"
                class="city-option w-full px-3 py-2.5 text-left text-sm"
                :class="{
                  'bg-[var(--color-primary-soft)] text-[var(--color-primary-hover)] font-semibold':
                    activeCity === loc.name,
                  'hover:bg-gray-100': activeCity !== loc.name,
                }"
              >
                {{ loc.name }}
                <span
                  v-if="cities.includes(loc.name)"
                  class="ml-1 text-xs text-[var(--color-primary-hover)]"
                  >全市</span
                >
                <span
                  v-if="cityDistrictCounts[loc.name]"
                  class="ml-1 text-xs bg-[var(--color-primary-soft)] text-[var(--color-primary-hover)] rounded-full px-1.5 py-0.5"
                  >{{ cityDistrictCounts[loc.name] }}</span
                >
              </button>
            </li>
          </ul>
        </div>
        <!-- Right Panel: Districts -->
        <div class="w-2/3 overflow-y-auto">
          <ul v-if="districtsOfActiveCity.length > 0">
            <li class="px-3 py-2 border-b border-gray-200">
              <label class="flex items-center w-full gap-3">
                <input
                  type="checkbox"
                  class="accent-[var(--color-primary)]"
                  :checked="cities.includes(activeCity)"
                  @change="toggleCity($event.target.checked)"
                />
                整個縣市
              </label>
            </li>
            <li
              class="px-3 py-2 hover:bg-gray-100 cursor-pointer border-b border-gray-200 sticky top-0 bg-white"
            >
              <label class="flex items-center w-full">
                <input
                  type="checkbox"
                  @change="toggleAllDistrictsInCity($event.target.checked)"
                  :checked="selectAllDistrictsStatus.checked"
                  :indeterminate="selectAllDistrictsStatus.indeterminate"
                  class="h-4 w-4 rounded border-[var(--color-control-border)] accent-[var(--color-primary)] focus:ring-[var(--color-focus)]"
                />
                <span class="ml-3 font-semibold text-gray-800">全選行政區</span>
              </label>
            </li>
            <li
              v-for="dist in districtsOfActiveCity"
              :key="dist.searchKey"
              class="px-3 py-2 hover:bg-gray-100 cursor-pointer"
            >
              <label class="flex items-center w-full">
                <input
                  type="checkbox"
                  :value="dist.searchKey"
                  :checked="districts.includes(dist.searchKey)"
                  @change="toggleDistrict(dist.searchKey)"
                  class="h-4 w-4 rounded border-[var(--color-control-border)] accent-[var(--color-primary)] focus:ring-[var(--color-focus)]"
                />
                <span class="ml-3 text-gray-700">{{ dist.name }}</span>
              </label>
            </li>
          </ul>
        </div>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { taiwanLocations } from '../utils/taiwan-locations';
import { districtSearchKey } from '../utils/propertySearch';

const open = defineModel('open', { type: Boolean, required: true });
const activeCity = defineModel('activeCity', { type: String, required: true });
const districts = defineModel({ type: Array, required: true });
const cities = defineModel('cities', { type: Array, required: true });

const districtsOfActiveCity = computed(() => {
  const city = taiwanLocations.find((loc) => loc.name === activeCity.value);
  return (
    city?.districts.map((district) => ({
      ...district,
      searchKey: districtSearchKey(city.name, district.name),
    })) ?? []
  );
});

const root = ref(null);
const trigger = ref(null);
function dismiss(event) {
  if (!open.value) return;
  event.stopPropagation();
  open.value = false;
  trigger.value.focus();
}
function outside(event) {
  if (open.value && !root.value?.contains(event.target)) open.value = false;
}
onMounted(() => {
  document.addEventListener('pointerdown', outside);
  document.addEventListener('focusin', outside);
});
onUnmounted(() => {
  document.removeEventListener('pointerdown', outside);
  document.removeEventListener('focusin', outside);
});

// 各城市已選區域數量
const cityDistrictCounts = computed(() => {
  const counts = {};
  districts.value.forEach((key) => {
    const [city] = key.split('/');
    counts[city] = (counts[city] || 0) + 1;
  });
  return counts;
});

// 地區選擇摘要文字
const locationSelectionSummary = computed(() => {
  if (cities.value.length > 0) {
    const summary = cities.value.join(', ');
    return summary.length > 25
      ? `已選擇 ${cities.value.length} 個縣市`
      : summary;
  }
  if (districts.value.length === 0) return '選擇地區';
  const cityCounts = cityDistrictCounts.value;
  const summary = Object.entries(cityCounts)
    .map(([city, count]) => `${city}(${count})`)
    .join(', ');
  return summary.length > 25
    ? `已選擇 ${districts.value.length} 個區域`
    : summary;
});

function toggleCity(checked) {
  cities.value = checked
    ? [...cities.value, activeCity.value]
    : cities.value.filter((city) => city !== activeCity.value);
}

// 判斷是否全選/部分選/未選
const selectAllDistrictsStatus = computed(() => {
  const activeDistrictKeys = districtsOfActiveCity.value.map(
    (district) => district.searchKey
  );
  if (activeDistrictKeys.length === 0) {
    return { checked: false, indeterminate: false };
  }
  const selectedCount = activeDistrictKeys.filter((key) =>
    districts.value.includes(key)
  ).length;

  return {
    checked: selectedCount === activeDistrictKeys.length,
    indeterminate:
      selectedCount > 0 && selectedCount < activeDistrictKeys.length,
  };
});

function toggleDistrict(key) {
  const index = districts.value.indexOf(key);
  if (index > -1) {
    districts.value = districts.value.filter((selected) => selected !== key);
  } else {
    districts.value = [...districts.value, key];
  }
}

// 切換城市所有區域全選/取消
function toggleAllDistrictsInCity(shouldSelect) {
  const activeDistrictKeys = districtsOfActiveCity.value.map(
    (district) => district.searchKey
  );
  if (shouldSelect) {
    const newKeys = [...new Set([...districts.value, ...activeDistrictKeys])];
    districts.value = newKeys;
  } else {
    districts.value = districts.value.filter(
      (key) => !activeDistrictKeys.includes(key)
    );
  }
}
</script>

<style scoped>
.city-option:focus-visible {
  outline-offset: -3px;
}
.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: opacity 0.3s ease;
}

.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
  .modal-fade-enter-active,
  .modal-fade-leave-active {
    transition: none;
  }
}
</style>
