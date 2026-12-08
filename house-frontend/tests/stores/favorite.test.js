import { beforeEach, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import api from '../../src/api';
import { useFavoriteStore } from '../../src/stores/favorite';

const { notify } = vi.hoisted(() => ({ notify: vi.fn() }));
vi.mock('../../src/api', () => ({ default: { get: vi.fn(), post: vi.fn(), delete: vi.fn() } }));
vi.mock('../../src/stores/notification', () => ({ useNotificationStore: () => ({ showToastMessage: notify }) }));

beforeEach(() => {
  vi.resetAllMocks();
  setActivePinia(createPinia());
  vi.spyOn(console, 'error').mockImplementation(() => {});
});

it('replaces cached favorites with the server response', async () => {
  const store = useFavoriteStore();
  store.favoriteIds.add(99);
  api.get.mockResolvedValue({ data: { data: [{ id: 1 }, { id: 2 }] } });
  await store.fetchFavorites();
  expect([...store.favoriteIds]).toEqual([1, 2]);
  expect(store.isFavorite(99)).toBe(false);
});

it('adds and removes a favorite after successful requests', async () => {
  const store = useFavoriteStore();
  await store.toggleFavorite({ id: 3 });
  expect(api.post).toHaveBeenCalledWith('/properties/3/favorite');
  expect(store.isFavorite(3)).toBe(true);
  await store.toggleFavorite({ id: 3 });
  expect(api.delete).toHaveBeenCalledWith('/properties/3/favorite');
  expect(store.isFavorite(3)).toBe(false);
});

it.each([false, true])('preserves favorite state when a request fails (initial: %s)', async (initial) => {
  const store = useFavoriteStore();
  if (initial) store.favoriteIds.add(3);
  api.post.mockRejectedValue(new Error('Offline'));
  api.delete.mockRejectedValue(new Error('Offline'));
  await store.toggleFavorite({ id: 3 });
  expect(store.isFavorite(3)).toBe(initial);
  expect(notify).toHaveBeenCalledWith('操作失敗，請稍後再試', 'error');
});

it('discards stale favorites when fetching fails', async () => {
  const store = useFavoriteStore();
  store.favoriteIds.add(3);
  api.get.mockRejectedValue(new Error('Unauthorized'));
  await store.fetchFavorites();
  expect(store.favoriteIds.size).toBe(0);
});
