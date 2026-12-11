"""Figure drawing for Tes Bakat Skolastik "penalaran figural" items (shared by the Easy/Pro builders).

A copy of the helpers in build_tbs.py (left untouched so Set 1 rebuilds byte-identical), plus combo drawers where two
attributes change at once (used by the Pro tier).
"""
import math, os
from PIL import Image, ImageDraw, ImageFont
from common import MEDIA

try:
    FONT = ImageFont.truetype('/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', 26)
except OSError:
    FONT = ImageFont.load_default()
INK, SOFT = (30, 41, 59), (14, 116, 144)


def canvas(width=1000):
    im = Image.new('RGB', (width, 430), (255, 255, 255))
    d = ImageDraw.Draw(im)
    d.text((24, 14), 'Pola:', font=FONT, fill=INK)
    d.text((24, 232), 'Pilihan:', font=FONT, fill=INK)
    return im, d


def box(d, x, y, label=None):
    d.rounded_rectangle([x, y, x + 150, y + 150], radius=14, outline=(203, 213, 225), width=3)
    if label:
        d.text((x + 66, y + 156), label, font=FONT, fill=SOFT)


def arrow(d, cx, cy, deg):
    r = math.radians(deg)
    tip = (cx + 52 * math.sin(r), cy - 52 * math.cos(r))
    tail = (cx - 46 * math.sin(r), cy + 46 * math.cos(r))
    d.line([tail, tip], fill=INK, width=8)
    for side in (-1, 1):
        a = r + math.pi + side * 0.5
        d.line([tip, (tip[0] + 26 * math.sin(a), tip[1] - 26 * math.cos(a))], fill=INK, width=8)


def dots(d, cx, cy, count):
    pos = [(-35, -35), (35, -35), (0, 0), (-35, 35), (35, 35), (0, -45), (0, 45)]
    for dx, dy in pos[:count]:
        d.ellipse([cx + dx - 11, cy + dy - 11, cx + dx + 11, cy + dy + 11], fill=INK)


def polygon(d, cx, cy, sides):
    if sides == 0:
        d.ellipse([cx - 50, cy - 50, cx + 50, cy + 50], outline=INK, width=6)
        return
    pts = [(cx + 52 * math.sin(2 * math.pi * i / sides), cy - 52 * math.cos(2 * math.pi * i / sides)) for i in range(sides)]
    d.polygon(pts, outline=INK, width=6)


def quadrant(d, cx, cy, q_index):
    d.rectangle([cx - 50, cy - 50, cx + 50, cy + 50], outline=INK, width=5)
    d.line([cx, cy - 50, cx, cy + 50], fill=INK, width=4)
    d.line([cx - 50, cy, cx + 50, cy], fill=INK, width=4)
    ox, oy = [(-50, -50), (0, -50), (0, 0), (-50, 0)][q_index]
    d.rectangle([cx + ox + 3, cy + oy + 3, cx + ox + 48, cy + oy + 48], fill=SOFT)


def ell(d, cx, cy, rot, mirror=False):
    pts = [(-30, -50), (-10, -50), (-10, 30), (35, 30), (35, 50), (-30, 50)]
    if mirror:
        pts = [(-x, y) for x, y in pts]
    r = math.radians(rot)
    out = [(cx + x * math.cos(r) - y * math.sin(r), cy + x * math.sin(r) + y * math.cos(r)) for x, y in pts]
    d.polygon(out, fill=INK)


def circle(d, cx, cy, size):
    rad = {1: 18, 2: 32, 3: 48}[size]
    d.ellipse([cx - rad, cy - rad, cx + rad, cy + rad], fill=SOFT)


def figure(name, drawer, series, options, odd_one_out=False):
    im, d = canvas(max(1000, 150 + (len(series) + 1) * 175 + 40))
    if odd_one_out:
        d.rectangle([0, 0, 1000, 60], fill=(255, 255, 255))
        d.text((24, 14), 'Gambar mana yang berbeda?', font=FONT, fill=INK)
        d.rectangle([0, 225, 1000, 270], fill=(255, 255, 255))
        for i, opt in enumerate(options):
            x = 120 + i * 200
            box(d, x, 90, 'ABCD'[i])
            drawer(d, x + 75, 165, opt)
    else:
        for i, item in enumerate(series + ['?']):
            x = 150 + i * 175
            box(d, x, 52)
            if item == '?':
                d.text((x + 64, 108), '?', font=FONT, fill=SOFT)
            else:
                drawer(d, x + 75, 127, item)
        for i, opt in enumerate(options):
            x = 150 + i * 200
            box(d, x, 262 - 30, None)
            drawer(d, x + 75, 307 - 30, opt)
            d.text((x + 160, 290), 'ABCD'[i], font=FONT, fill=SOFT)
    os.makedirs(MEDIA, exist_ok=True)
    im.save(os.path.join(MEDIA, name), optimize=True)


def arrow_dots(d, cx, cy, item):
    """Arrow at angle item[0] with item[1] dots under it (two attributes change at once)."""
    deg, count = item
    arrow(d, cx, cy - 18, deg)
    for i in range(count):
        x = cx - (count - 1) * 9 + i * 18
        d.ellipse([x - 5, cy + 42, x + 5, cy + 52], fill=SOFT)


def poly_fill(d, cx, cy, item):
    """Polygon with item[0] sides, filled dark (item[1] True) or outline only."""
    sides, filled = item
    r = 40
    pts = [(cx + r * math.cos(2 * math.pi * k / sides - math.pi / 2), cy + r * math.sin(2 * math.pi * k / sides - math.pi / 2)) for k in range(sides)]
    if filled:
        d.polygon(pts, fill=INK)
    else:
        d.polygon(pts, outline=INK, width=5)


def grid_cells(d, cx, cy, cells):
    """3x3 grid with the given cell indexes (0-8) shaded."""
    s = 26
    for k in range(9):
        r, c = divmod(k, 3)
        x0, y0 = cx - 39 + c * s, cy - 39 + r * s
        d.rectangle([x0, y0, x0 + s - 2, y0 + s - 2], fill=SOFT if k in cells else (241, 245, 249), outline=(203, 213, 225))
