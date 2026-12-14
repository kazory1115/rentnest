<template>
  <LoadingSkeleton v-if="isLoading || attributeStore.isLoading" variant="form" label="物件表單載入中" />
  <LoadError v-else-if="loadError" :message="loadError" @retry="loadForm" />
  <form v-else @submit.prevent="handleSubmit" class="space-y-8">
    <!-- Section 1: 基本資訊 -->
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200/80">
      <h3 class="text-xl font-semibold text-gray-900 mb-6 flex items-center">
        <i class="fas fa-file-alt mr-3 text-teal-500"></i>
        基本資訊
      </h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- 分類 -->
        <div>
          <label
            for="category"
            class="block text-sm font-medium text-gray-600 mb-1"
            >分類</label
          >
          <select
            id="category"
            v-model="form.category_id"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
            required
          >
            <option :value="null" disabled>請選擇物件分類</option>
            <option
              v-for="category in attributeStore.propertyCategories"
              :key="category.id"
              :value="category.id"
            >
              {{ category.name }}
            </option>
          </select>
        </div>
        <!-- 類型 -->
        <div>
          <label for="type" class="block text-sm font-medium text-gray-600 mb-1"
            >類型</label
          >
          <select
            id="type"
            v-model="form.type_id"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
            required
          >
            <option :value="null" disabled>請選擇物件類型</option>
            <option
              v-for="type in attributeStore.propertyTypes"
              :key="type.id"
              :value="type.id"
            >
              {{ type.name }}
            </option>
          </select>
        </div>
        <!-- 標題 -->
        <div class="md:col-span-2">
          <label
            for="title"
            class="block text-sm font-medium text-gray-600 mb-1"
            >標題</label
          >
          <input
            type="text"
            id="title"
            v-model="form.title"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
            placeholder="例如：信義區全新裝潢景觀三房"
            required
          />
        </div>
        <!-- 描述 -->
        <div class="md:col-span-2">
          <label
            for="description"
            class="block text-sm font-medium text-gray-600 mb-1"
            >描述</label
          >
          <textarea
            id="description"
            v-model="form.description"
            rows="4"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
            placeholder="詳細介紹您的物件，例如特色、周邊環境、適合的租客等..."
          ></textarea>
        </div>
      </div>
    </div>

    <!-- Section 2: 房屋照片 -->
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200/80">
      <h3 class="text-xl font-semibold text-gray-900 mb-6 flex items-center">
        <i class="fas fa-images mr-3 text-teal-500"></i>
        房屋照片
        <span class="text-sm text-gray-500 ml-2">(第一張將作為封面)</span>
      </h3>
      <div>
        <div
          v-if="previewImages.length > 0"
          class="relative w-full overflow-hidden rounded-lg shadow-inner bg-gray-100 p-4"
        >
          <swiper
            :modules="[Navigation, Pagination, A11y]"
            :slides-per-view="1"
            :space-between="10"
            navigation
            :pagination="{ clickable: true }"
            loop
            @swiper="setSwiperInstance"
          >
            <swiper-slide
              v-for="(image, index) in previewImages"
              :key="image.id || index"
            >
              <div class="relative aspect-video">
                <img
                  :src="image.source"
                  alt="Property Image"
                  class="w-full h-full object-cover rounded-md"
                />
                <button
                  type="button"
                  @click="removeImage(index)"
                  class="absolute top-2 right-2 bg-red-500/80 text-white rounded-full w-6 h-6 flex items-center justify-center text-sm leading-none z-10 backdrop-blur-sm hover:bg-red-600 transition-colors"
                >
                  <i class="fas fa-times"></i>
                </button>
              </div>
            </swiper-slide>
          </swiper>
        </div>
        <div class="mt-4 text-center">
          <label
            for="images"
            class="cursor-pointer inline-block px-6 py-3 bg-teal-500 text-white rounded-lg hover:bg-teal-600 transition-colors shadow-sm hover:shadow-md"
          >
            <i class="fas fa-upload mr-2"></i>
            {{ previewImages.length > 0 ? '新增更多圖片' : '選擇圖片' }}
          </label>
          <input
            type="file"
            id="images"
            @change="handleImageUpload"
            multiple
            accept=".jpg,.jpeg,.png,.gif,.bmp,.webp,.heic,.heif,.tif,.tiff"
            class="hidden"
          />
          <p class="text-xs text-gray-500 mt-2">
            最多可上傳 5 張圖片，每張不可超過 5MB。
          </p>
        </div>
      </div>
    </div>

    <!-- Section 3: 位置與格局 -->
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200/80">
      <h3 class="text-xl font-semibold text-gray-900 mb-6 flex items-center">
        <i class="fas fa-map-marker-alt mr-3 text-teal-500"></i>
        位置與格局
      </h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- 縣市 -->
        <div>
          <label for="city" class="block text-sm font-medium text-gray-600 mb-1"
            >縣市</label
          >
          <select
            id="city"
            v-model="form.city"
            @change="handleCityChange"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
            required
          >
            <option value="" disabled>請選擇縣市</option>
            <option
              v-for="city in taiwanLocations"
              :key="city.name"
              :value="city.name"
            >
              {{ city.name }}
            </option>
          </select>
        </div>
        <!-- 地區 -->
        <div>
          <label
            for="district"
            class="block text-sm font-medium text-gray-600 mb-1"
            >地區</label
          >
          <select
            id="district"
            v-model="form.district"
            @change="handleDistrictChange"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
            required
            :disabled="!form.city"
          >
            <option value="" disabled>請選擇地區</option>
            <option
              v-for="district in districts"
              :key="district.zip"
              :value="district.name"
            >
              {{ district.name }}
            </option>
          </select>
        </div>
        <!-- 地址 -->
        <div class="md:col-span-2">
          <label
            for="address"
            class="block text-sm font-medium text-gray-600 mb-1"
            >詳細地址</label
          >
          <input
            type="text"
            id="address"
            v-model="form.address"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
            placeholder="請填寫完整地址"
            required
          />
        </div>
        <!-- 坪數 -->
        <div>
          <label for="size" class="block text-sm font-medium text-gray-600 mb-1"
            >坪數</label
          >
          <div class="relative">
            <input
              type="number"
              id="size"
              v-model="form.size"
              class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2 pl-4"
              required
            />
          </div>
        </div>
        <!-- 格局 -->
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label
              for="bedrooms"
              class="block text-sm font-medium text-gray-600 mb-1"
              >房</label
            >
            <input
              type="number"
              id="bedrooms"
              v-model="form.bedrooms"
              class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
              required
            />
          </div>
          <div>
            <label
              for="bathrooms"
              class="block text-sm font-medium text-gray-600 mb-1"
              >衛</label
            >
            <input
              type="number"
              id="bathrooms"
              v-model="form.bathrooms"
              class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
              required
            />
          </div>
        </div>
        <!-- 樓層 -->
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label
              for="floor"
              class="block text-sm font-medium text-gray-600 mb-1"
              >所在樓層</label
            >
            <input
              type="number"
              id="floor"
              v-model="form.floor"
              class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
              placeholder="例如: 5"
            />
          </div>
          <div>
            <label
              for="total_floors"
              class="block text-sm font-medium text-gray-600 mb-1"
              >總樓層</label
            >
            <input
              type="number"
              id="total_floors"
              v-model="form.total_floors"
              class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
              placeholder="例如: 12"
            />
          </div>
        </div>
        <!-- 建造年份 -->
        <div>
          <label
            for="construction_year"
            class="block text-sm font-medium text-gray-600 mb-1"
            >建造年份</label
          >
          <input
            type="number"
            id="construction_year"
            v-model="form.construction_year"
            placeholder="例如: 2015"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
          />
        </div>

        <!-- 緯度 -->
        <div>
          <label for="lat" class="block text-sm font-medium text-gray-600 mb-1"
            >緯度</label
          >
          <input
            type="number"
            step="any"
            id="lat"
            v-model="form.lat"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
            placeholder="例如: 25.033964"
          />
        </div>

        <!-- 經度 -->
        <div>
          <label for="lon" class="block text-sm font-medium text-gray-600 mb-1"
            >經度</label
          >
          <input
            type="number"
            step="any"
            id="lon"
            v-model="form.lon"
            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
            placeholder="例如: 121.564468"
          />
        </div>
      </div>
    </div>

    <!-- Section 4: 價格與條件 (動態顯示) -->
    <div
      v-if="form.category_id"
      class="bg-white p-6 rounded-xl shadow-sm border border-gray-200/80"
    >
      <!-- 租賃 -->
      <div v-if="categorySlug === 'rent'">
        <h3 class="text-xl font-semibold text-gray-900 mb-6 flex items-center">
          <i class="fas fa-hand-holding-usd mr-3 text-teal-500"></i>
          租賃條件
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div>
            <label
              for="price"
              class="block text-sm font-medium text-gray-600 mb-1"
              >租金</label
            >
            <div class="relative">
              <input
                type="number"
                id="price"
                v-model="form.price"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
                required
              />
            </div>
          </div>
          <div>
            <label
              for="lease_type"
              class="block text-sm font-medium text-gray-600 mb-1"
              >出租方式</label
            >
            <select
              id="lease_type"
              v-model="form.lease_type"
              class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
            >
              <option value="" disabled>請選擇</option>
              <option
                v-for="item in leaseTypes"
                :key="item.value"
                :value="item.value"
              >
                {{ item.text }}
              </option>
            </select>
          </div>
          <div>
            <label
              for="move_in_date"
              class="block text-sm font-medium text-gray-600 mb-1"
              >可遷入日</label
            >
            <input
              type="date"
              id="move_in_date"
              v-model="form.move_in_date"
              class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
            />
          </div>
          <div>
            <label
              for="gender_requirement"
              class="block text-sm font-medium text-gray-600 mb-1"
              >性別要求</label
            >
            <select
              id="gender_requirement"
              v-model="form.gender_requirement"
              class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
            >
              <option
                v-for="item in genderRequirements"
                :key="item.value"
                :value="item.value"
              >
                {{ item.text }}
              </option>
            </select>
          </div>
          <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-600 mb-1 mb-2"
              >身份要求</label
            >
            <div class="flex flex-wrap gap-3">
              <label
                v-for="item in attributeStore.identity_requirements"
                :key="item.id"
                class="cursor-pointer"
              >
                <input
                  type="checkbox"
                  :id="`identity-${item.id}`"
                  :value="item.id"
                  v-model="form.identity_requirement_ids"
                  class="hidden"
                />
                <div
                  class="px-4 py-2 bg-white border rounded-full text-sm font-medium transition-all"
                  :class="
                    form.identity_requirement_ids.includes(item.id)
                      ? 'bg-teal-100 text-teal-800 border-teal-300 ring-2 ring-teal-200'
                      : 'text-gray-700 hover:bg-gray-100 border-gray-300'
                  "
                >
                  {{ item.name }}
                </div>
              </label>
            </div>
          </div>
        </div>
      </div>

      <!-- 買賣 -->
      <div v-if="categorySlug === 'buy'">
        <h3 class="text-xl font-semibold text-gray-900 mb-6 flex items-center">
          <i class="fas fa-house-user mr-3 text-teal-500"></i>
          出售資訊
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div>
            <label
              for="price"
              class="block text-sm font-medium text-gray-600 mb-1"
              >售價</label
            >
            <div class="relative">
              <input
                type="number"
                id="price"
                v-model="form.price"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2 pl-4"
                required
              />
            </div>
          </div>
          <div>
            <label
              for="price_per_ping"
              class="block text-sm font-medium text-gray-600 mb-1"
              >單價</label
            >
            <div class="relative">
              <input
                type="number"
                step="0.01"
                id="price_per_ping"
                v-model="form.price_per_ping"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2 pl-4"
              />
            </div>
          </div>
        </div>
      </div>

      <!-- 頂讓 -->
      <div v-if="categorySlug === 'transfer'">
        <h3 class="text-xl font-semibold text-gray-900 mb-6 flex items-center">
          <i class="fas fa-store mr-3 text-teal-500"></i>
          頂讓資訊
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div>
            <label
              for="price"
              class="block text-sm font-medium text-gray-600 mb-1"
              >頂讓金</label
            >
            <div class="relative">
              <input
                type="number"
                id="price"
                v-model="form.price"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2 pl-4"
                required
              />
            </div>
          </div>
          <div>
            <label
              for="monthly_rent"
              class="block text-sm font-medium text-gray-600 mb-1"
              >月租金</label
            >
            <div class="relative">
              <input
                type="number"
                id="monthly_rent"
                v-model.number="form.monthly_rent"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm py-2 pl-3"
                placeholder="若無則免填"
              />
            </div>
          </div>
          <div class="md:col-span-2">
            <label
              for="business_type"
              class="block text-sm font-medium text-gray-600 mb-1"
              >業務類型</label
            >
            <input
              type="text"
              id="business_type"
              v-model="form.business_type"
              class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
              placeholder="例如：咖啡廳、服飾店"
            />
          </div>
          <div class="md:col-span-2">
            <label
              for="included_equipment"
              class="block text-sm font-medium text-gray-600 mb-1"
              >包含設備</label
            >
            <textarea
              id="included_equipment"
              v-model="form.included_equipment"
              rows="3"
              class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
              placeholder="條列說明包含的生財設備"
            ></textarea>
          </div>
          <div class="md:col-span-2">
            <label
              for="reason_for_transfer"
              class="block text-sm font-medium text-gray-600 mb-1"
              >頂讓原因</label
            >
            <input
              type="text"
              id="reason_for_transfer"
              v-model="form.reason_for_transfer"
              class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
            />
          </div>
        </div>
      </div>
    </div>

    <!-- Section 5: 設施與特色 -->
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200/80">
      <h3 class="text-xl font-semibold text-gray-900 mb-6 flex items-center">
        <i class="fas fa-couch mr-3 text-teal-500"></i>
        設施與特色
      </h3>
      <div class="space-y-6">
        <CheckboxGroup
          title="房屋特色"
          icon="fas fa-star"
          :items="attributeStore.features"
          v-model="form.feature_ids"
        />
        <CheckboxGroup
          title="提供傢俱"
          icon="fas fa-couch"
          :items="attributeStore.furniture"
          v-model="form.furniture_ids"
        />
        <CheckboxGroup
          title="提供設備"
          icon="fas fa-tv"
          :items="attributeStore.amenities"
          v-model="form.amenity_ids"
        />
        <CheckboxGroup
          title="生活機能"
          icon="fas fa-store"
          :items="attributeStore.living_conveniences"
          v-model="form.living_convenience_ids"
        />
        <CheckboxGroup
          title="周邊交通"
          icon="fas fa-bus"
          :items="attributeStore.transportation_options"
          v-model="form.transportation_option_ids"
        />
      </div>
    </div>

    <!-- Submit Button -->
    <div class="flex justify-end pt-4">
      <button
        type="submit"
        class="w-full md:w-auto px-8 py-3 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors font-semibold text-lg shadow-md hover:shadow-lg disabled:bg-gray-400 disabled:cursor-not-allowed"
        :disabled="!form.category_id"
      >
        {{ isEditMode ? '更新物件資料' : '確認新增物件' }}
      </button>
    </div>
  </form>
</template>

<script setup>
import {
  ref,
  reactive,
  onMounted,
  watch,
  onBeforeUnmount,
  computed,
} from 'vue';
import { useRoute, useRouter } from 'vue-router';
import apiClient from '../api';
import { useAttributeStore } from '../stores/attributes';
import { taiwanLocations } from '../utils/taiwan-locations';

// 從 swiper/vue 引入 Swiper 元件
import { Swiper, SwiperSlide } from 'swiper/vue';
// 引入 Swiper 需要的模組
import { Navigation, Pagination, A11y } from 'swiper/modules';

// 引入 Swiper 的核心樣式
import 'swiper/css';
// 引入導航和分頁的樣式
import 'swiper/css/navigation';
import 'swiper/css/pagination';

// Import local components
import CheckboxGroup from './CheckboxGroup.vue';
import LoadingSkeleton from './common/LoadingSkeleton.vue';
import LoadError from './common/LoadError.vue';

const leaseTypes = ref([
  { value: 'short', text: '短租' },
  { value: 'long', text: '長租' },
]);

const genderRequirements = ref([
  { value: 'any', text: '不限' },
  { value: 'male', text: '男性' },
  { value: 'female', text: '女性' },
]);

const emit = defineEmits(['updated', 'show-toast']);

const route = useRoute();
const router = useRouter();
const attributeStore = useAttributeStore();

const isEditMode = ref(false);
const propertyId = ref(null);
const previewImages = ref([]);
const imagesToDelete = ref([]);

let swiperInstance = null;
const setSwiperInstance = (swiper) => {
  swiperInstance = swiper;
};

const districts = ref([]);

const initialFormState = {
  category_id: null,
  title: '',
  description: '',
  address: '',
  city: '',
  district: '',
  lat: null,
  lon: null,
  type_id: null,
  price: null,
  size: null,
  bedrooms: null,
  bathrooms: null,
  construction_year: null,
  floor: null,
  total_floors: null,
  lease_type: '',
  move_in_date: '',
  price_per_ping: null,
  monthly_rent: null,
  business_type: '',
  included_equipment: '',
  reason_for_transfer: '',
  identity_requirement_ids: [],
  gender_requirement: 'any',
  feature_ids: [],
  furniture_ids: [],
  amenity_ids: [],
  living_convenience_ids: [],
  transportation_option_ids: [],
};

const form = reactive({ ...initialFormState });
const categorySlug = computed(() => attributeStore.propertyCategories.find(
  (category) => Number(category.id) === Number(form.category_id),
)?.slug);
const isLoading = ref(true);
const loadError = ref('');

const storageBaseUrl = import.meta.env.VITE_STORAGE_BASE_URL;

// Watch for category change to reset dependent fields
watch(
  () => form.category_id,
  (newCategory, oldCategory) => {
    // 只有當 oldCategory 不是 null (代表不是初始載入)，且新舊值不同時，才執行重置
    if (!isLoading.value && newCategory !== oldCategory && oldCategory !== null) {
      // Reset fields that are specific to a category
      form.price = null;
      form.lease_type = '';
      form.move_in_date = '';
      form.gender_requirement = 'any';
      form.identity_requirement_ids = [];
      form.price_per_ping = null;
      form.monthly_rent = null;
      form.business_type = '';
      form.included_equipment = '';
      form.reason_for_transfer = '';
    }
  }
);

const fetchProperty = async (id) => {
  isLoading.value = true;
  loadError.value = '';
  try {
    const response = await apiClient.get(`/properties/${id}`);
    const property = response.data;

    // Manually assign only the necessary fields to the form to avoid object serialization issues.
    Object.assign(form, {
      category_id: property.category_id,
      type_id: property.type_id,
      title: property.title,
      description: property.description,
      address: property.address,
      city: property.city.replace('台', '臺'),
      district: property.district,
      lat: property.lat,
      lon: property.lon,
      price: property.price,
      size: property.size,
      bedrooms: property.bedrooms,
      bathrooms: property.bathrooms,
      construction_year: property.construction_year,
      floor: property.floor,
      total_floors: property.total_floors,
      lease_type: property.lease_type,
      move_in_date: property.move_in_date,
      gender_requirement: property.gender_requirement,
      price_per_ping: property.price_per_ping,
      monthly_rent: property.monthly_rent,
      business_type: property.business_type,
      included_equipment: property.included_equipment,
      reason_for_transfer: property.reason_for_transfer,
      // Map relationships to their corresponding ID arrays
      feature_ids: property.features.map((item) => item.id),
      furniture_ids: property.furniture.map((item) => item.id),
      amenity_ids: property.amenities.map((item) => item.id),
      living_convenience_ids: property.living_conveniences.map((item) => item.id),
      transportation_option_ids: property.transportation_options.map((item) => item.id),
      identity_requirement_ids: property.identity_requirements.map((item) => item.id),
    });

    // After setting the city, populate the districts dropdown
    await handleCityChange();
    // Re-assign the district value after the dropdown is populated
    form.district = property.district;

    // Handle images separately
    previewImages.value = property.images.map((img) => ({
      id: img.id,
      source: img.image_path.startsWith('http')
        ? img.image_path
        : `${storageBaseUrl}${img.image_path}`,
      type: 'existing',
    }));
    imagesToDelete.value = [];

    if (swiperInstance) {
      swiperInstance.update();
      swiperInstance.slideTo(0);
    }
  } catch (error) {
    console.error('Error fetching property:', error);
    loadError.value = '讀取物件資料失敗，請重新載入。';
    emit('show-toast', { message: '讀取物件資料失敗！', type: 'error' });
  } finally {
    isLoading.value = false;
  }
};

const MAX_IMAGE_SIZE = 5 * 1024 * 1024; // 5MB
const MAX_IMAGE_COUNT = 5;

const handleImageUpload = (event) => {
  const newFiles = Array.from(event.target.files);

  if (previewImages.value.length + newFiles.length > MAX_IMAGE_COUNT) {
    emit('show-toast', {
      message: `圖片總數不能超過 ${MAX_IMAGE_COUNT} 張。`,
      type: 'error',
    });
    return;
  }

  newFiles.forEach((file) => {
    if (file.size > MAX_IMAGE_SIZE) {
      emit('show-toast', {
        message: `圖片 "${file.name}" 過大，請選擇小於 5MB 的圖片。`,
        type: 'error',
      });
      return;
    }
    previewImages.value.push({
      source: URL.createObjectURL(file),
      type: 'new',
      file: file,
    });
  });
  event.target.value = '';

  if (swiperInstance) {
    swiperInstance.update();
    setTimeout(() => {
      swiperInstance.slideTo(previewImages.value.length - 1);
    }, 100);
  }
};

const removeImage = (index) => {
  const swiperRealIndex = swiperInstance.realIndex;
  const removedImage = previewImages.value[index];

  if (removedImage.type === 'existing') {
    imagesToDelete.value.push(removedImage.id);
  } else {
    URL.revokeObjectURL(removedImage.source);
  }

  previewImages.value.splice(index, 1);

  if (swiperInstance) {
    swiperInstance.update();
    if (previewImages.value.length > 0) {
      swiperInstance.slideTo(
        swiperRealIndex >= previewImages.value.length
          ? previewImages.value.length - 1
          : swiperRealIndex
      );
    }
  }
};

const handleCityChange = async () => {
  const selectedCity = taiwanLocations.find((city) => city.name === form.city);
  if (selectedCity) {
    districts.value = selectedCity.districts;
  } else {
    districts.value = [];
  }
  form.district = '';
};

const handleDistrictChange = () => {
  const selectedDistrict = districts.value.find(
    (district) => district.name === form.district
  );
  if (selectedDistrict && form.city) {
    // To prevent auto-filling address when user is just selecting city/district
    // form.address = `${form.city}${selectedDistrict.name}`;
  }
};

const handleSubmit = async () => {
  const formData = new FormData();

  // Append all form data
  for (const key in form) {
    const value = form[key];
    if (Array.isArray(value)) {
      value.forEach((item) => formData.append(`${key}[]`, item));
    } else if (value !== null && value !== '') {
      formData.append(key, value);
    }
  }

  // Append new images
  previewImages.value.forEach((image) => {
    if (image.type === 'new') {
      formData.append('images[]', image.file);
    }
  });

  // Append images to delete in edit mode
  if (isEditMode.value && imagesToDelete.value.length > 0) {
    imagesToDelete.value.forEach((id) => {
      formData.append('delete_images[]', id);
    });
  }

  try {
    let response;
    if (isEditMode.value) {
      // For updates, we send a POST request with `_method: 'PUT'` because FormData doesn't fully support PUT.
      formData.append('_method', 'PUT');
      response = await apiClient.post(`/properties/${propertyId.value}`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      emit('show-toast', { message: '物件更新成功！', type: 'success' });
      emit('updated');
    } else {
      // For creation, it's a simple POST request.
      response = await apiClient.post('/properties', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      emit('show-toast', { message: '物件新增成功！', type: 'success' });
      router.push({
        name: 'PropertyDetail',
        params: { id: response.data.property.id },
      });
    }
  } catch (error) {
    console.error(
      'Error saving property:',
      error.response ? error.response.data : error
    );
    const errorMessage =
      error.response?.data?.message || '儲存失敗，請檢查欄位是否正確。';
    emit('show-toast', { message: errorMessage, type: 'error' });
  }
};

const loadForm = async () => {
  isLoading.value = true;
  loadError.value = '';
  try {
    await attributeStore.ensureAttributes();
    if (attributeStore.error) {
      loadError.value = '表單選項載入失敗，請重新載入。';
      return;
    }
    isEditMode.value = Boolean(route.params.id);
    propertyId.value = route.params.id || null;
    if (propertyId.value) {
      await fetchProperty(propertyId.value);
    } else {
      Object.assign(form, initialFormState);
      previewImages.value = [];
      imagesToDelete.value = [];
    }
  } catch {
    loadError.value = '物件表單載入失敗，請重新載入。';
  } finally {
    isLoading.value = false;
  }
};
onMounted(loadForm);

watch(
  () => route.params.id,
  loadForm
);

onBeforeUnmount(() => {
  previewImages.value.forEach((image) => {
    if (image.type === 'new') {
      URL.revokeObjectURL(image.source);
    }
  });
});
</script>
<style scoped>
/* Swiper button overrides */
:deep(.swiper-button-next),
:deep(.swiper-button-prev) {
  color: white !important;
  background-color: rgba(0, 0, 0, 0.4);
  border-radius: 50%;
  width: 40px !important;
  height: 40px !important;
  transition: background-color 0.2s;
}
:deep(.swiper-button-next:hover),
:deep(.swiper-button-prev:hover) {
  background-color: rgba(0, 0, 0, 0.6);
}

:deep(.swiper-button-next::after),
:deep(.swiper-button-prev::after) {
  font-size: 16px !important;
  font-weight: bold;
}

/* Swiper pagination overrides */
:deep(.swiper-pagination-bullet) {
  background-color: rgba(255, 255, 255, 0.7) !important;
  opacity: 1;
}

:deep(.swiper-pagination-bullet-active) {
  background-color: white !important;
}
</style>
