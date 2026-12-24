/**
 * Relative luminance contrast helpers for WCAG 2.1 assertions.
 */

function channel(rgb: number): number {
  const s = rgb / 255;
  return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
}

export function luminance(r: number, g: number, b: number): number {
  return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
}

export function contrastRatio(fg: [number, number, number], bg: [number, number, number]): number {
  const l1 = luminance(...fg);
  const l2 = luminance(...bg);
  const lighter = Math.max(l1, l2);
  const darker = Math.min(l1, l2);
  return (lighter + 0.05) / (darker + 0.05);
}

export function parseRgb(cssColor: string): [number, number, number] | null {
  const match = cssColor.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i);
  if (!match) {
    return null;
  }
  return [Number(match[1]), Number(match[2]), Number(match[3])];
}

/** True when a six-digit hex is the Blocksy light palette failure color #3A4F66. */
export function isBlocksyFailureHex(hex: string): boolean {
  return hex.replace(/\s/g, '').toLowerCase() === '#3a4f66';
}

/** True when computed rgb() matches Blocksy Customizer failure color #3A4F66 (58, 79, 102). */
export function isBlocksyFailureColor(cssColor: string): boolean {
  if (isBlocksyFailureHex(cssColor)) {
    return true;
  }
  const rgb = parseRgb(cssColor);
  return rgb !== null && rgb[0] === 58 && rgb[1] === 79 && rgb[2] === 102;
}