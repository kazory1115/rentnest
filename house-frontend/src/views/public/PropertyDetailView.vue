<template>
  <LoadingSkeleton v-if="isLoading" variant="detail" label="物件詳情載入中" class="mx-auto max-w-7xl px-4 py-8" />
  <LoadError v-else-if="loadError" :message="loadError" class="mx-auto my-8 max-w-7xl" @retry="loadPageData(route.params.id)" />

  <!-- Main content -->
  <div v-else class="bg-slate-50 min-h-screen antialiased">
    <div class="container mx-auto py-4 sm:py-6 lg:py-8">
      <div v-if="property" class="max-w-7xl mx-auto">
        <!-- Back Button & Actions -->
        <div class="px-4 sm:px-0 mb-4 flex justify-between items-center">
          <button
            @click="$router.back()"
            class="flex items-center text-sm font-medium text-slate-600 hover:text-teal-500 transition-colors"
          >
            <i class="fas fa-arrow-left mr-2"></i>
            返回列表
          </button>
          <div class="flex items-center space-x-2">
            <button
              v-if="authStore.isLoggedIn"
              @click="toggleFavorite"
              class="px-3 py-1.5 text-sm bg-white border border-slate-300 rounded-full hover:bg-slate-100 transition-colors flex items-center"
            >
              <i
                class="mr-1"
                :class="{
                  'fas fa-heart text-red-500': isFavorite,
                  'far fa-heart text-slate-800': !isFavorite,
                }"
              ></i>
              收藏
            </button>
            <button
              @click="shareUrl"
              class="px-3 py-1.5 text-sm bg-white border border-slate-300 rounded-full hover:bg-slate-100 transition-colors flex items-center"
            >
              <i class="fas fa-share-alt text-slate-800 mr-1"></i> 分享
            </button>
          </div>
        </div>

        <!-- Header Info -->
        <header class="px-4 sm:px-0 pt-2 pb-6">
          <h1
            class="text-3xl md:text-4xl font-extrabold text-slate-800 tracking-tight"
          >
            {{ property.title }}
          </h1>
        </header>

        <!-- Image Gallery Section -->
        <div class="max-w-7xl mx-auto mb-8 px-4 sm:px-0">
          <ImageGallery
            :images="property.images"
            v-if="property.images && property.images.length > 0"
          />
          <div
            v-else
            class="aspect-video bg-slate-200 rounded-2xl flex flex-col gap-3 items-center justify-center"
          >
            <i class="fas fa-image text-5xl text-slate-400"></i>
            <p class="text-slate-500">尚未提供照片</p>
          </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 px-4 sm:px-0">
          <!-- Left Column -->
          <div class="lg:col-span-2 space-y-8">
            <!-- Main Info Block -->
            <div
              class="bg-white/80 backdrop-blur-sm border border-slate-200/80 rounded-2xl shadow-sm"
            >
              <div
                class="flex items-center p-4 border-b border-slate-200/80 text-slate-500"
              >
                <i class="fas fa-info-circle mr-3 text-lg"></i>
                <h2 class="text-lg font-semibold text-slate-700">詳細資訊</h2>
              </div>

              <div class="p-4 sm:p-6">
                <!-- Price & Address -->
                <div class="mb-6">
                  <!-- For Rent -->
                  <div v-if="isForRent">
                    <p class="text-3xl font-bold text-teal-500">
                      ${{ formatPrice(property.price) }}
                      <span class="text-lg font-medium text-slate-500">
                        / 月</span
                      >
                    </p>
                  </div>

                  <!-- For Sale -->
                  <div
                    v-else-if="isForSale"
                    class="flex flex-wrap items-baseline gap-x-3"
                  >
                    <p class="text-3xl font-bold text-teal-500">
                      ${{ thousandFormatPrice(property.price) }}
                      <span class="text-lg font-medium text-slate-500">
                        萬</span
                      >
                    </p>
                    <p
                      v-if="property.price_per_ping"
                      class="text-base font-medium text-slate-600"
                    >
                      (單價
                      {{ thousandFormatPrice(property.price_per_ping) }} 萬/坪)
                    </p>
                  </div>

                  <!-- For Transfer -->
                  <div v-else-if="isForTransfer" class="grid grid-cols-2 gap-x-8">
                    <div>
                      <p class="text-sm font-medium text-slate-500">頂讓金</p>
                      <p class="text-2xl font-bold text-teal-500">
                        ${{ thousandFormatPrice(property.price) }}
                        <span class="text-base font-medium text-slate-600"
                          >萬</span
                        >
                      </p>
                    </div>
                    <div v-if="property.monthly_rent">
                      <p class="text-sm font-medium text-slate-500">月租金</p>
                      <p class="text-2xl font-bold text-slate-700">
                        ${{ formatPrice(property.monthly_rent) }}
                        <span class="text-base font-medium text-slate-600"
                          >/ 月</span
                        >
                      </p>
                    </div>
                  </div>

                  <!-- Address -->
                  <p class="mt-3 text-slate-600 flex items-center text-base">
                    <i class="fas fa-map-marker-alt mr-2.5 text-slate-400"></i>
                    {{ property.address }}
                  </p>
                </div>

                <!-- Divider -->
                <hr class="border-slate-200/80" />

                <!-- Key Details Grid -->
                <div
                  class="grid grid-cols-2 md:grid-cols-3 gap-x-6 gap-y-5 text-sm my-6"
                >
                  <!-- Type -->
                  <div class="flex items-start">
                    <i
                      class="fas fa-tag fa-fw w-5 text-center text-slate-400 mt-1"
                    ></i>
                    <div class="ml-3">
                      <p class="text-slate-500">類型</p>
                      <p class="font-semibold text-slate-700">
                        {{ property.type ? property.type.name : 'N/A' }}
                      </p>
                    </div>
                  </div>
                  <!-- Size -->
                  <div class="flex items-start">
                    <i
                      class="fas fa-ruler-combined fa-fw w-5 text-center text-slate-400 mt-1"
                    ></i>
                    <div class="ml-3">
                      <p class="text-slate-500">坪數</p>
                      <p class="font-semibold text-slate-700">
                        {{ property.size }} 坪
                      </p>
                    </div>
                  </div>
                  <!-- Layout -->
                  <div class="flex items-start">
                    <i
                      class="fas fa-bed fa-fw w-5 text-center text-slate-400 mt-1"
                    ></i>
                    <div class="ml-3">
                      <p class="text-slate-500">格局</p>
                      <p class="font-semibold text-slate-700">
                        {{ property.bedrooms }}房 {{ property.bathrooms }}衛
                      </p>
                    </div>
                  </div>
                  <!-- Age -->
                  <div
                    v-if="property.construction_year"
                    class="flex items-start"
                  >
                    <i
                      class="fas fa-building fa-fw w-5 text-center text-slate-400 mt-1"
                    ></i>
                    <div class="ml-3">
                      <p class="text-slate-500">屋齡</p>
                      <p class="font-semibold text-slate-700">
                        {{ getBuildingAge(property.construction_year) }}
                      </p>
                    </div>
                  </div>
                  <!-- Floor -->
                  <div
                    v-if="property.floor || property.total_floors"
                    class="flex items-start"
                  >
                    <i
                      class="fas fa-layer-group fa-fw w-5 text-center text-slate-400 mt-1"
                    ></i>
                    <div class="ml-3">
                      <p class="text-slate-500">樓層</p>
                      <p class="font-semibold text-slate-700">
                        {{
                          getFloorInfo(property.floor, property.total_floors)
                        }}
                      </p>
                    </div>
                  </div>
                  <!-- View Count -->
                  <div class="flex items-start">
                    <i
                      class="fas fa-eye fa-fw w-5 text-center text-slate-400 mt-1"
                    ></i>
                    <div class="ml-3">
                      <p class="text-slate-500">觀看</p>
                      <p class="font-semibold text-slate-700">
                        {{ property.view_count }} 次
                      </p>
                    </div>
                  </div>
                </div>

                <!-- Divider -->
                <hr class="border-slate-200/80" />

                <!-- 租賃條件 -->
                <div class="my-6" v-if="isForRent">
                  <h3 class="text-base font-semibold text-slate-800 mb-4">
                    租賃條件
                  </h3>
                  <div
                    class="space-y-4 text-sm md:space-y-0 md:grid md:grid-cols-2 md:gap-x-6 md:gap-y-4"
                  >
                    <!-- Lease Type -->
                    <div class="flex items-center">
                      <i
                        class="fas fa-calendar-alt fa-fw w-5 text-center text-slate-400"
                      ></i>
                      <p class="ml-3 text-slate-500">
                        租期：<span class="font-medium text-slate-700">{{
                          property.lease_type === 'short' ? '短租' : '長租'
                        }}</span>
                      </p>
                    </div>
                    <!-- Move-in Date -->
                    <div v-if="property.move_in_date" class="flex items-center">
                      <i
                        class="fas fa-calendar-check fa-fw w-5 text-center text-slate-400"
                      ></i>
                      <p class="ml-3 text-slate-500">
                        可遷入日：<span class="font-medium text-slate-700">{{
                          formatDate(property.move_in_date)
                        }}</span>
                      </p>
                    </div>
                    <!-- Gender Requirement -->
                    <div class="flex items-center">
                      <i
                        class="fas fa-venus-mars fa-fw w-5 text-center text-slate-400"
                      ></i>
                      <p class="ml-3 text-slate-500">
                        性別要求：<span class="font-medium text-slate-700">{{
                          genderRequirementText(property.gender_requirement)
                        }}</span>
                      </p>
                    </div>
                    <!-- Identity Requirement -->
                    <div
                      v-if="
                        property.identity_requirements &&
                        property.identity_requirements.length > 0
                      "
                      class="flex items-start"
                    >
                      <i
                        class="fas fa-user-tag fa-fw w-5 text-center text-slate-400 mt-0.5"
                      ></i>
                      <div class="ml-3">
                        <p class="text-slate-500">身份要求：</p>
                        <div class="flex flex-wrap gap-2 mt-2">
                          <span
                            v-for="identity in property.identity_requirements"
                            :key="identity.id"
                            class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded-full text-xs font-medium"
                          >
                            {{ identity.name }}
                          </span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- 頂讓資訊 -->
                <div class="my-6" v-if="isForTransfer">
                  <div class="flex items-center mb-4 text-slate-500">
                    <i class="fas fa-store-alt fa-fw"></i>
                    <h3 class="ml-2 text-base font-semibold text-slate-700">
                      頂讓資訊
                    </h3>
                  </div>
                  <div class="space-y-3 text-sm pl-7">
                    <!-- Business Type -->
                    <div
                      v-if="property.business_type"
                      class="flex items-start"
                    >
                      <p class="w-20 flex-shrink-0 text-slate-500">業務類型</p>
                      <p class="font-medium text-slate-700">
                        {{ property.business_type }}
                      </p>
                    </div>
                    <!-- Included Equipment -->
                    <div
                      v-if="property.included_equipment"
                      class="flex items-start"
                    >
                      <p class="w-20 flex-shrink-0 text-slate-500">包含設備</p>
                      <p
                        class="font-medium text-slate-700 whitespace-pre-wrap"
                      >
                        {{ property.included_equipment }}
                      </p>
                    </div>
                    <!-- Reason for Transfer -->
                    <div
                      v-if="property.reason_for_transfer"
                      class="flex items-start"
                    >
                      <p class="w-20 flex-shrink-0 text-slate-500">頂讓原因</p>
                      <p
                        class="font-medium text-slate-700 whitespace-pre-wrap"
                      >
                        {{ property.reason_for_transfer }}
                      </p>
                    </div>
                  </div>
                </div>

                <!-- Post Date -->
                <div class="text-right text-xs text-slate-400 mt-3">
                  <span v-if="property.created_at"
                    >上架日期：{{ formatDate(property.created_at) }}</span
                  >
                </div>
              </div>
            </div>

            <FeatureList
              title="房屋特色"
              icon="fas fa-star"
              :items="property.features"
            />

            <!-- Mobile-Only Contact Buttons -->
            <div class="lg:hidden">
              <div
                class="bg-white/80 backdrop-blur-sm border border-slate-200/80 rounded-2xl shadow-sm"
              >
                <div class="p-4">
                  <div class="flex justify-between items-center mb-3">
                    <h3 class="text-lg font-semibold text-slate-700">
                      聯絡房東
                    </h3>
                    <p class="text-sm text-slate-600 font-medium">
                      {{ property.user ? property.user.name : 'N/A' }}
                    </p>
                  </div>
                  <!-- Divider -->
                  <hr class="border-slate-200/80 mb-4" />
                  <div
                    v-if="property.user && property.user.introduction"
                    class="pt-1 mb-4"
                  >
                    <p
                      class="text-sm text-slate-600 whitespace-pre-wrap leading-relaxed"
                    >
                      {{ property.user.introduction }}
                    </p>
                  </div>
                  <div
                    v-if="
                      property.user &&
                      (property.user.phone_number || property.user.line_id)
                    "
                    class="grid grid-cols-2 gap-3"
                  >
                    <a
                      :href="`tel:${property.user.phone_number}`"
                      v-if="property.user.phone_number"
                      class="w-full text-center px-4 py-2.5 text-white rounded-lg font-semibold transition-colors duration-200 flex items-center justify-center space-x-2 shadow-sm hover:shadow-md bg-teal-400 hover:bg-teal-500 text-sm"
                    >
                      <i class="fas fa-phone"></i>
                      <span>電話聯絡</span>
                    </a>
                    <a
                      :href="`https://line.me/ti/p/${property.user.line_id}`"
                      target="_blank"
                      v-if="property.user.line_id"
                      class="w-full text-center px-4 py-2.5 text-white rounded-lg font-semibold transition-colors duration-200 flex items-center justify-center space-x-2 shadow-sm hover:shadow-md bg-green-500 hover:bg-green-600 text-sm"
                    >
                      <i class="fab fa-line"></i>
                      <span>Line 好友</span>
                    </a>
                  </div>
                  <p v-else class="text-slate-500 text-sm text-center py-2">
                    房東未提供聯絡方式。
                  </p>
                </div>
              </div>
            </div>

            <div
              class="bg-white/80 backdrop-blur-sm border border-slate-200/80 rounded-2xl shadow-sm"
            >
              <div
                class="flex items-center p-4 border-b border-slate-200/80 text-slate-500"
              >
                <i class="fas fa-file-alt"></i>
                <h2 class="text-lg font-semibold text-slate-700 ml-2">
                  房屋描述
                </h2>
              </div>
              <div class="p-4 sm:p-6">
                <p class="text-slate-600 leading-relaxed whitespace-pre-wrap">
                  {{ property.description || '房東沒有提供詳細的描述。' }}
                </p>
              </div>
            </div>
            <FeatureList
              title="提供傢俱"
              icon="fas fa-couch"
              :items="property.furniture"
            />
            <FeatureList
              title="提供設備"
              icon="fas fa-tv"
              :items="property.amenities"
            />
            <FeatureList
              title="生活機能"
              icon="fas fa-store"
              :items="property.living_conveniences"
            />
            <FeatureList
              title="周邊交通"
              icon="fas fa-bus"
              :items="property.transportation_options"
            />
            <!-- Map Section -->
            <div
              class="bg-white/80 backdrop-blur-sm border border-slate-200/80 rounded-2xl shadow-sm"
            >
              <div
                class="flex items-center p-4 border-b border-slate-200/80 text-slate-500"
              >
                <i class="fas fa-map-marked-alt"></i>
                <h2 class="text-lg font-semibold text-slate-700 ml-2">
                  地圖位置
                </h2>
              </div>
              <div class="p-4 sm:p-6">
                <PropertyMap
                  :address="`${property.address}`"
                  :lat="`${property.lat}`"
                  :lon="`${property.lon}`"
                />
              </div>
            </div>
          </div>

          <!-- Right Column (Sticky, Desktop-Only) -->
          <div class="hidden lg:block lg:col-span-1">
            <div class="sticky top-8 space-y-6">
              <div
                class="bg-white/80 backdrop-blur-sm border border-slate-200/80 rounded-2xl shadow-sm"
              >
                <div
                  class="flex items-center p-4 border-b border-slate-200/80 text-slate-500"
                >
                  <i class="fas fa-user-tie"></i>
                  <h2 class="text-lg font-semibold text-slate-700 ml-2">
                    房東資訊
                  </h2>
                </div>
                <div class="p-6">
                  <div class="flex items-center space-x-3 mb-4">
                    <!-- Future avatar placeholder -->
                    <div
                      class="w-12 h-12 bg-slate-200 rounded-full flex items-center justify-center"
                    >
                      <i class="fas fa-user text-xl text-slate-500"></i>
                    </div>
                    <div>
                      <p class="font-semibold text-slate-800">
                        {{ property.user ? property.user.name : '房東' }}
                      </p>
                      <p class="text-sm text-slate-500">房東</p>
                    </div>
                  </div>

                  <div
                    v-if="property.user && property.user.introduction"
                    class="pt-1 mb-4"
                  >
                    <p
                      class="text-sm text-slate-600 whitespace-pre-wrap leading-relaxed"
                    >
                      {{ property.user.introduction }}
                    </p>
                  </div>

                  <div class="border-t border-slate-200/80 pt-4 space-y-3">
                    <a
                      :href="`tel:${property.user.phone_number}`"
                      v-if="property.user && property.user.phone_number"
                      class="w-full text-center px-6 py-3 text-white rounded-lg font-semibold transition-colors duration-200 flex items-center justify-center space-x-2 shadow-sm hover:shadow-md bg-teal-400 hover:bg-teal-500"
                    >
                      <i class="fas fa-phone"></i>
                      <span>聯絡房東 (電話)</span>
                    </a>
                    <a
                      :href="`https://line.me/ti/p/${property.user.line_id}`"
                      target="_blank"
                      v-if="property.user && property.user.line_id"
                      class="w-full text-center px-6 py-3 text-white rounded-lg font-semibold transition-colors duration-200 flex items-center justify-center space-x-2 shadow-sm hover:shadow-md bg-green-500 hover:bg-green-600"
                    >
                      <i class="fab fa-line"></i>
                      <span>加入 Line 好友</span>
                    </a>
                    <p
                      v-if="
                        !property.user ||
                        (!property.user.phone_number && !property.user.line_id)
                      "
                      class="text-slate-500 text-sm pt-2 text-center"
                    >
                      房東未提供聯絡方式。
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div v-else class="text-center text-slate-500 py-24">
        <i class="fas fa-exclamation-circle text-5xl text-slate-400 mb-4"></i>
        <h2 class="text-3xl font-semibold">找不到該物件</h2>
        <p class="text-slate-500 mt-2">可能已被移除或路徑錯誤。</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, watch, computed } from 'vue';
import { useRoute } from 'vue-router';
import apiClient from '../../api';
import LoadingSkeleton from '../../components/common/LoadingSkeleton.vue';
import LoadError from '../../components/common/LoadError.vue';
import ImageGallery from '../../components/ImageGallery.vue';
import FeatureList from '../../components/FeatureList.vue';
import PropertyMap from '../../components/PropertyMap.vue'; // Import the new map component
import { formatPrice, thousandFormatPrice } from '../../utils/formatters';
import { useAuthStore } from '../../stores/auth'; // New import
import { useFavoriteStore } from '../../stores/favorite'; // New import
import { useNotificationStore } from '../../stores/notification'; // New import

const formatDate = (dateString) => {
  if (!dateString) return 'N/A';
  const date = new Date(dateString);
  // 格式化為 YYYY-MM-DD
  return date.toLocaleDateString('sv'); // 'sv' locale gives YYYY-MM-DD format
};

const getBuildingAge = (year) => {
  if (!year) return 'N/A';
  const currentYear = new Date().getFullYear();
  const age = currentYear - year;
  return age > 0 ? `${age} 年` : '新成屋';
};

const getFloorInfo = (floor, totalFloors) => {
  if (floor && totalFloors) {
    return `${floor} / ${totalFloors} F`;
  } else if (floor) {
    return `${floor} F`;
  } else if (totalFloors) {
    return `共 ${totalFloors} F`;
  }
  return 'N/A';
};

const genderRequirementText = (gender) => {
  switch (gender) {
    case 'any':
      return '皆可';
    case 'male':
      return '男性';
    case 'female':
      return '女性';
    default:
      return '不限';
  }
};

const route = useRoute();
const property = ref(null);
const isLoading = ref(true);
const loadError = ref('');
const authStore = useAuthStore(); // New
const favoriteStore = useFavoriteStore(); // New
const notificationStore = useNotificationStore(); // Add this line

const isForRent = computed(() => property.value?.category?.slug === 'rent');
const isForSale = computed(() => property.value?.category?.slug === 'buy');
const isForTransfer = computed(() => property.value?.category?.slug === 'transfer');

// 從環境變數獲取圖片儲存的基礎 URL
const storageBaseUrl = import.meta.env.VITE_STORAGE_BASE_URL || '';

const fetchProperty = async (id) => {
  isLoading.value = true;
  try {
    const response = await apiClient.get(`/properties/${id}`);
    // 處理圖片路徑，確保 ImageGallery 接收到完整的 URL
    if (response.data.images) {
      response.data.images = response.data.images.map((img) => ({
        ...img,
        image_path: img.image_path.startsWith('http')
          ? img.image_path
          : `${storageBaseUrl}${img.image_path}`,
      }));
    }
    property.value = response.data;
  } catch (error) {
    console.error('Error fetching property:', error);
    property.value = null;
    if (error.response?.status !== 404) loadError.value = '物件詳情載入失敗，請重新載入。';
  } finally {
    isLoading.value = false;
  }
};

const recordView = async (id) => {
  try {
    // 回傳 promise，以便呼叫者可以 await
    await apiClient.post(`/properties/${id}/view`);
  } catch (error) {
    console.error('Failed to record view:', error);
    // 即使失敗也回傳一個 resolved promise，確保不中斷後續的 fetchProperty
    return Promise.resolve();
  }
};

// 載入頁面資料的整合函式
const loadPageData = async (id) => {
  isLoading.value = true;
  loadError.value = '';
  try {
    // 先等待觀看次數被記錄
    await recordView(id);
    // 然後再取得包含最新觀看次數的房產資料
    await fetchProperty(id);
  } catch (error) {
    console.error('Error loading page data:', error);
    property.value = null; // 發生錯誤時清空資料
  } finally {
    isLoading.value = false;
  }
};

const isFavorite = computed(() => {
  return property.value ? favoriteStore.isFavorite(property.value.id) : false;
});

const toggleFavorite = async () => {
  if (property.value) {
    try {
      await favoriteStore.toggleFavorite(property.value);
    } catch (error) {
      console.error('收藏操作失敗:', error);
      notificationStore.showToastMessage('收藏操作失敗！', 'error');
    }
  } else {
    console.error('property.value is null or undefined.');
  }
};

const shareUrl = async () => {
  try {
    await navigator.clipboard.writeText(window.location.href);
    notificationStore.showToastMessage('網址已複製到剪貼簿！', 'success');
  } catch (err) {
    console.error('無法複製網址:', err);
    notificationStore.showToastMessage('複製失敗，請手動複製。', 'error');
  }
};

onMounted(() => {
  loadPageData(route.params.id);
});

watch(
  () => route.params.id,
  (newId) => {
    if (newId) {
      loadPageData(newId);
    }
  }
);
</script>

<style scoped>
/* All styles are now in the template's class attributes to support Tailwind CDN. */
</style>
