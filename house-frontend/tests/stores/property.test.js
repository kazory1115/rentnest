import { beforeEach, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { flushPromises } from '@vue/test-utils';
import api from '../../src/api';
import { usePropertyStore } from '../../src/stores/property';

vi.mock('../../src/api', () => ({ default: { get: vi.fn() } }));

beforeEach(() => {
  vi.resetAllMocks();
  setActivePinia(createPinia());
  vi.spyOn(console, 'error').mockImplementation(() => {});
});

it('shows loading while fetching filtered results and stores pagination', async () => {
  let resolve;
  api.get.mockReturnValue(
    new Promise((done) => {
      resolve = done;
    })
  );
  const store = usePropertyStore();
  store.filters.city = '台北市';
  const pending = store.fetchProperties(2);
  expect(store.isLoading).toBe(true);
  expect(api.get).toHaveBeenCalledWith('/properties', {
    params: expect.objectContaining({ page: 2, city: '台北市' }),
  });
  resolve({
    data: {
      data: [{ id: 11 }],
      current_page: 2,
      last_page: 3,
      total: 25,
      per_page: 10,
    },
  });
  await pending;
  expect(store.properties).toEqual([{ id: 11 }]);
  expect(store.pagination).toEqual({
    currentPage: 2,
    lastPage: 3,
    total: 25,
    perPage: 10,
  });
  expect(store.isLoading).toBe(false);
});

it('merges new filters and restarts from the first page', async () => {
  api.get.mockResolvedValue({
    data: { data: [], current_page: 1, last_page: 1, total: 0, per_page: 10 },
  });
  const store = usePropertyStore();
  store.filters.city = '台北市';
  store.setFilters({ min_price: 15000 });
  await flushPromises();
  expect(api.get).toHaveBeenCalledWith('/properties', {
    params: expect.objectContaining({
      page: 1,
      city: '台北市',
      min_price: 15000,
    }),
  });
});

it('clears filters without keeping the previous category or price range', async () => {
  api.get.mockResolvedValue({
    data: { data: [], current_page: 1, last_page: 1, total: 0, per_page: 10 },
  });
  const store = usePropertyStore();
  store.filters = {
    city: '台北市',
    category_id: 3,
    min_price: 15000,
    features: [1],
  };
  store.clearFilters();
  await flushPromises();
  expect(store.filters.category_id).toBeNull();
  expect(store.filters.min_price).toBeNull();
  expect(store.filters.city).toBe('');
  expect(store.filters.features).toBeUndefined();
});

it('exposes the server error and releases loading state', async () => {
  api.get.mockRejectedValue({
    response: { data: { message: 'Invalid price range' } },
  });
  const store = usePropertyStore();
  await store.fetchProperties();
  expect(store.error).toBe('Invalid price range');
  expect(store.isLoading).toBe(false);
});

it('ignores an earlier success that arrives after newer results', async () => {
  let finishEarlier;
  api.get.mockReturnValueOnce(
    new Promise((resolve) => {
      finishEarlier = resolve;
    })
  );
  api.get.mockResolvedValueOnce({
    data: { data: [{ id: 2 }], current_page: 2 },
  });
  const store = usePropertyStore();
  const earlier = store.fetchProperties(1);
  await store.fetchProperties(2);
  finishEarlier({ data: { data: [{ id: 1 }], current_page: 1 } });
  await earlier;
  expect(store.properties).toEqual([{ id: 2 }]);
  expect(store.pagination.currentPage).toBe(2);
});

it('keeps loading and suppresses a stale error while the newer request is still pending', async () => {
  let failEarlier, finishLatest;
  api.get.mockReturnValueOnce(
    new Promise((_, reject) => {
      failEarlier = reject;
    })
  );
  api.get.mockReturnValueOnce(
    new Promise((resolve) => {
      finishLatest = resolve;
    })
  );
  const store = usePropertyStore();
  const earlier = store.fetchProperties(1);
  const latest = store.fetchProperties(2);
  failEarlier(new Error('Offline'));
  await earlier;
  const stateWhilePending = { isLoading: store.isLoading, error: store.error };
  finishLatest({ data: { data: [], current_page: 2 } });
  await latest;
  expect(stateWhilePending).toEqual({ isLoading: true, error: null });
});
