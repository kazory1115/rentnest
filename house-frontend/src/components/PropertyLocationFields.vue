<template>
  <!-- 縣市 -->
  <div>
    <label for="city" class="block text-sm font-medium text-gray-600 mb-1"
      >縣市</label
    >
    <select
      id="city"
      v-model="city"
      @change="district = ''"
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
      v-model="district"
      class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
      required
      :disabled="!city"
    >
      <option value="" disabled>請選擇地區</option>
      <option
        v-for="district in districts"
        :key="district.name"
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
      v-model="address"
      class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm px-3 py-2"
      placeholder="請填寫完整地址"
      required
    />
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { taiwanLocations } from '../utils/taiwan-locations';

const city = defineModel('city', { type: String, required: true });
const district = defineModel('district', { type: String, required: true });
const address = defineModel('address', { type: String, required: true });
const districts = computed(() => taiwanLocations.find((location) => location.name === city.value)?.districts ?? []);
</script>
