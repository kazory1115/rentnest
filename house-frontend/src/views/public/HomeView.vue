<template>
  <div class="bg-gray-50">
    <HeroCarousel />

    <div class="container mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div v-if="isLoading" class="flex justify-center items-center h-96">
        <LoadingSpinner />
      </div>
      <div v-else class="space-y-12">
        <!-- 熱門物件 Section -->
        <section v-if="popularProperties.length > 0">
          <div class="flex items-center justify-between mb-6">
            <h2 class="text-3xl font-extrabold text-gray-900 tracking-tight">
              <i class="fab fa-hotjar mr-2 text-red-500"></i>熱門物件
            </h2>
          </div>
          <PropertyList
            :properties="popularProperties"
            :show-category-tag="true"
          />
        </section>

        <!-- 動態生成每個分類的區塊 -->
        <section
          v-for="category in attributeStore.propertyCategories"
          :key="category.id"
        >
          <div class="flex items-center justify-between mb-6">
            <h2 class="text-3xl font-extrabold text-gray-900 tracking-tight">
              <i class="fas fa-home mr-2 text-gray-400"></i>最新{{
                category.name
              }}
            </h2>
            <router-link
              :to="`/category/${category.slug}`"
              class="text-sm font-semibold text-teal-500 hover:text-teal-400 transition-colors"
            >
              查看全部 →
            </router-link>
          </div>

          <div v-if="categorizedProperties[category.id]?.length > 0">
            <PropertyList :properties="categorizedProperties[category.id]" />
          </div>
          <div v-else class="text-center text-gray-500 py-8">
            目前沒有任何{{ category.name }}物件。
          </div>
        </section>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useAttributeStore } from '../../stores/attributes';
import { usePropertyStore } from '../../stores/property'; // 引入 Property Store
import apiClient from '../../api';
import HeroCarousel from '../../components/HeroCarousel.vue';
import PropertyList from '../../components/PropertyList.vue';
import LoadingSpinner from '../../components/LoadingSpinner.vue';
import PropertyFilter from '../../components/PropertyFilter.vue';

const attributeStore = useAttributeStore();
const categorizedProperties = ref({});
const popularProperties = ref([]);
const isLoading = ref(true);
const router = useRouter();
const propertyStore = usePropertyStore(); // 初始化 Property Store

const handleApplyFilters = (filters) => {
  propertyStore.setFilters(filters); // 設定篩選條件到 Property Store
  router.push({
    path: '/category/',
  });
};

// 取得熱門物件
const fetchPopularProperties = async () => {
  try {
    const response = await apiClient.get('/properties/popular');
    popularProperties.value = response.data;
  } catch (error) {
    console.error('Error fetching popular properties:', error);
  }
};

// 依分類取得最新物件
const fetchPropertiesByCategories = async () => {
  if (attributeStore.propertyCategories.length === 0) {
    await attributeStore.fetchAttributes();
  }
  const promises = attributeStore.propertyCategories.map((category) =>
    apiClient
      .get('/properties', {
        params: {
          category_id: category.id,
          limit: 6, // 每個分類最多顯示 6 筆
          no_pagination: true, // 新增此參數
        },
      })
      .then((response) => ({
        categoryId: category.id,
        properties: response.data.data,
      }))
  );
  try {
    const results = await Promise.all(promises);
    results.forEach((result) => {
      categorizedProperties.value[result.categoryId] = result.properties;
    });
  } catch (error) {
    console.error('Error fetching categorized properties:', error);
  }
};

// 平行執行所有 API 請求
onMounted(async () => {
  isLoading.value = true;
  await Promise.all([fetchPopularProperties(), fetchPropertiesByCategories()]);
  isLoading.value = false;
});
</script>

<style scoped>
/* HomeView styles */
</style>
