// @vitest-environment node
import { beforeEach, expect, it, vi } from 'vitest';
import { loadEnv } from 'vite';
import configure from '../vite.config.js';

vi.mock('vite', async (original) => ({
  ...(await original()),
  loadEnv: vi.fn(),
}));

beforeEach(() => {
  loadEnv.mockReturnValue({});
});

it('builds with same-origin API and storage paths without a private .env', () => {
  const config = configure({ command: 'build', mode: 'production' });
  expect(JSON.parse(config.define['import.meta.env.VITE_API_BASE_URL'])).toBe(
    '/api'
  );
  expect(
    JSON.parse(config.define['import.meta.env.VITE_STORAGE_BASE_URL'])
  ).toBe('/storage/');
});

it('uses port 8000 when developing with Vite', () => {
  const config = configure({ command: 'serve', mode: 'development' });
  expect(JSON.parse(config.define['import.meta.env.VITE_API_BASE_URL'])).toBe(
    'http://localhost:8000/api'
  );
  expect(
    JSON.parse(config.define['import.meta.env.VITE_STORAGE_BASE_URL'])
  ).toBe('http://localhost:8000/storage/');
});

it('honors an explicitly configured backend address', () => {
  loadEnv.mockReturnValue({
    VITE_API_BASE_URL: 'https://backend.test/api',
    VITE_STORAGE_BASE_URL: 'https://cdn.test/',
  });
  const config = configure({ command: 'build', mode: 'production' });
  expect(JSON.parse(config.define['import.meta.env.VITE_API_BASE_URL'])).toBe(
    'https://backend.test/api'
  );
  expect(
    JSON.parse(config.define['import.meta.env.VITE_STORAGE_BASE_URL'])
  ).toBe('https://cdn.test/');
});
