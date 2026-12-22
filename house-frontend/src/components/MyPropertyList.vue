<template>
  <div>
    <div v-if="properties.length === 0" class="text-center text-slate-500 p-12">
      <i class="fas fa-home text-4xl text-slate-400 mb-3"></i>
      <h3 class="text-xl font-semibold">您尚未發布任何物件</h3>
      <p class="text-sm text-slate-500 mt-1">
        點擊右上角按鈕來新增您的第一個物件。
      </p>
    </div>

    <!-- Desktop Table -->
    <div v-else class="hidden md:block overflow-x-auto">
      <table class="min-w-full divide-y divide-slate-200">
        <thead class="bg-slate-50">
          <tr>
            <th
              scope="col"
              class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider"
            >
              物件
            </th>
            <th
              scope="col"
              class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider"
            >
              地點
            </th>
            <th
              scope="col"
              class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider"
            >
              價格
            </th>
            <th
              scope="col"
              class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider"
            >
              觀看次數
            </th>
            <th
              scope="col"
              class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider"
            >
              刊登日期
            </th>
            <th scope="col" class="relative px-6 py-3">
              <span class="sr-only">操作</span>
            </th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-slate-200">
          <tr
            v-for="property in properties"
            :key="property.id"
            class="hover:bg-slate-50 transition-colors"
          >
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="flex items-center">
                <div class="flex-shrink-0 h-12 w-12">
                  <img
                    class="h-12 w-12 rounded-md object-cover"
                    :src="
                      property.images && property.images.length > 0
                        ? getFullImageUrl(property.images[0].image_path)
                        : placeholderImage
                    "
                    alt="Property Image"
                  />
                </div>
                <div class="ml-4">
                  <div class="text-sm font-semibold text-slate-900">
                    {{ property.title }}
                  </div>
                  <div class="text-xs text-slate-500">
                    ID: {{ property.id }}
                  </div>
                </div>
              </div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">
              {{ property.city }}, {{ property.district }}
            </td>
            <td
              class="px-6 py-4 whitespace-nowrap text-sm text-slate-800 font-medium"
            >
              ${{ formatPrice(property.price) }}
            </td>
            <td
              class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 text-center"
            >
              {{ property.view_count || 0 }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">
              {{ formatDate(property.created_at) }}
            </td>
            <td
              class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2"
            >
              <router-link
                :to="`/my-properties/edit/${property.id}`"
                class="rn-link p-2 rounded-md hover:bg-[var(--color-primary-soft)]"
              >
                <i class="fas fa-edit"></i>
                <span class="sr-only">編輯</span>
              </router-link>
              <button
                @click="$emit('delete-property', property.id)"
                class="text-red-600 hover:text-red-800 transition-colors p-1 rounded-md hover:bg-red-100"
              >
                <i class="fas fa-trash-alt"></i>
                <span class="sr-only">刪除</span>
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Mobile Card List -->
    <div class="md:hidden">
      <ul class="space-y-4 p-4">
        <li
          v-for="property in properties"
          :key="property.id"
          class="bg-white p-4 rounded-lg shadow-sm border border-slate-200"
        >
          <div class="flex items-start justify-between">
            <div class="flex items-start flex-1">
              <img
                class="h-16 w-16 rounded-md object-cover"
                :src="
                  property.images && property.images.length > 0
                    ? getFullImageUrl(property.images[0].image_path)
                    : placeholderImage
                "
                alt="Property Image"
              />
              <div class="ml-3 flex-1">
                <p class="font-semibold text-slate-800">{{ property.title }}</p>
                <p class="text-sm text-slate-700 font-mono">
                  ${{ formatPrice(property.price) }}
                </p>
              </div>
            </div>
          </div>
          <div
            class="text-sm text-slate-600 space-y-2 border-t border-slate-200 pt-3 mt-3"
          >
            <p>
              <i class="fas fa-map-marker-alt fa-fw mr-2 text-slate-400"></i
              >{{ property.city }}, {{ property.district }}
            </p>
            <p>
              <i class="fas fa-eye fa-fw mr-2 text-slate-400"></i
              >{{ property.view_count || 0 }} 次觀看
            </p>
            <p>
              <i class="fas fa-calendar-alt fa-fw mr-2 text-slate-400"></i
              >{{ formatDate(property.created_at) }}
            </p>
          </div>
          <div
            class="flex justify-end space-x-2 mt-4 border-t border-slate-200 pt-3"
          >
            <router-link
              :to="`/my-properties/edit/${property.id}`"
              class="text-sm py-1 px-3 rounded-md bg-slate-100 hover:bg-slate-200 transition-colors text-slate-700"
            >
              編輯
            </router-link>
            <button
              @click="$emit('delete-property', property.id)"
              class="text-sm py-1 px-3 rounded-md bg-red-100 hover:bg-red-200 transition-colors text-red-700"
            >
              刪除
            </button>
          </div>
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup>
import { useImageUrl } from '../composables/useImageUrl';
import { formatPrice } from '../utils/formatters';

defineProps({
  properties: {
    type: Array,
    required: true,
  },
});

defineEmits(['delete-property']);

// 格式化日期
const formatDate = (dateString) => {
  if (!dateString) return 'N/A';
  const options = { year: 'numeric', month: '2-digit', day: '2-digit' };
  return new Date(dateString).toLocaleDateString('zh-TW', options);
};

// 預設佔位圖片
const placeholderImage = '/placeholder.svg';
const { getFullImageUrl } = useImageUrl();
</script>

<style scoped>
/* MyPropertyList styles */
</style>
