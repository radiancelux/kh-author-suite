import { test } from '@playwright/test';
import { PageHygiene, shot } from './helpers/hygiene';
import { gotoPath } from './helpers/navigation';
import { paths } from './helpers/urls';

const ROUTES = [
  { path: paths.home, shot: 'home.png' },
  { path: paths.bookDemo, shot: 'book-demo.png' },
  { path: paths.reviews, shot: 'reader-reviews.png' },
  { path: paths.trailer, shot: 'book-trailer.png' },
  { path: paths.booksSeries, shot: 'books-series.png' },
  { path: paths.scrollLab, shot: 'scroll-lab.png' },
  { path: paths.heroPost, shot: 'hero-post.png' },
  { path: paths.storiesArchive, shot: 'stories-archive.png' },
  { path: paths.storySingle, shot: 'story-single.png' },
];

for (const route of ROUTES) {
  test(`seeded page is clean: ${route.path}`, async ({ page }) => {
    const hygiene = new PageHygiene(page);
    hygiene.attach();
    await gotoPath(page, route.path);
    await hygiene.assertCleanHtml();
    await hygiene.runAxe();
    hygiene.assertNoRuntimeErrors();
    await shot(page, route.shot);
  });
}