# KH Author Suite

Open-source WordPress plugin for author sites. It packages the dark-mode Blocksy styling, 3D interactive book covers, and reader review carousel already used on [kimberlyhumphreys.com](https://kimberlyhumphreys.com/), plus a new in-browser e-reader for short stories.

- **Requires:** WordPress 6.5+ and PHP 8.2+
- **License:** GPL-2.0-or-later
- **Runtime:** no Composer packages, no jQuery, no build step for the browser assets

## Features

| Module | What it does |
| --- | --- |
| Dark-Mode Blocksy & Sticky Header | Site-wide dark palette, sticky translucent header, forms, blog cards, and footer colors |
| 3D Interactive Book Covers | Hover reveals the spine; click or tap flips to the back cover. Includes the 3D Book Cover block for one Amazon KDP full-wrap file |
| Reader Review Carousel | Horizontal slide transitions, borderless side arrows, pause on hover, resume after a manual click, and fractional rating stars in summary bars |
| Trailer Video | Full-frame play overlay over a book trailer; native controls take over after playback starts |
| Short Story E-Reader | `kh_short_story` posts with a distraction-friendly reading view, themes, type controls, progress, and resume |

Every module can be turned off under **Settings → KH Author Suite**. All modules start enabled.

Optional polish, also on by default:

- Auto-hide the sticky header on scroll down, and reveal it on scroll up
- Uncropped single-post featured-image hero
- Books & Series column alignment via `.kh-books-series-cols` or the matching Columns block style

See [CHANGELOG.md](CHANGELOG.md).

## Installation

### From a release zip

1. Download `kh-author-suite.zip` from the [Releases](https://github.com/radiancelux/kh-author-suite/releases) page, or build it with `bash scripts/build-zip.sh`.
2. In WordPress, go to **Plugins → Add New → Upload Plugin**.
3. Upload the zip, activate **KH Author Suite**, then open **Settings → KH Author Suite**.

### From this repository

Copy the plugin into `wp-content/plugins/kh-author-suite/` so that `kh-author-suite.php` sits in that folder, then activate it.

After activation, visit **Settings → Permalinks** once if the `/stories/` archive 404s. The plugin also flushes rewrite rules on activation, deactivation, and archive-slug changes.

## Migrating from inline styles

If a site currently loads the dark Blocksy CSS, book-cover rules, and carousel script from **Additional CSS** or a synced HTML pattern:

1. Activate KH Author Suite and leave the matching modules enabled.
2. Load a book page and a review page and confirm the covers and carousel still look the same.
3. Remove the old inline `<style>` / `<script>` block so rules are not applied twice.

Existing markup keeps working. The plugin styles the same class names the live site already uses, including:

- `.kh-book-stage`, `.kh-3d-book`, `.kh-flip-toggle`, `.kh-book-front`, `.kh-book-spine`, `.kh-book-pages`, `.kh-book-back`
- `.kh-trilogy-stack`, `.kh-trilogy-grid-stage`, `.kh-book-bh`, `.kh-book-huntress`, `.kh-book-lineage`, `.kh-book-confirmed`
- `.kh-reviews-shell`, `.kh-reviews-carousel`, `.kh-review-card`, `.kh-rev-arrow`, `.kh-review-more-toggle`

You do not need to rewrite those pages to use shortcodes.

## Shortcodes

### 3D book cover

```
[kh_book_cover
  front="https://example.com/front.jpg"
  spine="https://example.com/spine.jpg"
  back="https://example.com/back.jpg"
  title="The Example Book"
  alt="The Example Book cover"
  url="https://example.com/buy"
  button_label="Buy the book"
  id="kh-flip-example"]
```

| Attribute | Required | Notes |
| --- | --- | --- |
| `front` | yes | Front cover image URL |
| `spine` | no | Spine image URL, shown on hover |
| `back` | no | Back cover image URL. Without it, the cover does not flip |
| `title` | no | Used in accessible labels |
| `alt` | no | Front image alt text |
| `url` | no | Optional button link under the cover |
| `button_label` | no | Button text; shown only with `url` |
| `id` | no | Unique flip checkbox id |
| `class` | no | Extra class on the book, for example `kh-book-bh` |
| `spine_ratio` | no | Spine thickness as a fraction of cover height, default `0.10` |
| `stage_class` | no | Extra class on the stage, for example `kh-trilogy-grid-stage` |

Raw `.kh-book-stage` HTML from the original site continues to work with the same CSS.

Click a cover to flip it. Click the same cover again, click outside the book, or press Escape to return to the front. Opening another book closes the one that was already flipped. While a back cover is open, an invisible full-screen overlay catches outside clicks so links under the enlarged cover are not activated.

## Gutenberg block: 3D Book Cover

In the block editor, insert **3D Book Cover** (`kh-author-suite/book-3d`). No npm build is required.

### One KDP paperback full-wrap file

Most indie authors already have the Amazon KDP wrap: back cover on the left, spine in the center, front cover on the right, with a 0.125" bleed around the outside.

1. Insert the **3D Book Cover** block.
2. Click **Select KDP full-wrap cover** and choose that single PNG or JPG from the Media Library.
3. Pick the trim size: `5" × 8"`, `5.25" × 8"`, `5.5" × 8.5"`, `6" × 9"`, or Custom.
4. Optionally enter page count and paper type:
   - White: `0.002252"` per page
   - Cream: `0.0025"` per page
   - Color: `0.002347"` per page
5. The editor shows a live wrap preview with Back / Spine / Front guides, plus the 3D book.
6. If the slices are slightly off, turn on **Fine-tune slices manually** and adjust **Spine width %** and **Bleed trim %**.

On the public page the block renders the same hover-spine and click-to-flip back cover as the rest of the plugin. The wrap is cropped with CSS only, so it works on ordinary WordPress hosts.

### Separate images

Turn on **Use separate front / spine / back images** if those files are already cropped.

### Sidebar fields

- Book title
- Amazon / CTA URL and CTA label
- Book Details URL and label

### Reader review carousel

By default, shortcodes and the **Review Carousel** block show the first one or two verbatim sentences, plus the reviewer name and platform. Use short pull-quotes, or testimonials you have permission to publish.

```
[kh_review_carousel id="example" amazon="https://example.com/amazon" goodreads="https://example.com/goodreads"]
  [kh_review stars="5" name="A. Reader" platform="Amazon"]
    A short verbatim sentence. A second sentence can follow.
  [/kh_review]
  [kh_review stars="5" title="A longer note" attr="— B. Reader, Goodreads"]
    A longer review. The plugin shows See more only when the text actually overflows the card.
  [/kh_review]
[/kh_review_carousel]
```

Optional carousel attributes: `id`, `interval` (milliseconds), `label`.

The carousel interval default is **4500 ms** and can be changed in settings. Existing `.kh-reviews-shell` HTML is left alone; the script enhances it in place.

In **Settings → KH Author Suite** you can switch pull-quote mode off to restore expandable full quotes with See more. Review counts stay hidden unless **Show review counts** is enabled.

**Accessibility Enhancements** is on by default. It adds visible focus rings, stronger form-field borders, underlined footer links, reduced-motion behavior, and cleaner labels on book and carousel controls.

Rating summary bars use fractional gold stars. Individual review cards stay at full stars.

```
[kh_rating_summary rating="4.5" goodreads="4.08" url="#reader-reviews"]
[kh_rating_summary rating="4.5" goodreads="4.23" series="1" url="/books/#war-torn-trilogy"]
```

Existing `.kh-rating-summary` markup is upgraded automatically from the numeric rating beside the stars.

## Trailer Video

Insert the **Trailer Video** block and choose a video plus optional poster, title, and caption. The public page shows a white play triangle over the poster. Clicking the frame starts unmuted playback and hides the overlay until the video ends.

Existing `.kh-trailer-wrap` markup, and ordinary Video blocks, get the same overlay automatically.

Keyboard: focus the carousel and use Left / Right arrows. If the visitor prefers reduced motion, reviews stack instead of sliding.

## Short stories and the e-reader

Activate the Short Story module, then open **Short Stories → Add New**.

Each story supports the block editor, featured image, excerpt, and these fields:

- Series / Collection name
- Subtitle / Hook
- Content Note (optional)
- Reading Time override in minutes (blank = auto, about 230 words per minute)
- Companion Book URL and Label, for example “Read the full novel”

Published stories appear at `/stories/` by default. Change that slug in settings.

On a single story, readers get:

- A scroll-linked progress bar
- Dark (default), Sepia, and Light themes
- Five font sizes, serif or sans-serif, line spacing, measure, and an optional drop cap
- Focus mode, which hides theme header and footer chrome
- Preferences stored in `localStorage`
- A per-story bookmark, with a **Continue where you left off** prompt after 15% progress
- Word count and reading time in the header
- Scene-break styling for `---`, `***`, and `* * *`
- Previous / next story links, plus the companion book card when configured

Use **Order** (page attributes) to control previous/next sequence. If Order is unused, stories follow publish date.

## Settings

**Settings → KH Author Suite**

- Feature toggles for each module
- Carousel interval in milliseconds (1500–30000, default 4500)
- Short story archive slug (default `stories`)

## Development

```bash
php tests/run.php
npm test
node tests/header-autohide.test.js
node tests/ereader-toolbar.test.js
node --check assets/js/review-carousel.js
node --check assets/js/ereader.js
node --check assets/js/book-3d-block.js
node --check assets/js/book-covers.js
bash scripts/build-zip.sh
```

`scripts/build-zip.sh` writes `dist/kh-author-suite.zip` and leaves out `.git`, tests, scripts, and GitHub workflow files.

### Testing (WordPress Playground + Playwright)

Local E2E uses **WordPress Playground** (PHP 8.2, SQLite, no Docker) with the **Blocksy** theme and seeded demo content only. Nothing contacts a live author site.

```bash
npm ci
npx playwright install chromium
npm run playground:assets   # optional if playground/assets already committed
npm run wp:start            # interactive sandbox; CLI prints the local URL
npm run test:e2e            # boots Playground, runs Playwright + axe-core, writes e2e-screenshots/
```

PHP smoke tests on hosts without a `php` binary:

```bash
docker run --rm -v "$PWD":/app -w /app php:8.3-cli php tests/run.php
```

Tagging `v*` runs `.github/workflows/release.yml`, which builds the zip and attaches it to the GitHub Release.

## Screenshots and usage notes

This first release does not bundle screenshot binaries. On a Blocksy site with the dark-mode module enabled:

1. Home and book pages keep the sticky translucent header.
2. Hover a `.kh-3d-book` to see the spine; click it to flip and enlarge the back cover.
3. Book detail pages keep the existing review carousel markup and gain the plugin script.
4. A published short story opens in the e-reader with the Dark theme selected.

## Possible next steps

These are not in 1.0.0, but they fit the same author-site toolkit:

- A Gutenberg block for the review carousel
- Optional series taxonomy for short stories, with archive filters
- EPUB / print stylesheet export for a finished story
- Per-book “look inside” excerpts using the same e-reader chrome

## License

KH Author Suite is licensed under the GNU General Public License v2.0 or later. See [LICENSE](LICENSE).
