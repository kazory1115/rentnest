import tailwindcss from 'tailwindcss';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('.', import.meta.url)).replaceAll('\\', '/');

export default {
  plugins: [
    tailwindcss({
      content: [`${root}index.html`, `${root}src/**/*.{vue,js}`],
    }),
  ],
};
