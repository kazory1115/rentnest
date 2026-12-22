<template>
  <div class="home-page rn-page rn-interactive">
    <section class="search-section" aria-labelledby="home-heading">
      <div class="rn-container">
        <h1 id="home-heading">找房，從這裡開始</h1>
        <PropertyFilter home @search="search" />
      </div>
    </section>

    <div class="rn-container property-sections">
      <LoadingSkeleton v-if="isLoading" variant="home" label="首頁物件載入中" />
      <div v-else class="property-content">
        <LoadError v-if="loadError" :message="loadError" @retry="loadHome" />
        <section v-if="popularProperties.length > 0">
          <div class="section-heading">
            <h2>熱門房源</h2>
            <router-link to="/category" class="section-link rn-link"
              >瀏覽全部 <span aria-hidden="true">→</span></router-link
            >
          </div>
          <PropertyList
            :properties="popularProperties"
            :show-category-tag="true"
          />
        </section>

        <section
          v-for="category in attributeStore.propertyCategories"
          :key="category.id"
        >
          <div class="section-heading">
            <h2>最新{{ category.name }}</h2>
            <router-link
              :to="`/category/${category.slug}`"
              class="section-link rn-link"
            >
              查看全部 <span aria-hidden="true">→</span>
            </router-link>
          </div>

          <div v-if="categorizedProperties[category.id]?.length > 0">
            <PropertyList :properties="categorizedProperties[category.id]" />
          </div>
          <div
            v-else-if="categorizedProperties[category.id]"
            class="home-empty rn-empty"
          >
            目前沒有任何{{ category.name }}物件。
          </div>
        </section>

        <p
          v-if="
            !loadError &&
            !popularProperties.length &&
            !attributeStore.propertyCategories.length
          "
          class="home-empty rn-empty"
        >
          目前沒有可顯示的房源。
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useAttributeStore } from '../../stores/attributes';
import { buildSearchLocation } from '../../utils/propertySearch';
import apiClient from '../../api';
import PropertyFilter from '../../components/PropertyFilter.vue';
import PropertyList from '../../components/PropertyList.vue';
import LoadingSkeleton from '../../components/common/LoadingSkeleton.vue';
import LoadError from '../../components/common/LoadError.vue';

const attributeStore = useAttributeStore();
const categorizedProperties = ref({});
const popularProperties = ref([]);
const isLoading = ref(true);
const loadError = ref('');
const router = useRouter();

const search = (slug, filters) => {
  const categories = attributeStore.propertyCategories;
  const category = categories.find((item) => item.slug === slug);
  const location = buildSearchLocation(
    { ...filters, category_id: category?.id },
    categories
  );
  router.push(
    !slug || category
      ? location
      : { path: `/category/${slug}`, query: location.query }
  );
};

// 取得熱門物件
const fetchPopularProperties = async () => {
  try {
    const response = await apiClient.get('/properties/popular', {
      params: { view: 'card' },
    });
    popularProperties.value = response.data;
  } catch (error) {
    console.error('Error fetching popular properties:', error);
    loadError.value = '熱門物件載入失敗，請重新載入。';
  }
};

// 依分類取得最新物件
const fetchPropertiesByCategories = async () => {
  await attributeStore.ensureAttributes();
  if (attributeStore.error) {
    loadError.value = attributeStore.error;
    return;
  }
  const promises = attributeStore.propertyCategories.map((category) =>
    apiClient
      .get('/properties', {
        params: {
          category_id: category.id,
          limit: 6, // 每個分類最多顯示 6 筆
          view: 'card',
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
    loadError.value = '分類物件載入失敗，請重新載入。';
  }
};

// 平行執行所有 API 請求
const loadHome = async () => {
  isLoading.value = true;
  loadError.value = '';
  try {
    await Promise.all([
      fetchPopularProperties(),
      fetchPropertiesByCategories(),
    ]);
  } finally {
    isLoading.value = false;
  }
};
onMounted(loadHome);
</script>

<style scoped>
.home-page {
  min-height: 65vh;
}
.search-section {
  padding: 3rem 0 2.55rem;
  border-bottom: 1px solid var(--color-border);
  background: linear-gradient(115deg, #f8f1fb, #fbf7f2);
}
.search-section h1 {
  margin: 0 0 1.15rem;
  font-size: clamp(1.85rem, 4vw, 3.25rem);
  font-weight: 800;
  letter-spacing: -0.045em;
  line-height: 1.16;
}
.property-sections {
  padding-block: 2rem 3rem;
}
.property-content {
  display: grid;
  gap: 2.15rem;
}
.section-heading {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 0.75rem;
  margin-bottom: 0.9rem;
}
.section-heading h2 {
  font-size: clamp(1.25rem, 2.6vw, 1.8rem);
  font-weight: 800;
  letter-spacing: -0.02em;
}
.section-link {
  font-size: 0.875rem;
  font-weight: 700;
  white-space: nowrap;
}
.section-link:hover {
  text-decoration: underline;
  text-underline-offset: 0.2rem;
}
.home-empty {
  padding: 1.5rem;
  text-align: center;
}

@media (max-width: 639px) {
  .search-section {
    padding: 1.45rem 0 1.3rem;
  }
  .search-section h1 {
    margin-bottom: 0.8rem;
  }
  .property-sections {
    padding-block: 1.25rem 2rem;
  }
  .property-content {
    gap: 1.65rem;
  }
}
</style>
