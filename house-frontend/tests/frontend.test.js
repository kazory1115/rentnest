import { beforeEach, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { reactive } from 'vue';
import api from '../src/api';
import PropertyDetailView from '../src/views/public/PropertyDetailView.vue';
import PropertyFilter from '../src/components/PropertyFilter.vue';
import PropertyForm from '../src/components/PropertyForm.vue';
import { useAttributeStore } from '../src/stores/attributes';

let route;
const { push } = vi.hoisted(() => ({ push: vi.fn() }));
vi.mock('vue-router', () => ({
  useRoute: () => route,
  useRouter: () => ({ push }),
}));
vi.mock('../src/api', () => ({ default: { get: vi.fn(), post: vi.fn() } }));
vi.mock('@vueform/slider', () => ({ default: { template: '<div />' } }));

const catalog = [{ id: 39, slug: 'rent', name: '租屋' }];
const images = [
  { id: 2, image_path: 'properties/b.webp' },
  { id: 1, image_path: 'https://example.test/a.webp' },
];
const property = (id = 42) => ({
  id,
  title: `物件 ${id}`,
  category_id: 39,
  type_id: 2,
  description: '附近有公園',
  city: '台北市',
  district: '中正區',
  address: '測試路 3 號',
  price: 10000,
  size: 20,
  bedrooms: 2,
  bathrooms: 1,
  floor: 0,
  total_floors: 5,
  lease_type: 'long',
  gender_requirement: 'any',
  category: catalog[0],
  view_count: 7,
  user: { id: 1, name: '房東' },
  images: structuredClone(images),
  features: [{ id: 5 }],
  furniture: [],
  amenities: [],
  living_conveniences: [],
  transportation_options: [],
  identity_requirements: [],
});

const slots = { template: '<div><slot /></div>' };
const stubs = {
  RouterLink: true,
  PropertyMap: true,
  FeatureList: true,
  CheckboxGroup: true,
  Swiper: slots,
  SwiperSlide: slots,
};

function deferred() {
  let resolve;
  let reject;
  const promise = new Promise((done, fail) => {
    resolve = done;
    reject = fail;
  });
  return { promise, resolve, reject };
}

function mountView(view, props = {}) {
  return mount(view, { props, global: { stubs } });
}

const button = (wrapper, text) =>
  wrapper.findAll('button').find((item) => item.text() === text);

beforeEach(() => {
  vi.resetAllMocks();
  vi.spyOn(console, 'error').mockImplementation(() => {});
  route = reactive({ params: { id: '42' } });
  setActivePinia(createPinia());
  useAttributeStore().$patch({
    hasLoaded: true,
    propertyCategories: catalog,
    propertyTypes: [{ id: 2, name: '公寓' }],
  });
});

it('emits applied filter values and keeps edits out of the payload until apply', async () => {
  const wrapper = mountView(PropertyFilter, {
    defaultFilters: {
      category_id: 39,
      keyword: '原條件',
      district_keys: ['新竹市/北區'],
      min_price: 10000,
      area_range: '0-20',
    },
  });
  await wrapper.get('button[aria-haspopup="dialog"]').trigger('click');
  await wrapper.get('[placeholder="標題、地址、描述..."]').setValue('新條件');
  await wrapper.get('[placeholder="最高"]').setValue('18000');
  await wrapper.get('[placeholder="最大"]').setValue('30');
  expect(wrapper.emitted('applyFilters')).toBeUndefined();
  await button(wrapper, '搜尋房屋').trigger('click');
  expect(wrapper.emitted('applyFilters')).toEqual([
    [
      {
        keyword: '新條件',
        cities: [],
        districts: [],
        district_keys: ['新竹市/北區'],
        category_id: 39,
        type_id: null,
        min_price: 10000,
        max_price: 18000,
        area_range: '0-30',
        bedrooms: null,
        bathrooms: null,
        construction_year_min: null,
        construction_year_max: null,
        floor_min: null,
        floor_max: null,
        lease_type: '',
        move_in_date: '',
        identity_requirement_ids: [],
        gender_requirement: '',
        amenities: [],
        furniture: [],
        features: [],
        living_conveniences: [],
        transportation_options: [],
      },
    ],
  ]);
});

it('shows, preserves, changes and clears a city selected on the home page', async () => {
  const wrapper = mountView(PropertyFilter, {
    defaultFilters: { cities: ['新北市'] },
  });
  expect(wrapper.get('[aria-label="已套用 1 個篩選條件"]').text()).toBe('1');
  await wrapper.get('button[aria-haspopup="dialog"]').trigger('click');
  await button(wrapper, '新北市').trigger('click');
  const wholeCity = () =>
    wrapper
      .findAll('label')
      .find((label) => label.text() === '整個縣市')
      .get('input');
  expect(wholeCity().element.checked).toBe(true);
  expect(wrapper.find('input[value="新北市/板橋區"]').exists()).toBe(true);
  await button(wrapper, '搜尋房屋').trigger('click');
  expect(wrapper.emitted('applyFilters').at(-1)[0]).toMatchObject({
    cities: ['新北市'],
    districts: [],
    district_keys: [],
  });

  await wrapper.get('button[aria-haspopup="dialog"]').trigger('click');
  await button(wrapper, '新北市').trigger('click');
  await wholeCity().setValue(false);
  await wrapper
    .findAll('button.city-option')
    .find((item) => item.text() === '桃園市')
    .trigger('click');
  await wholeCity().setValue(true);
  expect(button(wrapper, '桃園市')).toBeDefined();
  await button(wrapper, '搜尋房屋').trigger('click');
  expect(wrapper.emitted('applyFilters').at(-1)[0]).toMatchObject({
    cities: ['桃園市'],
    district_keys: [],
  });

  await wrapper.get('button[aria-haspopup="dialog"]').trigger('click');
  await button(wrapper, '清除條件').trigger('click');
  await button(wrapper, '搜尋房屋').trigger('click');
  expect(wrapper.emitted('applyFilters').at(-1)[0]).toMatchObject({
    cities: [],
    districts: [],
    district_keys: [],
  });
  expect(wrapper.find('[aria-label^="已套用"]').exists()).toBe(false);
});

it('counts city, district labels and district keys as one applied location filter', () => {
  const wrapper = mountView(PropertyFilter, {
    defaultFilters: {
      cities: ['新北市'],
      districts: ['板橋區'],
      district_keys: ['新北市/板橋區'],
      keyword: '捷運',
    },
  });
  expect(wrapper.get('[aria-label="已套用 2 個篩選條件"]').text()).toBe('2');
});

it('sends selected image files and removed IDs without adding the remaining saved image', async () => {
  api.get.mockResolvedValueOnce({ data: property() });
  api.post.mockResolvedValueOnce({});
  const wrapper = mountView(PropertyForm);
  await flushPromises();
  await wrapper.get('img + button').trigger('click');
  const input = wrapper.get('#images');
  const imageFiles = [new File(['a'], 'a.webp'), new File(['b'], 'b.webp')];
  Object.defineProperty(input.element, 'files', { value: imageFiles });
  await input.trigger('change');
  await wrapper.get('form').trigger('submit');
  await flushPromises();
  const payload = api.post.mock.calls[0][1];
  expect(payload.getAll('images[]').map((file) => file.name)).toEqual([
    'a.webp',
    'b.webp',
  ]);
  expect(payload.getAll('delete_images[]')).toEqual(['2']);
  expect(payload.get('_method')).toBe('PUT');
});

it('retains the original photo order and alternate text in the detail gallery', async () => {
  api.get.mockResolvedValueOnce({ data: property() });
  api.post.mockResolvedValueOnce({});
  const wrapper = mountView(PropertyDetailView);
  await flushPromises();
  expect(
    wrapper
      .findAll('img[alt="Property Image"]')
      .map((image) => image.attributes('src'))
  ).toEqual([
    'http://api.test/storage/properties/b.webp',
    'https://example.test/a.webp',
  ]);
});

it('initializes an edit, preserves its multipart payload and reloads updated price and image order', async () => {
  const listing = property();
  api.get.mockImplementation(async () => ({ data: structuredClone(listing) }));
  api.post.mockImplementation(async (_, payload) => {
    listing.price = Number(payload.get('price'));
    return { data: { property: listing } };
  });
  const wrapper = mountView(PropertyForm);
  await flushPromises();
  expect(wrapper.get('#city').element.value).toBe('臺北市');
  expect(wrapper.get('#district').element.value).toBe('中正區');
  const imageAttributes = (view) =>
    view
      .findAll('img')
      .map((image) => [image.attributes('src'), image.attributes('alt')]);
  const expectedImages = [
    ['http://api.test/storage/properties/b.webp', 'Property Image'],
    ['https://example.test/a.webp', 'Property Image'],
  ];
  expect(imageAttributes(wrapper)).toEqual(expectedImages);

  await wrapper.get('#price').setValue('12500');
  await wrapper.get('form').trigger('submit');
  await flushPromises();
  const [path, payload, config] = api.post.mock.calls[0];
  expect(path).toBe('/properties/42');
  expect(config.headers).toEqual({ 'Content-Type': 'multipart/form-data' });
  expect(Object.fromEntries(payload)).toMatchObject({
    _method: 'PUT',
    title: '物件 42',
    city: '臺北市',
    district: '中正區',
    category_id: '39',
    type_id: '2',
    price: '12500',
    floor: '0',
    'feature_ids[]': '5',
  });
  expect(payload.has('images[]')).toBe(false);
  expect(payload.has('delete_images[]')).toBe(false);
  expect(wrapper.emitted('updated')).toHaveLength(1);
  wrapper.unmount();

  const reloaded = mountView(PropertyForm);
  await flushPromises();
  expect(reloaded.get('#price').element.value).toBe('12500');
  expect(imageAttributes(reloaded)).toEqual(expectedImages);
});

it('renders detail even when recording the view fails', async () => {
  api.get.mockResolvedValue({ data: property() });
  api.post.mockRejectedValue(new Error('Offline'));
  const wrapper = mountView(PropertyDetailView);
  await flushPromises();
  expect(wrapper.get('h1').text()).toBe('物件 42');
  expect(wrapper.find('[role="alert"]').exists()).toBe(false);
});

it('renders detail before recording its view count completes', async () => {
  const count = deferred();
  api.get.mockResolvedValue({ data: property() });
  api.post.mockReturnValue(count.promise);
  const wrapper = mountView(PropertyDetailView);
  await flushPromises();
  const textBeforeCount = wrapper.text();
  count.resolve({ data: { view_count: 12 } });
  await flushPromises();
  expect(textBeforeCount).toContain('物件 42');
  expect(textBeforeCount).toContain('7 次');
  expect(wrapper.text()).toContain('12 次');
});

it('retries detail failures without recording a second view', async () => {
  api.get
    .mockRejectedValueOnce(new Error('Offline'))
    .mockResolvedValueOnce({ data: property() });
  api.post.mockResolvedValue({ data: { view_count: 12 } });
  const wrapper = mountView(PropertyDetailView);
  await flushPromises();
  expect(wrapper.get('[role="alert"]').text()).toContain('物件詳情載入失敗');
  await wrapper.get('[role="alert"] button').trigger('click');
  await flushPromises();
  expect(wrapper.get('h1').text()).toBe('物件 42');
  expect(wrapper.text()).toContain('12 次');
  expect(api.get).toHaveBeenCalledTimes(2);
  expect(api.post).toHaveBeenCalledExactlyOnceWith('/properties/42/view');
});

it('ignores stale detail and view-count responses after changing properties', async () => {
  const oldDetail = deferred();
  const oldCount = deferred();
  api.get
    .mockReturnValueOnce(oldDetail.promise)
    .mockResolvedValueOnce({ data: property(77) });
  api.post
    .mockReturnValueOnce(oldCount.promise)
    .mockResolvedValueOnce({ data: { view_count: 11 } });
  const wrapper = mountView(PropertyDetailView);
  route.params.id = '77';
  await flushPromises();
  oldDetail.resolve({ data: property() });
  oldCount.resolve({ data: { view_count: 99 } });
  await flushPromises();
  expect(wrapper.get('h1').text()).toBe('物件 77');
  expect(wrapper.text()).toContain('11 次');
  expect(wrapper.text()).not.toContain('99 次');
});
