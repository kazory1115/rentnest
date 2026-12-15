import { beforeEach, expect, it, vi } from 'vitest';
import { createPinia } from 'pinia';
import api from '../../src/api';
import { useAttributeStore } from '../../src/stores/attributes';

vi.mock('../../src/api', () => ({ default: { get: vi.fn() } }));

let attributes;

beforeEach(() => {
  api.get.mockReset();
  attributes = useAttributeStore(createPinia());
});

function catalogRequest() {
  let resolve;
  let reject;
  api.get.mockImplementationOnce(
    () =>
      new Promise((onSuccess, onFailure) => {
        resolve = onSuccess;
        reject = onFailure;
      })
  );
  return {
    resolve: (data) => resolve({ data }),
    reject: () => reject(new Error('Offline')),
  };
}

it('caches successful empty data for the current Pinia instance', async () => {
  api.get.mockResolvedValue({ data: {} });
  expect(attributes.hasLoaded).toBe(false);
  await attributes.ensureAttributes();
  expect(attributes.hasLoaded).toBe(true);
  expect(attributes.propertyCategories).toEqual([]);
  expect(attributes.furniture).toEqual([]);
  expect(attributes.amenities).toEqual([]);
  await attributes.fetchAttributes();
  expect(api.get).toHaveBeenCalledTimes(1);

  const reloaded = useAttributeStore(createPinia());
  await reloaded.ensureAttributes();
  expect(api.get).toHaveBeenCalledTimes(2);
});

it('retries failures and shares the retry across concurrent readers', async () => {
  vi.spyOn(console, 'error').mockImplementation(() => {});
  api.get.mockRejectedValueOnce({
    response: { data: { message: '暫時無法載入' } },
  });
  await Promise.all([
    attributes.ensureAttributes(),
    attributes.fetchAttributes(),
  ]);
  expect(attributes.isLoading).toBe(false);
  expect(attributes.hasLoaded).toBe(false);
  expect(attributes.error).toBe('暫時無法載入');
  expect(api.get).toHaveBeenCalledTimes(1);

  const furniture = [{ id: 1, name: '沙發' }];
  api.get.mockResolvedValueOnce({ data: { furniture } });
  await Promise.all([
    attributes.ensureAttributes(),
    attributes.ensureAttributes(),
  ]);
  expect(attributes.error).toBeNull();
  expect(attributes.hasLoaded).toBe(true);
  expect(attributes.furniture).toEqual(furniture);
  expect(api.get).toHaveBeenCalledTimes(2);
});

it('bypasses successful cache on forced refresh and shares the new request', async () => {
  api.get.mockResolvedValueOnce({ data: {} });
  await attributes.ensureAttributes();
  const fresh = catalogRequest();
  const requests = [
    attributes.ensureAttributes({ force: true }),
    attributes.fetchAttributes(),
    attributes.ensureAttributes({ force: true }),
  ];
  expect(attributes.isLoading).toBe(true);
  await Promise.resolve();
  expect(api.get).toHaveBeenCalledTimes(2);
  fresh.resolve({ amenities: [{ id: 2, name: '冷氣' }] });
  await Promise.all(requests);
  expect(attributes.amenities).toEqual([{ id: 2, name: '冷氣' }]);
  expect(attributes.isLoading).toBe(false);
});

it('reloads a successful catalog on the first read after invalidation', async () => {
  api.get.mockResolvedValueOnce({ data: {} });
  await attributes.ensureAttributes();
  attributes.invalidateAttributes();
  expect(attributes.hasLoaded).toBe(false);
  expect(api.get).toHaveBeenCalledTimes(1);
  api.get.mockResolvedValueOnce({
    data: { property_categories: [{ id: 2, name: '更新的分類' }] },
  });
  await attributes.ensureAttributes();
  expect(api.get).toHaveBeenCalledTimes(2);
  expect(attributes.propertyCategories).toEqual([
    { id: 2, name: '更新的分類' },
  ]);
});

it.each(['resolves', 'rejects'])(
  'keeps the fresh catalog when an invalidated request later %s',
  async (outcome) => {
    const stale = catalogRequest();
    const beforeUpdate = attributes.ensureAttributes();
    await Promise.resolve();

    const fresh = catalogRequest();
    attributes.invalidateAttributes();
    const afterUpdate = attributes.ensureAttributes({ force: true });
    await Promise.resolve();
    expect(api.get).toHaveBeenCalledTimes(2);
    const features = [{ id: 2, name: '更新的特色' }];
    fresh.resolve({ features });
    await Promise.all([beforeUpdate, afterUpdate]);

    if (outcome === 'resolves')
      stale.resolve({ features: [{ id: 1, name: '過時的特色' }] });
    else stale.reject();
    await Promise.resolve();
    expect(attributes.features).toEqual(features);
    expect(attributes.hasLoaded).toBe(true);
    expect(attributes.isLoading).toBe(false);
    expect(attributes.error).toBeNull();
  }
);

it('keeps the catalog loading while the replacement request is pending', async () => {
  const stale = catalogRequest();
  const beforeUpdate = attributes.ensureAttributes();
  await Promise.resolve();
  const fresh = catalogRequest();
  attributes.invalidateAttributes();
  await Promise.resolve();

  stale.resolve({ property_types: [{ id: 1, name: '過時的類型' }] });
  await Promise.resolve();
  expect(attributes.propertyTypes).toEqual([]);
  expect(attributes.hasLoaded).toBe(false);
  expect(attributes.isLoading).toBe(true);

  fresh.resolve({});
  await beforeUpdate;
  expect(attributes.hasLoaded).toBe(true);
  expect(attributes.isLoading).toBe(false);
});

it('shares requests and releases completed work across Pinia action receivers', async () => {
  const firstReceiver = new Proxy(attributes, {});
  const secondReceiver = new Proxy(attributes, {});
  const initial = catalogRequest();
  api.get.mockResolvedValue({ data: {} });

  const first = firstReceiver.fetchAttributes();
  const second = secondReceiver.ensureAttributes({ force: true });
  await Promise.resolve();
  expect(api.get).toHaveBeenCalledTimes(1);
  initial.resolve({});
  await Promise.all([first, second]);
  expect(attributes.isLoading).toBe(false);

  await secondReceiver.ensureAttributes();
  expect(api.get).toHaveBeenCalledTimes(1);
  await firstReceiver.ensureAttributes({ force: true });
  expect(api.get).toHaveBeenCalledTimes(2);
});

it('redirects pending readers across action receivers when another receiver invalidates', async () => {
  const stale = catalogRequest();
  const beforeUpdate = new Proxy(attributes, {}).ensureAttributes();
  await Promise.resolve();

  const fresh = catalogRequest();
  new Proxy(attributes, {}).invalidateAttributes();
  const afterUpdate = new Proxy(attributes, {}).ensureAttributes();
  await Promise.resolve();
  expect(api.get).toHaveBeenCalledTimes(2);
  const features = [{ id: 1, name: '更新的特色' }];
  fresh.resolve({ features });
  await afterUpdate;
  stale.resolve({});
  await beforeUpdate;
  expect(attributes.features).toEqual(features);
  expect(attributes.isLoading).toBe(false);
});
