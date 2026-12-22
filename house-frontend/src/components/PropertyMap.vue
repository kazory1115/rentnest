<template>
  <div
    class="relative isolate w-full h-80 overflow-hidden rounded-xl bg-slate-200 border"
  >
    <div
      ref="mapContainer"
      class="w-full h-full rounded-xl"
      :class="{ invisible: loading || error }"
    ></div>
    <LoadingSkeleton
      v-if="loading"
      variant="map"
      label="地圖載入中"
      class="absolute inset-0"
    />
    <div
      v-if="error"
      class="absolute inset-0 flex items-center justify-center bg-red-50 text-red-600"
    >
      <p>{{ error }}</p>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, watch, onBeforeUnmount, nextTick } from 'vue';
import L from 'leaflet';
import LoadingSkeleton from './common/LoadingSkeleton.vue';

import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import 'leaflet/dist/leaflet.css';

const props = defineProps({
  address: { type: String, required: true },
  lat: { type: String, required: true },
  lon: { type: String, required: true },
});

const mapContainer = ref(null);
const loading = ref(true);
const error = ref(null);
const mapInstance = ref(null);
const markerInstance = ref(null);
const isMounted = ref(false);
let resizeTimer;

const customIcon = L.icon({
  iconUrl: markerIcon,
  shadowUrl: markerShadow,
  iconSize: [25, 41],
  iconAnchor: [12, 41],
  popupAnchor: [1, -34],
  shadowSize: [41, 41],
});

const initMap = async () => {
  if (!mapContainer.value) return;
  loading.value = true;
  error.value = null;

  try {
    mapInstance.value = L.map(mapContainer.value).setView(
      [props.lat, props.lon],
      16
    );
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution:
        '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    })
      .on('loading', () => {
        loading.value = true;
        error.value = null;
      })
      .on('load', () => {
        loading.value = false;
      })
      .on('tileerror', () => {
        loading.value = false;
        error.value = '地圖圖磚載入失敗，請稍後再試。';
      })
      .addTo(mapInstance.value);

    markerInstance.value = L.marker([props.lat, props.lon], {
      icon: customIcon,
    })
      .addTo(mapInstance.value)
      .bindPopup(`<b>${props.address}</b>`)
      .openPopup();

    await nextTick();
    if (mapInstance.value) {
      // 先調整地圖大小
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(() => {
        if (!mapInstance.value) return;
        mapInstance.value.invalidateSize();
        // 再次設定中心，確保 marker 在正中間
        mapInstance.value.setView([props.lat, props.lon], 16);
      }, 300);
    }
  } catch (e) {
    error.value = `地圖初始化失敗: ${e.message}`;
    loading.value = false;
  }
};

const updateMap = async () => {
  if (!mapInstance.value || !markerInstance.value) {
    await initMap();
    return;
  }

  if (!props.lat || !props.lon) {
    error.value = '未提供有效的經緯度。';
    return;
  }

  const newLatLng = L.latLng(props.lat, props.lon);
  mapInstance.value.setView(newLatLng, 16);
  markerInstance.value.setLatLng(newLatLng);
  markerInstance.value.setPopupContent(`<b>${props.address}</b>`).openPopup();
};

onMounted(() => {
  isMounted.value = true;
});

watch(
  () => [props.lat, props.lon, isMounted.value],
  async ([lat, lon, mounted]) => {
    if (mounted && lat && lon) {
      await updateMap();
    } else if (mounted && props.address && (!lat || !lon)) {
      error.value = '該地址無效或找不到對應的經緯度。';
      loading.value = false;
    } else {
      error.value = null;
      loading.value = true;
    }
  },
  { deep: true, immediate: true }
);

onBeforeUnmount(() => {
  clearTimeout(resizeTimer);
  if (mapInstance.value) {
    mapInstance.value.remove();
    mapInstance.value = null;
  }
});
</script>

<style scoped>
/* Scoped styles for the map component */
</style>
