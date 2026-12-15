import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, expect, it, vi } from 'vitest';
import api from '../src/api';
import MyFavoritesView from '../src/views/shared/MyFavoritesView.vue';
import PropertyDetailView from '../src/views/public/PropertyDetailView.vue';
import { useFavoriteStore } from '../src/stores/favorite';

vi.mock('../src/api', () => ({
  default: { get: vi.fn(), post: vi.fn(), delete: vi.fn() },
}));
vi.mock('../src/stores/auth', () => ({
  useAuthStore: () => ({ isLoggedIn: true }),
}));
vi.mock('vue-router', () => ({
  useRoute: () => ({ params: { id: '11' } }),
  useRouter: () => ({ push: vi.fn(), back: vi.fn() }),
}));

let pinia;
const stubs = { RouterLink: { template: '<a><slot /></a>' } };
const property = (id) => ({
  id,
  title: `房源 ${id}`,
  images: [],
  category: { id: 1 },
});
const properties = Array.from({ length: 11 }, (_, index) =>
  property(index + 1)
);
const page = (data, current_page, last_page, total) => ({
  data: { data, current_page, last_page, total },
});

beforeEach(() => {
  vi.resetAllMocks();
  pinia = createPinia();
  setActivePinia(pinia);
  vi.spyOn(console, 'error').mockImplementation(() => {});
});

it('keeps the eleventh card on a failed removal and returns to page one on retry', async () => {
  let removed = false;
  api.get.mockImplementation(async (url, config) => {
    if (url === '/my-favorites/ids') {
      const saved = removed ? properties.slice(0, 10) : properties;
      return { data: { ids: saved.map(({ id }) => id) } };
    }
    if (url === '/properties/11') {
      return {
        data: { ...property(11), category_id: 1, user: { name: '房東' } },
      };
    }
    if (config?.params.page === 2) {
      return removed
        ? page([], 2, 1, 10)
        : page(properties.slice(10), 2, 2, 11);
    }
    return page(properties.slice(0, 10), 1, removed ? 1 : 2, removed ? 10 : 11);
  });
  api.delete
    .mockRejectedValueOnce(new Error('HTTP 500'))
    .mockImplementationOnce(async () => {
      removed = true;
    });

  const favorites = useFavoriteStore();
  await favorites.fetchFavorites();
  const wrapper = mount(MyFavoritesView, {
    global: { plugins: [pinia], stubs },
  });
  const detail = mount(PropertyDetailView, {
    global: {
      plugins: [pinia],
      stubs: { ...stubs, ImageGallery: true, PropertyMap: true },
    },
  });
  try {
    await flushPromises();
    expect(favorites.isFavorite(11)).toBe(true);
    expect(detail.find('.fa-heart.text-red-500').exists()).toBe(true);
    await wrapper.get('[data-page="2"]').trigger('click');
    await flushPromises();
    expect(wrapper.text()).toContain('房源 11');
    expect(wrapper.get('button[aria-pressed="true"]').exists()).toBe(true);

    const heart = () => wrapper.get('button[aria-pressed="true"]').element;
    heart().click();
    await flushPromises();
    expect(wrapper.text()).toContain('房源 11');
    expect(api.get).toHaveBeenLastCalledWith('/my-favorites', {
      params: { page: 2 },
    });

    heart().click();
    await flushPromises();
    expect(api.delete).toHaveBeenCalledTimes(2);
    expect(api.get).toHaveBeenLastCalledWith('/my-favorites', {
      params: { page: 1 },
    });
    expect(wrapper.text()).not.toContain('房源 11');
    expect(wrapper.text()).toContain('房源 1');
    expect(favorites.isFavorite(11)).toBe(false);
    expect(detail.find('.fa-heart.text-red-500').exists()).toBe(false);

    favorites.clearFavorites();
    await flushPromises();
    expect(wrapper.find('[data-page="2"]').exists()).toBe(false);
    expect(favorites.isFavorite(11)).toBe(false);
  } finally {
    wrapper.unmount();
    detail.unmount();
  }
});

it('discards an old account’s delayed IDs after clearing favorites and fetching again', async () => {
  let respondToOldAccount;
  api.get
    .mockImplementationOnce(
      () =>
        new Promise((resolve) => {
          respondToOldAccount = resolve;
        })
    )
    .mockResolvedValueOnce({ data: { ids: [11], data: [property(11)] } });

  const favorites = useFavoriteStore();
  const oldFetch = favorites.fetchFavorites();
  favorites.clearFavorites();
  await favorites.fetchFavorites();
  respondToOldAccount({ data: { ids: [99], data: [property(99)] } });
  await oldFetch;
  expect([...favorites.favoriteIds]).toEqual([11]);
});

it('keeps a visible card when the removal request returns 500', async () => {
  api.get.mockImplementation(async (url) =>
    url.endsWith('/ids') ? { data: { ids: [1] } } : page([property(1)], 1, 1, 1)
  );
  api.delete.mockRejectedValue(new Error('HTTP 500'));
  await useFavoriteStore().fetchFavorites();

  const wrapper = mount(MyFavoritesView, {
    global: { plugins: [pinia], stubs },
  });
  try {
    await flushPromises();
    wrapper.get('button[aria-pressed="true"]').element.click();
    await flushPromises();
    expect(api.delete).toHaveBeenCalledWith('/properties/1/favorite');
    expect(wrapper.get('button[aria-pressed="true"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('房源 1');
  } finally {
    wrapper.unmount();
  }
});

it('ignores a delayed favorites page when the account changes', async () => {
  let respondToOldAccount;
  api.get.mockImplementation((url) =>
    url.endsWith('/ids')
      ? Promise.resolve({ data: { ids: [1] } })
      : new Promise((resolve) => {
          respondToOldAccount = resolve;
        })
  );
  const wrapper = mount(MyFavoritesView, {
    global: { plugins: [pinia], stubs },
  });
  try {
    await flushPromises();
    api.get.mockImplementation(async (url) =>
      url.endsWith('/ids')
        ? { data: { ids: [2] } }
        : page([property(2)], 1, 1, 1)
    );
    useFavoriteStore().clearFavorites();
    await flushPromises();
    respondToOldAccount(page([property(1)], 1, 1, 1));
    await flushPromises();
    expect(wrapper.text()).toContain('房源 2');
    expect(wrapper.text()).not.toContain('房源 1');
  } finally {
    wrapper.unmount();
  }
});

it('retries ID loading when the favorites page itself loaded successfully', async () => {
  api.get
    .mockResolvedValueOnce(page([property(11)], 1, 1, 1))
    .mockRejectedValueOnce(new Error('HTTP 500'))
    .mockResolvedValueOnce(page([property(11)], 1, 1, 1))
    .mockResolvedValueOnce({ data: { ids: [11] } });
  const wrapper = mount(MyFavoritesView, {
    global: { plugins: [pinia], stubs },
  });
  try {
    await flushPromises();
    await wrapper.get('[role="alert"] button').trigger('click');
    await flushPromises();
    expect(wrapper.find('[role="alert"]').exists()).toBe(false);
    expect(wrapper.get('button[aria-pressed="true"]').exists()).toBe(true);
  } finally {
    wrapper.unmount();
  }
});
