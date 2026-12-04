<template>
  <div class="bg-slate-50 min-h-screen" v-if="categoryId">
    <div class="container mx-auto px-4 md:px-6 py-8">
      <!-- Header -->
      <header class="mb-8">
        <h1
          class="text-4xl md:text-4xl font-bold text-slate-800 tracking-tight flex items-center"
        >
          <i class="fas fa-home mr-4 text-teal-400"></i>
          <span>{{ categoryTitle }}</span>
        </h1>
        <p class="text-slate-500 mt-2">在這裡尋找最適合您的下一個家。</p>
      </header>

      <!-- Filter Component -->
      <PropertyFilter
        @applyFilters="handleApplyFilters"
        :total-properties="propertyStore.pagination.total"
        :default-filters="initialFilterProps"
      />

      <!-- Main Content -->
      <main class="mt-8">
        <LoadingSpinner v-if="isLoading" />

        <div
          v-else-if="propertyStore.properties.length === 0"
          class="text-center text-gray-500 py-16"
        >
          <div class="inline-block bg-slate-200/60 p-6 rounded-full mb-4">
            <i class="fas fa-search-minus text-5xl text-slate-400"></i>
          </div>
          <h3 class="text-2xl font-semibold text-slate-700">
            找不到符合的物件
          </h3>
          <p class="text-slate-500 mt-2">
            請嘗試放寬您的篩選條件，或稍後再試。
          </p>
        </div>

        <PropertyList v-else :properties="propertyStore.properties" />
      </main>

      <!-- Pagination -->
      <footer class="mt-12">
        <Pagination
          v-if="propertyStore.pagination.lastPage > 1"
          :currentPage="propertyStore.pagination.currentPage"
          :lastPage="propertyStore.pagination.lastPage"
          @goToPage="handleGoToPage"
        />
      </footer>
    </div>
  </div>
  <div v-else>
    <LoadingSpinner v-if="isLoading" />
  </div>
</template>

<script setup>
import { defineProps, computed, watch, onMounted } from 'vue';
import { usePropertyStore } from '../../stores/property';
import { useAttributeStore } from '../../stores/attributes';
import PropertyFilter from '../../components/PropertyFilter.vue';
import PropertyList from '../../components/PropertyList.vue';
import Pagination from '../../components/Pagination.vue';
import LoadingSpinner from '../../components/LoadingSpinner.vue';

const props = defineProps({
  categorySlug: String,
});

const propertyStore = usePropertyStore();
const attributeStore = useAttributeStore();

// 綜合加載狀態：屬性未就緒 或 屬性請求中，都視為加載中
const isLoading = computed(() => {
  const attributesReady = attributeStore.propertyCategories.length > 0;
  return propertyStore.isLoading || !attributesReady;
});

// 根據 categorySlug 獲取對應的 category_id
const categoryId = computed(() => {
  if (attributeStore.propertyCategories.length === 0) return null;
  const category = attributeStore.propertyCategories.find(
    (cat) => cat.slug === props.categorySlug
  );
  return category ? category.id : null;
});

// 準備傳遞給 PropertyFilter 的 defaultFilters
const initialFilterProps = computed(() => ({
  category_id: categoryId.value,
}));

const category = computed(() => {
  if (attributeStore.propertyCategories.length === 0) return null;
  return attributeStore.propertyCategories.find(
    (cat) => cat.slug === props.categorySlug
  );
});

const categoryTitle = computed(() => {
  return category.value ? category.value.name + '列表' : '物件列表';
});

const handleApplyFilters = (filters) => {
  propertyStore.setFilters({ ...filters });
};

const handleGoToPage = (page) => {
  propertyStore.fetchProperties(page);
};

// 採取更穩健的數據獲取策略，以徹底解決重複呼叫 API 的問題。
// 創建一個包含所有前置條件檢查的 fetchData 函數。
const fetchData = () => {
  // 條件1：必須有 slug
  if (!props.categorySlug) return;
  // 條件2：必須已載入所有分類
  if (attributeStore.propertyCategories.length === 0) return;

  const category = attributeStore.propertyCategories.find(
    (cat) => cat.slug === props.categorySlug
  );
  const categoryId = category ? category.id : null;

  // 條件3：必須找到有效的 categoryId
  if (!categoryId) return;

  // 條件4：如果 store 中已是正確的分類，則不重複請求
  if (propertyStore.filters.category_id === categoryId) return;

  // 所有條件滿足，執行篩選
  propertyStore.setFilters({ category_id: categoryId });
};

// 在多個可能的時間點嘗試觸發 fetchData，但只有在所有條件都滿足時它才會真正執行。
// 1. 當分類列表載入完成時
watch(() => attributeStore.propertyCategories, fetchData);
// 2. 當頁面的 slug 變化時 (例如，在分類頁之間導航)
watch(() => props.categorySlug, fetchData);
// 3. 在組件掛載時 (處理所有數據都已存在的情況，例如瀏覽器返回)
onMounted(fetchData);
</script>

<style scoped>
/* PropertyListView styles */
</style>
