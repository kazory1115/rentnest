import { expect, test } from '@playwright/test';

const title = '青禾煙霧測試套房';
const apiOrigin = process.env.RENTNEST_E2E_API_ORIGIN;

test.beforeEach(async ({ page, baseURL }) => {
  const origin = new URL(baseURL).origin;
  await page.route('**/*', (route) =>
    new URL(route.request().url()).origin === origin
      ? route.continue()
      : route.abort()
  );
});

test.afterEach(async ({ page, baseURL }) => {
  await test.step('check for uncaught and local console errors', async () => {
    const origin = new URL(baseURL).origin;
    const errors = (await page.consoleMessages()).filter(
      (message) =>
        message.type() === 'error' &&
        message.location().url.startsWith(`${origin}/`)
    );
    expect((await page.pageErrors()).length).toBe(0);
    expect(errors.length).toBe(0);
  });
});

async function login(page, role) {
  await page.getByLabel('Email').fill(`${role}@example.test`);
  await page.getByLabel('密碼').fill(process.env.RENTNEST_E2E_PASSWORD);
  await page.getByRole('button', { name: '登入', exact: true }).click();
}

test('seeker can search, favorite a listing, and sign out', async ({
  page,
  request,
}) => {
  await test.step('search for the fixture through the listing filters', async () => {
    await page.goto('/category');
    await page.getByRole('button', { name: '篩選' }).click();
    await page.getByPlaceholder('標題、地址、描述...').fill('青禾');
    await page.getByRole('button', { name: '搜尋房屋' }).click();
    await expect(page).toHaveURL(
      (url) => url.searchParams.get('keyword') === '青禾'
    );
    await expect(page.getByRole('heading', { name: title })).toBeVisible();
  });

  await test.step('redirect guests to login and restore the requested favorites page', async () => {
    await page.goto('/my-favorites');
    await expect(page).toHaveURL(/\/login\?redirect=/);
    await login(page, 'seeker');
    await expect(page).toHaveURL(/\/my-favorites$/);
    await expect(page.getByText('您的收藏夾是空的')).toBeVisible();
  });

  await test.step('persist a favorite after reloading the browser', async () => {
    await page.goto('/category');
    await page.getByRole('button', { name: '加入收藏' }).click();
    await expect(page.getByRole('button', { name: '取消收藏' })).toBeVisible();
    await page.goto('/my-favorites');
    await page.reload();
    await expect(page.getByRole('heading', { name: title })).toBeVisible();
    await expect(page.getByRole('button', { name: '取消收藏' })).toBeVisible();
  });

  await test.step('reject seeker access to admin and revoke the session on logout', async () => {
    const token = await page.evaluate(() => localStorage.getItem('jwt_token'));
    const headers = {
      Authorization: `Bearer ${token}`,
      Accept: 'application/json',
    };
    const rejected = await request.get(`${apiOrigin}/api/admin/users`, {
      headers,
    });
    expect(rejected.status()).toBe(403);
    await page.goto('/admin');
    await expect(page).toHaveURL((url) => url.pathname === '/');
    const logout = page.waitForResponse(
      (response) => new URL(response.url()).pathname === '/api/logout'
    );
    await page.locator('header').getByRole('button', { name: '登出' }).click();
    expect((await logout).ok()).toBe(true);
    await page.goto('/my-favorites');
    await expect(page).toHaveURL(/\/login\?redirect=/);
    const tokenCheck = await request.get(`${apiOrigin}/api/user`, { headers });
    expect(tokenCheck.status()).toBe(401);
  });
});

for (const [role, destination, heading] of [
  ['owner', '/dashboard', '我的儀表板'],
  ['admin', '/admin', '物件管理'],
]) {
  test(`${role} can reach their management page`, async ({ page }) => {
    await test.step(`verify the ${role} management page and seeded listing`, async () => {
      await page.goto(`/login?redirect=${destination}`);
      await login(page, role);
      await expect(page).toHaveURL((url) => url.pathname === destination);
      await expect(page.getByRole('heading', { name: heading })).toBeVisible();
      await expect(
        page.getByRole('cell', { name: new RegExp(title) })
      ).toBeVisible();
    });
  });
}

if (process.env.RENTNEST_E2E_FAIL_PROBE === '1') {
  test('failure probe exposes the failing step without credentials', async () => {
    await test.step('intentional verification failure', async () => {
      expect('actual').toBe('expected');
    });
  });
}
