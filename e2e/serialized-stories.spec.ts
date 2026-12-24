import { expect, test } from '@playwright/test';
import { PageHygiene } from './helpers/hygiene';
import { gotoPath } from './helpers/navigation';
import { paths } from './helpers/urls';

test.describe('serialized short stories', () => {
  test('archive lists only top-level stories', async ({ page }) => {
    const hygiene = new PageHygiene(page);
    hygiene.attach();
    await gotoPath(page, paths.storiesArchive);

    await expect(page.locator('.kh-story-card')).toHaveCount(3);
    await expect(page.getByRole('link', { name: 'Sphaira' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Chapter One: Departure' })).toHaveCount(0);
    await expect(page.getByText(/3 chapters/i)).toBeVisible();

    await hygiene.runAxe();
    hygiene.assertNoRuntimeErrors();
  });

  test('parent story shows table of contents and chapter links', async ({ page }) => {
    const hygiene = new PageHygiene(page);
    hygiene.attach();
    await gotoPath(page, paths.storySerialized);

    await expect(page.locator('.kh-story-toc')).toBeVisible();
    await expect(page.getByRole('link', { name: 'Start Reading' })).toHaveAttribute(
      'href',
      /chapter-one/,
    );
    await expect(page.locator('.kh-story-toc-list a')).toHaveCount(3);

    await hygiene.runAxe();
    hygiene.assertNoRuntimeErrors();
  });

  test('child chapter breadcrumb and sibling-scoped navigation', async ({ page }) => {
    const hygiene = new PageHygiene(page);
    hygiene.attach();
    await gotoPath(page, paths.storyChapter2);

    await expect(page.locator('.kh-ereader-breadcrumb a')).toContainText('Sphaira');
    await expect(page.locator('.kh-ereader-breadcrumb a')).toContainText('Table of Contents');

    const prev = page.locator('.kh-ereader-nav-prev');
    const next = page.locator('.kh-ereader-nav-next');
    await expect(prev).toContainText('Previous Chapter');
    await expect(prev).toContainText('Chapter One');
    await expect(next).toContainText('Next Chapter');
    await expect(next).toContainText('Chapter Three');

    await expect(prev).not.toContainText('Midnight on the Dock');
    await expect(next).not.toContainText('Signal Fire');

    await hygiene.runAxe();
    hygiene.assertNoRuntimeErrors();
  });
});