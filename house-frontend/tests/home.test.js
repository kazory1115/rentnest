import { beforeEach, expect, it, vi } from 'vitest';
import { createPinia } from 'pinia';
import { flushPromises, mount } from '@vue/test-utils';
import api from '../src/api';
import HomeView from '../src/views/public/HomeView.vue';

const { push } = vi.hoisted(() => ({ push: vi.fn() }));
vi.mock('vue-router', () => ({ useRouter: () => ({ push }) }));
vi.mock('../src/api', () => ({ default: { get: vi.fn() } }));

const categories = [
  { id: 15, slug: 'rent', name: '租屋' },
  { id: 42, slug: 'buy', name: '買屋' },
  { id: 84, slug: 'transfer', name: '頂讓' },
];

function mountHome() {
  return mount(HomeView, {
    global: {
      plugins: [createPinia()],
      stubs: {
        RouterLink: { props: ['to'], template: '<a :href="to"><slot /></a>' },
        PropertyList: true,
      },
    },
  });
}

const maxPrice = (home) => home.get('[aria-label="最高預算"]');
const minPrice = (home) => home.get('[aria-label="最低預算"]');

beforeEach(() => {
  window.history.replaceState({ position: 1 }, '');
  api.get.mockReset();
  api.get.mockImplementation((url) => {
    if (url === '/attributes')
      return Promise.resolve({ data: { property_categories: categories } });
    if (url === '/properties/popular') return Promise.resolve({ data: [] });
    return Promise.resolve({ data: { data: [] } });
  });
});

it.each([
  ['rent', 'Rentals', '元／月', '25000', 25000],
  ['buy', 'Sales', '萬元', '1250.5', 12505000],
  ['transfer', 'Transfers', '萬元', '80', 800000],
])(
  'routes %s search with the displayed budget unit and city',
  async (slug, name, unit, price, max_price) => {
    const home = mountHome();
    await flushPromises();
    await home.get(`[value="${slug}"]`).setValue();
    expect(home.get('form').text()).toContain(unit);
    await home.get('#home-city').setValue('臺北市');
    await maxPrice(home).setValue(price);
    await home.get('form').trigger('submit');
    expect(push).toHaveBeenCalledWith({
      name,
      query: { cities: ['臺北市'], max_price },
    });
  }
);

it('restores the submitted conditions when returning to the same home history entry', async () => {
  const home = mountHome();
  await flushPromises();
  await home.get('[value="buy"]').setValue();
  await home.get('#home-city').setValue('臺北市');
  await maxPrice(home).setValue('1250');
  await home.get('form').trigger('submit');
  expect(window.history.state.position).toBe(1);
  home.unmount();

  const returned = mountHome();
  expect(returned.get('[value="buy"]').element.checked).toBe(true);
  expect(returned.get('#home-city').element.value).toBe('臺北市');
  expect(maxPrice(returned).element.value).toBe('1250');
  expect(returned.get('[aria-label="移除預算"]').text()).toContain('萬元');
  await returned.get('[value="rent"]').setValue();
  expect(maxPrice(returned).element.value).toBe('');
  expect(returned.get('#home-city').element.value).toBe('臺北市');
  expect(returned.get('form').text()).toContain('元／月');
  await returned.get('[aria-label="移除地區 臺北市"]').trigger('click');
  expect(returned.get('#home-city').element.value).toBe('');
  await flushPromises();
});

it('labels reversed budgets and allows submission after clearing the invalid range', async () => {
  const home = mountHome();
  await flushPromises();
  await minPrice(home).setValue('30000');
  await maxPrice(home).setValue('20000');
  await home.get('form').trigger('submit');
  expect(minPrice(home).attributes('aria-invalid')).toBe('true');
  expect(home.get('form [role="alert"]').text()).toContain(
    '最低預算須小於或等於最高預算'
  );
  expect(push).not.toHaveBeenCalled();
  await home.get('[aria-label="移除預算"]').trigger('click');
  await home.get('form').trigger('submit');
  expect(push).toHaveBeenCalledWith({ name: 'Rentals', query: {} });
});

it('keeps search available while listings load and when listings and the catalog fail', async () => {
  vi.spyOn(console, 'error').mockImplementation(() => {});
  api.get.mockRejectedValue(new Error('Offline'));
  const home = mountHome();
  expect(home.find('[data-skeleton]').exists()).toBe(true);
  expect(
    home.get('form button[type="submit"]').attributes('disabled')
  ).toBeUndefined();
  await flushPromises();
  expect(home.get('[role="alert"]').text()).toContain('載入');
  await home.get('[value="transfer"]').setValue();
  await maxPrice(home).setValue('60');
  await home.get('form').trigger('submit');
  expect(push).toHaveBeenCalledWith({
    path: '/category/transfer',
    query: { max_price: 600000 },
  });
});

it('shows a zero-listings state while retaining category entry links', async () => {
  const home = mountHome();
  await flushPromises();
  expect(home.get('[href="/category/rent"]').text()).toContain('查看全部');
  expect(home.text()).toContain('目前沒有任何租屋物件');
  expect(home.find('[role="alert"]').exists()).toBe(false);
});

it('uses compact cards for popular and recent properties', async () => {
  mountHome();
  await flushPromises();
  expect(api.get).toHaveBeenCalledWith('/properties/popular', {
    params: { view: 'card' },
  });
  for (const category of categories) {
    expect(api.get).toHaveBeenCalledWith('/properties', {
      params: { view: 'card', category_id: category.id, limit: 6 },
    });
  }
});
