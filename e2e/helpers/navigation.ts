import type { Page } from '@playwright/test';

const scripted = new WeakSet<Page>();

async function ensureMotionOk(page: Page): Promise<void> {
  if (scripted.has(page)) {
    return;
  }
  await page.addInitScript(() => {
    const original = window.matchMedia.bind(window);
    window.matchMedia = (query: string) => {
      const result = original(query);
      if (query.includes('prefers-reduced-motion')) {
        return {
          ...result,
          matches: false,
          addEventListener: result.addEventListener.bind(result),
          removeEventListener: result.removeEventListener.bind(result),
          addListener: (result as MediaQueryList).addListener?.bind(result),
          removeListener: (result as MediaQueryList).removeListener?.bind(result),
          dispatchEvent: result.dispatchEvent.bind(result),
        };
      }
      return result;
    };
  });
  scripted.add(page);
}

export async function gotoPath(page: Page, path: string): Promise<void> {
  await ensureMotionOk(page);
  await page.goto(path, { waitUntil: 'load' });
}