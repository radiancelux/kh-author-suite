import fs from 'node:fs';
import path from 'node:path';
import { Page, test } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const PHP_MARKERS = [
  /\bFatal error\b/i,
  /\bParse error\b/i,
  /\bWarning:\b/i,
  /\bNotice:\b/i,
  /\bDeprecated:\b/i,
];

/**
 * Blocksy core / wp-admin markup called out in PR "Known issues" (not plugin-owned).
 * Format: `${ruleId}|${selector}` for each affected node target.
 */
const DOCUMENTED_THEME_VIOLATIONS = new Set([
  'color-contrast|.page-description',
  'label-content-name-mismatch|#collapse-button',
]);

const IGNORE_CONSOLE = [
  /favicon\.ico/i,
  /Failed to load resource.*favicon/i,
  /chrome-extension:/i,
];

export class PageHygiene {
  consoleErrors: string[] = [];
  pageErrors: string[] = [];

  constructor(private page: Page) {}

  attach(): void {
    this.page.on('console', (msg) => {
      if (msg.type() !== 'error') {
        return;
      }
      const text = msg.text();
      if (IGNORE_CONSOLE.some((re) => re.test(text))) {
        return;
      }
      this.consoleErrors.push(text);
    });
    this.page.on('pageerror', (err) => {
      this.pageErrors.push(err.message);
    });
  }

  async assertCleanHtml(): Promise<void> {
    const html = await this.page.content();
    for (const re of PHP_MARKERS) {
      const match = html.match(re);
      if (match) {
        throw new Error(`PHP marker in HTML: ${match[0]}`);
      }
    }
  }

  async runAxe(): Promise<void> {
    const results = await new AxeBuilder({ page: this.page })
      .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
      .analyze();
    const violations = results.violations.filter((v) =>
      v.nodes.some((n) => {
        const selector = n.target.join(' ');
        const key = `${v.id}|${selector}`;
        return !DOCUMENTED_THEME_VIOLATIONS.has(key);
      }),
    );
    if (violations.length) {
      const summary = violations
        .map((v) => `${v.id} (${v.impact}): ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`)
        .join('\n');
      throw new Error(`axe violations:\n${summary}`);
    }
  }

  assertNoRuntimeErrors(): void {
    if (this.pageErrors.length) {
      throw new Error(`uncaught page errors:\n${this.pageErrors.join('\n')}`);
    }
    if (this.consoleErrors.length) {
      throw new Error(`console errors:\n${this.consoleErrors.join('\n')}`);
    }
  }
}

export async function shot(page: Page, file: string): Promise<void> {
  const dir = pathJoin('e2e-screenshots', test.info().project.name);
  fs.mkdirSync(dir, { recursive: true });
  await page.screenshot({ path: path.join(dir, file), fullPage: true });
}

function pathJoin(...parts: string[]): string {
  return path.join(...parts);
}