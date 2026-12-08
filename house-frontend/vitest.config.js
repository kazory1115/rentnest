import { defineConfig, mergeConfig } from 'vitest/config';
import viteConfig from './vite.config.js';

export default defineConfig((env) => mergeConfig(viteConfig(env), {
  // Keep tests independent of a developer's private .env and running services.
  define: {
    'import.meta.env.VITE_API_BASE_URL': JSON.stringify('http://api.test/api'),
    'import.meta.env.VITE_STORAGE_BASE_URL': JSON.stringify('http://api.test/storage/'),
  },
  test: {
    environment: 'happy-dom',
    setupFiles: ['./tests/setup.js'],
    include: ['tests/**/*.test.js'],
    clearMocks: true,
    restoreMocks: true,
  },
}));
