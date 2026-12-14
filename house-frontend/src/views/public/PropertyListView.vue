<template>
  <div class="min-h-screen bg-slate-50">
    <div class="container mx-auto px-4 py-8 md:px-6">
      <LoadingSkeleton v-if="isLoading && !attributesReady" variant="listing" label="物件列表載入中" />
      <LoadError v-else-if="!attributesReady || !hasCategories || categoryNotFound" :message="loadError || (categoryNotFound ? '找不到這個物件分類。' : '目前沒有可用的物件分類。')" :retryable="!attributesReady" @retry="retryLoad" />
      <template v-else>
        <header class="mb-8">
          <h1 class="flex items-center text-4xl font-bold tracking-tight text-slate-800">
            <i class="fas fa-home mr-4 text-teal-400"></i>{{ categoryTitle }}
          </h1>
          <p class="mt-2 text-slate-500">在這裡尋找最適合您的下一個家。</p>
        </header>
        <PropertyFilter @applyFilters="handleApplyFilters" :total-properties="propertyStore.pagination.total" :is-loading="isLoading" :default-filters="initialFilterProps" />
        <main class="mt-8">
          <LoadingSkeleton v-if="isLoading" variant="cards" label="搜尋物件載入中" />
          <LoadError v-else-if="loadError" :message="loadError" @retry="retryLoad" />
          <div v-else-if="propertyStore.properties.length === 0" class="py-16 text-center text-gray-500">
            <div class="mb-4 inline-block rounded-full bg-slate-200/60 p-6"><i class="fas fa-search-minus text-5xl text-slate-400"></i></div>
            <h3 class="text-2xl font-semibold text-slate-700">找不到符合的物件</h3>
            <p class="mt-2 text-slate-500">請嘗試放寬您的篩選條件，或稍後再試。</p>
          </div>
          <PropertyList v-else :properties="propertyStore.properties" />
        </main>
        <footer v-if="!isLoading && !loadError && propertyStore.pagination.lastPage > 1" class="mt-12">
          <Pagination :currentPage="propertyStore.pagination.currentPage" :lastPage="propertyStore.pagination.lastPage" @goToPage="handleGoToPage" />
        </footer>
      </template>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { usePropertyStore } from '../../stores/property';
import { useAttributeStore } from '../../stores/attributes';
import PropertyFilter from '../../components/PropertyFilter.vue';
import PropertyList from '../../components/PropertyList.vue';
import Pagination from '../../components/Pagination.vue';
import LoadingSkeleton from '../../components/common/LoadingSkeleton.vue';
import LoadError from '../../components/common/LoadError.vue';

const props = defineProps({ categorySlug: String });
const propertyStore = usePropertyStore();
const attributeStore = useAttributeStore();
const initialLoading = ref(true);
const attributesReady = computed(() => attributeStore.hasLoaded);
const hasCategories = computed(() => attributeStore.propertyCategories.length > 0);
const category = computed(() => attributeStore.propertyCategories.find((item) => item.slug === props.categorySlug));
const categoryId = computed(() => category.value?.id ?? null);
const categoryNotFound = computed(() => hasCategories.value && Boolean(props.categorySlug) && !category.value);
const categoryTitle = computed(() => category.value ? `${category.value.name}列表` : '全部物件');
const initialFilterProps = computed(() => ({ category_id: categoryId.value }));
const isLoading = computed(() => initialLoading.value || attributeStore.isLoading || propertyStore.isLoading);
const loadError = computed(() => attributeStore.error || propertyStore.error);
let requestedCategory;

const fetchData = async (force = false) => {
  if (!attributesReady.value || !hasCategories.value || categoryNotFound.value) return;
  if (!force && requestedCategory === categoryId.value) return;
  requestedCategory = categoryId.value;
  await propertyStore.setFilters({ category_id: categoryId.value });
};

const retryLoad = async () => {
  if (!attributesReady.value || attributeStore.error) {
    requestedCategory = undefined;
    await attributeStore.ensureAttributes();
    await fetchData();
  } else {
    await fetchData(true);
  }
};
const handleApplyFilters = (filters) => propertyStore.setFilters({ ...filters });
const handleGoToPage = (page) => propertyStore.fetchProperties(page);

watch([attributesReady, hasCategories, categoryId, () => props.categorySlug], () => fetchData());
onMounted(async () => {
  try {
    await attributeStore.ensureAttributes();
    await fetchData();
  } finally {
    initialLoading.value = false;
  }
});
</script>
