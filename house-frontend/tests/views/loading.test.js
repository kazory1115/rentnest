import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { flushPromises, mount } from '@vue/test-utils';
import api from '../../src/api';
import { useAuthStore } from '../../src/stores/auth';
import { useAttributeStore } from '../../src/stores/attributes';
import HomeView from '../../src/views/public/HomeView.vue';
import PropertyListView from '../../src/views/public/PropertyListView.vue';
import PropertyDetailView from '../../src/views/public/PropertyDetailView.vue';
import MyFavoritesView from '../../src/views/shared/MyFavoritesView.vue';
import UserProfileView from '../../src/views/shared/UserProfileView.vue';
import PropertyManagementView from '../../src/views/admin/PropertyManagementView.vue';
import UserManagementView from '../../src/views/admin/UserManagementView.vue';
import UserDashboardView from '../../src/views/owner/UserDashboardView.vue';
import PropertyForm from '../../src/components/PropertyForm.vue';
import UserForm from '../../src/components/UserForm.vue';

vi.mock('../../src/api', () => ({ default: { get: vi.fn(), post: vi.fn() } }));
vi.mock('../../src/stores/notification', () => ({
  useNotificationStore: () => ({ showToastMessage: vi.fn() }),
}));
vi.mock('vue-router', () => ({
  useRoute: () => ({ params: { id: '42' }, query: {} }),
  useRouter: () => ({ push: vi.fn(), back: vi.fn() }),
}));

const user = {
  id: 7,
  name: 'Test user',
  role: 'owner',
  email: 'user@example.test',
};
const property = {
  id: 42,
  title: '測試物件',
  category_id: 1,
  type_id: 1,
  category: { id: 1, name: '租賃' },
  user,
  images: [],
  features: [],
  furniture: [],
  amenities: [],
  living_conveniences: [],
  transportation_options: [],
  identity_requirements: [],
  price: 20000,
  size: 20,
  bedrooms: 2,
  bathrooms: 1,
  address: '測試路',
  city: '台北市',
  district: '大安區',
  lat: '25.03',
  lon: '121.56',
  created_at: '2026-12-01',
  description: '測試說明',
};
const page = {
  data: [property],
  current_page: 1,
  last_page: 1,
  total: 1,
  per_page: 10,
};
const cases = [
  {
    name: 'home',
    view: HomeView,
    url: '/properties',
    data: page,
    variant: 'home',
  },
  {
    name: 'property list',
    view: PropertyListView,
    props: { categorySlug: 'rent' },
    url: '/properties',
    data: page,
    variant: 'cards',
  },
  {
    name: 'property detail',
    view: PropertyDetailView,
    url: '/properties/42',
    data: property,
    variant: 'detail',
  },
  {
    name: 'favorites',
    view: MyFavoritesView,
    url: '/my-favorites',
    data: page,
    variant: 'cards',
  },
  {
    name: 'profile',
    view: UserProfileView,
    url: '/user',
    data: user,
    variant: 'profile',
  },
  {
    name: 'property management',
    view: PropertyManagementView,
    url: '/properties?page=1',
    data: page,
    variant: 'table',
  },
  {
    name: 'user management',
    view: UserManagementView,
    url: '/admin/users',
    data: [user],
    variant: 'table',
  },
  {
    name: 'owner dashboard',
    view: UserDashboardView,
    url: '/my-properties?page=1',
    data: page,
    variant: 'table',
  },
  {
    name: 'property form',
    view: PropertyForm,
    url: '/properties/42',
    data: property,
    variant: 'form',
  },
  {
    name: 'user form',
    view: UserForm,
    url: '/admin/users/42',
    data: user,
    variant: 'form',
  },
];

function deferred() {
  let resolve, reject;
  const promise = new Promise((done, fail) => {
    resolve = done;
    reject = fail;
  });
  return { promise, resolve, reject };
}

const stubs = {
  RouterLink: { template: '<a><slot /></a>' },
  PropertyFilter: true,
  Pagination: true,
  ImageGallery: true,
  FeatureList: true,
  PropertyMap: true,
  CheckboxGroup: true,
  Swiper: true,
  SwiperSlide: true,
  PropertyList: {
    props: ['properties'],
    template:
      '<div><p v-for="item in properties" :key="item.id">{{ item.title }}</p></div>',
  },
  AdminPropertyList: true,
  MyPropertyList: true,
  UserList: true,
};

beforeEach(() => {
  vi.resetAllMocks();
  vi.spyOn(console, 'error').mockImplementation(() => {});
  setActivePinia(createPinia());
  useAuthStore().$patch({
    user,
    token: 'saved-token',
    sessionStatus: 'verified',
  });
  useAttributeStore().$patch({
    hasLoaded: true,
    propertyCategories: [{ id: 1, slug: 'rent', name: '租賃' }],
  });
  api.post.mockResolvedValue({ data: {} });
});

describe.each(cases)('$name loading', (scenario) => {
  function start() {
    let request = deferred();
    if (scenario.url === '/user')
      useAuthStore().$patch({ user: null, sessionStatus: 'unverified' });
    api.get.mockImplementation((url) => {
      if (url === scenario.url) return request.promise;
      if (url === '/properties/popular')
        return Promise.resolve({ data: [property] });
      if (url === '/my-favorites/ids')
        return Promise.resolve({ data: { ids: [property.id] } });
      if (url === '/my-favorites')
        return Promise.resolve({ data: { data: [] } });
      throw new Error(`Unexpected API request: ${url}`);
    });
    const wrapper = mount(scenario.view, {
      props: scenario.props,
      global: { stubs, mocks: { $router: { back: vi.fn(), push: vi.fn() } } },
    });
    return {
      wrapper,
      resolve: () => request.resolve({ data: structuredClone(scenario.data) }),
      reject: () => request.reject(new Error('Network unavailable')),
      reset: () => {
        request = deferred();
      },
    };
  }

  it('shows a skeleton while waiting and renders content after success', async () => {
    const pending = start();
    await flushPromises();
    expect(
      pending.wrapper.get('[data-skeleton]').attributes('data-skeleton')
    ).toBe(scenario.variant);
    pending.resolve();
    await flushPromises();
    expect(pending.wrapper.find('[data-skeleton]').exists()).toBe(false);
    expect(pending.wrapper.find('[role="alert"]').exists()).toBe(false);
    expect(pending.wrapper.text().length).toBeGreaterThan(0);
  });

  it('exits the skeleton on failure and can retry successfully', async () => {
    const pending = start();
    await flushPromises();
    pending.reject();
    await flushPromises();
    expect(pending.wrapper.find('[data-skeleton]').exists()).toBe(false);
    expect(pending.wrapper.find('[role="alert"]').exists()).toBe(true);
    pending.reset();
    await pending.wrapper.get('[role="alert"] button').trigger('click');
    await flushPromises();
    expect(pending.wrapper.find('[data-skeleton]').exists()).toBe(true);
    pending.resolve();
    await flushPromises();
    expect(pending.wrapper.find('[role="alert"]').exists()).toBe(false);
    expect(pending.wrapper.find('[data-skeleton]').exists()).toBe(false);
  });
});

it('loads all categories at /category instead of waiting for a nonexistent category ID', async () => {
  api.get.mockResolvedValue({ data: page });
  const wrapper = mount(PropertyListView, {
    props: { categorySlug: '' },
    global: { stubs },
  });
  await flushPromises();
  expect(wrapper.find('[data-skeleton]').exists()).toBe(false);
  expect(wrapper.text()).toContain('全部物件');
  expect(wrapper.text()).toContain('測試物件');
  expect(api.get).toHaveBeenCalledWith('/properties', {
    params: expect.objectContaining({ category_id: null }),
  });
});

it('does not leave an unknown category on an infinite skeleton', async () => {
  const wrapper = mount(PropertyListView, {
    props: { categorySlug: 'missing' },
    global: { stubs },
  });
  await flushPromises();
  expect(wrapper.find('[data-skeleton]').exists()).toBe(false);
  expect(wrapper.get('[role="alert"]').text()).toContain('找不到這個物件分類');
  expect(api.get).not.toHaveBeenCalled();
});

it('retries a failed category catalog without duplicate property requests', async () => {
  useAttributeStore().$patch({ hasLoaded: false, propertyCategories: [] });
  api.get.mockRejectedValueOnce(new Error('Offline'));
  const wrapper = mount(PropertyListView, {
    props: { categorySlug: 'rent' },
    global: { stubs },
  });
  await flushPromises();
  expect(wrapper.find('[data-skeleton]').exists()).toBe(false);
  expect(wrapper.get('[role="alert"]').text()).toContain('載入屬性資料失敗');

  api.get.mockResolvedValueOnce({
    data: { property_categories: [{ id: 1, slug: 'rent', name: '租賃' }] },
  });
  api.get.mockResolvedValueOnce({ data: page });
  await wrapper.get('[role="alert"] button').trigger('click');
  await flushPromises();
  expect(wrapper.find('[role="alert"]').exists()).toBe(false);
  expect(wrapper.text()).toContain('測試物件');
  expect(
    api.get.mock.calls.filter(([url]) => url === '/properties')
  ).toHaveLength(1);
});

it('loads property details even if recording a page view fails', async () => {
  api.post.mockRejectedValue(new Error('Tracking unavailable'));
  api.get.mockResolvedValue({ data: structuredClone(property) });
  const wrapper = mount(PropertyDetailView, {
    global: { stubs, mocks: { $router: { back: vi.fn() } } },
  });
  await flushPromises();
  expect(api.get).toHaveBeenCalledWith('/properties/42');
  expect(wrapper.find('[data-skeleton]').exists()).toBe(false);
  expect(wrapper.find('[role="alert"]').exists()).toBe(false);
  expect(wrapper.text()).toContain('測試物件');
});
