import { spawn } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { createServer as createTcpServer } from 'node:net';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';
import { setTimeout } from 'node:timers/promises';
import vue from '@vitejs/plugin-vue';
import { createServer } from 'vite';

const frontend = fileURLToPath(new URL('../', import.meta.url));
const backend = fileURLToPath(new URL('../../house-backend/', import.meta.url));
const require = createRequire(import.meta.url);
const loopback = '127.0.0.1';

async function availablePort() {
  const server = createTcpServer();
  await new Promise((resolve, reject) => {
    server.once('error', reject);
    server.listen(0, loopback, resolve);
  });
  const { port } = server.address();
  await new Promise((resolve, reject) =>
    server.close((error) => (error ? reject(error) : resolve()))
  );
  return port;
}

function launch(command, args, options) {
  const process = spawn(command, args, options);
  const done = new Promise((resolve, reject) => {
    process.once('error', reject);
    process.once('exit', (code) => resolve(code ?? 1));
  });
  return { process, done };
}

async function run() {
  const directory = mkdtempSync(join(tmpdir(), 'rentnest-e2e-'));
  let phpServer;
  let vite;
  try {
    const password = randomBytes(16).toString('hex');
    const database = join(directory, 'browser.sqlite');
    writeFileSync(database, '');
    mkdirSync(join(directory, 'storage/framework/views'), { recursive: true });
    mkdirSync(join(directory, 'bootstrap/cache'), { recursive: true });

    const php = process.env.RENTNEST_E2E_PHP || 'php';
    const frontendPort = await availablePort();
    const phpEnv = {
      APP_URL: `http://${loopback}:${frontendPort}`,
      PATH: process.env.PATH,
      SystemRoot: process.env.SystemRoot,
      APP_ENV: 'testing',
      APP_KEY: `base64:${randomBytes(32).toString('base64')}`,
      APP_DEBUG: 'false',
      BCRYPT_ROUNDS: '4',
      CACHE_STORE: 'array',
      DB_CONNECTION: 'sqlite',
      DB_DATABASE: database,
      LOG_CHANNEL: 'errorlog',
      MAIL_MAILER: 'array',
      QUEUE_CONNECTION: 'sync',
      SESSION_DRIVER: 'array',
      RENTNEST_E2E_DIRECTORY: directory,
      RENTNEST_E2E_PASSWORD: password,
    };
    const options = { cwd: directory, env: phpEnv, stdio: 'ignore' };
    const seed = launch(php, [join(backend, 'tests/E2E/seed.php')], options);
    if ((await seed.done) !== 0) throw new Error('E2E fixture seeding failed.');

    const apiPort = await availablePort();
    const apiOrigin = `http://${loopback}:${apiPort}`;
    phpServer = launch(
      php,
      [
        '-d',
        'display_errors=0',
        '-S',
        `${loopback}:${apiPort}`,
        join(backend, 'tests/E2E/serve.php'),
      ],
      options
    );
    const ready = async () => {
      for (let attempt = 0; attempt < 50; attempt++) {
        const response = await fetch(`${apiOrigin}/api/attributes`, {
          signal: AbortSignal.timeout(1000),
        }).catch(() => null);
        if (
          response?.ok &&
          response.headers.get('content-type')?.includes('application/json')
        )
          return;
        await setTimeout(100);
      }
      throw new Error('E2E backend failed its health check.');
    };
    await Promise.race([
      ready(),
      phpServer.done.then(() => {
        throw new Error('E2E backend stopped.');
      }),
    ]);

    vite = await createServer({
      root: frontend,
      cacheDir: join(directory, 'vite'),
      configFile: false,
      envFile: false,
      envPrefix: 'RENTNEST_E2E_PUBLIC_',
      plugins: [vue()],
      define: {
        'import.meta.env.VITE_API_BASE_URL': JSON.stringify('/api'),
        'import.meta.env.VITE_STORAGE_BASE_URL': JSON.stringify('/storage/'),
      },
      resolve: { alias: { '@': join(frontend, 'src') } },
      server: {
        host: loopback,
        port: frontendPort,
        strictPort: true,
        proxy: { '/api': apiOrigin, '/storage': apiOrigin },
      },
    });
    await vite.listen();

    const browserTests = launch(
      process.execPath,
      [
        require.resolve('@playwright/test/cli'),
        'test',
        ...process.argv.slice(2),
      ],
      {
        cwd: frontend,
        stdio: 'inherit',
        env: {
          ...process.env,
          RENTNEST_E2E_BASE_URL: vite.resolvedUrls.local[0],
          RENTNEST_E2E_API_ORIGIN: apiOrigin,
          RENTNEST_E2E_PASSWORD: password,
        },
      }
    );
    return await browserTests.done;
  } finally {
    if (vite) await vite.close();
    if (phpServer) {
      phpServer.process.kill();
      await phpServer.done.catch(() => {});
    }
    rmSync(directory, { recursive: true, force: true, maxRetries: 3 });
  }
}

try {
  process.exitCode = await run();
} catch (error) {
  console.error(error.message);
  process.exitCode = 1;
}
