<template>
  <div
    class="bg-white p-4 rounded-2xl shadow-md mb-6 border border-gray-200/80"
  >
    <div class="flex justify-between items-center">
      <button
        @click="openModal"
        class="relative px-5 py-2.5 bg-teal-400 text-white rounded-xl font-semibold hover:bg-teal-500 transition-all duration-200 flex items-center space-x-2 shadow-sm hover:shadow-lg focus:outline-none focus:ring-2 focus:ring-teal-400/50"
      >
        <i class="fas fa-sliders-h"></i>
        <span>篩選</span>
        <span
          v-if="activeFilterCount > 0"
          class="absolute -top-2 -right-2 bg-red-500 text-white text-xs font-bold w-5 h-5 rounded-full flex items-center justify-center border-2 border-white"
        >
          {{ activeFilterCount }}
        </span>
      </button>
      <div class="text-sm text-gray-500">
        <span v-if="isLoading" role="status" aria-label="搜尋結果載入中"><SkeletonBlock class="h-4 w-32" /><span class="sr-only">搜尋結果載入中</span></span>
        <span v-else-if="totalProperties > 0"
          >找到 {{ totalProperties }} 間符合的房屋</span
        >
        <span v-else>找不到符合條件的房屋</span>
      </div>
    </div>

    <LoadError v-if="attributeStore.error" :message="attributeStore.error" @retry="attributeStore.ensureAttributes()" />

    <!-- Filter Modal -->
    <transition name="modal-fade">
      <div
        v-if="isModalOpen"
        class="fixed inset-0 bg-black bg-opacity-60 z-40 flex justify-center items-end md:items-center"
        @click.self="closeModal"
      >
        <div
          class="modal-dialog bg-gray-50 rounded-t-2xl md:rounded-2xl shadow-2xl w-full max-w-4xl max-h-[85vh] flex flex-col"
          @click.stop
        >
          <div
            class="p-5 border-b border-gray-200 flex justify-between items-center flex-shrink-0"
          >
            <h2 class="text-xl font-bold text-gray-800 flex items-center">
              <i class="fas fa-filter text-gray-400 mr-3"></i>詳細篩選條件
            </h2>
            <button
              @click="closeModal"
              class="w-9 h-9 bg-gray-200 hover:bg-gray-300 rounded-full flex items-center justify-center transition-colors"
            >
              <i class="fas fa-times text-gray-600"></i>
            </button>
          </div>

          <div
            class="p-6 flex-grow overflow-y-auto grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6"
            @click="locationSelectOpen = false"
          >
            <!-- Left Column -->
            <div class="space-y-6">
              <section>
                <h3 class="text-base font-semibold text-gray-700 mb-3">
                  地區 & 關鍵字
                </h3>
                <div class="space-y-4">
                  <!-- New Location Selector -->
                  <div class="relative">
                    <button
                      type="button"
                      @click.stop="locationSelectOpen = !locationSelectOpen"
                      class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-teal-400 focus:border-teal-400 text-left flex justify-between items-center"
                    >
                      <span
                        class="truncate"
                        :class="{
                          'text-gray-500': localFilters.districts.length === 0,
                        }"
                      >
                        {{ locationSelectionSummary }}
                      </span>
                      <i
                        class="fas fa-chevron-down text-gray-400 transition-transform"
                        :class="{ 'rotate-180': locationSelectOpen }"
                      ></i>
                    </button>
                    <transition name="modal-fade">
                      <div
                        v-if="locationSelectOpen"
                        @click.stop
                        class="absolute z-20 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-xl flex"
                        style="height: 300px"
                      >
                        <!-- Left Panel: Cities -->
                        <div
                          class="w-1/3 border-r border-gray-200 overflow-y-auto"
                        >
                          <ul>
                            <li
                              v-for="loc in taiwanLocations"
                              :key="loc.name"
                              @click="activeCity = loc.name"
                              class="px-3 py-2.5 text-sm cursor-pointer"
                              :class="{
                                'bg-teal-50 text-teal-600 font-semibold':
                                  activeCity === loc.name,
                                'hover:bg-gray-100': activeCity !== loc.name,
                              }"
                            >
                              {{ loc.name }}
                              <span
                                v-if="cityDistrictCounts[loc.name]"
                                class="ml-1 text-xs bg-teal-100 text-teal-700 rounded-full px-1.5 py-0.5"
                              >
                                {{ cityDistrictCounts[loc.name] }}
                              </span>
                            </li>
                          </ul>
                        </div>
                        <!-- Right Panel: Districts -->
                        <div class="w-2/3 overflow-y-auto">
                          <ul v-if="districtsOfActiveCity.length > 0">
                            <li
                              class="px-3 py-2 hover:bg-gray-100 cursor-pointer border-b border-gray-200 sticky top-0 bg-white"
                            >
                              <label class="flex items-center w-full">
                                <input
                                  type="checkbox"
                                  @change="
                                    toggleAllDistrictsInCity(
                                      $event.target.checked
                                    )
                                  "
                                  :checked="selectAllDistrictsStatus.checked"
                                  :indeterminate="
                                    selectAllDistrictsStatus.indeterminate
                                  "
                                  class="h-4 w-4 rounded border-gray-300 text-teal-500 focus:ring-teal-500"
                                />
                                <span class="ml-3 font-semibold text-gray-800"
                                  >全選</span
                                >
                              </label>
                            </li>
                            <li
                              v-for="dist in districtsOfActiveCity"
                              :key="dist.zip"
                              class="px-3 py-2 hover:bg-gray-100 cursor-pointer"
                            >
                              <label class="flex items-center w-full">
                                <input
                                  type="checkbox"
                                  :value="dist.zip"
                                  :checked="
                                    localFilters.districts.includes(dist.zip)
                                  "
                                  @change="toggleDistrict(dist.zip)"
                                  class="h-4 w-4 rounded border-gray-300 text-teal-500 focus:ring-teal-500"
                                />
                                <span class="ml-3 text-gray-700">{{
                                  dist.name
                                }}</span>
                              </label>
                            </li>
                          </ul>
                        </div>
                      </div>
                    </transition>
                  </div>
                  <!-- End of New Location Selector -->
                  <input
                    type="text"
                    v-model="localFilters.keyword"
                    placeholder="標題、地址、描述..."
                    class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-teal-400 focus:border-teal-400 text-left flex justify-between items-center"
                  />
                </div>
              </section>

              <section>
                <h3 class="text-base font-semibold text-gray-700 mb-3">
                  類型 & 格局
                </h3>
                <div class="space-y-4">
                  <div class="grid grid-cols-1 gap-4">
                    <!-- <div class="relative">
                      <select
                        v-model.number="localFilters.category_id"
                        class="w-full px-4 py-2.5 bg-white border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-teal-400 focus:border-teal-400 appearance-none"
                      >
                        <option :value="null">所有分類</option>
                        <option
                          v-for="cat in filterOptions.property_categories"
                          :key="cat.id"
                          :value="cat.id"
                        >
                          {{ cat.name }}
                        </option>
                      </select>
                      <i
                        class="fas fa-chevron-down absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"
                      ></i>
                    </div> -->
                    <div class="relative">
                      <select
                        v-model.number="localFilters.type_id"
                        class="w-full px-4 py-2.5 bg-white border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-teal-400 focus:border-teal-400 appearance-none disabled:bg-gray-100"
                      >
                        <option :value="null">所有類型</option>
                        <option
                          v-for="type in filterOptions.property_types"
                          :key="type.id"
                          :value="type.id"
                        >
                          {{ type.name }}
                        </option>
                      </select>
                      <i
                        class="fas fa-chevron-down absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"
                      ></i>
                    </div>
                  </div>
                  <div class="grid grid-cols-2 gap-4">
                    <div>
                      <label class="text-sm font-medium text-gray-600"
                        >房數 (至少)</label
                      >
                      <div class="relative mt-1">
                        <select
                          v-model.number="localFilters.bedrooms"
                          class="w-full px-4 py-2.5 bg-white border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-teal-400 focus:border-teal-400 appearance-none"
                        >
                          <option :value="null">不限</option>
                          <option v-for="n in 5" :key="n" :value="n">
                            {{ n }} 房以上
                          </option>
                        </select>
                        <i
                          class="fas fa-chevron-down absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"
                        ></i>
                      </div>
                    </div>
                    <div>
                      <label class="text-sm font-medium text-gray-600"
                        >衛數 (至少)</label
                      >
                      <div class="relative mt-1">
                        <select
                          v-model.number="localFilters.bathrooms"
                          class="w-full px-4 py-2.5 bg-white border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-teal-400 focus:border-teal-400 appearance-none"
                        >
                          <option :value="null">不限</option>
                          <option v-for="n in 3" :key="n" :value="n">
                            {{ n }} 衛以上
                          </option>
                        </select>
                        <i
                          class="fas fa-chevron-down absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"
                        ></i>
                      </div>
                    </div>
                  </div>
                </div>
              </section>

              <section>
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
                            ? 'bg-teal-400 text-white border-teal-300'
                            : 'bg-white hover:bg-gray-100'
                        "
                      >
                        {{ range.label }}
                      </button>
                    </div>
                    <div class="space-y-3">
                      <div class="flex items-center space-x-2">
                        <div class="relative flex-1">
                          <input
                            type="number"
                            v-model="minPriceInput"
                            @change="updatePriceModel"
                            placeholder="最低"
                            class="w-full pl-3 pr-10 py-2 bg-white border-gray-300 rounded-lg shadow-sm text-center focus:ring-1 focus:ring-teal-400 focus:border-teal-400"
                          />
                          <span
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-500 text-sm"
                            >{{ priceConfig.unitName }}</span
                          >
                        </div>
                        <span class="text-gray-500 font-semibold">-</span>
                        <div class="relative flex-1">
                          <input
                            type="number"
                            v-model="maxPriceInput"
                            @change="updatePriceModel"
                            placeholder="最高"
                            class="w-full pl-3 pr-10 py-2 bg-white border-gray-300 rounded-lg shadow-sm text-center focus:ring-1 focus:ring-teal-400 focus:border-teal-400"
                          />
                          <span
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-500 text-sm"
                            >{{ priceConfig.unitName }}</span
                          >
                        </div>
                      </div>
                      <div class="mt-6 mr-2 pt-9 px-5">
                        <Slider
                          v-model="localFilters.price_range"
                          :min="0"
                          :max="priceConfig.sliderMax"
                          :step="priceConfig.sliderStep"
                          :format="priceConfig.format"
                        />
                      </div>
                    </div>
                  </div>
                  <div>
                    <label class="text-sm font-medium text-gray-600"
                      >坪數範圍</label
                    >
                    <div class="flex items-center space-x-3 mt-1">
                      <input
                        type="number"
                        v-model.number="localFilters.area_range[0]"
                        placeholder="最小"
                        class="w-full px-3 py-2 bg-white border-gray-300 rounded-lg shadow-sm text-center focus:ring-1 focus:ring-teal-400 focus:border-teal-400"
                      />
                      <span class="text-gray-500">-</span>
                      <input
                        type="number"
                        v-model.number="localFilters.area_range[1]"
                        placeholder="最大"
                        class="w-full px-3 py-2 bg-white border-gray-300 rounded-lg shadow-sm text-center focus:ring-1 focus:ring-teal-400 focus:border-teal-400"
                      />
                    </div>
                  </div>
                </div>
              </section>
              <section>
                <h3 class="text-base font-semibold text-gray-700 mb-3">
                  房屋屬性
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label class="text-sm font-medium text-gray-600"
                      >屋齡 (年份)</label
                    >
                    <div class="flex items-center space-x-2 mt-1">
                      <input
                        type="number"
                        v-model.number="localFilters.construction_year_min"
                        placeholder="最低"
                        class="w-full px-3 py-2 bg-white border-gray-300 rounded-lg shadow-sm text-center focus:ring-1 focus:ring-teal-400 focus:border-teal-400"
                      />
                      <span class="text-gray-500">-</span>
                      <input
                        type="number"
                        v-model.number="localFilters.construction_year_max"
                        placeholder="最高"
                        class="w-full px-3 py-2 bg-white border-gray-300 rounded-lg shadow-sm text-center focus:ring-1 focus:ring-teal-400 focus:border-teal-400"
                      />
                    </div>
                  </div>
                  <div>
                    <label class="text-sm font-medium text-gray-600"
                      >樓層</label
                    >
                    <div class="flex items-center space-x-2 mt-1">
                      <input
                        type="number"
                        v-model.number="localFilters.floor_min"
                        placeholder="最低"
                        class="w-full px-3 py-2 bg-white border-gray-300 rounded-lg shadow-sm text-center focus:ring-1 focus:ring-teal-400 focus:border-teal-400"
                      />
                      <span class="text-gray-500">-</span>
                      <input
                        type="number"
                        v-model.number="localFilters.floor_max"
                        placeholder="最高"
                        class="w-full px-3 py-2 bg-white border-gray-300 rounded-lg shadow-sm text-center focus:ring-1 focus:ring-teal-400 focus:border-teal-400"
                      />
                    </div>
                  </div>
                  <span v-if="localFilters.category_id === 1">
                    <div>
                      <label class="text-sm font-medium text-gray-600"
                        >出租方式</label
                      >
                      <div class="relative mt-1">
                        <select
                          v-model="localFilters.lease_type"
                          class="w-full px-4 py-2.5 bg-white border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-teal-400 focus:border-teal-400 appearance-none"
                        >
                          <option value="">不限</option>
                          <option value="short">短租</option>
                          <option value="long">長租</option>
                        </select>
                        <i
                          class="fas fa-chevron-down absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"
                        ></i>
                      </div>
                    </div>
                    <div>
                      <label class="text-sm font-medium text-gray-600"
                        >可遷入日期</label
                      >
                      <input
                        type="date"
                        v-model="localFilters.move_in_date"
                        class="w-full px-3 py-2 bg-white border-gray-300 rounded-lg shadow-sm focus:ring-1 focus:ring-teal-400 focus:border-teal-400 mt-1"
                      />
                    </div>
                  </span>
                </div>
              </section>
            </div>

            <!-- Right Column -->
            <div class="space-y-6">
              <section v-if="localFilters.category_id === 1">
                <h3 class="text-base font-semibold text-gray-700 mb-3">
                  租客要求 & 其他條件
                </h3>
                <div class="grid grid-cols-1">
                  <div class="mb-2">
                    <label class="text-sm font-medium text-gray-600"
                      >身份要求</label
                    >
                    <div class="flex flex-wrap gap-2 mt-1">
                      <label
                        v-for="option in filterOptions.identity_requirements"
                        :key="option.id"
                        class="cursor-pointer"
                      >
                        <input
                          type="checkbox"
                          :value="option.id"
                          v-model="localFilters.identity_requirement_ids"
                          class="hidden"
                        />
                        <div
                          class="px-3 py-1.5 bg-white border rounded-full text-sm font-medium transition-all"
                          :class="
                            localFilters.identity_requirement_ids.includes(
                              option.id
                            )
                              ? 'bg-teal-100 text-teal-800 border-teal-300 ring-1 ring-teal-200'
                              : 'text-gray-700 hover:bg-gray-100 border-gray-300'
                          "
                        >
                          {{ option.name }}
                        </div>
                      </label>
                    </div>
                  </div>
                  <div>
                    <label class="text-sm font-medium text-gray-600"
                      >性別要求</label
                    >
                    <div class="relative mt-1">
                      <select
                        v-model="localFilters.gender_requirement"
                        class="w-full px-4 py-2.5 bg-white border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-teal-400 focus:border-teal-400 appearance-none"
                      >
                        <option value="">不限</option>
                        <option value="any">皆可</option>
                        <option value="male">男性</option>
                        <option value="female">女性</option>
                      </select>
                      <i
                        class="fas fa-chevron-down absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 pointer-events-none"
                      ></i>
                    </div>
                  </div>
                </div>
              </section>
              <section v-for="group in tagGroups" :key="group.key">
                <h3 class="text-base font-semibold text-gray-700 mb-3">
                  {{ group.title }}
                </h3>
                <div class="flex flex-wrap gap-2">
                  <label
                    v-for="option in group.options"
                    :key="option.id"
                    class="cursor-pointer"
                  >
                    <input
                      type="checkbox"
                      :value="option.id"
                      v-model="localFilters[group.key]"
                      class="hidden"
                    />
                    <div
                      class="px-3 py-1.5 bg-white border rounded-full text-sm font-medium transition-all"
                      :class="
                        localFilters[group.key].includes(option.id)
                          ? 'bg-teal-100 text-teal-700 border-teal-300 ring-1 ring-teal-100'
                          : 'text-gray-700 hover:bg-gray-100 border-gray-300'
                      "
                    >
                      {{ option.name }}
                    </div>
                  </label>
                </div>
              </section>
            </div>
          </div>

          <div
            class="p-4 bg-white/80 backdrop-blur-sm border-t border-gray-200 flex justify-between items-center flex-shrink-0"
          >
            <button
              @click="resetLocalFilters"
              class="px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-200 rounded-lg transition-colors"
            >
              <i class="fas fa-undo mr-1"></i>
              清除條件
            </button>
            <button
              @click="applyAndClose"
              class="px-8 py-3 bg-teal-400 text-white rounded-xl font-semibold hover:bg-teal-500 transition-colors shadow-sm hover:shadow-lg focus:outline-none focus:ring-2 focus:ring-teal-400/50"
            >
              搜尋房屋
            </button>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script setup>
// 引入 Vue 相關 API
import { ref, onMounted, computed, watch } from 'vue';
import SkeletonBlock from './common/SkeletonBlock.vue';
import LoadError from './common/LoadError.vue';
// 引入第三方元件
import Slider from '@vueform/slider';
// 狀態管理
import { useAttributeStore } from '../stores/attributes';
// 台灣地區資料
import { taiwanLocations } from '../utils/taiwan-locations.js';

// 定義事件
const emit = defineEmits(['applyFilters']);
// 定義 props
const props = defineProps({
  totalProperties: { type: Number, default: 0 },
  isLoading: { type: Boolean, default: false },
  defaultFilters: { type: Object, default: () => ({}) },
});

// --- 狀態 ---
const isModalOpen = ref(false); // 篩選視窗開關
const locationSelectOpen = ref(false); // 地區選擇器開關
const activeCity = ref(taiwanLocations[0]?.name || ''); // 目前選擇的城市
const attributeStore = useAttributeStore(); // 屬性資料

const minPriceInput = ref(null);
const maxPriceInput = ref(null);

// 取得初始篩選條件
const getInitialFilters = () => ({
  keyword: '',
  cities: [], // 城市名稱
  districts: [], // 區域 ZIP CODE
  category_id: null,
  type_id: null,
  price_range: [0, 99999999],
  area_range: [null, null],
  bedrooms: null,
  bathrooms: null,
  construction_year_min: null,
  construction_year_max: null,
  floor_min: null,
  floor_max: null,
  lease_type: '',
  move_in_date: '',
  identity_requirement_ids: [],
  gender_requirement: '',
  amenities: [],
  furniture: [],
  features: [],
  living_conveniences: [],
  transportation_options: [],
});

const mainFilters = ref(getInitialFilters()); // 主篩選條件
const localFilters = ref(getInitialFilters()); // 當前編輯中的篩選條件

// --- 區域對照表 ---
const zipToDistrictMap = new Map();
taiwanLocations.forEach((city) => {
  city.districts.forEach((dist) => {
    zipToDistrictMap.set(dist.zip, { ...dist, cityName: city.name });
  });
});

// --- 計算屬性 ---

// 篩選選項資料
const filterOptions = computed(() => ({
  amenities: attributeStore.amenities,
  features: attributeStore.features,
  furniture: attributeStore.furniture,
  living_conveniences: attributeStore.living_conveniences,
  transportation_options: attributeStore.transportation_options,
  identity_requirements: attributeStore.identity_requirements,
  property_categories: attributeStore.propertyCategories,
  property_types: attributeStore.propertyTypes,
}));

// 目前選擇城市的所有區域
const districtsOfActiveCity = computed(() => {
  const city = taiwanLocations.find((loc) => loc.name === activeCity.value);
  return city ? city.districts : [];
});

// 各城市已選區域數量
const cityDistrictCounts = computed(() => {
  const counts = {};
  localFilters.value.districts.forEach((zip) => {
    const district = zipToDistrictMap.get(zip);
    if (district) {
      counts[district.cityName] = (counts[district.cityName] || 0) + 1;
    }
  });
  return counts;
});

// 地區選擇摘要文字
const locationSelectionSummary = computed(() => {
  if (localFilters.value.districts.length === 0) return '選擇地區';
  const cityCounts = cityDistrictCounts.value;
  const summary = Object.entries(cityCounts)
    .map(([city, count]) => `${city}(${count})`)
    .join(', ');
  return summary.length > 25
    ? `已選擇 ${localFilters.value.districts.length} 個區域`
    : summary;
});

// 判斷是否全選/部分選/未選
const selectAllDistrictsStatus = computed(() => {
  const activeDistrictZips = districtsOfActiveCity.value.map((d) => d.zip);
  if (activeDistrictZips.length === 0) {
    return { checked: false, indeterminate: false };
  }
  const selectedCount = activeDistrictZips.filter((zip) =>
    localFilters.value.districts.includes(zip)
  ).length;

  return {
    checked: selectedCount === activeDistrictZips.length,
    indeterminate:
      selectedCount > 0 && selectedCount < activeDistrictZips.length,
  };
});

// 標籤群組
const tagGroups = computed(() =>
  [
    {
      key: 'features',
      title: '特色標籤',
      options: filterOptions.value.features,
    },
    {
      key: 'amenities',
      title: '提供設備',
      options: filterOptions.value.amenities,
    },
    {
      key: 'furniture',
      title: '提供家具',
      options: filterOptions.value.furniture,
    },
    {
      key: 'living_conveniences',
      title: '生活機能',
      options: filterOptions.value.living_conveniences,
    },
    {
      key: 'transportation_options',
      title: '周邊交通',
      options: filterOptions.value.transportation_options,
    },
  ].filter((g) => g.options && g.options.length > 0)
);

// --- 價格區間設定 ---

// 租金預設區間 (ID: 1)
const rentPricePresets = ref([
  { label: '1萬以下', value: [0, 10000] },
  { label: '1 - 2萬', value: [10000, 20000] },
  { label: '2 - 3萬', value: [20000, 30000] },
  { label: '3 - 5萬', value: [30000, 50000] },
  { label: '5萬以上', value: [50000, 99999999] },
]);

// 售價預設區間 (ID: 2)
const salePricePresets = ref([
  { label: '500萬以下', value: [0, 5000000] },
  { label: '500 - 1000萬', value: [5000000, 10000000] },
  { label: '1000 - 2000萬', value: [10000000, 20000000] },
  { label: '2000 - 4000萬', value: [20000000, 40000000] },
  { label: '4000萬以上', value: [40000000, 999999999] },
]);

// 頂讓金預設區間 (ID: 3)
const transferPricePresets = ref([
  { label: '50萬以下', value: [0, 500000] },
  { label: '50 - 100萬', value: [500000, 1000000] },
  { label: '100 - 200萬', value: [1000000, 2000000] },
  { label: '200 - 500萬', value: [2000000, 5000000] },
  { label: '500萬以上', value: [5000000, 999999999] },
]);

const priceConfig = computed(() => {
  const categoryId = localFilters.value.category_id;
  switch (categoryId) {
    case 2: // 買賣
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
    case 3: // 頂讓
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
    default: // 租屋 (ID: 1 or null)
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

// --- 方法 & 監聽 ---

function updatePriceModel() {
  const { unitMultiplier, sliderMax } = priceConfig.value;
  const minVal = parseFloat(minPriceInput.value) || 0;
  const maxVal = parseFloat(maxPriceInput.value) || 0;

  let newMin = minVal * unitMultiplier;
  let newMax = maxVal * unitMultiplier;

  if (newMax <= 0 || newMax > sliderMax) {
    newMax = sliderMax;
  }
  if (newMin < 0) {
    newMin = 0;
  }
  if (newMin > newMax) {
    newMin = newMax;
  }

  localFilters.value.price_range = [newMin, newMax];
}

watch(
  localFilters,
  (newFilters) => {
    const { unitMultiplier } = priceConfig.value;
    const [min, max] = newFilters.price_range;
    minPriceInput.value = Math.round(min / unitMultiplier);
    maxPriceInput.value = Math.round(max / unitMultiplier);
  },
  { deep: true, immediate: true }
);

// 監聽分類變化，重設價格區間
watch(
  () => localFilters.value.category_id,
  (newCategoryId, oldCategoryId) => {
    if (newCategoryId !== oldCategoryId) {
      const config = priceConfig.value;
      localFilters.value.price_range = [
        0,
        config.presets[config.presets.length - 1].value[1],
      ];
    }
  }
);

// 已啟用的篩選條件數量
const activeFilterCount = computed(() => {
  const initial = getInitialFilters();
  return Object.entries(mainFilters.value).reduce((count, [key, value]) => {
    // 不將 category_id 視為使用者主動設定的篩選條件
    if (key === 'category_id') {
      return count;
    }

    const initialValue = initial[key];
    if (key === 'area_range') {
      return value[0] !== null || value[1] !== null ? count + 1 : count;
    }
    const isChanged = JSON.stringify(value) !== JSON.stringify(initialValue);
    if (
      isChanged &&
      value !== null &&
      value !== '' &&
      (!Array.isArray(value) || value.length > 0)
    ) {
      return count + 1;
    }
    return count;
  }, 0);
});

// 切換單一區域選擇
function toggleDistrict(zip) {
  const index = localFilters.value.districts.indexOf(zip);
  if (index > -1) {
    localFilters.value.districts.splice(index, 1);
  } else {
    localFilters.value.districts.push(zip);
  }
}

// 切換城市所有區域全選/取消
function toggleAllDistrictsInCity(shouldSelect) {
  const activeDistrictZips = districtsOfActiveCity.value.map((d) => d.zip);
  if (shouldSelect) {
    const newZips = [
      ...new Set([...localFilters.value.districts, ...activeDistrictZips]),
    ];
    localFilters.value.districts = newZips;
  } else {
    localFilters.value.districts = localFilters.value.districts.filter(
      (zip) => !activeDistrictZips.includes(zip)
    );
  }
}

// 設定價格區間
function setPriceRange(range) {
  localFilters.value.price_range = [...range];
}

// 判斷價格區間是否被選取
function isPriceRangeActive(range) {
  return (
    localFilters.value.price_range[0] === range[0] &&
    localFilters.value.price_range[1] === range[1]
  );
}

// 開啟篩選視窗
function openModal() {
  localFilters.value = JSON.parse(JSON.stringify(mainFilters.value));
  const firstSelectedCity = taiwanLocations.find((city) => {
    return city.districts.some((dist) =>
      localFilters.value.districts.includes(dist.zip)
    );
  });
  activeCity.value = firstSelectedCity
    ? firstSelectedCity.name
    : taiwanLocations[0]?.name || '';
  isModalOpen.value = true;
}

// 關閉篩選視窗
function closeModal() {
  isModalOpen.value = false;
  locationSelectOpen.value = false;
}

// 套用篩選並關閉視窗
function applyAndClose() {
  // 深拷貝 localFilters
  const filtersToEmit = JSON.parse(JSON.stringify(localFilters.value));

  // 1. 區域 ZIP 轉回名稱
  filtersToEmit.districts = filtersToEmit.districts
    .map((zip) => zipToDistrictMap.get(zip)?.name)
    .filter(Boolean);

  // 2. 由選擇的區域推導城市名稱
  const selectedCities = new Set();
  localFilters.value.districts.forEach((zip) => {
    const district = zipToDistrictMap.get(zip);
    if (district) {
      selectedCities.add(district.cityName);
    }
  });
  filtersToEmit.cities = Array.from(selectedCities);

  // 3. 格式化其他欄位
  const area = filtersToEmit.area_range;
  if (area && (area[0] !== null || area[1] !== null)) {
    filtersToEmit.area_range = `${area[0] || ''}-${area[1] || ''}`;
  } else {
    filtersToEmit.area_range = null;
  }

  // 4. 更新主篩選條件並發送事件
  mainFilters.value = {
    ...JSON.parse(JSON.stringify(localFilters.value)),
    cities: filtersToEmit.cities,
  };
  emit('applyFilters', filtersToEmit);
  closeModal();
}

// 清除當前編輯中的篩選條件
function resetLocalFilters() {
  const initialFilters = getInitialFilters();
  const category_id = localFilters.value.category_id;
  localFilters.value = { ...initialFilters, category_id };
  activeCity.value = taiwanLocations[0]?.name || '';
}

// 清除所有篩選條件
function resetAllFilters() {
  mainFilters.value = getInitialFilters();
  localFilters.value = getInitialFilters();
  activeCity.value = taiwanLocations[0]?.name || '';
  emit('applyFilters', {});
}

// --- 生命週期 & 監聽 ---

// 監聽來自父層的預設篩選條件變化
watch(
  () => props.defaultFilters.category_id,
  (newCatId) => {
    // 當 category_id 從父層異步更新時（例如，從 null 變為 1），
    // 需要將這個變動強制同步到組件的內部狀態。
    const newId = newCatId === null ? null : Number(newCatId);
    if (mainFilters.value.category_id !== newId) {
      mainFilters.value.category_id = newId;
      localFilters.value.category_id = newId;
    }
  }
);

onMounted(() => {
  attributeStore.ensureAttributes(); // 取得屬性資料

  // 初始化主篩選條件與本地篩選條件
  const initial = getInitialFilters();
  const defaults = props.defaultFilters || {};
  mainFilters.value = { ...initial, ...defaults };
  localFilters.value = JSON.parse(JSON.stringify(mainFilters.value));

  // 注意：此處已移除在 onMounted 時自動 emit 'applyFilters' 的行為。
  // 初始資料載入的責任已完全交由父組件 (PropertyListView) 透過 watcher 控制，
  // 這樣可以統一初始化的流程，並避免在不同載入情況下（正常導航 vs 強制刷新）發生重複呼叫 API 的問題。
});

// 提供外部重設方法
defineExpose({ resetAllFilters });
</script>

<style src="@vueform/slider/themes/default.css"></style>

<style scoped>
.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: opacity 0.3s ease;
}
.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
}

.modal-dialog {
  transition: transform 0.3s ease-out;
}

/* Desktop animation: fade-in and slide-down */
@media (min-width: 769px) {
  .modal-fade-enter-from .modal-dialog,
  .modal-fade-leave-to .modal-dialog {
    transform: translateY(-20px);
  }
}

/* Mobile animation: slide-up from bottom */
@media (max-width: 768px) {
  .modal-fade-enter-from .modal-dialog,
  .modal-fade-leave-to .modal-dialog {
    transform: translateY(100%);
  }
  /* The end state (translateY(0)) is the default, so no class is needed here for enter-to */
}

:deep(.slider-connect) {
  background: #3b82f6;
}
:deep(.slider-tooltip) {
  background: #3b82f6;
  border-color: #3b82f6;
}
:deep(.slider-handle) {
  box-shadow: 0 0 0 3px #fff, 0 0 0 6px rgba(59, 130, 246, 0.5);
  background: #fff;
  border: 3px solid #3b82f6;
}
</style>
