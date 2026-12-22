<template>
  <div class="rn-page rn-interactive min-h-screen">
    <div class="rn-container py-8">
      <LoadingSkeleton
        v-if="isLoading && !attributesReady"
        variant="listing"
        label="物件列表載入中"
      />
      <LoadError
        v-else-if="!attributesReady || !hasCategories || categoryNotFound"
        :message="
          loadError ||
          (categoryNotFound
            ? '找不到這個物件分類。'
            : '目前沒有可用的物件分類。')
        "
        :retryable="!attributesReady"
        @retry="retryLoad"
      />
      <template v-else>
        <header class="mb-8">
          <h1
            class="flex items-center text-4xl font-bold tracking-tight text-slate-800"
          >
            <i class="fas fa-home mr-4 text-[var(--color-primary)]"></i
            >{{ categoryTitle }}
          </h1>
          <p class="mt-2 text-slate-500">在這裡尋找最適合您的下一個家。</p>
        </header>
        <PropertyFilter
          @applyFilters="handleApplyFilters"
          :total-properties="propertyStore.pagination.total"
          :is-loading="isLoading"
          :default-filters="initialFilterProps"
        />
        <main class="mt-8">
          <LoadingSkeleton
            v-if="isLoading"
            variant="cards"
            label="搜尋物件載入中"
          />
          <LoadError
            v-else-if="loadError"
            :message="loadError"
            :retryable="!validationMessage"
            @retry="retryLoad"
          />
          <div
            v-else-if="propertyStore.properties.length === 0"
            class="rn-empty py-16 text-center"
          >
            <div class="mb-4 inline-block rounded-full bg-slate-200/60 p-6">
              <i class="fas fa-search-minus text-5xl text-slate-400"></i>
            </div>
            <h3 class="text-2xl font-semibold text-slate-700">
              找不到符合的物件
            </h3>
            <p class="mt-2 text-slate-500">
              請嘗試放寬您的篩選條件，或稍後再試。
            </p>
          </div>
          <PropertyList v-else :properties="propertyStore.properties" />
        </main>
        <footer
          v-if="
            !isLoading && !loadError && propertyStore.pagination.lastPage > 1
          "
          class="mt-12"
        >
          <Pagination
            :currentPage="propertyStore.pagination.currentPage"
            :lastPage="propertyStore.pagination.lastPage"
            @goToPage="handleGoToPage"
          />
        </footer>
      </template>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { usePropertyStore } from '../../stores/property';
import { useAttributeStore } from '../../stores/attributes';
import {
  buildSearchLocation,
  parseSearch,
  serializeSearch,
} from '../../utils/propertySearch';
import PropertyFilter from '../../components/PropertyFilter.vue';
import PropertyList from '../../components/PropertyList.vue';
import Pagination from '../../components/Pagination.vue';
import LoadingSkeleton from '../../components/common/LoadingSkeleton.vue';
import LoadError from '../../components/common/LoadError.vue';

const props = defineProps({ categorySlug: String });
const propertyStore = usePropertyStore();
const attributeStore = useAttributeStore();
const route = useRoute();
const router = useRouter();
const initialLoading = ref(true);
const attributesReady = computed(() => attributeStore.hasLoaded);
const hasCategories = computed(
  () => attributeStore.propertyCategories.length > 0
);
const search = computed(() =>
  parseSearch(
    route.query,
    attributeStore.propertyCategories,
    props.categorySlug
  )
);
const category = computed(() => search.value.category);
const categoryNotFound = computed(() => search.value.categoryNotFound);
const categoryTitle = computed(() =>
  category.value ? `${category.value.name}列表` : '全部物件'
);
const initialFilterProps = computed(() => search.value.filters);
const isLoading = computed(
  () =>
    initialLoading.value || attributeStore.isLoading || propertyStore.isLoading
);
const validationMessage = computed(() =>
  Object.values(propertyStore.fieldErrors).flat().join(' ')
);
const loadError = computed(
  () => attributeStore.error || validationMessage.value || propertyStore.error
);
const searchKey = computed(() => {
  if (!attributesReady.value || !hasCategories.value || categoryNotFound.value)
    return null;
  const { filters, page } = search.value;
  return JSON.stringify([filters.category_id, serializeSearch(filters, page)]);
});

function fetchData() {
  const { filters, page } = search.value;
  return propertyStore.search(filters, page);
}

const retryLoad = async () => {
  if (!attributesReady.value || attributeStore.error) {
    await attributeStore.ensureAttributes();
  } else if (searchKey.value) {
    await fetchData();
  }
};
const handleApplyFilters = (filters) =>
  router.push(buildSearchLocation(filters, attributeStore.propertyCategories));
const handleGoToPage = (page) =>
  router.push(
    buildSearchLocation(
      search.value.filters,
      attributeStore.propertyCategories,
      page
    )
  );

watch(
  searchKey,
  (key) => {
    if (key) void fetchData();
    else propertyStore.invalidateSearch();
  },
  { immediate: true, flush: 'post' }
);
onMounted(async () => {
  try {
    await attributeStore.ensureAttributes();
  } finally {
    initialLoading.value = false;
  }
});
onUnmounted(() => propertyStore.invalidateSearch());
</script>
