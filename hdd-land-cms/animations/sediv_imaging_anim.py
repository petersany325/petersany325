#!/usr/bin/env python3
"""Render a looping SeDiv Disk Image (Seagate) lab animation."""
from __future__ import annotations

import math
from pathlib import Path

from PIL import Image, ImageDraw, ImageFilter, ImageFont

W, H = 1200, 520
FRAMES = 60
FPS = 12
PLATTER_TURNS = 2
TOTAL_LBA = 7_814_037_168
IMAGE_GB = int(round(TOTAL_LBA * 512 / 1_000_000_000))
OUT = Path("/tmp/sediv-frames")
OUT.mkdir(parents=True, exist_ok=True)

NAVY = (7, 17, 31)
PANEL = (11, 26, 44)
PANEL2 = (14, 32, 54)
LINE = (36, 58, 82)
INK = (232, 238, 246)
MUTED = (138, 160, 184)
RED = (212, 0, 18)
BLUE = (0, 108, 255)
GREEN = (26, 139, 85)
AMBER = (245, 158, 11)
PLATTER = (168, 180, 194)
PLATTER2 = (92, 106, 120)
CHASSIS = (22, 28, 36)

font_r = ImageFont.truetype("/usr/share/fonts/truetype/macos/Inter-Regular.ttf", 14)
font_s = ImageFont.truetype("/usr/share/fonts/truetype/macos/Inter-Regular.ttf", 12)
font_xs = ImageFont.truetype("/usr/share/fonts/truetype/macos/Inter-Regular.ttf", 11)
font_m = ImageFont.truetype("/usr/share/fonts/truetype/macos/Inter-Medium.ttf", 15)
font_b = ImageFont.truetype("/usr/share/fonts/truetype/macos/Inter-Bold.ttf", 18)
font_h = ImageFont.truetype("/usr/share/fonts/truetype/macos/Inter-Bold.ttf", 22)
font_tiny = ImageFont.truetype("/usr/share/fonts/truetype/macos/Inter-Medium.ttf", 10)


def lerp(a, b, t):
    return a + (b - a) * t


def ease(t):
    return t * t * (3 - 2 * t)


def mix(c1, c2, t):
    return tuple(int(lerp(a, b, t)) for a, b in zip(c1, c2))


def rounded(draw, box, r, fill, outline=None, width=1):
    draw.rounded_rectangle(box, radius=r, fill=fill, outline=outline, width=width)


def progress_at(t):
    # 0-0.12 spinup, 0.12-0.88 imaging, 0.88-1.0 complete hold
    if t < 0.12:
        return 0.0
    if t < 0.88:
        return ease((t - 0.12) / 0.76)
    return 1.0


def bad_window(t):
    return 0.42 <= t <= 0.58


def draw_drive(img, t, progress):
    d = ImageDraw.Draw(img, "RGBA")
    # chassis
    box = (48, 86, 500, 454)
    rounded(d, box, 18, CHASSIS, (70, 82, 96), 2)
    # top label strip
    d.rectangle((48, 86, 500, 132), fill=(12, 16, 22))
    d.text((64, 96), "SEAGATE", font=font_b, fill=INK)
    d.text((64, 116), "ST4000NM0035  ·  4TB  ·  SATA 6Gb/s", font=font_tiny, fill=MUTED)
    # activity LED
    led_on = (t * 18) % 1 < (0.55 if not bad_window(t) else 0.22)
    led = GREEN if progress < 1 and not bad_window(t) else (AMBER if bad_window(t) else GREEN)
    if progress >= 1:
        led, led_on = GREEN, True
    d.ellipse((456, 100, 472, 116), fill=led if led_on else (40, 48, 56))

    # platter well
    cx, cy, rx, ry = 274, 292, 168, 118
    d.ellipse((cx - rx, cy - ry, cx + rx, cy + ry), fill=(28, 34, 42), outline=(90, 102, 116), width=3)
    # rotating platter
    platter = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    pd = ImageDraw.Draw(platter)
    pd.ellipse((cx - rx + 8, cy - ry + 6, cx + rx - 8, cy + ry - 6), fill=PLATTER)
    angle = t * 360 * PLATTER_TURNS
    for i in range(9):
        rr = rx - 18 - i * 14
        if rr < 28:
            break
        col = mix(PLATTER, PLATTER2, 0.15 + 0.08 * (i % 2))
        pd.ellipse((cx - rr, cy - int(rr * 0.70), cx + rr, cy + int(rr * 0.70)), outline=col, width=2)
    # specular sweep
    sweep = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    sd = ImageDraw.Draw(sweep)
    for k in range(18):
        a = math.radians(angle + k * 3)
        x2 = cx + math.cos(a) * (rx - 16)
        y2 = cy + math.sin(a) * (ry - 12)
        alpha = 28 - k
        sd.line((cx, cy, x2, y2), fill=(255, 255, 255, max(alpha, 4)), width=3)
    platter = Image.alpha_composite(platter, sweep)
    img.alpha_composite(platter)
    d = ImageDraw.Draw(img, "RGBA")
    # spindle
    d.ellipse((cx - 22, cy - 16, cx + 22, cy + 16), fill=(210, 216, 224), outline=(120, 128, 138), width=2)
    d.ellipse((cx - 8, cy - 6, cx + 8, cy + 6), fill=(70, 78, 88))

    # actuator pivot + arm
    px, py = 118, 318
    seek = 0.18 + 0.62 * progress
    if bad_window(t):
        seek += 0.03 * math.sin(t * 90)
    ang = math.radians(-28 + seek * 64)
    arm_len = 210
    hx = px + math.cos(ang) * arm_len
    hy = py + math.sin(ang) * arm_len * 0.72
    d.line((px, py, hx, hy), fill=(196, 204, 214), width=7)
    d.line((px, py, hx, hy), fill=(240, 244, 248), width=2)
    d.ellipse((px - 16, py - 12, px + 16, py + 12), fill=(48, 54, 64), outline=(160, 168, 178), width=2)
    # head
    d.polygon([(hx, hy - 5), (hx + 16, hy), (hx, hy + 5), (hx - 8, hy)], fill=RED if bad_window(t) else BLUE)
    # read beam
    beam = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    bd = ImageDraw.Draw(beam)
    color = (*AMBER, 70) if bad_window(t) else (*BLUE, 55)
    bd.ellipse((hx - 26, hy - 14, hx + 26, hy + 14), fill=color)
    img.alpha_composite(beam)

    # SATA cable
    d.line((500, 200, 548, 200), fill=(0, 108, 255), width=6)
    d.line((500, 210, 548, 210), fill=(212, 0, 18), width=4)


def draw_panel(img, t, progress):
    d = ImageDraw.Draw(img, "RGBA")
    box = (548, 70, 1156, 470)
    rounded(d, box, 16, PANEL, LINE, 1)
    # title bar
    d.rounded_rectangle((548, 70, 1156, 122), radius=16, fill=(9, 22, 38))
    d.rectangle((548, 106, 1156, 122), fill=(9, 22, 38))
    d.ellipse((568, 90, 580, 102), fill=RED)
    d.ellipse((588, 90, 600, 102), fill=AMBER)
    d.ellipse((608, 90, 620, 102), fill=GREEN)
    d.text((640, 86), "SeDiv Disk Image  —  Seagate Edition", font=font_m, fill=INK)
    d.text((1028, 90), "HDD LAND", font=font_tiny, fill=MUTED)

    # status
    if t < 0.12:
        status, sc = "SPIN-UP / INIT", MUTED
    elif bad_window(t):
        status, sc = "BAD SECTOR RETRY", AMBER
    elif progress >= 1:
        status, sc = "IMAGE COMPLETE", GREEN
    else:
        status, sc = "SECTOR-BY-SECTOR IMAGING", BLUE
    d.text((572, 138), "Job", font=font_tiny, fill=MUTED)
    d.text((572, 154), status, font=font_b, fill=sc)

    pct = int(progress * 100)
    d.text((1060, 150), f"{pct}%", font=font_h, fill=INK)

    # progress bar
    bx0, bx1, by0, by1 = 572, 1132, 190, 208
    rounded(d, (bx0, by0, bx1, by1), 8, (8, 16, 28), LINE, 1)
    fill_x = bx0 + 2 + int((bx1 - bx0 - 4) * progress)
    if fill_x > bx0 + 8:
        col = GREEN if progress >= 1 else (AMBER if bad_window(t) else BLUE)
        rounded(d, (bx0 + 2, by0 + 2, fill_x, by1 - 2), 6, col)

    lba = int(progress * TOTAL_LBA)
    speed = 168 if not bad_window(t) else 12
    if t < 0.12:
        speed = 0
    if progress >= 1:
        speed = 0
    d.text((572, 224), f"LBA  {lba:,}", font=font_s, fill=INK)
    d.text((860, 224), f"{speed} MB/s", font=font_s, fill=MUTED)
    d.text((1000, 224), "Resume: ON", font=font_s, fill=GREEN if progress < 1 else MUTED)

    # sector map
    d.text((572, 254), "Sector map  ·  imaged  ·  retry  ·  pending", font=font_tiny, fill=MUTED)
    cols, rows = 28, 6
    x0, y0 = 572, 274
    cw, ch, gap = 18, 14, 3
    total = cols * rows
    done = int(total * progress)
    retry_cell = None
    if bad_window(t):
        retry_cell = min(total - 1, done)
    for i in range(total):
        r, c = divmod(i, cols)
        x = x0 + c * (cw + gap)
        y = y0 + r * (ch + gap)
        if i < done and i != retry_cell:
            fill = (0, 108, 255)
        elif i == retry_cell:
            fill = AMBER
        else:
            fill = (18, 32, 48)
        d.rounded_rectangle((x, y, x + cw, y + ch), radius=2, fill=fill)

    # SMART + log
    d.text((572, 372), "SMART", font=font_tiny, fill=MUTED)
    temp = 38 + int(6 * progress) + (4 if bad_window(t) else 0)
    realloc = 12 + (3 if t > 0.5 else 0)
    d.text((572, 390), f"Temp  {temp}°C", font=font_s, fill=INK)
    d.text((700, 390), f"Reallocated  {realloc}", font=font_s, fill=AMBER if realloc > 12 else INK)
    d.text((880, 390), "Health  STABLE" if not bad_window(t) else "Health  UNSTABLE", font=font_s, fill=GREEN if not bad_window(t) else AMBER)

    logs = [
        "Source: /dev/sg1  Seagate ST4000NM0035",
        "Destination: Seagate_ST4000.img",
        "Strategy: adaptive  ·  skip-weak  ·  reverse-pass",
    ]
    if t >= 0.12:
        logs.append("Pass 1: sequential read with timeout 800ms")
    if bad_window(t):
        logs.append("Retry LBA 0x1A83C400  ·  4/8  ·  recovered")
    elif progress >= 1:
        logs.append(f"Checksum OK  ·  {IMAGE_GB:,} GB imaged  ·  96 weak sectors mapped")
    else:
        logs.append("Head map loaded  ·  minimizing seek stress")
    for i, line in enumerate(logs[-4:]):
        d.text((572, 418 + i * 12), line, font=font_tiny, fill=MUTED if i < 3 else INK)


def draw_frame(i):
    t = i / FRAMES
    progress = progress_at(t)
    img = Image.new("RGBA", (W, H), (*NAVY, 255))
    d = ImageDraw.Draw(img, "RGBA")
    # background grid
    for x in range(0, W, 28):
        d.line((x, 0, x, H), fill=(12, 24, 40, 255))
    for y in range(0, H, 28):
        d.line((0, y, W, y), fill=(12, 24, 40, 255))
    # header
    d.text((48, 22), "HDD LAND  ·  Professional imaging lab", font=font_s, fill=MUTED)
    d.text((48, 40), "Creating a safe sector-by-sector image with SeDiv", font=font_h, fill=INK)
    draw_drive(img, t, progress)
    draw_panel(img, t, progress)
    # footer
    d.rectangle((0, 496, W, H), fill=(5, 12, 22))
    d.text((48, 502), "Reduce stress on failing Seagate drives  ·  SMART watch  ·  resume-safe imaging", font=font_tiny, fill=MUTED)
    d.text((920, 502), "SeDiv Disk Image  |  Seagate", font=font_tiny, fill=RED)
    return img.convert("RGB")


def main():
    frames = []
    for i in range(FRAMES):
        im = draw_frame(i)
        path = OUT / f"f{i:03d}.png"
        im.save(path)
        frames.append(path)
        print("frame", i)
    print("wrote", len(frames), "frames")


if __name__ == "__main__":
    main()
