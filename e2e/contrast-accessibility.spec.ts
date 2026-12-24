import { expect, test } from '@playwright/test';
import { PageHygiene } from './helpers/hygiene';
import { contrastRatio, isBlocksyFailureColor, parseRgb } from './helpers/contrast';
import { gotoPath } from './helpers/navigation';
import { paths } from './helpers/urls';

test.describe('WCAG contrast (CSS load order)', () => {
  test('inactive desktop header menu links are not #3A4F66 and pass 4.5:1', async ({
    page,
  }, testInfo) => {
    test.skip(testInfo.project.name === 'mobile', 'Desktop header menu contrast only');

    const hygiene = new PageHygiene(page);
    hygiene.attach();
    await gotoPath(page, paths.home);

    await expect(page.locator('#kh-author-suite-palette-guard')).toBeAttached();

    const link = page
      .locator(
        '[data-header] [data-device="desktop"] [data-id="menu"] li:not(.current-menu-item):not(.current-menu-ancestor) > a.ct-menu-link',
      )
      .first();
    await expect(link).toBeVisible();

    const samples = await link.evaluate((el) => {
      const style = getComputedStyle(el);
      const bg =
        getComputedStyle(el.closest('[data-header]') ?? document.body).backgroundColor;
      return {
        color: style.color,
        backgroundColor: bg,
      };
    });

    expect(isBlocksyFailureColor(samples.color)).toBe(false);

    const fg = parseRgb(samples.color);
    const bg = parseRgb(samples.backgroundColor);
    expect(fg).not.toBeNull();
    expect(bg).not.toBeNull();
    if (fg && bg) {
      expect(contrastRatio(fg, bg)).toBeGreaterThanOrEqual(4.5);
    }

    await hygiene.runAxe();
    hygiene.assertNoRuntimeErrors();
  });

  test('single post #commentform text and links pass 4.5:1 contrast', async ({ page }) => {
    const hygiene = new PageHygiene(page);
    hygiene.attach();
    await gotoPath(page, paths.heroPost);

    const label = page.locator('#commentform label').first();
    await expect(label).toBeVisible();

    const form = page.locator('#commentform');
    await form.scrollIntoViewIfNeeded();

    const notes = await page.locator('#reply-title, #commentform label, #commentform p, #commentform a').evaluateAll((nodes) =>
      nodes.map((el) => {
        const style = getComputedStyle(el);
        const parentBg = getComputedStyle(el.closest('.comment-respond, #main-container, body') ?? document.body)
          .backgroundColor;
        return { color: style.color, backgroundColor: parentBg };
      }),
    );

    for (const sample of notes) {
      expect(isBlocksyFailureColor(sample.color)).toBe(false);
      const fg = parseRgb(sample.color);
      const bg = parseRgb(sample.backgroundColor);
      if (fg && bg) {
        expect(contrastRatio(fg, bg)).toBeGreaterThanOrEqual(4.5);
      }
    }

    await hygiene.runAxe();
    hygiene.assertNoRuntimeErrors();
  });
});