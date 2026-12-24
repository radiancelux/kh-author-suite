import { expect, test } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { PageHygiene } from './helpers/hygiene';
import { gotoPath } from './helpers/navigation';
import { paths } from './helpers/urls';

async function loginAdmin(page: import('@playwright/test').Page): Promise<void> {
  await gotoPath(page, '/wp-login.php');
  await page.fill('#user_login', 'admin');
  await page.fill('#user_pass', 'password');
  await page.click('#wp-submit');
  await page.waitForURL(/wp-admin/, { timeout: 30_000 });
}

async function setToggle(
  page: import('@playwright/test').Page,
  field: string,
  on: boolean,
): Promise<void> {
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

test.describe('All Short Stories admin accordion', () => {
  test.describe.configure({ mode: 'serial' });

  test('chapters collapse by default and toggle expands/collapses', async ({ page }, testInfo) => {
    test.skip(testInfo.project.name === 'mobile', 'wp-admin list table UX is desktop-oriented');

    const hygiene = new PageHygiene(page);
    hygiene.attach();
    await loginAdmin(page);
    await gotoPath(page, '/wp-admin/edit.php?post_type=kh_short_story');

    await expect(page.locator('#kh-author-suite-admin-short-stories-js')).toBeAttached();
    await expect(page.locator('tr.kh-chapter-parent')).toHaveCount(2);

    const parent = page.locator('tr.kh-chapter-parent').filter({ hasText: 'Sphaira' });
    const toggle = parent.locator('button.kh-chapter-toggle');
    const children = page.locator('tr.kh-chapter-child').filter({ hasText: /Chapter (One|Two|Three)/ });

    await expect(toggle).toBeVisible();
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');
    await expect(toggle).toContainText(/3 chapters/i);
    await expect(children).toHaveCount(3);
    for (const row of await children.all()) {
      await expect(row).toBeHidden();
    }

    await toggle.click();
    await expect(toggle).toHaveAttribute('aria-expanded', 'true');
    for (const row of await children.all()) {
      await expect(row).toBeVisible();
    }

    await toggle.click();
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');
    for (const row of await children.all()) {
      await expect(row).toBeHidden();
    }

    hygiene.assertNoRuntimeErrors();
  });

  test('search or filter auto-expands chapter rows', async ({ page }, testInfo) => {
    test.skip(testInfo.project.name === 'mobile', 'wp-admin list table UX is desktop-oriented');

    await loginAdmin(page);

    // Month filter keeps parent+child rows while activating list filters.
    await gotoPath(page, '/wp-admin/edit.php?post_type=kh_short_story&m=202612');
    const filterToggle = page.locator('button.kh-chapter-toggle').first();
    await expect(filterToggle).toHaveAttribute('aria-expanded', 'true');
    await expect(page.locator('tr.kh-chapter-child:not([hidden])').first()).toBeVisible();

    // Search for a chapter title: matching child rows stay visible (auto-expand / flat search).
    await gotoPath(page, '/wp-admin/edit.php?post_type=kh_short_story&s=Departure');
    await expect(page.locator('#the-list')).toContainText(/Departure/i);
    const searchToggle = page.locator('button.kh-chapter-toggle');
    if ((await searchToggle.count()) > 0) {
      await expect(searchToggle.first()).toHaveAttribute('aria-expanded', 'true');
    } else {
      // Search disabled hierarchical nesting; the matched chapter row itself must remain visible.
      await expect(page.locator('#the-list .row-title', { hasText: 'Departure' })).toBeVisible();
    }
  });

  test('parent reading time shows combined chapter totals', async ({ page }, testInfo) => {
    test.skip(testInfo.project.name === 'mobile', 'wp-admin list table UX is desktop-oriented');

    await loginAdmin(page);
    await gotoPath(page, '/wp-admin/edit.php?post_type=kh_short_story');

    const parent = page.locator('tr.kh-chapter-parent').filter({ hasText: 'Sphaira' });
    await expect(parent.locator('td.column-kh_reading')).toHaveText(/\d+ ch · \d+ min/);

    const standalone = page.locator('#the-list > tr.level-0').filter({ hasText: 'Midnight on the Dock' });
    await expect(standalone.locator('td.column-kh_reading')).toHaveText(/^\d+ min$/);
  });

  test('draft-only chapters count in admin Reading time column', async ({ page }, testInfo) => {
    test.skip(testInfo.project.name === 'mobile', 'wp-admin list table UX is desktop-oriented');

    await loginAdmin(page);
    await gotoPath(page, '/wp-admin/edit.php?post_type=kh_short_story');

    const draftParent = page.locator('tr.kh-chapter-parent').filter({ hasText: 'Harbor Drafts' });
    await expect(draftParent).toBeVisible();
    await expect(draftParent.locator('td.column-kh_reading')).toHaveText(/2 ch · 20 min/);
    await expect(draftParent.locator('button.kh-chapter-toggle')).toContainText(/2 chapters/i);
  });
});

test.describe('v1.1.1 a11y polish', () => {
  test('footer menu links keep underline at rest and on hover', async ({ page }) => {
    const hygiene = new PageHygiene(page);
    hygiene.attach();
    await gotoPath(page, paths.home);

    await page.evaluate(() => {
      document.body.classList.add('kh-a11y', 'kh-dark-blocksy');
      if (!document.querySelector('#footer-menu')) {
        const ul = document.createElement('ul');
        ul.id = 'footer-menu';
        const li = document.createElement('li');
        const a = document.createElement('a');
        a.className = 'ct-menu-link';
        a.href = '#kh-footer-link-test';
        a.textContent = 'Privacy';
        li.appendChild(a);
        ul.appendChild(li);
        const footer = document.querySelector('.ct-footer') || document.body;
        footer.appendChild(ul);
      }
    });

    const link = page.locator('#footer-menu .ct-menu-link').first();
    await expect(link).toBeVisible();

    const atRest = await link.evaluate((el) => {
      const style = getComputedStyle(el);
      return {
        decoration: style.textDecorationLine || style.textDecoration,
        color: style.color,
      };
    });
    expect(atRest.decoration).toContain('underline');

    await link.hover();
    const hovered = await link.evaluate((el) => {
      const style = getComputedStyle(el);
      return {
        decoration: style.textDecorationLine || style.textDecoration,
        color: style.color,
      };
    });
    expect(hovered.decoration).toContain('underline');

    hygiene.assertNoRuntimeErrors();
  });

  test('review card see-more checkbox passes axe label rule', async ({ page }, testInfo) => {
    test.skip(testInfo.project.name === 'mobile', 'settings toggle round-trip is covered on desktop');

    await loginAdmin(page);
    await setToggle(page, 'review_pull_quotes', false);
    try {
      await gotoPath(page, paths.reviews);
      await page.waitForFunction(() => !!document.querySelector('.kh-reviews-shell.kh-js'), {
        timeout: 60_000,
      });

      const toggle = page.locator('.kh-review-more-toggle').first();
      await expect(toggle).toBeAttached();
      await expect(toggle).toHaveAttribute('aria-label', /see more/i);

      const results = await new AxeBuilder({ page })
        .include('.kh-reviews-shell')
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        .analyze();
      const labelViolations = results.violations.filter((v) => v.id === 'label');
      expect(labelViolations, JSON.stringify(labelViolations, null, 2)).toEqual([]);
    } finally {
      await setToggle(page, 'review_pull_quotes', true);
    }
  });
});
