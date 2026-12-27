import { expect, test } from '@playwright/test';
import { PageHygiene, shot } from './helpers/hygiene';
import { gotoPath } from './helpers/navigation';
import { paths } from './helpers/urls';

test.describe('feature interactions', () => {
  test('3D book hover, flip, overlay, and Escape', async ({ page }, testInfo) => {
    const hygiene = new PageHygiene(page);
    hygiene.attach();
    await gotoPath(page, paths.bookDemo);

    const toggle = page.locator('.kh-book-stage .kh-flip-toggle').first();
    await expect(toggle).toBeAttached({ timeout: 60_000 });
    const toggleId = await toggle.getAttribute('id');
    expect(toggleId).toBeTruthy();
    const book = page.locator(`label.kh-3d-book[for="${toggleId}"]`);
    await book.scrollIntoViewIfNeeded();
    await book.hover();
    await shot(page, 'book-hover-spine.png');

    await book.click();
    await expect(toggle).toBeChecked();
    const overlay = page.locator('.kh-flip-overlay');
    await expect(overlay).toBeVisible();
    await expect(page.locator('body')).toHaveClass(/kh-book-flipped/);
    await shot(page, 'book-flipped-back.png');

    const stage = page.locator('.kh-book-stage').first();
    if (testInfo.project.name === 'mobile') {
      const scale = await stage.evaluate((el) =>
        parseFloat(getComputedStyle(el).getPropertyValue('--kh-flip-scale') || '1'),
      );
      // CSS targets ~90% viewport via --kh-flip-scale (~1.95 at mobile widths).
      expect(scale).toBeGreaterThan(1.9);
    } else {
      const scale = await stage.evaluate((el) =>
        parseFloat(getComputedStyle(el).getPropertyValue('--kh-flip-scale') || '1'),
      );
      expect(scale).toBeGreaterThan(1.2);
    }

    await page.keyboard.press('Escape');
    await expect(toggle).not.toBeChecked();

    await book.click();
    await expect(toggle).toBeChecked();
    if (testInfo.project.name === 'mobile') {
      await page.keyboard.press('Escape');
    } else {
      // Overlay stays aria-hidden while active; force DOM click so we exercise the catcher handler on CI.
      await expect(overlay).toHaveClass(/is-active/);
      await overlay.evaluate((el) => {
        (el as HTMLElement).click();
      });
    }
    await expect(toggle).not.toBeChecked();

    hygiene.assertNoRuntimeErrors();
  });

  test('review carousel timing, arrows, and rating scroll', async ({ page }, testInfo) => {
    await gotoPath(page, paths.reviews);
    const shell = page.locator('.kh-reviews-shell').first();
    await expect(shell).toBeVisible();
    expect(await shell.getAttribute('data-interval')).toBe('4500');
    await page.waitForFunction(() => !!document.querySelector('.kh-reviews-shell.kh-js'), { timeout: 60_000 });
    await page.evaluate(() => {
      const active = document.activeElement;
      if (active && active instanceof HTMLElement) {
        active.blur();
      }
      const car = document.querySelector('.kh-reviews-carousel');
      if (car instanceof HTMLElement) {
        car.removeAttribute('tabindex');
        car.blur();
      }
    });

    const readActiveQuote = () =>
      page.evaluate(() => {
        const quote = document.querySelector('.kh-review-card.kh-active .kh-review-quote');
        return quote ? (quote.textContent || '').trim() : '';
      });

    expect(
      await page.evaluate(() => window.matchMedia('(prefers-reduced-motion: reduce)').matches),
    ).toBe(false);
    const startQuote = await readActiveQuote();
    expect(startQuote.length).toBeGreaterThan(0);
    await page.waitForTimeout(5500);
    expect(await readActiveQuote()).not.toBe(startQuote);

    if (testInfo.project.name === 'desktop') {
      await shell.hover();
      const pausedQuote = await readActiveQuote();
      await page.waitForTimeout(2500);
      expect(await readActiveQuote()).toBe(pausedQuote);
      await page.evaluate(() => {
        document.querySelector('.kh-reviews-shell')?.dispatchEvent(new MouseEvent('mouseleave', { bubbles: true }));
      });
      await page.waitForTimeout(300);
    }

    const beforeArrowQuote = await readActiveQuote();
    await shell.locator('.kh-review-card.kh-active label.kh-rev-arrow.kh-rev-next').click();
    await expect.poll(async () => readActiveQuote(), { timeout: 4_000 }).not.toEqual(beforeArrowQuote);
    const afterArrowQuote = await readActiveQuote();
    await page.waitForTimeout(5500);
    expect(await readActiveQuote()).not.toBe(afterArrowQuote);

    const rating = await page.locator('.kh-rating-summary').first().evaluate((el) => getComputedStyle(el).getPropertyValue('--kh-rating').trim());
    expect(parseFloat(rating)).toBeCloseTo(4.5, 1);

    await page.locator('a.kh-rating-jump').first().click();
    await page.locator('#reader-reviews').scrollIntoViewIfNeeded();
    await expect(page.locator('#reader-reviews')).toBeVisible();
    await shot(page, 'carousel-after-nav.png');
  });

  test('trailer overlay opacity and playback', async ({ page }, testInfo) => {
    await gotoPath(page, paths.trailer);
    const overlay = page.locator('.kh-trailer-play-overlay').first();
    await expect(overlay).toBeVisible();
    if (testInfo.project.name === 'desktop') {
      const badge = overlay.locator('.kh-trailer-play-badge svg').first();
      const before = await badge.evaluate((el) => parseFloat(getComputedStyle(el).opacity));
      await overlay.hover();
      await page.waitForTimeout(200);
      const after = await badge.evaluate((el) => parseFloat(getComputedStyle(el).opacity));
      expect(after).toBeGreaterThan(before);
    }
    await shot(page, 'trailer-overlay.png');
    await overlay.click();
    await expect(overlay).toHaveClass(/is-playing/);
    await shot(page, 'trailer-playing.png');
  });

  test('sticky header autohide', async ({ page }) => {
    await gotoPath(page, paths.scrollLab);
    const header = page.locator('header#header.ct-header, .site-header').first();
    await page.evaluate(() => window.scrollTo(0, 1200));
    await page.waitForTimeout(400);
    await expect(header).toHaveClass(/kh-header-hidden/);
    await shot(page, 'header-hidden.png');
    await page.evaluate(() => window.scrollTo(0, 600));
    await page.waitForTimeout(400);
    await expect(header).not.toHaveClass(/kh-header-hidden/);
    await shot(page, 'header-revealed.png');
  });

  test('books and series column button baselines', async ({ page }, testInfo) => {
    await gotoPath(page, paths.booksSeries);
    if (testInfo.project.name === 'desktop') {
      const bottoms = await page.locator('.kh-books-series-cols .wp-block-button__link').evaluateAll((links) =>
        links.map((a) => Math.round(a.getBoundingClientRect().bottom)),
      );
      expect(bottoms.length).toBeGreaterThan(1);
      expect(Math.max(...bottoms) - Math.min(...bottoms)).toBeLessThanOrEqual(2);
    }
    await shot(page, 'books-series-columns.png');
  });

  test('uncropped single-post hero layout', async ({ page }) => {
    await gotoPath(page, paths.heroPost);
    await expect(page.locator('h1.page-title, h1.entry-title').first()).toContainText('Hero Demo Post', { timeout: 30_000 });
    const hero = page.locator('[data-prefix="single_blog_post"] .hero-section[data-type="type-2"], .single-post .hero-section[data-type="type-2"]').first();
    await expect(hero).toBeVisible({ timeout: 60_000 });
    const img = hero.locator('figure img').first();
    const natural = await img.evaluate((el: HTMLImageElement) => el.naturalWidth / el.naturalHeight);
    const rendered = await img.evaluate((el: HTMLImageElement) => {
      const r = el.getBoundingClientRect();
      return { ratio: r.width / r.height, objectFit: getComputedStyle(el).objectFit };
    });
    expect(natural).toBeGreaterThan(0);
    expect(Math.abs(natural - rendered.ratio)).toBeLessThan(0.15);
    expect(rendered.objectFit).not.toBe('cover');

    const titleBox = await hero.locator('.page-title').boundingBox();
    const figureBox = await hero.locator('figure').boundingBox();
    if (titleBox && figureBox) {
      expect(titleBox.y + titleBox.height).toBeLessThanOrEqual(figureBox.y + figureBox.height + 4);
      expect(titleBox.x).toBeGreaterThanOrEqual(figureBox.x - 4);
    }
    await shot(page, 'single-post-hero.png');
  });

  test('short story e-reader chrome', async ({ page }) => {
    const hygiene = new PageHygiene(page);
    hygiene.attach();
    await gotoPath(page, paths.storySingle);
    await expect(page.locator('.kh-ereader')).toBeVisible();
    await expect(page.locator('.kh-ereader-toolbar')).toBeVisible();
    hygiene.assertNoRuntimeErrors();
  });

  test('short story e-reader polish: progress offset, Escape, collapse a11y, mobile Aa', async ({
    page,
  }, testInfo) => {
    const hygiene = new PageHygiene(page);
    hygiene.attach();
    await gotoPath(page, paths.storySingle);

    const ereader = page.locator('.kh-ereader');
    const progress = page.locator('.kh-ereader-progress');
    const toolbar = page.locator('.kh-ereader-toolbar');
    const collapse = page.locator('.kh-ereader-toolbar-collapse');
    const focusBtn = page.locator('[data-kh-focus]');
    const aaToggle = page.locator('[data-kh-aa-toggle]');
    const aaPanel = page.locator('[data-kh-aa-panel]');
    const header = page.locator('header#header.ct-header, .site-header').first();

    await expect(ereader).toBeVisible();
    await expect(toolbar).toBeVisible();

    await expect(collapse).toHaveAttribute('aria-label', 'Collapse reading controls');
    await expect(collapse).toHaveAttribute('title', 'Collapse reading controls');
    await expect(collapse).toHaveAttribute('aria-expanded', 'true');
    await expect(collapse.locator('.kh-ereader-toolbar-collapse-icon')).toHaveAttribute(
      'aria-hidden',
      'true',
    );

    await collapse.click();
    await expect(toolbar).toHaveClass(/is-collapsed/);
    await expect(collapse).toHaveAttribute('aria-label', 'Expand reading controls');
    await expect(collapse).toHaveAttribute('title', 'Expand reading controls');
    await expect(collapse).toHaveAttribute('aria-expanded', 'false');
    await expect(collapse.locator('.kh-ereader-toolbar-collapse-icon')).toHaveText('▾');
    await collapse.click();
    await expect(toolbar).not.toHaveClass(/is-collapsed/);
    await expect(collapse).toHaveAttribute('aria-label', 'Collapse reading controls');

    // Progress bar sits under a still-visible site header (keep scroll under autohide threshold).
    const stacking = await page.evaluate(async () => {
      const progressEl = document.querySelector('.kh-ereader-progress') as HTMLElement | null;
      const headerEl = document.querySelector(
        'header#header.ct-header, .site-header',
      ) as HTMLElement | null;
      if (!progressEl || !headerEl) {
        return null;
      }
      headerEl.classList.remove('kh-header-hidden');
      window.scrollTo(0, 24);
      await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
      window.dispatchEvent(new Event('resize'));
      await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
      const progressTop = progressEl.getBoundingClientRect().top;
      const headerBottom = headerEl.getBoundingClientRect().bottom;
      const progressZ = parseInt(getComputedStyle(progressEl).zIndex || '0', 10);
      const headerZ = parseInt(getComputedStyle(headerEl).zIndex || '0', 10);
      const below = getComputedStyle(progressEl).getPropertyValue('--kh-ereader-below-header').trim();
      return {
        progressTop,
        headerBottom,
        progressZ,
        headerZ,
        below,
        headerHidden: headerEl.classList.contains('kh-header-hidden'),
      };
    });
    expect(stacking).not.toBeNull();
    if (stacking) {
      expect(stacking.headerHidden).toBe(false);
      expect(stacking.progressZ).toBeLessThanOrEqual(stacking.headerZ);
      expect(stacking.progressTop).toBeGreaterThanOrEqual(stacking.headerBottom - 2);
      expect(parseFloat(stacking.below) || 0).toBeGreaterThan(0);
    }

    // Header hide/reveal transitionend re-syncs --kh-ereader-below-header (issue #19).
    const transitionSync = await page.evaluate(async () => {
      const root = document.querySelector('.kh-ereader') as HTMLElement | null;
      const headerEl = document.querySelector(
        'header#header.ct-header, .site-header',
      ) as HTMLElement | null;
      if (!root || !headerEl) {
        return null;
      }
      headerEl.classList.add('kh-header-hidden');
      headerEl.dispatchEvent(new Event('transitionrun'));
      await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
      headerEl.dispatchEvent(
        new TransitionEvent('transitionend', { propertyName: 'transform', bubbles: true }),
      );
      await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
      const hiddenBelow = getComputedStyle(root).getPropertyValue('--kh-ereader-below-header').trim();

      headerEl.classList.remove('kh-header-hidden');
      headerEl.dispatchEvent(new Event('transitionrun'));
      await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
      headerEl.dispatchEvent(
        new TransitionEvent('transitionend', { propertyName: 'transform', bubbles: true }),
      );
      await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
      window.dispatchEvent(new Event('resize'));
      await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
      const revealedBelow = getComputedStyle(root).getPropertyValue('--kh-ereader-below-header').trim();
      return {
        hiddenBelow: parseFloat(hiddenBelow) || 0,
        revealedBelow: parseFloat(revealedBelow) || 0,
      };
    });
    expect(transitionSync).not.toBeNull();
    if (transitionSync) {
      expect(transitionSync.hiddenBelow).toBe(0);
      expect(transitionSync.revealedBelow).toBeGreaterThan(0);
    }

    // Resume prompt reserves bottom padding and clears when dismissed (issue #19).
    const resumePad = await page.evaluate(async () => {
      const root = document.querySelector('.kh-ereader') as HTMLElement | null;
      const resume = document.querySelector('.kh-ereader-resume') as HTMLElement | null;
      if (!root || !resume) {
        return null;
      }
      const storyId = root.getAttribute('data-story-id') || '';
      localStorage.setItem(
        `khAuthorSuiteEreaderPos:${storyId}`,
        JSON.stringify({ y: 400, pct: 40, t: Date.now() }),
      );
      // Force-show the prompt the same way init does after a qualifying save.
      resume.hidden = false;
      resume.classList.add('is-visible');
      window.dispatchEvent(new Event('resize'));
      await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
      const padVisible = getComputedStyle(root).getPropertyValue('--kh-ereader-resume-pad').trim();
      const height = resume.offsetHeight;
      const go = resume.querySelector('.kh-ereader-resume-go') as HTMLButtonElement | null;
      go?.click();
      await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
      const padAfter = getComputedStyle(root).getPropertyValue('--kh-ereader-resume-pad').trim();
      return {
        padVisible: parseFloat(padVisible) || 0,
        height,
        padAfter: parseFloat(padAfter) || 0,
        hidden: resume.hidden,
      };
    });
    expect(resumePad).not.toBeNull();
    if (resumePad) {
      expect(resumePad.height).toBeGreaterThan(0);
      expect(resumePad.padVisible).toBeGreaterThanOrEqual(resumePad.height);
      expect(resumePad.padAfter).toBe(0);
      expect(resumePad.hidden).toBe(true);
    }

    await focusBtn.click();
    await expect(page.locator('body')).toHaveClass(/kh-ereader-focus/);
    await page.keyboard.press('Escape');
    await expect(page.locator('body')).not.toHaveClass(/kh-ereader-focus/);

    const leadingBtn = page.locator('[data-kh-leading]');
    const measureBtn = page.locator('[data-kh-measure]');
    await expect(leadingBtn.locator('.kh-ereader-step')).toHaveText('2/3');
    await expect(leadingBtn).toHaveAttribute('aria-label', 'Spacing 2/3');
    await expect(leadingBtn).toHaveAttribute('title', 'Spacing 2/3');
    await expect(measureBtn.locator('.kh-ereader-step')).toHaveText('2/3');
    await expect(measureBtn).toHaveAttribute('aria-label', 'Width 2/3');
    await expect(measureBtn).toHaveAttribute('title', 'Width 2/3');

    if (testInfo.project.name === 'mobile') {
      await expect(aaToggle).toBeVisible();
      await expect(aaToggle).toHaveAttribute('aria-label', 'Reading display settings');
      await expect(aaToggle).toHaveAttribute('aria-controls', 'kh-ereader-aa-panel');

      const toolbarBox = await toolbar.boundingBox();
      expect(toolbarBox).not.toBeNull();
      if (toolbarBox) {
        expect(toolbarBox.height).toBeLessThan(64);
      }

      await aaToggle.click();
      await expect(aaToggle).toHaveAttribute('aria-expanded', 'true');
      await expect(aaPanel).toHaveClass(/is-open/);
      await expect(aaPanel.locator('[data-kh-theme="sepia"]')).toBeVisible();

      // Opening Aa moves focus into the panel; Tab stays among panel controls.
      await expect
        .poll(async () =>
          page.evaluate(() => {
            const panel = document.querySelector('[data-kh-aa-panel]');
            return !!(panel && document.activeElement && panel.contains(document.activeElement));
          }),
        )
        .toBe(true);
      await page.keyboard.press('Tab');
      await expect
        .poll(async () =>
          page.evaluate(() => {
            const panel = document.querySelector('[data-kh-aa-panel]');
            return !!(panel && document.activeElement && panel.contains(document.activeElement));
          }),
        )
        .toBe(true);

      await page.keyboard.press('Escape');
      await expect(aaPanel).not.toHaveClass(/is-open/);
      await expect(aaToggle).toHaveAttribute('aria-expanded', 'false');
      await expect(aaToggle).toBeFocused();

      await aaToggle.click();
      await expect(aaPanel).toHaveClass(/is-open/);
      await leadingBtn.click();
      await expect(leadingBtn.locator('.kh-ereader-step')).toHaveText('3/3');
      await expect(leadingBtn).toHaveAttribute('aria-label', 'Spacing 3/3');
      await leadingBtn.click();
      await expect(leadingBtn.locator('.kh-ereader-step')).toHaveText('1/3');
      await expect(leadingBtn).toHaveAttribute('aria-label', 'Spacing 1/3');
      await leadingBtn.click();
      await expect(leadingBtn.locator('.kh-ereader-step')).toHaveText('2/3');

      await measureBtn.click();
      await expect(measureBtn.locator('.kh-ereader-step')).toHaveText('3/3');
      await expect(measureBtn).toHaveAttribute('aria-label', 'Width 3/3');
      await measureBtn.click();
      await expect(measureBtn.locator('.kh-ereader-step')).toHaveText('1/3');
      await expect(measureBtn).toHaveAttribute('aria-label', 'Width 1/3');
      await measureBtn.click();
      await expect(measureBtn.locator('.kh-ereader-step')).toHaveText('2/3');

      await hygiene.runAxe();

      await page.keyboard.press('Escape');
      await expect(aaPanel).not.toHaveClass(/is-open/);
      await expect(aaToggle).toBeFocused();

      await focusBtn.click();
      await expect(page.locator('body')).toHaveClass(/kh-ereader-focus/);
      await aaToggle.click();
      await expect(aaPanel).toHaveClass(/is-open/);
      await page.keyboard.press('Escape');
      await expect(aaPanel).not.toHaveClass(/is-open/);
      await expect(page.locator('body')).toHaveClass(/kh-ereader-focus/);
      await page.keyboard.press('Escape');
      await expect(page.locator('body')).not.toHaveClass(/kh-ereader-focus/);

      await aaToggle.click();
      await expect(aaPanel).toHaveClass(/is-open/);
      // Scroll and click near the bottom of the viewport, clear of the Aa popover.
      await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
      await page.waitForTimeout(150);
      const viewport = page.viewportSize();
      expect(viewport).not.toBeNull();
      if (viewport) {
        await page.mouse.click(Math.floor(viewport.width / 2), Math.floor(viewport.height - 40));
      }
      await expect(aaPanel).not.toHaveClass(/is-open/);

      await hygiene.runAxe();
    } else {
      await expect(aaToggle).toBeHidden();
      await expect(aaPanel.locator('[data-kh-theme="dark"]')).toBeVisible();

      await leadingBtn.click();
      await expect(leadingBtn.locator('.kh-ereader-step')).toHaveText('3/3');
      await expect(leadingBtn).toHaveAttribute('aria-label', 'Spacing 3/3');
      await leadingBtn.click();
      await expect(leadingBtn.locator('.kh-ereader-step')).toHaveText('1/3');
      await expect(leadingBtn).toHaveAttribute('aria-label', 'Spacing 1/3');
      await leadingBtn.click();
      await expect(leadingBtn.locator('.kh-ereader-step')).toHaveText('2/3');

      await measureBtn.click();
      await expect(measureBtn.locator('.kh-ereader-step')).toHaveText('3/3');
      await expect(measureBtn).toHaveAttribute('aria-label', 'Width 3/3');
      await measureBtn.click();
      await expect(measureBtn.locator('.kh-ereader-step')).toHaveText('1/3');
      await expect(measureBtn).toHaveAttribute('aria-label', 'Width 1/3');
      await measureBtn.click();
      await expect(measureBtn.locator('.kh-ereader-step')).toHaveText('2/3');

      await hygiene.runAxe();
    }

    hygiene.assertNoRuntimeErrors();
  });
});