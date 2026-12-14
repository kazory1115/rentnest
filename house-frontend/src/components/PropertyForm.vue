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

    <PropertyFormImages
      :key="propertyId"
      :images="previewImages"
      @select="handleImageUpload"
      @remove="removeImage"
    />

    <!-- Section 3: 位置與格局 -->
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200/80">
      <h3 class="text-xl font-semibold text-gray-900 mb-6 flex items-center">
        <i class="fas fa-map-marker-alt mr-3 text-teal-500"></i>
        位置與格局
      </h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <PropertyLocationFields v-model:city="form.city" v-model:district="form.district" v-model:address="form.address" />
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
import { getProperty } from '../api/property';
import { createPropertyDraft, propertyFormData, propertyToDraft } from '../utils/propertyForm';
import { useImageUrl } from '../composables/useImageUrl';
import { useAttributeStore } from '../stores/attributes';
import PropertyLocationFields from './PropertyLocationFields.vue';

import PropertyFormImages from './PropertyFormImages.vue';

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

const form = reactive(createPropertyDraft());
const categorySlug = computed(() => attributeStore.propertyCategories.find(
  (category) => Number(category.id) === Number(form.category_id),
)?.slug);
const isLoading = ref(true);
const loadError = ref('');

const { getFullImageUrl } = useImageUrl();
let loadVersion = 0;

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
  },
  { flush: 'sync' },
);

const MAX_IMAGE_SIZE = 5 * 1024 * 1024; // 5MB
const MAX_IMAGE_COUNT = 5;

const handleImageUpload = (newFiles) => {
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
};

const removeImage = (index) => {
  const removedImage = previewImages.value[index];

  if (removedImage.type === 'existing') {
    imagesToDelete.value.push(removedImage.id);
  } else {
    URL.revokeObjectURL(removedImage.source);
  }

  previewImages.value.splice(index, 1);

};

const handleSubmit = async () => {
  const formData = propertyFormData(form, previewImages.value, imagesToDelete.value, isEditMode.value);
  try {
    let response;
    if (isEditMode.value) {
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

function releasePreviewUrls() {
  for (const image of previewImages.value) {
    if (image.type === 'new') URL.revokeObjectURL(image.source);
  }
}

async function loadForm() {
  const version = ++loadVersion;
  const id = route.params.id;
  isLoading.value = true;
  loadError.value = '';
  try {
    await attributeStore.ensureAttributes();
    if (version !== loadVersion) return;
    if (attributeStore.error) {
      loadError.value = '表單選項載入失敗，請重新載入。';
      return;
    }

    let property;
    if (id) {
      try {
        property = await getProperty(id);
      } catch (error) {
        if (version !== loadVersion) return;
        console.error('Error fetching property:', error);
        loadError.value = '讀取物件資料失敗，請重新載入。';
        emit('show-toast', { message: '讀取物件資料失敗！', type: 'error' });
        return;
      }
    }
    if (version !== loadVersion) return;

    propertyId.value = id || null;
    isEditMode.value = Boolean(id);
    Object.assign(form, property ? propertyToDraft(property) : createPropertyDraft());
    releasePreviewUrls();
    previewImages.value = (property?.images ?? []).map((image) => ({
      id: image.id,
      source: getFullImageUrl(image.image_path),
      type: 'existing',
    }));
    imagesToDelete.value = [];
  } catch {
    if (version === loadVersion) loadError.value = '物件表單載入失敗，請重新載入。';
  } finally {
    if (version === loadVersion) isLoading.value = false;
  }
}
onMounted(loadForm);

watch(
  () => route.params.id,
  loadForm
);

onBeforeUnmount(() => {
  loadVersion++;
  releasePreviewUrls();
});
</script>
