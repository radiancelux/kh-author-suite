import { expect, test } from '@playwright/test';
import { PageHygiene } from './helpers/hygiene';
import { gotoPath } from './helpers/navigation';
import { paths } from './helpers/urls';

test.describe('serialized short stories', () => {
  test('archive lists only top-level stories', async ({ page }) => {
    const hygiene = new PageHygiene(page);
    hygiene.attach();
    await gotoPath(page, paths.storiesArchive);

    await expect(page.locator('.kh-story-card')).toHaveCount(4);
    await expect(page.getByRole('link', { name: 'Sphaira' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Harbor Drafts' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Chapter One: Departure' })).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Draft Berth' })).toHaveCount(0);
    await expect(page.getByText(/3 chapters/i)).toBeVisible();
    // Draft-only chapters must not inflate public archive chapter totals.
    const harborCard = page.locator('.kh-story-card').filter({ hasText: 'Harbor Drafts' });
    await expect(harborCard.locator('.kh-story-card-meta')).toContainText(/\d+ min read/);
    await expect(harborCard.locator('.kh-story-card-meta')).not.toContainText(/chapter/i);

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

  test('public frontend excludes draft chapters from TOC and direct URLs', async ({ page }) => {
    const hygiene = new PageHygiene(page);
    hygiene.attach();

    await gotoPath(page, paths.storyDraftParent);
    // Draft-only children → standalone view, not a TOC that lists unpublished chapters.
    await expect(page.locator('.kh-story-toc')).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Draft Berth' })).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Draft Wake' })).toHaveCount(0);
    await expect(page.locator('.kh-ereader-chapter-select')).toHaveCount(0);
    hygiene.assertNoRuntimeErrors();

    // Intentional 404/403 for draft chapter URLs — skip hygiene console checks here.
    const response = await page.goto(paths.storyDraftChapter1, { waitUntil: 'domcontentloaded' });
    expect(response).not.toBeNull();
    await expect(page.locator('.kh-ereader')).toHaveCount(0);
    await expect(page.getByRole('heading', { name: 'Draft Berth' })).toHaveCount(0);
    expect([404, 403].includes(response!.status()) || page.url().includes('wp-login')).toBeTruthy();
  });
});