import { defineConfig, loadEnv } from 'vite';
import vue from '@vitejs/plugin-vue';
import path from 'path';
import { fileURLToPath } from 'node:url';

const rootDir = fileURLToPath(new URL('.', import.meta.url));

// https://vite.dev/config/
export default defineConfig(({ command, mode }) => {
  const env = loadEnv(mode, rootDir, 'VITE_');
  const backendUrl = command === 'serve' ? 'http://localhost:8000' : '';

  return {
    base: '/',
    plugins: [vue()],
    // A build without a local .env must still work behind the Compose Nginx.
    define: {
      'import.meta.env.VITE_API_BASE_URL': JSON.stringify(
        env.VITE_API_BASE_URL || `${backendUrl}/api`
      ),
      'import.meta.env.VITE_STORAGE_BASE_URL': JSON.stringify(
        env.VITE_STORAGE_BASE_URL || `${backendUrl}/storage/`
      ),
    },
    resolve: {
      alias: {
        '@': path.resolve(rootDir, './src'),
      },
    },
  };
});
