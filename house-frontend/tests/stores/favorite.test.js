import { beforeEach, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import api from '../../src/api';
import { useFavoriteStore } from '../../src/stores/favorite';

const { notify } = vi.hoisted(() => ({ notify: vi.fn() }));
vi.mock('../../src/api', () => ({
  default: { get: vi.fn(), post: vi.fn(), delete: vi.fn() },
}));
vi.mock('../../src/stores/notification', () => ({
  useNotificationStore: () => ({ showToastMessage: notify }),
}));

beforeEach(() => {
  vi.resetAllMocks();
  setActivePinia(createPinia());
  vi.spyOn(console, 'error').mockImplementation(() => {});
});

it('replaces cached favorites with the server response', async () => {
  const store = useFavoriteStore();
  store.favoriteIds.add(99);
  api.get.mockResolvedValue({ data: { ids: [1, 2] } });
  expect(await store.fetchFavorites()).toBe(true);
  expect(api.get).toHaveBeenCalledWith('/my-favorites/ids');
  expect([...store.favoriteIds]).toEqual([1, 2]);
  expect(store.isFavorite(99)).toBe(false);
});

it('adds and removes a favorite after successful requests', async () => {
  const store = useFavoriteStore();
  api.get.mockResolvedValue({ data: { ids: [] } });
  expect(await store.toggleFavorite({ id: 3 })).toBe(true);
  expect(api.post).toHaveBeenCalledWith('/properties/3/favorite');
  expect(store.isFavorite(3)).toBe(true);
  expect(await store.toggleFavorite({ id: 3 })).toBe(true);
  expect(api.delete).toHaveBeenCalledWith('/properties/3/favorite');
  expect(store.isFavorite(3)).toBe(false);
});

it.each([false, true])(
  'preserves favorite state when a request fails (initial: %s)',
  async (initial) => {
    const store = useFavoriteStore();
    api.get.mockResolvedValue({ data: { ids: initial ? [3] : [] } });
    api.post.mockRejectedValue(new Error('Offline'));
    api.delete.mockRejectedValue(new Error('Offline'));
    expect(await store.toggleFavorite({ id: 3 })).toBe(false);
    expect(store.isFavorite(3)).toBe(initial);
    expect(notify).toHaveBeenCalledWith('操作失敗，請稍後再試', 'error');
  }
);

it('retries a failed ID read before choosing how to write', async () => {
  const store = useFavoriteStore();
  api.get
    .mockRejectedValueOnce(new Error('Offline'))
    .mockResolvedValueOnce({ data: { ids: [3] } });
  expect(await store.toggleFavorite({ id: 3 })).toBe(false);
  expect(api.post).not.toHaveBeenCalled();
  expect(api.delete).not.toHaveBeenCalled();
  expect(await store.toggleFavorite({ id: 3 })).toBe(true);
  expect(api.delete).toHaveBeenCalledWith('/properties/3/favorite');
});

it('blocks duplicate writes and discards a write that settles after changing accounts', async () => {
  const store = useFavoriteStore();
  api.get.mockResolvedValue({ data: { ids: [3] } });
  await store.fetchFavorites();

  let finishRemoval;
  api.delete.mockImplementation(
    () =>
      new Promise((resolve) => {
        finishRemoval = resolve;
      })
  );
  const oldRemoval = store.toggleFavorite({ id: 3 });
  expect(await store.toggleFavorite({ id: 3 })).toBe(false);
  expect(api.delete).toHaveBeenCalledTimes(1);

  store.clearFavorites();
  await store.fetchFavorites();
  finishRemoval();
  expect(await oldRemoval).toBe(false);
  expect(store.isFavorite(3)).toBe(true);
  expect(notify).not.toHaveBeenCalled();
});

it('preserves a successful write when an earlier refresh returns an older snapshot', async () => {
  const store = useFavoriteStore();
  api.get.mockResolvedValueOnce({ data: { ids: [] } });
  await store.fetchFavorites();

  let finishRefresh;
  api.get.mockImplementationOnce(
    () =>
      new Promise((resolve) => {
        finishRefresh = resolve;
      })
  );
  const refresh = store.fetchFavorites();
  expect(await store.toggleFavorite({ id: 3 })).toBe(true);
  finishRefresh({ data: { ids: [2] } });
  expect(await refresh).toBe(true);
  expect([...store.favoriteIds]).toEqual([2, 3]);
});
