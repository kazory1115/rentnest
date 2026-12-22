import { beforeEach, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import PropertyMap from '../../src/components/PropertyMap.vue';

const { handlers, map, leaflet } = vi.hoisted(() => {
  const handlers = {};
  const map = { invalidateSize: vi.fn(), remove: vi.fn() };
  map.setView = vi.fn(() => map);
  const marker = {};
  for (const method of [
    'addTo',
    'bindPopup',
    'openPopup',
    'setLatLng',
    'setPopupContent',
  ])
    marker[method] = vi.fn(() => marker);
  const tiles = {
    on: vi.fn((event, callback) => {
      handlers[event] = callback;
      return tiles;
    }),
    addTo: vi.fn(() => tiles),
  };
  return {
    handlers,
    map,
    leaflet: {
      icon: vi.fn(),
      map: vi.fn(() => map),
      tileLayer: vi.fn(() => tiles),
      marker: vi.fn(() => marker),
      latLng: vi.fn(),
    },
  };
});
vi.mock('leaflet', () => ({ default: leaflet }));

beforeEach(() => {
  vi.clearAllMocks();
  vi.useFakeTimers();
  for (const key of Object.keys(handlers)) delete handlers[key];
});

const props = { address: '測試路', lat: '25.03', lon: '121.56' };

it('keeps the map skeleton until the actual tiles finish loading', async () => {
  const wrapper = mount(PropertyMap, { props });
  await flushPromises();
  expect(wrapper.find('[data-skeleton="map"]').exists()).toBe(true);
  handlers.load();
  await nextTick();
  expect(wrapper.find('[data-skeleton]').exists()).toBe(false);
});

it('shows a tile error instead of leaving the map skeleton running', async () => {
  const wrapper = mount(PropertyMap, { props });
  await flushPromises();
  handlers.tileerror();
  await nextTick();
  expect(wrapper.find('[data-skeleton]').exists()).toBe(false);
  expect(wrapper.text()).toContain('地圖圖磚載入失敗');
});

it('finishes loading with an error when coordinates are missing', async () => {
  const wrapper = mount(PropertyMap, { props: { ...props, lat: '', lon: '' } });
  await flushPromises();
  expect(wrapper.find('[data-skeleton]').exists()).toBe(false);
  expect(wrapper.text()).toContain('經緯度');
  expect(leaflet.map).not.toHaveBeenCalled();
});

it('cancels deferred map work when the component is unmounted', async () => {
  const wrapper = mount(PropertyMap, { props });
  await flushPromises();
  wrapper.unmount();
  vi.advanceTimersByTime(500);
  expect(map.remove).toHaveBeenCalledOnce();
  expect(map.invalidateSize).not.toHaveBeenCalled();
});
