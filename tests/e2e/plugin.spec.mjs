// The plugin in a real WordPress (npm run build, then npm run wp start).
import { execFileSync } from 'node:child_process';
import { expect, test } from '@playwright/test';

const APP = 'https://app.hoopak.com.au';
const PAGE = '/wp-admin/options-general.php?page=australian-business-chatbot-by-hoopak';
const wp = (...args) =>
  execFileSync('sh', ['bin/wp.sh', ...args], {
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'ignore'],
  }).trim();

async function logIn(page, user = 'admin') {
  await page.goto('/wp-login.php');
  await page.locator('#user_login').fill(user);
  await page.locator('#user_pass').fill('password');
  await page.locator('#wp-submit').click();
  await page.waitForURL(/wp-admin/);
}
async function save(page, { link, hide, show }) {
  await page.goto(PAGE);
  if (link !== undefined) await page.getByLabel('Your chat link').fill(link);
  if (hide !== undefined) await page.getByLabel('Pages to hide it on').fill(hide);
  if (show !== undefined) await page.getByLabel('Show the chatbot on this website').setChecked(show);
  await page.getByRole('button', { name: 'Save Changes' }).click();
  await page.waitForURL(/settings-updated/);
}
const tags = async (page, path) => {
  const html = await (await page.request.get(path)).text();
  return html.match(/<script\b[^>]*widget\.js[^>]*>/g) ?? [];
};

test.beforeAll(() => {
  wp('rewrite', 'structure', '/%postname%/');
  try {
    wp('user', 'create', 'editor', 'editor@example.com', '--role=editor', '--user_pass=password');
  } catch {
    // Made by an earlier run.
  }
});
test.beforeEach(async ({ page }) => {
  try {
    wp('option', 'delete', 'aubizchat_settings');
  } catch {
    // Nothing saved yet.
  }
  // Never the real service from a browser either.
  await page.route(`${APP}/**`, (route) => route.fulfill({ contentType: 'text/javascript', body: '' }));
});

test('loads nothing until connected, then one tag the app recognises', async ({ page }) => {
  expect(await tags(page, '/')).toEqual([]);
  await logIn(page);
  await save(page, { link: `${APP}/c/shear-bliss` });
  await expect(page.locator('#aubizchat-status')).toContainText('Your chatbot is live.');
  await expect(page.getByLabel('Your chat link')).toHaveValue(`${APP}/c/shear-bliss`);
  const found = await tags(page, '/');
  expect(found).toHaveLength(1);
  expect(found[0]).toContain(`src="${APP}/widget.js"`);
  expect(found[0]).toContain('data-bot="shear-bliss"');
  expect(found[0]).toContain(' async');
  expect(found[0]).toContain('data-no-optimize="1"');
  expect(await tags(page, '/sample-page/')).toHaveLength(1);
});

test('the script can read its own id in the browser', async ({ page }) => {
  await logIn(page);
  await save(page, { link: 'shear-bliss' });
  await page.route(`${APP}/widget.js`, (route) =>
    route.fulfill({
      contentType: 'text/javascript',
      body: 'window.seenBot = document.currentScript.dataset.bot;',
    }),
  );
  await page.goto('/');
  await expect.poll(() => page.evaluate(() => window.seenBot)).toBe('shear-bliss');
});

test('takes the website code too, and keeps only the id', async ({ page }) => {
  await logIn(page);
  await save(page, { link: `<script src="${APP}/widget.js" data-bot="shear-bliss" async></script>` });
  expect(JSON.parse(wp('option', 'get', 'aubizchat_settings', '--format=json'))).toEqual({
    link: 'shear-bliss',
    show: true,
    hide: [],
  });
});

test('refuses anything else, once, and keeps the link it had', async ({ page }) => {
  await logIn(page);
  await save(page, { link: 'https://example.com/c/shear-bliss' });
  await expect(page.getByText("That isn't a Hoopak chat link")).toHaveCount(1);
  await save(page, { link: 'shear-bliss' });
  await save(page, { link: '"><img src=x onerror=alert(1)>' });
  await expect(page.getByText("That isn't a Hoopak chat link")).toHaveCount(1);
  await expect(page.getByLabel('Your chat link')).toHaveValue(`${APP}/c/shear-bliss`);
});

test('hides it on the chosen pages, and turns it off everywhere', async ({ page }) => {
  await logIn(page);
  await save(page, { link: 'shear-bliss', hide: 'http://www.example.com.au/Sample-Page/\n\n/<script>alert(1)</script>' });
  await expect(page.getByText("These aren't page addresses")).toHaveCount(1);
  await expect(page.getByLabel('Pages to hide it on')).toHaveValue('/sample-page');
  expect(await tags(page, '/sample-page/')).toEqual([]);
  expect(await tags(page, '/sample-page/?x=1')).toEqual([]);
  expect(await tags(page, '/')).toHaveLength(1);
  await save(page, { hide: '/' });
  expect(await tags(page, '/')).toEqual([]);
  expect(await tags(page, '/sample-page/')).toHaveLength(1);
  await save(page, { hide: '', show: false });
  await expect(page.locator('#aubizchat-status')).toContainText("turned off on this website");
  expect(await tags(page, '/')).toEqual([]);
});

test('says when the chatbot is not live or cannot be checked, and tells the service only the id', async ({ page }) => {
  await logIn(page);
  await save(page, { link: 'not-there' });
  await expect(page.locator('#aubizchat-status')).toContainText("We couldn't find a live chatbot");
  await save(page, { link: 'cannot-check' });
  await expect(page.locator('#aubizchat-status')).toContainText("We couldn't check your chatbot just now");
  expect(JSON.parse(wp('option', 'get', 'fake_service_request'))).toEqual({
    url: `${APP}/api/widget/cannot-check`,
    user_agent: 'WordPress plugin',
    ssl: true,
  });
});

test('only an administrator can open or save it, and a save needs its nonce', async ({ page }) => {
  await logIn(page);
  await save(page, { link: 'shear-bliss' });
  const forged = { option_page: 'australian-business-chatbot-by-hoopak', action: 'update', 'aubizchat_settings[link]': 'not-there' };
  expect((await page.request.post('/wp-admin/options.php', { form: forged })).status()).toBe(403);
  await page.context().clearCookies();
  await logIn(page, 'editor');
  expect((await page.goto(PAGE)).status()).toBe(403);
  expect((await page.request.post('/wp-admin/options.php', { form: forged })).status()).toBe(403);
  expect(wp('option', 'get', 'aubizchat_settings', '--format=json')).toContain('shear-bliss');
});
