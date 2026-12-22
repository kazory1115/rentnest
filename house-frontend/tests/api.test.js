import { beforeEach, expect, it, vi } from 'vitest';
import api from '../src/api';

let adapter;
beforeEach(() => {
  adapter = vi.fn(async (config) => ({
    data: {},
    status: 200,
    statusText: 'OK',
    headers: {},
    config,
  }));
  api.defaults.adapter = adapter;
});

it('uses the configured API address and JSON requests', async () => {
  await api.get('/attributes');
  const config = adapter.mock.calls[0][0];
  expect(config.baseURL).toBe('http://api.test/api');
  expect(config.headers.get('Content-Type')).toBe('application/json');
  expect(config.headers.get('Authorization')).toBeUndefined();
});

it('reads the current token for each request and stops sending it after logout', async () => {
  localStorage.setItem('jwt_token', 'first-token');
  await api.get('/user');
  localStorage.setItem('jwt_token', 'new-token');
  await api.get('/user');
  localStorage.removeItem('jwt_token');
  await api.get('/attributes');
  expect(adapter.mock.calls[0][0].headers.get('Authorization')).toBe(
    'Bearer first-token'
  );
  expect(adapter.mock.calls[1][0].headers.get('Authorization')).toBe(
    'Bearer new-token'
  );
  expect(adapter.mock.calls[2][0].headers.get('Authorization')).toBeUndefined();
});

it('preserves the explicit logout token when another account has signed in', async () => {
  localStorage.setItem('jwt_token', 'new-token');
  await api.post('/logout', undefined, {
    headers: { Authorization: 'Bearer old-token' },
  });
  expect(adapter.mock.calls[0][0].headers.get('Authorization')).toBe(
    'Bearer old-token'
  );
});

it('limits verification and allows more time for uploads', async () => {
  await api.get('/user');
  await api.post('/properties', new FormData());
  await api.post('/properties', new FormData(), { timeout: 30000 });
  expect(adapter.mock.calls.map(([config]) => config.timeout)).toEqual([
    10000, 60000, 30000,
  ]);
});
