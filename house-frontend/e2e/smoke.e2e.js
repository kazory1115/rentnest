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

  await test.step('remove the favorite from its detail page and verify the empty list', async () => {
    await page.getByRole('heading', { name: title }).click();
    await expect(
      page.getByRole('heading', { level: 1, name: title })
    ).toBeVisible();
    await page.getByRole('button', { name: '取消收藏', pressed: true }).click();
    await expect(
      page.getByRole('button', { name: '加入收藏', pressed: false })
    ).toBeVisible();
    await page.goto('/my-favorites');
    await expect(page.getByText('您的收藏夾是空的')).toBeVisible();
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
      await page.goto('/login');
      await login(page, role);
      await expect(page).toHaveURL((url) => url.pathname === destination);
      await expect(page.getByRole('heading', { name: heading })).toBeVisible();
      await expect(
        page.getByRole('cell', { name: new RegExp(title) })
      ).toBeVisible();
    });
  });
}

for (const [role, label, destination] of [
  ['seeker', '房客', '/'],
  ['owner', '屋主', '/dashboard'],
]) {
  test(`${role} can register and edit their profile without a second login`, async ({
    page,
  }) => {
    await test.step('register and land on the page for the selected role', async () => {
      await page.goto('/register');
      await page.getByRole('button', { name: new RegExp(label) }).click();
      await page.locator('#name').fill('註冊驗收');
      await page.locator('#email').fill(`new-${role}@example.test`);
      await page.locator('#password').fill(process.env.RENTNEST_E2E_PASSWORD);
      await page
        .locator('#password_confirmation')
        .fill(process.env.RENTNEST_E2E_PASSWORD);
      await page.getByRole('button', { name: '註冊', exact: true }).click();
      await expect(page).toHaveURL((url) => url.pathname === destination);
    });
    await test.step('update the profile and verify it survives a reload', async () => {
      await page.goto('/profile');
      await page.getByRole('button', { name: '編輯' }).click();
      await page.locator('#name').fill('更新後的姓名');
      await page.getByRole('button', { name: '儲存變更' }).click();
      const heading = page.getByRole('heading', { name: '更新後的姓名' });
      await expect(heading).toBeVisible();
      await page.reload();
      await expect(heading).toBeVisible();
    });
  });
}

for (const [category, fields, updatedPrice, displayPrice] of [
  ['租賃', { price: '18000' }, '19000', /\$19,000/],
  [
    '買賣',
    { price: '12000000', price_per_ping: '1000000' },
    '13000000',
    /\$1,300\s*萬/,
  ],
  ['頂讓', { price: '500000', monthly_rent: '22000' }, '600000', /\$60\s*萬/],
]) {
  test(`owner can publish, edit and delete a listing (${category})`, async ({
    page,
  }) => {
    test.setTimeout(60000);
    const listing = '晴川驗收套房';
    const changed = '晴川驗收套房改名';
    const row = page.getByRole('row').filter({ hasText: listing });
    const detail =
      await test.step('publish a listing and open its public detail page', async () => {
        await page.goto('/login?redirect=/dashboard');
        await login(page, 'owner');
        await page.getByRole('link', { name: '新增物件' }).click();
        await page.locator('#category').selectOption({ label: category });
        await page.locator('#type').selectOption({ label: '套房' });
        await page.locator('#city').selectOption('臺北市');
        await page.locator('#district').selectOption('大安區');
        for (const [field, value] of Object.entries({
          title: listing,
          address: '測試路八號',
          size: '12',
          bedrooms: '1',
          bathrooms: '1',
          lat: '25.03',
          lon: '121.54',
          ...fields,
        })) {
          await page.locator('#' + field).fill(value);
        }
        await page.locator('#images').setInputFiles('public/brand/icon-32.png');
        await page.getByRole('button', { name: '確認新增物件' }).click();
        await expect(
          page.getByRole('heading', { level: 1, name: listing })
        ).toBeVisible();
        await expect(page.getByAltText('Property Image')).toHaveJSProperty(
          'naturalWidth',
          32
        );
        return page.url();
      });
    await test.step('verify the edited title and price after reloading', async () => {
      await page.goto('/dashboard');
      await expect(row.getByAltText('Property Image')).toHaveJSProperty(
        'naturalWidth',
        32
      );
      await row.getByRole('link', { name: '編輯' }).click();
      await expect(page.locator('#title')).toHaveValue(listing);
      await page.locator('#title').fill(changed);
      await page.locator('#price').fill(updatedPrice);
      const saved = page.waitForResponse(
        (r) =>
          r.request().method() === 'POST' &&
          /\/api\/properties\/\d+$/.test(r.url())
      );
      await page.getByRole('button', { name: '更新物件資料' }).click();
      expect((await saved).ok()).toBe(true);
      await page.reload();
      await expect(page.locator('#title')).toHaveValue(changed);
      await expect(page.locator('#price')).toHaveValue(updatedPrice);
      await page.goto(detail);
      await expect(
        page.getByRole('heading', { level: 1, name: changed })
      ).toBeVisible();
      await expect(page.getByText(displayPrice)).toBeVisible();
    });
    await test.step('delete only the new listing and verify the dashboard after reload', async () => {
      await page.goto('/dashboard');
      await expect(row).toContainText(changed);
      page.once('dialog', (dialog) => dialog.accept());
      await row.getByRole('button', { name: '刪除' }).click();
      await expect(row).toHaveCount(0);
      await page.reload();
      await expect(
        page.getByRole('row').filter({ hasText: title })
      ).toBeVisible();
      await expect(row).toHaveCount(0);
    });
  });
}

test('admin can create, change and delete a user', async ({
  page,
  request,
}) => {
  test.setTimeout(60000);
  const email = 'managed@example.test';
  const row = page.getByRole('row').filter({ hasText: email });
  await test.step('create a seeker through user management', async () => {
    await page.goto('/login?redirect=/admin/users');
    await login(page, 'admin');
    await page.getByRole('link', { name: '新增用戶' }).click();
    await page.getByLabel('姓名').fill('驗收帳號');
    await page.getByLabel('Email').fill(email);
    await page.getByLabel('密碼').fill(process.env.RENTNEST_E2E_PASSWORD);
    await page.getByRole('button', { name: '新增用戶' }).click();
    await expect(row).toContainText('使用者');
  });
  await test.step('change role without entering a new password', async () => {
    await row.getByRole('button', { name: '編輯' }).click();
    await expect(page.getByLabel('Email')).toHaveValue(email);
    await page.getByLabel('角色').selectOption('owner');
    await page.getByRole('button', { name: '更新用戶' }).click();
    await expect(row).toContainText('刊登者');
    await page.reload();
    await expect(row).toContainText('刊登者');
  });
  await test.step('verify the original password now grants access to owner listings', async () => {
    const loginResponse = await request.post(`${apiOrigin}/api/login`, {
      data: { email, password: process.env.RENTNEST_E2E_PASSWORD },
    });
    expect(loginResponse.ok()).toBe(true);
    const { access_token, user } = await loginResponse.json();
    expect(user.role).toBe('owner');
    const listings = await request.get(`${apiOrigin}/api/my-properties`, {
      headers: {
        Authorization: `Bearer ${access_token}`,
        Accept: 'application/json',
      },
    });
    expect(listings.status()).toBe(200);
  });
  await test.step('delete the managed account and verify the original users remain', async () => {
    page.once('dialog', (dialog) => dialog.accept());
    await row.getByRole('button', { name: '刪除' }).click();
    await expect(row).toHaveCount(0);
    await page.reload();
    for (const role of ['admin', 'owner', 'seeker']) {
      await expect(
        page.getByRole('cell', { name: `${role}@example.test`, exact: true })
      ).toBeVisible();
    }
    await expect(row).toHaveCount(0);
  });
});

if (process.env.RENTNEST_E2E_FAIL_PROBE === '1') {
  test('failure probe exposes the failing step without credentials', async () => {
    await test.step('intentional verification failure', async () => {
      expect('actual').toBe('expected');
    });
  });
}

test('navigation and icon fonts work without external assets', async ({
  page,
}) => {
  await test.step('switch between mobile and desktop navigation using compiled CSS', async () => {
    await page.goto('/login');
    const menu = page.getByRole('button', { name: '導覽選單' });
    const nav = page.getByRole('navigation', { name: '主要導覽' });
    await page.setViewportSize({ width: 390, height: 844 });
    await expect(menu).toBeVisible();
    await expect(nav).toBeHidden();
    await expect(menu.locator('i')).toHaveCSS('font-weight', '900');
    await page.setViewportSize({ width: 1280, height: 800 });
    await expect(nav).toBeVisible();
    await expect(menu).toBeHidden();
  });
  await test.step('load solid, regular and brand webfonts from the app origin', async () => {
    const loaded = await page.evaluate(async () => {
      const fonts = [
        '900 16px "Font Awesome 6 Free"',
        '400 16px "Font Awesome 6 Free"',
        '400 16px "Font Awesome 6 Brands"',
      ];
      return Promise.all(
        fonts.map(async (font) =>
          (await globalThis.document.fonts.load(font)).some(
            (face) => face.status === 'loaded'
          )
        )
      );
    });
    expect(loaded).toEqual([true, true, true]);
  });
});

test('page content aligns with navigation and footer at each breakpoint', async ({
  page,
}) => {
  for (const path of ['/', '/category', '/login', '/register']) {
    await test.step('check horizontal margins on ' + path, async () => {
      await page.goto(path);
      await page.locator('main h1').first().waitFor();
      for (const width of [390, 640, 1440]) {
        await page.setViewportSize({ width, height: 900 });
        const layout = await page.locator('body').evaluate((root, viewport) => {
          const bounds = (el) => {
            const { left, right } = el.getBoundingClientRect();
            return [left, right];
          };
          const body = bounds(root);
          const gutter = Math.max(
            viewport < 640 ? 16 : 24,
            (body[1] - body[0] - 1152) / 2
          );
          return {
            expected: [body[0] + gutter, body[1] - gutter],
            header: bounds(root.querySelector('header > div')),
            footer: bounds(root.querySelector('#app > div > footer > div')),
            content: Array.from(
              root.querySelectorAll('main .rn-container'),
              bounds
            ),
          };
        }, width);
        expect(layout.header).toEqual(layout.expected);
        expect(layout.footer).toEqual(layout.expected);
        expect(layout.content.length).toBeGreaterThan(0);
        for (const edges of layout.content)
          expect(edges).toEqual(layout.expected);
      }
    });
  }
});
