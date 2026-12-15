import { expect, it, vi } from 'vitest';
import { createPinia } from 'pinia';
import { flushPromises, mount } from '@vue/test-utils';
import api from '../src/api';
import { useAttributeStore } from '../src/stores/attributes';
import HomeView from '../src/views/public/HomeView.vue';
import PropertyFilter from '../src/components/PropertyFilter.vue';
import PropertyForm from '../src/components/PropertyForm.vue';

vi.mock('../src/api', () => ({ default: { get: vi.fn() } }));
vi.mock('vue-router', () => ({
  useRouter: () => ({}),
  useRoute: () => ({ params: {} }),
}));

const countCatalogRequests = () =>
  api.get.mock.calls.filter(([url]) => url === '/attributes').length;

it('shares a single cold catalog request across startup, home, filter, and listing form', async () => {
  const pinia = createPinia();
  const attributes = useAttributeStore(pinia);
  let resolveCatalog;
  const catalog = new Promise((resolve) => {
    resolveCatalog = resolve;
  });
  api.get.mockImplementation((url) => {
    if (url === '/attributes') return catalog;
    if (url === '/properties/popular') return Promise.resolve({ data: [] });
    return Promise.resolve({ data: { data: [] } });
  });
  const global = {
    plugins: [pinia],
    stubs: {
      PropertyList: true,
      CheckboxGroup: true,
      Slider: true,
      RouterLink: true,
    },
  };

  const startup = attributes.fetchAttributes();
  const home = mount(HomeView, { global });
  const filter = mount(PropertyFilter, { global });
  const form = mount(PropertyForm, { global });
  await flushPromises();
  expect(countCatalogRequests()).toBe(1);

  resolveCatalog({
    data: {
      property_categories: [{ id: 1, slug: 'rent', name: '測試分類' }],
      property_types: [{ id: 2, name: '測試類型' }],
      furniture: [{ id: 3, name: '測試家具' }],
      amenities: [{ id: 4, name: '測試設備' }],
    },
  });
  await startup;
  await flushPromises();
  expect(home.text()).toContain('測試分類');
  expect(form.text()).toContain('測試類型');
  await filter.get('button[aria-haspopup="dialog"]').trigger('click');
  expect(filter.text()).toContain('測試家具');
  expect(filter.text()).toContain('測試設備');
  expect(countCatalogRequests()).toBe(1);
});

it('retries a failed catalog once and lets the user select the recovered options', async () => {
  vi.spyOn(console, 'error').mockImplementation(() => {});
  api.get.mockRejectedValueOnce(new Error('Offline'));
  const global = { plugins: [createPinia()], stubs: { Slider: true } };
  const filter = mount(PropertyFilter, { global });
  await flushPromises();
  expect(filter.get('[role="alert"]').text()).toContain('載入屬性資料失敗');
  expect(countCatalogRequests()).toBe(1);

  api.get.mockResolvedValueOnce({
    data: { furniture: [{ id: 31, name: '測試家具' }] },
  });
  await filter.get('[role="alert"] button').trigger('click');
  await flushPromises();
  expect(filter.find('[role="alert"]').exists()).toBe(false);
  await filter.get('button[aria-haspopup="dialog"]').trigger('click');
  expect(filter.text()).toContain('測試家具');
  const furniture = filter.get('input[type="checkbox"][value="31"]');
  await furniture.setValue(true);
  expect(furniture.element.checked).toBe(true);
  expect(countCatalogRequests()).toBe(2);
});
