#!/usr/bin/env python3
"""Generate open-source demo media for the Playground seed (no external URLs)."""
from __future__ import annotations

import os
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

ROOT = Path(__file__).resolve().parents[1]
ASSETS = ROOT / "assets"
ASSETS.mkdir(parents=True, exist_ok=True)


def _font(size: int) -> ImageFont.ImageFont:
    try:
        return ImageFont.truetype("/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf", size)
    except OSError:
        return ImageFont.load_default()


def kdp_wrap() -> Path:
    """Full-wrap: back | spine | front with bleed margins (demo colors)."""
    w, h = 1875, 2775  # ~6x9 trim + spine + bleed, portrait slices via block
    img = Image.new("RGB", (w, h), "#1a1f2e")
    draw = ImageDraw.Draw(img)
    bleed = int(0.125 / 6.0 * w * 0.15)
    back_w = (w - bleed * 2) // 3
    spine_w = (w - bleed * 2) // 12
    front_w = w - bleed * 2 - back_w - spine_w
    x = bleed
    draw.rectangle([x, bleed, x + back_w, h - bleed], fill="#2d4a6f")
    draw.text((x + 40, h // 2), "BACK", fill="#e8eef7", font=_font(72))
    x += back_w
    draw.rectangle([x, bleed, x + spine_w, h - bleed], fill="#8b5a2b")
    draw.text((x + 4, h // 2), "SPINE", fill="#fff8e7", font=_font(28))
    x += spine_w
    draw.rectangle([x, bleed, x + front_w, h - bleed], fill="#6b2d5c")
    draw.text((x + 40, h // 2 - 80), "DEMO", fill="#fce4f3", font=_font(96))
    draw.text((x + 40, h // 2 + 40), "NOVEL", fill="#fce4f3", font=_font(72))
    out = ASSETS / "kdp-full-wrap.png"
    img.save(out, optimize=True)
    return out


def panel(name: str, color: str, label: str, size: tuple[int, int]) -> Path:
    img = Image.new("RGB", size, color)
    draw = ImageDraw.Draw(img)
    draw.text((24, size[1] // 2 - 20), label, fill="#ffffff", font=_font(48))
    out = ASSETS / f"book-{name}.png"
    img.save(out, optimize=True)
    return out


def hero_featured() -> Path:
    """Wide panoramic ratio for uncropped hero tests."""
    w, h = 1600, 720
    img = Image.new("RGB", (w, h), "#0f172a")
    draw = ImageDraw.Draw(img)
    for i in range(w):
        t = i / w
        c = (
            int(15 + t * 80),
            int(23 + t * 60),
            int(42 + t * 120),
        )
        draw.line([(i, 0), (i, h)], fill=c)
    draw.text((48, h // 2 - 40), "Hero demo (natural aspect ratio)", fill="#f8fafc", font=_font(42))
    out = ASSETS / "post-hero-wide.png"
    img.save(out, optimize=True)
    return out


def avatar() -> Path:
    img = Image.new("RGB", (96, 96), "#4f46e5")
    draw = ImageDraw.Draw(img)
    draw.ellipse([8, 8, 88, 88], fill="#818cf8")
    draw.text((34, 32), "AU", fill="#1e1b4b", font=_font(28))
    out = ASSETS / "author-avatar.png"
    img.save(out, optimize=True)
    return out


def main() -> None:
    kdp_wrap()
    panel("front", "#6b2d5c", "FRONT", (600, 900))
    panel("spine", "#8b5a2b", "SP", (80, 900))
    panel("back", "#2d4a6f", "BACK", (600, 900))
    hero_featured()
    avatar()
    print("Wrote demo assets to", ASSETS)


if __name__ == "__main__":
    main()