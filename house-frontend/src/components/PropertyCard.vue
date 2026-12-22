<template>
  <div
    class="rn-interactive rn-surface property-card relative overflow-hidden rounded-2xl shadow-sm hover:shadow-md group"
  >
    <!-- 最新上架標籤 (Newly Listed Badge) -->
    <div
      v-if="property.is_newly_listed"
      class="absolute top-0 left-0 bg-[var(--color-success-surface)] text-[var(--color-success)] text-xs font-bold px-3 py-1 rounded-br-2xl z-10 shadow-sm"
    >
      最新上架
    </div>

    <!-- Left: Image -->
    <div class="property-photo relative">
      <router-link :to="`/property/${property.id}`" class="block h-full">
        <div class="h-full overflow-hidden">
          <img
            :src="
              property.images[0]?.image_path
                ? storageBaseUrl + property.images[0].image_path
                : '/placeholder.svg'
            "
            alt="Property Image"
            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
          />
        </div>
      </router-link>

      <!-- 分類標籤 (顯示在圖片上) -->
      <div
        v-if="showCategoryTag && property.category"
        class="absolute bottom-2 left-2 z-10"
      >
        <span
          :class="getCategoryColor(property.category.slug)"
          class="inline-block text-white text-xs font-semibold px-2.5 py-0.5 rounded-full backdrop-blur-sm"
        >
          {{ property.category.name }}
        </span>
      </div>
    </div>

    <!-- Right: Content -->
    <div class="property-content flex min-w-0 flex-col justify-between">
      <div class="property-summary">
        <router-link :to="`/property/${property.id}`" class="block">
          <p class="text-gray-500 text-xs truncate">
            {{ property.city }} {{ property.district }}
          </p>
          <h3
            class="text-md font-bold text-gray-800 truncate mt-1 hover:text-[var(--color-primary-hover)] transition-colors"
          >
            {{ property.title }}
          </h3>
        </router-link>

        <!-- Specs Tags -->
        <div class="flex items-center flex-wrap gap-2 text-xs mt-3">
          <span
            class="flex items-center bg-gray-100 text-gray-700 px-2 py-1 rounded-md"
          >
            <i class="fas fa-bed mr-1.5 text-gray-500"></i>
            {{ property.bedrooms }} 房
          </span>
          <span
            class="flex items-center bg-gray-100 text-gray-700 px-2 py-1 rounded-md"
          >
            <i class="fas fa-bath mr-1.5 text-gray-500"></i>
            {{ property.bathrooms }} 衛
          </span>
          <span
            class="flex items-center bg-gray-100 text-gray-700 px-2 py-1 rounded-md"
          >
            <i class="fas fa-ruler-combined mr-1.5 text-gray-500"></i>
            {{ property.size }} 坪
          </span>
          <span
            class="flex items-center bg-gray-100 text-gray-700 px-2 py-1 rounded-md"
          >
            <i class="fas fa-eye mr-1.5 text-gray-500"></i>
            {{ property.view_count || 0 }}
          </span>
        </div>
      </div>

      <!-- Price -->
      <div class="mt-3 pt-2 border-t border-gray-100">
        <router-link
          :to="`/property/${property.id}`"
          class="property-price block"
        >
          <span v-if="property.category?.slug === 'rent'">
            <span class="price-amount">${{ formatPrice(property.price) }}</span>
            <span class="price-unit"> / 月</span>
          </span>

          <span v-else>
            <span class="price-amount"
              >${{ thousandFormatPrice(property.price) }}</span
            >
            <span class="price-unit"> 萬</span>
          </span>
        </router-link>
      </div>
    </div>

    <!-- Favorite Button -->
    <button
      v-if="authStore.isLoggedIn"
      type="button"
      :disabled="favoriteStore.isToggling(property.id)"
      :aria-pressed="isFavorite"
      :aria-label="isFavorite ? '取消收藏' : '加入收藏'"
      @click.stop.prevent="toggleFavorite"
      class="property-favorite absolute top-3 right-3 w-8 h-8 flex items-center justify-center rounded-full bg-white hover:bg-[var(--color-primary-soft)] disabled:opacity-60 disabled:cursor-not-allowed transition-colors shadow"
    >
      <i
        class="fas fa-heart text-lg"
        :class="{
          'text-[var(--color-error)]': isFavorite,
          'text-gray-400': !isFavorite,
        }"
      ></i>
    </button>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useAuthStore } from '../stores/auth';
import { useFavoriteStore } from '../stores/favorite';
import { formatPrice } from '../utils/formatters';
import { thousandFormatPrice } from '../utils/formatters';
const storageBaseUrl = import.meta.env.VITE_STORAGE_BASE_URL;

const props = defineProps({
  property: {
    type: Object,
    required: true,
  },
  showCategoryTag: {
    type: Boolean,
    default: false,
  },
});
// 定義分類顏色對應表
const categoryColors = {
  rent: 'bg-blue-500/80', // 租屋
  buy: 'bg-orange-500/80', // 買賣
  transfer: 'bg-yellow-500/80', // 頂讓
};
// 根據分類 slug 獲取對應的顏色類別
const getCategoryColor = (categorySlug) => {
  return categoryColors[categorySlug] || 'bg-gray-500/80'; // 預設顏色
};

const emit = defineEmits(['favorite-toggled']);

const authStore = useAuthStore();
const favoriteStore = useFavoriteStore();

// 計算屬性，用於判斷當前物件是否已被使用者收藏
const isFavorite = computed(() => {
  // 呼叫 favoriteStore 中的 isFavorite 方法，傳入物件 ID
  return favoriteStore.isFavorite(props.property.id);
});

// 切換收藏狀態的非同步函式
const toggleFavorite = async () => {
  if (!authStore.isLoggedIn) return;
  const property = props.property;
  const succeeded = await favoriteStore.toggleFavorite(property);
  if (succeeded && !favoriteStore.isFavorite(property.id)) {
    emit('favorite-toggled', property.id);
  }
};
</script>

<style scoped>
.property-card {
  position: relative;
  overflow: hidden;
  display: grid;
  grid-template-columns: minmax(0, 2fr) minmax(0, 3fr);
  min-height: 12rem;
}
.property-photo {
  position: relative;
  overflow: hidden;
}
.property-favorite {
  position: absolute;
  top: 0.75rem;
  right: 0.75rem;
  width: 2rem;
  height: 2rem;
}
.property-photo > a {
  position: absolute;
  inset: 0;
}
.property-content {
  padding: clamp(0.7rem, 3.25vw, 1rem);
}
.property-card:has(.property-favorite) .property-summary {
  padding-right: 1.85rem;
}
.property-price {
  min-width: 0;
  overflow-wrap: anywhere;
  line-height: 1.35;
}
.price-amount {
  color: var(--color-primary);
  font-size: clamp(1rem, 4.1vw, 1.25rem);
  font-weight: 750;
  font-variant-numeric: tabular-nums;
}
.price-unit {
  color: var(--color-text-muted);
  font-size: 0.75rem;
  white-space: nowrap;
}
.property-card :is(a, button):focus-visible {
  z-index: 1;
  outline-offset: -3px;
}
.property-content a:focus-visible {
  position: relative;
}

@media (prefers-reduced-motion: reduce) {
  .property-photo img {
    transition: none;
    transform: none;
  }
}
</style>
