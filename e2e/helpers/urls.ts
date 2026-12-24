import fs from 'node:fs';
import path from 'node:path';

export type SeedUrls = {
  home: string;
  bookDemo: string;
  reviews: string;
  trailer: string;
  booksSeries: string;
  scrollLab: string;
  heroPost: string;
  storiesArchive: string;
  storySingle: string;
  storySerialized: string;
  storyChapter1: string;
  storyChapter2: string;
  storyDraftParent: string;
  storyDraftChapter1: string;
  settings: string;
};

const staticPath = path.join(process.cwd(), 'playground', 'seed-urls.json');

export function pathOnly(urlKey: keyof SeedUrls): string {
  const map = JSON.parse(fs.readFileSync(staticPath, 'utf8')) as SeedUrls;
  const raw = map[urlKey];
  if (raw.startsWith('http')) {
    const u = new URL(raw);
    return u.pathname + u.search;
  }
  return raw.startsWith('/') ? raw : `/${raw}`;
}

export const paths = {
  home: pathOnly('home'),
  bookDemo: pathOnly('bookDemo'),
  reviews: pathOnly('reviews'),
  trailer: pathOnly('trailer'),
  booksSeries: pathOnly('booksSeries'),
  scrollLab: pathOnly('scrollLab'),
  heroPost: pathOnly('heroPost'),
  storiesArchive: pathOnly('storiesArchive'),
  storySingle: pathOnly('storySingle'),
  storySerialized: pathOnly('storySerialized'),
  storyChapter1: pathOnly('storyChapter1'),
  storyChapter2: pathOnly('storyChapter2'),
  storyDraftParent: pathOnly('storyDraftParent'),
  storyDraftChapter1: pathOnly('storyDraftChapter1'),
  settings: pathOnly('settings'),
} as const;