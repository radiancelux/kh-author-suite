import { expect, test } from '@playwright/test';
import { PageHygiene, shot } from './helpers/hygiene';
import { gotoPath } from './helpers/navigation';
import { paths } from './helpers/urls';

async function loginAdmin(page: import('@playwright/test').Page): Promise<void> {
  await gotoPath(page, '/wp-login.php');
  await page.fill('#user_login', 'admin');
  await page.fill('#user_pass', 'password');
  await page.click('#wp-submit');
  await page.waitForURL(/wp-admin/, { timeout: 30_000 });
}

async function setToggle(page: import('@playwright/test').Page, field: string, on: boolean): Promise<void> {
  await gotoPath(page, paths.settings);
  const selector = `input[name="kh_author_suite_settings[${field}]"]`;
  const box = page.locator(selector);
  if (on) {
    await box.check();
  } else {
    await box.uncheck();
  }
  await page.locator('#submit').click();
  await page.waitForSelector('.notice-success, .updated', { timeout: 15_000 });
}

async function setStoriesSlug(page: import('@playwright/test').Page, slug: string): Promise<void> {
  await gotoPath(page, paths.settings);
  await page.fill('input[name="kh_author_suite_settings[stories_slug]"]', slug);
  await page.locator('#submit').click();
  await page.waitForSelector('.notice-success, .updated', { timeout: 15_000 });
}

test.describe('settings persistence and front-end effects', () => {
  test.describe.configure({ mode: 'serial' });

  test.afterAll(async ({ browser }) => {
    const context = await browser.newContext();
    const page = await context.newPage();
    await loginAdmin(page);
    await gotoPath(page, paths.settings);
    const fields = [
      'enable_dark_blocksy',
      'enable_book_covers',
      'enable_review_carousel',
      'enable_short_stories',
      'enable_accessibility',
      'enable_header_autohide',
      'enable_post_hero',
      'enable_books_series_cols',
      'review_pull_quotes',
    ];
    for (const field of fields) {
      await page.locator(`input[name="kh_author_suite_settings[${field}]"]`).check();
    }
    await page.locator('input[name="kh_author_suite_settings[show_review_count]"]').uncheck();
    await page.locator('input[name="kh_author_suite_settings[stories_slug]"]').fill('stories');
    await page.locator('#submit').click();
    await page.waitForSelector('.notice-success, .updated', { timeout: 15_000 });
    await gotoPath(page, '/stories/');
    await page.goto('/wp-admin/options-permalink.php', { waitUntil: 'load' });
    await page.locator('#submit').click();
    await context.close();
  });

  test('settings page baseline', async ({ page }) => {
    const hygiene = new PageHygiene(page);
    hygiene.attach();
    await loginAdmin(page);
    await gotoPath(page, paths.settings);
    await hygiene.assertCleanHtml();
    await hygiene.runAxe();
    hygiene.assertNoRuntimeErrors();
    await shot(page, 'settings.png');
  });

  const cases: Array<{
    field: string;
    path: string;
    onProbe: (html: string) => boolean;
  }> = [
    { field: 'enable_book_covers', path: paths.bookDemo, onProbe: (h) => h.includes('book-covers.js') },
    { field: 'enable_review_carousel', path: paths.reviews, onProbe: (h) => h.includes('review-carousel.js') },
    { field: 'enable_header_autohide', path: paths.scrollLab, onProbe: (h) => h.includes('header-autohide.js') },
    {
      field: 'enable_post_hero',
      path: paths.heroPost,
      onProbe: (h) => h.includes('post-hero.css') || h.includes('kh-author-suite-post-hero'),
    },
    { field: 'enable_books_series_cols', path: paths.booksSeries, onProbe: (h) => h.includes('books-series-cols.css') },
    { field: 'enable_dark_blocksy', path: paths.home, onProbe: (h) => h.includes('dark-blocksy.css') },
    { field: 'enable_accessibility', path: paths.home, onProbe: (h) => h.includes('accessibility.css') },
    { field: 'enable_short_stories', path: paths.storiesArchive, onProbe: (h) => h.includes('kh_short_story') || h.includes('Midnight on the Dock') },
    { field: 'review_pull_quotes', path: paths.reviews, onProbe: (h) => h.includes('kh-reviews-shell--pullquote') },
    { field: 'show_review_count', path: paths.reviews, onProbe: (h) => h.includes('kh-show-review-count') },
  ];

  test('stories_slug change moves archive and retires the previous path', async ({ page }) => {
    await loginAdmin(page);
    const previousArchive = paths.storiesArchive;
    const altSlug = 'tales';
    try {
      await gotoPath(page, previousArchive);
      await expect(page.locator('body')).toContainText('Midnight on the Dock');

      await setStoriesSlug(page, altSlug);
      await gotoPath(page, `/${altSlug}/`);
      await expect(page.locator('body')).toContainText('Midnight on the Dock');
      await expect(page.locator('.kh-stories-archive').first()).toBeVisible();

      const stale = await page.goto(previousArchive, { waitUntil: 'domcontentloaded' });
      expect(stale?.status()).toBe(404);
      const staleHtml = await page.content();
      expect(staleHtml).not.toContain('kh-stories-archive');
    } finally {
      await setStoriesSlug(page, 'stories');
    }
  });

  for (const c of cases) {
    test(`toggle ${c.field} persists and affects front end`, async ({ page }) => {
      await loginAdmin(page);
      try {
        await setToggle(page, c.field, false);
        await gotoPath(page, `${c.path}?kh_e2e=off`);
        const offHtml = await page.content();
        expect(c.onProbe(offHtml)).toBe(false);

        await setToggle(page, c.field, true);
        await gotoPath(page, `${c.path}?kh_e2e=on`);
        await page.waitForTimeout(300);
        const onHtml = await page.content();
        expect(c.onProbe(onHtml)).toBe(true);
      } finally {
        await setToggle(page, c.field, true);
      }
    });
  }
});