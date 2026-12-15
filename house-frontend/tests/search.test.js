import { beforeEach, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import api from '../src/api';
import router from '../src/router';
import { useAttributeStore } from '../src/stores/attributes';
import PropertyCard from '../src/components/PropertyCard.vue';
import PropertyFilter from '../src/components/PropertyFilter.vue';
import PropertyForm from '../src/components/PropertyForm.vue';
import PropertyDetailView from '../src/views/public/PropertyDetailView.vue';
import Pagination from '../src/components/Pagination.vue';
import {
  buildSearchLocation,
  parseSearch,
  searchApiParams,
  serializeSearch,
} from '../src/utils/propertySearch';

vi.mock('../src/api', () => ({ default: { get: vi.fn(), post: vi.fn() } }));
vi.mock('@vueform/slider', () => ({ default: { template: '<div />' } }));

const catalog = [
  { id: 39, slug: 'rent', name: '租屋' },
  { id: 21, slug: 'buy', name: '買賣' },
  { id: 52, slug: 'custom', name: '其他類型' },
];
let pinia;
beforeEach(() => {
  vi.resetAllMocks();
  pinia = createPinia();
  setActivePinia(pinia);
  useAttributeStore().$patch({ hasLoaded: true, propertyCategories: catalog });
  api.get.mockImplementation(async (_, { params }) => ({
    data: {
      data: [],
      current_page: params.page,
      last_page: 5,
      total: 50,
      per_page: 10,
    },
  }));
});

function settleNextNavigation(trigger) {
  return new Promise((resolve) => {
    const stop = router.afterEach(() => {
      stop();
      resolve();
    });
    trigger();
  });
}

const button = (wrapper, text) =>
  wrapper.findAll('button').find((item) => item.text() === text);

it('translates public URL fields while using the live category ID and preserving district selections', () => {
  const { filters, page } = parseSearch(
    {
      keyword: ' 捷運 ',
      district_keys: ['臺北市/中正區', '臺北市/大同區'],
      min_price: '12000',
      page: '3',
      features: ['3', '3', 'other'],
      unknown: 'private',
      view: 'card',
      category_id: '1',
    },
    catalog,
    'rent'
  );
  expect(searchApiParams(filters, page)).toEqual({
    keyword: '捷運',
    cities: ['臺北市'],
    districts: ['中正區', '大同區'],
    min_price: 12000,
    features: [3],
    page: 3,
    category_id: 39,
  });
  expect(serializeSearch(filters, page)).toEqual({
    keyword: '捷運',
    district_keys: ['臺北市/中正區', '臺北市/大同區'],
    min_price: 12000,
    features: [3],
    page: 3,
  });
  expect(buildSearchLocation({ category_id: '52' }, catalog)).toEqual({
    name: 'Category',
    params: { categorySlug: 'custom' },
    query: {},
  });
  expect(
    parseSearch({ page: '-2', category: 'missing' }, catalog)
  ).toMatchObject({ page: 1, categoryNotFound: true });
});

it('shows a missing category from a direct URL without searching for properties', async () => {
  await router.push('/category/unknown?keyword=park');
  const wrapper = mount(
    { template: '<router-view />' },
    { global: { plugins: [pinia, router] } }
  );
  await flushPromises();
  expect(wrapper.get('[role="alert"]').text()).toContain('找不到這個物件分類');
  expect(api.get).not.toHaveBeenCalled();
});

it('restores just the selected district when different districts share a postal code', async () => {
  const search = parseSearch({ district_keys: '新竹市/北區' }, catalog);
  expect(searchApiParams(search.filters, search.page)).toEqual({
    cities: ['新竹市'],
    districts: ['北區'],
    category_id: null,
    page: 1,
  });
  const filter = mount(PropertyFilter, {
    props: { defaultFilters: search.filters },
    global: { plugins: [pinia] },
  });
  await filter.get('button[aria-haspopup="dialog"]').trigger('click');
  await button(filter, '新竹市(1)').trigger('click');
  const checkedDistricts = filter
    .findAll('input[type="checkbox"]:checked')
    .map((input) => input.element.value);
  expect(checkedDistricts).toEqual(['新竹市/北區']);
});

it('loads one request per URL and restores search, clear, pagination and back navigation', async () => {
  await router.push('/category/rent?keyword=old&min_price=12000&page=3');
  const wrapper = mount(
    { template: '<router-view />' },
    { global: { plugins: [pinia, router] } }
  );
  await flushPromises();
  expect(api.get.mock.calls.map(([, { params }]) => params)).toEqual([
    {
      view: 'card',
      category_id: 39,
      keyword: 'old',
      min_price: 12000,
      page: 3,
    },
  ]);

  const filter = wrapper.getComponent(PropertyFilter);
  await filter.get('button[aria-haspopup="dialog"]').trigger('click');
  expect(filter.text()).toContain('租金 (NT$)');
  const keyword = filter.get('input[placeholder="標題、地址、描述..."]');
  expect(keyword.element.value).toBe('old');
  await keyword.setValue('new');
  expect(router.currentRoute.value.query.keyword).toBe('old');
  expect(api.get).toHaveBeenCalledOnce();
  await settleNextNavigation(() => button(filter, '搜尋房屋').trigger('click'));
  await flushPromises();
  expect(router.currentRoute.value.query).toEqual({
    keyword: 'new',
    min_price: '12000',
  });
  expect(api.get.mock.lastCall[1].params).toEqual({
    view: 'card',
    category_id: 39,
    keyword: 'new',
    min_price: 12000,
    page: 1,
  });

  await settleNextNavigation(() =>
    wrapper.getComponent(Pagination).vm.$emit('goToPage', 2)
  );
  await flushPromises();
  expect(router.currentRoute.value.query.page).toBe('2');
  expect(api.get.mock.lastCall[1].params.page).toBe(2);
  await settleNextNavigation(() => router.back());
  await flushPromises();
  expect(router.currentRoute.value.query).toEqual({
    keyword: 'new',
    min_price: '12000',
  });
  expect(api.get.mock.lastCall[1].params.page).toBe(1);

  await filter.get('button[aria-haspopup="dialog"]').trigger('click');
  await button(filter, '清除條件').trigger('click');
  expect(router.currentRoute.value.query.keyword).toBe('new');
  await settleNextNavigation(() => button(filter, '搜尋房屋').trigger('click'));
  await flushPromises();
  expect(router.currentRoute.value.fullPath).toBe('/category/rent');
  expect(api.get.mock.lastCall[1].params).toEqual({
    view: 'card',
    category_id: 39,
    page: 1,
  });
  expect(api.get).toHaveBeenCalledTimes(5);
});

it('uses category slugs for card units and the listing form', async () => {
  const card = mount(PropertyCard, {
    props: {
      property: {
        id: 1,
        category: catalog[0],
        images: [],
        price: 12000,
      },
    },
    global: { stubs: { RouterLink: { template: '<a><slot /></a>' } } },
  });
  expect(card.text()).toContain('/ 月');
  await card.setProps({
    property: { id: 1, category: catalog[1], images: [], price: 12000000 },
  });
  expect(card.text()).toContain('萬');
  expect(card.text()).not.toContain('/ 月');

  await router.push('/category');
  const form = mount(PropertyForm, { global: { plugins: [pinia, router] } });
  await flushPromises();
  await form.get('#category').setValue('39');
  expect(form.text()).toContain('租賃條件');
  await form.get('#category').setValue('21');
  expect(form.text()).not.toContain('租賃條件');
});

it('uses the same rental unit in property details with a non-default category ID', async () => {
  api.get.mockResolvedValueOnce({
    data: {
      id: 1,
      category: catalog[0],
      images: [],
      price: 12000,
      size: 20,
      user: { id: 1, name: 'Owner' },
      features: [],
      furniture: [],
      amenities: [],
      living_conveniences: [],
      transportation_options: [],
      identity_requirements: [],
    },
  });
  api.post.mockResolvedValueOnce({});
  await router.push('/property/1');
  const detail = mount(PropertyDetailView, {
    global: {
      plugins: [pinia, router],
      stubs: { PropertyMap: true, ImageGallery: true, FeatureList: true },
    },
  });
  await flushPromises();
  expect(detail.text()).toContain('/ 月');
});

it('accepts old location and price links and prefers the current fields', () => {
  const { filters } = parseSearch(
    {
      city: '臺北市',
      district: '大安區',
      price_range: '12500,22000',
      max_price: '24000',
    },
    catalog,
    'rent'
  );
  expect(serializeSearch(filters)).toEqual({
    cities: ['臺北市'],
    districts: ['大安區'],
    min_price: 12500,
    max_price: 24000,
  });
});

it('shares the price draft, preserves advanced conditions and clears only rental constraints on sale', async () => {
  useAttributeStore().$patch({
    amenities: [
      { id: 7, name: '冷氣' },
      { id: 8, name: '冰箱' },
    ],
  });
  const filter = mount(PropertyFilter, {
    props: {
      defaultFilters: {
        category_id: 39,
        keyword: '公園',
        cities: ['臺北市'],
        bedrooms: 2,
        lease_type: 'long',
        move_in_date: '2026-12-01',
        gender_requirement: 'male',
        identity_requirement_ids: [2],
        amenities: [7, 8],
        area_range: '10-30',
        max_price: 25000,
      },
    },
    global: { plugins: [pinia] },
  });
  const open = () => filter.get('[aria-haspopup="dialog"]').trigger('click');
  const quick = () => filter.get('[aria-label="最高預算"]');
  await quick().setValue('28000');
  await open();
  expect(filter.get('[aria-label="進階最高預算"]').element.value).toBe('28000');
  await filter.get('[aria-label="進階最高預算"]').setValue('29000');
  await filter.get('[aria-label="關閉篩選"]').trigger('click');
  expect(quick().element.value).toBe('28000');
  await filter.get('[aria-label="移除冷氣"]').trigger('click');
  await filter.get('[value="buy"]').setValue();
  expect(quick().element.value).toBe('');
  await quick().setValue('1250.5');
  await open();
  expect(filter.get('[aria-label="進階最高預算"]').element.value).toBe(
    '1250.5'
  );
  expect(filter.text()).not.toContain('出租方式');
  await filter.get('[aria-label="進階最低預算"]').setValue('1500');
  await button(filter, '搜尋房屋').trigger('click');
  expect(filter.get('[role="dialog"] [role="alert"]').text()).toContain(
    '最低預算'
  );
  expect(filter.emitted('applyFilters')).toBeUndefined();
  await filter.get('[aria-label="進階最低預算"]').setValue('1000');
  await button(filter, '搜尋房屋').trigger('click');
  expect(
    buildSearchLocation(filter.emitted('applyFilters')[0][0], catalog)
  ).toEqual({
    name: 'Sales',
    query: {
      keyword: '公園',
      cities: ['臺北市'],
      bedrooms: 2,
      amenities: [8],
      area_range: '10-30',
      min_price: 10000000,
      max_price: 12505000,
    },
  });
  await filter.get('form').trigger('submit');
  expect(filter.emitted('applyFilters')[1][0]).toEqual(
    filter.emitted('applyFilters')[0][0]
  );
});
