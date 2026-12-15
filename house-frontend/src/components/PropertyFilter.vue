<template>
  <div :class="['rn-interactive', { 'mb-6': !home }]">
    <PropertySearchBar
      :inert="isModalOpen"
      v-model:range="mainFilters.price_range"
      :home="home"
      :editing="isModalOpen"
      :category="slug"
      :count="activeFilterCount"
      :location-label="locationLabel"
      @category="changeCategory"
      @clear-location="clearLocation"
      @clear="clearDraft"
      @search="submitSearch"
    >
      <template #conditions>
        <button
          v-for="chip in advancedConditions"
          :key="chip.key"
          type="button"
          class="condition"
          :aria-label="'移除' + chip.label"
          @click="removeCondition(chip)"
        >
          {{ chip.label }} <span aria-hidden="true">×</span>
        </button>
      </template>
      <template #region>
        <PropertyFilterLocationFields
          v-if="!isModalOpen"
          v-model:open="quickOpen"
          v-model:active-city="quickCity"
          :model-value="mainFilters.districts"
          :cities="citiesFor(mainFilters)"
          @update:model-value="updateDistricts($event, mainFilters)"
          @update:cities="updateCities($event, mainFilters)"
        />
        <span v-else>{{ locationLabel || '選擇地區' }}</span>
      </template>
      <template #advanced>
        <button
          type="button"
          ref="filterButton"
          aria-haspopup="dialog"
          @click="openModal"
          class="advanced-button"
        >
          <i class="fas fa-sliders-h" aria-hidden="true"></i>進階篩選
          <span
            v-if="activeFilterCount > 0"
            :aria-label="'已套用 ' + activeFilterCount + ' 個篩選條件'"
            class="filter-count"
            >{{ activeFilterCount }}</span
          >
        </button>
      </template>
    </PropertySearchBar>
    <div v-if="!home">
      <div class="mt-3 text-sm text-gray-500" aria-live="polite">
        <span v-if="hasEdits">條件已變更，按「搜尋房源」更新結果。</span>
        <span v-else-if="isLoading" role="status" aria-label="搜尋結果載入中"
          ><SkeletonBlock class="h-4 w-32" /><span class="sr-only"
            >搜尋結果載入中</span
          ></span
        >
        <span v-else-if="totalProperties > 0"
          >找到 {{ totalProperties }} 間符合的房屋</span
        >
        <span v-else>找不到符合條件的房屋</span>
      </div>
    </div>

    <LoadError
      v-if="attributeStore.error && !home"
      :message="attributeStore.error"
      @retry="attributeStore.ensureAttributes()"
    />

    <!-- Filter Modal -->
    <transition name="modal-fade">
      <div
        v-if="isModalOpen"
        class="fixed inset-0 bg-black bg-opacity-60 z-40 flex justify-center items-end md:items-center"
        @click.self="closeModal"
      >
        <div
          ref="dialog"
          role="dialog"
          aria-modal="true"
          aria-labelledby="property-filter-title"
          @keydown="handleDialogKeys"
          class="modal-dialog bg-[var(--color-page)] rounded-t-2xl md:rounded-2xl shadow-2xl w-full max-w-4xl max-h-[85vh] flex flex-col"
          @click.stop
        >
          <div
            class="p-5 border-b border-gray-200 flex justify-between items-center flex-shrink-0"
          >
            <h2
              id="property-filter-title"
              class="text-xl font-bold text-gray-800 flex items-center"
            >
              <i class="fas fa-filter text-gray-400 mr-3"></i>詳細篩選條件
            </h2>
            <button
              type="button"
              ref="closeButton"
              aria-label="關閉篩選"
              @click="closeModal"
              class="w-9 h-9 bg-gray-200 hover:bg-gray-300 rounded-full flex items-center justify-center transition-colors"
            >
              <i class="fas fa-times text-gray-600"></i>
            </button>
          </div>

          <div
            class="p-4 sm:p-6 flex-grow overflow-y-auto overscroll-contain grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6"
            @click="locationSelectOpen = false"
          >
            <!-- Left Column -->
            <div class="space-y-6">
              <section>
                <h3 class="text-base font-semibold text-gray-700 mb-3">
                  地區 & 關鍵字
                </h3>
                <div class="space-y-4">
                  <PropertyFilterLocationFields
                    v-model:open="locationSelectOpen"
                    v-model:active-city="activeCity"
                    :model-value="localFilters.districts"
                    :cities="selectedCities"
                    @update:model-value="updateDistricts"
                    @update:cities="updateCities"
                  />
                  <input
                    type="text"
                    v-model="localFilters.keyword"
                    placeholder="標題、地址、描述..."
                    class="w-full px-4 py-2.5 bg-white border border-[var(--color-control-border)] rounded-lg shadow-sm focus:ring-2 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)] text-left flex justify-between items-center"
                  />
                </div>
              </section>

              <section>
                <h3 class="text-base font-semibold text-gray-700 mb-3">
                  類型 & 格局
                </h3>
                <div class="space-y-4">
                  <div class="grid grid-cols-1 gap-4">
                    <div class="relative">
                      <select
                        v-model.number="localFilters.type_id"
                        class="w-full px-4 py-2.5 bg-white border-[var(--color-control-border)] rounded-lg shadow-sm focus:ring-2 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)] appearance-none disabled:bg-[var(--color-disabled-surface)] disabled:text-[var(--color-disabled)]"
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
                          class="w-full px-4 py-2.5 bg-white border-[var(--color-control-border)] rounded-lg shadow-sm focus:ring-2 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)] appearance-none"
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
                          class="w-full px-4 py-2.5 bg-white border-[var(--color-control-border)] rounded-lg shadow-sm focus:ring-2 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)] appearance-none"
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

              <PropertyFilterPriceFields
                v-model:price-range="localFilters.price_range"
                v-model:min-area="localFilters.area_range[0]"
                v-model:max-area="localFilters.area_range[1]"
                :category-slug="slug"
              />
              <section>
                <h3 class="text-base font-semibold text-gray-700 mb-3">
                  房屋屬性
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label class="text-sm font-medium text-gray-600"
                      >建築完成年份</label
                    >
                    <div class="flex items-center space-x-2 mt-1">
                      <input
                        type="number"
                        v-model.number="localFilters.construction_year_min"
                        placeholder="最低"
                        class="w-full px-3 py-2 bg-white border-[var(--color-control-border)] rounded-lg shadow-sm text-center focus:ring-1 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)]"
                      />
                      <span class="text-gray-500">-</span>
                      <input
                        type="number"
                        v-model.number="localFilters.construction_year_max"
                        placeholder="最高"
                        class="w-full px-3 py-2 bg-white border-[var(--color-control-border)] rounded-lg shadow-sm text-center focus:ring-1 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)]"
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
                        class="w-full px-3 py-2 bg-white border-[var(--color-control-border)] rounded-lg shadow-sm text-center focus:ring-1 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)]"
                      />
                      <span class="text-gray-500">-</span>
                      <input
                        type="number"
                        v-model.number="localFilters.floor_max"
                        placeholder="最高"
                        class="w-full px-3 py-2 bg-white border-[var(--color-control-border)] rounded-lg shadow-sm text-center focus:ring-1 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)]"
                      />
                    </div>
                  </div>
                  <span v-if="slug === 'rent'">
                    <div>
                      <label class="text-sm font-medium text-gray-600"
                        >出租方式</label
                      >
                      <div class="relative mt-1">
                        <select
                          v-model="localFilters.lease_type"
                          class="w-full px-4 py-2.5 bg-white border-[var(--color-control-border)] rounded-lg shadow-sm focus:ring-2 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)] appearance-none"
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
                        class="w-full px-3 py-2 bg-white border-[var(--color-control-border)] rounded-lg shadow-sm focus:ring-1 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)] mt-1"
                      />
                    </div>
                  </span>
                </div>
              </section>
            </div>

            <!-- Right Column -->
            <div class="space-y-6">
              <section v-if="slug === 'rent'">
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
                          class="sr-only filter-option"
                        />
                        <div
                          class="px-3 py-1.5 bg-white border rounded-full text-sm font-medium transition-all"
                          :class="
                            localFilters.identity_requirement_ids.includes(
                              option.id
                            )
                              ? 'rn-selected'
                              : 'text-gray-700 hover:bg-gray-100 border-[var(--color-control-border)]'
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
                        class="w-full px-4 py-2.5 bg-white border-[var(--color-control-border)] rounded-lg shadow-sm focus:ring-2 focus:ring-[var(--color-focus)] focus:border-[var(--color-focus)] appearance-none"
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
                      class="sr-only filter-option"
                    />
                    <div
                      class="px-3 py-1.5 bg-white border rounded-full text-sm font-medium transition-all"
                      :class="
                        localFilters[group.key].includes(option.id)
                          ? 'rn-selected'
                          : 'text-gray-700 hover:bg-gray-100 border-[var(--color-control-border)]'
                      "
                    >
                      {{ option.name }}
                    </div>
                  </label>
                </div>
              </section>
            </div>
          </div>

          <p
            v-if="dialogError"
            class="px-4 py-2 text-sm text-red-700"
            role="alert"
          >
            {{ dialogError }}
          </p>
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
            <button @click="applyAndClose" class="rn-primary">搜尋房屋</button>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script setup>
// 引入 Vue 相關 API
import { ref, nextTick, onMounted, computed, watch } from 'vue';
import PropertySearchBar from './PropertySearchBar.vue';
import { budgetError } from '../utils/searchBudget';
import SkeletonBlock from './common/SkeletonBlock.vue';
import LoadError from './common/LoadError.vue';
// 引入第三方元件
import PropertyFilterPriceFields from './PropertyFilterPriceFields.vue';
import PropertyFilterLocationFields from './PropertyFilterLocationFields.vue';
// 狀態管理
import { useAttributeStore } from '../stores/attributes';
// 台灣地區資料
import { taiwanLocations } from '../utils/taiwan-locations.js';
import {
  districtKeysForSearch,
  districtSearchKey,
} from '../utils/propertySearch';

// 定義事件
const emit = defineEmits(['applyFilters', 'search']);
// 定義 props
const props = defineProps({
  home: Boolean,
  totalProperties: { type: Number, default: 0 },
  isLoading: { type: Boolean, default: false },
  defaultFilters: { type: Object, default: () => ({}) },
});

// --- 狀態 ---
const saved = props.home ? window.history.state?.homeSearch : null;
const slug = ref(saved?.slug || (props.home ? 'rent' : ''));
const quickOpen = ref(false);
const quickCity = ref(taiwanLocations[0]?.name || '');
const filterButton = ref(null);
const dialog = ref(null);
const closeButton = ref(null);
const isModalOpen = ref(false); // 篩選視窗開關
const locationSelectOpen = ref(false); // 地區選擇器開關
const activeCity = ref(taiwanLocations[0]?.name || ''); // 目前選擇的城市
const attributeStore = useAttributeStore(); // 屬性資料

// 取得初始篩選條件
const getInitialFilters = () => ({
  keyword: '',
  cities: [], // 城市名稱
  districts: [], // 城市與行政區組成的選項識別值
  districtNames: [],
  category_id: null,
  type_id: null,
  price_range: [0, null],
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
const appliedDraft = ref('');
const hasEdits = computed(
  () => JSON.stringify(mainFilters.value) !== appliedDraft.value
);
const localFilters = ref(getInitialFilters()); // 當前編輯中的篩選條件

// --- 計算屬性 ---

// 篩選選項資料
const filterOptions = computed(() => ({
  amenities: attributeStore.amenities,
  features: attributeStore.features,
  furniture: attributeStore.furniture,
  living_conveniences: attributeStore.living_conveniences,
  transportation_options: attributeStore.transportation_options,
  identity_requirements: attributeStore.identity_requirements,

  property_types: attributeStore.propertyTypes,
}));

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

const citiesFor = (filters) =>
  filters.districts.length || filters.districtNames.length
    ? []
    : filters.cities;
const selectedCities = computed(() => citiesFor(localFilters.value));
const locationLabel = computed(() => {
  const { districts, cities, districtNames } = mainFilters.value;
  if (districts.length > 3) return '已選 ' + districts.length + ' 個行政區';
  return (
    districts.length ? districts : districtNames.length ? districtNames : cities
  ).join('、');
});
const dialogError = computed(() => {
  const [min, max] = localFilters.value.area_range;
  if (
    min < 0 ||
    max < 0 ||
    (min != null && min !== '' && max != null && max !== '' && min > max)
  )
    return '請確認坪數範圍，最小坪數不可大於最大坪數。';
  return budgetError(localFilters.value.price_range);
});
function clearLocation() {
  updateCities([], mainFilters.value);
}
function clearDraft() {
  mainFilters.value = {
    ...getInitialFilters(),
    category_id: mainFilters.value.category_id,
  };
  quickOpen.value = false;
}
function changeCategory(next) {
  slug.value = next;
  const category = attributeStore.propertyCategories.find(
    (item) => item.slug === next
  );
  Object.assign(mainFilters.value, {
    category_id: category?.id ?? null,
    lease_type: '',
    move_in_date: '',
    gender_requirement: '',
    identity_requirement_ids: [],
  });
  quickOpen.value = false;
}
const advancedConditions = computed(() => {
  const filters = mainFilters.value;
  const options = filterOptions.value;
  const chips = [];
  const name = (items, id) =>
    items.find((item) => Number(item.id) === Number(id))?.name ?? '#' + id;
  const add = (key, title, format = String) => {
    const value = filters[key];
    if (value != null && value !== '')
      chips.push({ key, label: title + format(value) });
  };
  add('keyword', '關鍵字：');
  add('type_id', '類型：', (id) => name(options.property_types, id));
  add('bedrooms', '', (n) => n + ' 房以上');
  add('bathrooms', '', (n) => n + ' 衛以上');
  const [low, high] = filters.area_range.map((value) =>
    value === '' ? null : value
  );
  if (low != null || high != null) {
    chips.push({
      key: 'area_range',
      label:
        low == null
          ? high + ' 坪以下'
          : high == null
            ? low + ' 坪以上'
            : low + '–' + high + ' 坪',
    });
  }
  add('construction_year_min', '建築年份從 ');
  add('construction_year_max', '建築年份至 ');
  add('floor_min', '最低樓層 ');
  add('floor_max', '最高樓層 ');
  add('lease_type', '', (type) => (type === 'short' ? '短租' : '長租'));
  add('move_in_date', '可遷入：');
  add(
    'gender_requirement',
    '性別：',
    (gender) =>
      ({ any: '皆可', male: '男性', female: '女性' })[gender] ?? gender
  );
  for (const key of [
    'identity_requirement_ids',
    'features',
    'amenities',
    'furniture',
    'living_conveniences',
    'transportation_options',
  ]) {
    const list =
      key === 'identity_requirement_ids'
        ? options.identity_requirements
        : options[key];
    for (const id of filters[key])
      chips.push({
        key: key + ':' + id,
        group: key,
        id,
        label: name(list, id),
      });
  }
  return chips;
});
function removeCondition({ key, group, id }) {
  const draft = mainFilters.value;
  if (group) draft[group] = draft[group].filter((value) => value !== id);
  else draft[key] = getInitialFilters()[key];
}
const activeFilterCount = computed(() => {
  const [min, max] = mainFilters.value.price_range;
  return (
    advancedConditions.value.length +
    Number(Boolean(locationLabel.value)) +
    Number(min > 0 || max != null)
  );
});

// 切換單一區域選擇
function updateDistricts(districts, draft = localFilters.value) {
  Object.assign(draft, { districts, cities: [], districtNames: [] });
}

function updateCities(cities, draft = localFilters.value) {
  Object.assign(draft, { cities, districts: [], districtNames: [] });
}

function openModal() {
  quickOpen.value = false;
  localFilters.value = JSON.parse(JSON.stringify(mainFilters.value));
  const firstSelectedCity = taiwanLocations.find((city) => {
    return city.districts.some((dist) =>
      localFilters.value.districts.includes(
        districtSearchKey(city.name, dist.name)
      )
    );
  });
  activeCity.value =
    firstSelectedCity?.name ??
    selectedCities.value[0] ??
    taiwanLocations[0]?.name ??
    '';
  isModalOpen.value = true;
  nextTick(() => closeButton.value?.focus({ preventScroll: true }));
}

// 關閉篩選視窗
function closeModal() {
  isModalOpen.value = false;
  locationSelectOpen.value = false;
  nextTick(() => filterButton.value?.focus({ preventScroll: true }));
}

// 套用篩選並關閉視窗
function handleDialogKeys(event) {
  if (event.key === 'Escape') {
    event.preventDefault();
    closeModal();
  }
  if (event.key !== 'Tab') return;
  const controls = [
    ...dialog.value.querySelectorAll(
      'button, input, select, textarea, a[href], [tabindex]'
    ),
  ].filter(
    (element) =>
      element.tabIndex >= 0 &&
      !element.disabled &&
      element.getClientRects().length
  );
  const first = controls[0];
  const last = controls.at(-1);
  if (event.shiftKey && document.activeElement === first) {
    event.preventDefault();
    last.focus();
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault();
    first.focus();
  }
}

function applyAndClose() {
  if (dialogError.value) return;
  mainFilters.value = JSON.parse(JSON.stringify(localFilters.value));
  quickCity.value = activeCity.value;
  submitSearch();
  closeModal();
}

function submitSearch() {
  quickOpen.value = false;
  const { districts, districtNames, price_range, area_range, ...filters } =
    mainFilters.value;
  const [min, max] = price_range;
  const [minArea, maxArea] = area_range.map((value) =>
    value === '' ? null : value
  );
  const payload = {
    ...filters,
    districts: districtNames,
    district_keys: districts,
    min_price: min || null,
    max_price: max,
    area_range:
      minArea === null && maxArea === null
        ? null
        : `${minArea ?? ''}-${maxArea ?? ''}`,
  };
  if (props.home) {
    const homeSearch = {
      slug: slug.value,
      filters: JSON.parse(JSON.stringify(mainFilters.value)),
    };
    window.history.replaceState({ ...window.history.state, homeSearch }, '');
    emit('search', slug.value, payload);
  } else {
    appliedDraft.value = JSON.stringify(mainFilters.value);
    emit('applyFilters', payload);
  }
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
  appliedDraft.value = JSON.stringify(mainFilters.value);
  localFilters.value = getInitialFilters();
  slug.value = props.home ? 'rent' : '';
  activeCity.value = taiwanLocations[0]?.name || '';
  emit('applyFilters', {});
}

// --- 生命週期 & 監聽 ---

// 監聽來自父層的預設篩選條件變化
watch(
  () => JSON.stringify(props.defaultFilters),
  () => {
    const { min_price, max_price, area_range, district_keys, ...defaults } =
      props.defaultFilters;
    const areaBounds =
      typeof area_range === 'string' ? area_range.split('-') : [];
    mainFilters.value = {
      ...getInitialFilters(),
      ...defaults,
      category_id:
        defaults.category_id == null ? null : Number(defaults.category_id),
      districtNames: defaults.districts ?? [],
      districts: districtKeysForSearch({ ...defaults, district_keys }),
      price_range: [min_price ?? 0, max_price ?? null],
      area_range: [0, 1].map((index) =>
        areaBounds[index] ? Number(areaBounds[index]) : null
      ),
    };
    appliedDraft.value = JSON.stringify(mainFilters.value);
    if (props.home && saved?.filters)
      mainFilters.value = { ...getInitialFilters(), ...saved.filters };
    if (!props.home)
      slug.value =
        attributeStore.propertyCategories.find(
          (item) => Number(item.id) === mainFilters.value.category_id
        )?.slug ?? '';
    quickCity.value =
      mainFilters.value.districts[0]?.split('/')[0] ||
      mainFilters.value.cities[0] ||
      taiwanLocations[0]?.name ||
      '';
    quickOpen.value = false;
    localFilters.value = JSON.parse(JSON.stringify(mainFilters.value));
  },
  { immediate: true }
);

onMounted(() => {
  attributeStore.ensureAttributes();
});

// 提供外部重設方法
defineExpose({ resetAllFilters });
</script>

<style scoped>
.advanced-button {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  padding: 0.65rem 0.9rem;
  border: 1px solid var(--color-primary);
  border-radius: 0.65rem;
  color: var(--color-primary);
  font-weight: 700;
}
.advanced-button:hover {
  background: var(--color-primary-soft);
}
.filter-count {
  position: absolute;
  top: -0.6rem;
  right: -0.5rem;
  background: var(--color-primary);
  color: white;
  font-size: 0.75rem;
  border-radius: 1rem;
  min-width: 1.35rem;
  line-height: 1.35rem;
}
.filter-option:focus-visible + div {
  outline: 2px solid var(--color-focus);
  outline-offset: 2px;
}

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

@media (prefers-reduced-motion: reduce) {
  .modal-fade-enter-active,
  .modal-fade-leave-active,
  .modal-dialog {
    transition: none;
  }
}
</style>
