"""Regenerates the fictional demo images used by `php bin/console seed-demo`. Run: python3 resources/demo/generate.py (needs Pillow)."""
import os
from PIL import Image, ImageDraw, ImageFilter

OUT = os.path.dirname(os.path.abspath(__file__))
os.makedirs(OUT, exist_ok=True)
S = 2  # supersample
W, H = 1200, 900

WOOD, WOOD_D, WOOD_L = (181, 131, 90), (140, 94, 60), (214, 172, 128)
FAB, FAB_D, FAB_L = (122, 134, 142), (96, 107, 115), (150, 161, 168)
DARK, GLASS, CREAM = (48, 52, 58), (205, 226, 232), (246, 240, 230)


def layer():
    im = Image.new('RGBA', (W * S, H * S), (0, 0, 0, 0))
    return im, ImageDraw.Draw(im)


def rr(d, x0, y0, x1, y1, fill, r=0):
    d.rounded_rectangle([x0 * S, y0 * S, x1 * S, y1 * S], radius=r * S, fill=fill)


def el(d, x0, y0, x1, y1, fill):
    d.ellipse([x0 * S, y0 * S, x1 * S, y1 * S], fill=fill)


def poly(d, pts, fill):
    d.polygon([(x * S, y * S) for x, y in pts], fill=fill)


def sofa(d):
    rr(d, 250, 330, 950, 540, FAB_D, 46)
    rr(d, 230, 450, 970, 620, FAB, 34)
    for i in range(3):
        rr(d, 300 + i * 212, 410, 500 + i * 212, 545, FAB_L, 26)
    rr(d, 180, 395, 300, 635, FAB_D, 48)
    rr(d, 900, 395, 1020, 635, FAB_D, 48)
    for x in (230, 930):
        rr(d, x, 620, x + 26, 676, WOOD_D, 6)


def dining(d):
    rr(d, 230, 400, 970, 446, WOOD_L, 12)
    rr(d, 270, 446, 306, 650, WOOD, 6)
    rr(d, 894, 446, 930, 650, WOOD, 6)
    rr(d, 330, 446, 870, 470, WOOD_D, 6)
    for x, dx in ((90, 1), (1010, -1)):
        rr(d, x, 380, x + 26, 560, WOOD_D, 8)
        rr(d, x if dx > 0 else x - 84, 520, x + 110 if dx > 0 else x + 26, 548, FAB, 8)
        rr(d, x + (80 if dx > 0 else -54), 548, x + (104 if dx > 0 else -30), 650, WOOD, 5)
        rr(d, x, 548, x + 26, 650, WOOD, 5)
    for i in range(3):
        rr(d, 380 + i * 160, 372, 460 + i * 160, 400, FAB_L, 6)


def chair(d):
    rr(d, 500, 250, 700, 450, FAB_D, 46)
    rr(d, 470, 450, 730, 500, FAB, 22)
    rr(d, 590, 500, 610, 600, DARK, 6)
    for x2 in (440, 600, 760):
        d.line([600 * S, 600 * S, x2 * S, 655 * S], fill=DARK, width=14 * S)
        el(d, x2 - 16, 645, x2 + 16, 677, DARK)
    rr(d, 440, 380, 480, 470, DARK, 14)
    rr(d, 720, 380, 760, 470, DARK, 14)


def desk(d):
    rr(d, 190, 420, 1010, 458, WOOD_L, 12)
    rr(d, 230, 458, 262, 650, WOOD, 6)
    rr(d, 938, 458, 970, 650, WOOD, 6)
    rr(d, 690, 458, 925, 570, WOOD_D, 8)
    rr(d, 705, 475, 910, 510, WOOD, 6)
    rr(d, 705, 520, 910, 555, WOOD, 6)
    rr(d, 430, 250, 770, 405, DARK, 14)
    rr(d, 442, 262, 758, 393, (92, 140, 170), 8)
    rr(d, 585, 405, 615, 420, DARK, 3)
    rr(d, 300, 380, 360, 420, FAB_L, 8)


def coffee(d):
    rr(d, 280, 460, 920, 506, WOOD_L, 24)
    for x0, x1, a, b in ((330, 360, 506, 650), (840, 870, 506, 650)):
        poly(d, [(x0, a), (x1, a), (x1 + 24 if x0 < 500 else x1 - 24, b), (x0 + 24 if x0 < 500 else x0 - 24, b)], WOOD)
    rr(d, 360, 575, 840, 592, WOOD_D, 6)
    el(d, 700, 410, 790, 462, (232, 232, 226))
    rr(d, 730, 330, 762, 420, (92, 140, 120), 12)
    d.line([746 * S, 330 * S, 700 * S, 270 * S], fill=(70, 120, 90), width=8 * S)
    d.line([746 * S, 330 * S, 800 * S, 280 * S], fill=(70, 120, 90), width=8 * S)


def lamp(d):
    el(d, 520, 625, 680, 665, DARK)
    rr(d, 594, 300, 606, 640, DARK, 5)
    poly(d, [(500, 160), (700, 160), (750, 310), (450, 310)], (244, 214, 140))
    poly(d, [(520, 170), (680, 170), (715, 300), (485, 300)], (252, 228, 170))


def cabinet(d):
    rr(d, 370, 180, 830, 640, WOOD_D, 14)
    rr(d, 392, 205, 598, 560, GLASS, 8)
    rr(d, 602, 205, 808, 560, GLASS, 8)
    for y in (320, 440):
        rr(d, 392, y, 808, y + 10, WOOD, 3)
    rr(d, 392, 575, 808, 620, WOOD, 8)
    for x, c in ((420, (190, 90, 70)), (500, (80, 120, 150)), (640, (210, 170, 80)), (720, (120, 150, 110))):
        rr(d, x, 270, x + 50, 320, c, 8)
        rr(d, x + 8, 390, x + 60, 440, c, 8)
    for x in (400, 780):
        rr(d, x, 640, x + 20, 690, WOOD_D, 5)
    rr(d, 586, 360, 594, 420, CREAM, 3)
    rr(d, 606, 360, 614, 420, CREAM, 3)


def shelf(d):
    rr(d, 300, 150, 900, 650, WOOD_D, 10)
    rr(d, 322, 172, 878, 628, CREAM, 6)
    for y in (300, 430, 540):
        rr(d, 322, y, 878, y + 14, WOOD, 3)
    cols = [(190, 90, 70), (80, 120, 150), (210, 170, 80), (120, 150, 110), (150, 110, 160), (90, 90, 100)]
    for row, (y0, y1) in enumerate(((172, 300), (314, 430), (444, 540), (554, 628))):
        x = 340
        i = row
        while x < 850:
            w = 26 + (i * 7) % 18
            h = (y1 - y0) - 16 - (i * 11) % 26
            rr(d, x, y1 - h, x + w, y1, cols[i % len(cols)], 4)
            x += w + 5
            i += 1
    rr(d, 330, 650, 360, 690, WOOD_D, 5)
    rr(d, 840, 650, 870, 690, WOOD_D, 5)


def product(draw, bg, name):
    base = Image.new('RGB', (W * S, H * S), bg[0])
    g = ImageDraw.Draw(base)
    for y in range(H * S):  # soft vertical gradient
        t = y / (H * S)
        c = tuple(int(bg[0][i] + (bg[1][i] - bg[0][i]) * t) for i in range(3))
        g.line([(0, y), (W * S, y)], fill=c)
    sh = Image.new('RGBA', base.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).ellipse([160 * S, 620 * S, 1040 * S, 720 * S], fill=(0, 0, 0, 70))
    sh = sh.filter(ImageFilter.GaussianBlur(24 * S))
    base.paste(sh, (0, 0), sh)
    lay, d = layer()
    draw(d)
    base.paste(lay, (0, 0), lay)
    base.resize((W, H), Image.LANCZOS).save(f'{OUT}/{name}.webp', quality=84)


def hero():
    w, h = 1600, 900
    im = Image.new('RGB', (w * S, h * S), (236, 226, 212))
    d = ImageDraw.Draw(im)
    d.rectangle([0, 600 * S, w * S, h * S], fill=(196, 160, 122))
    for x in range(0, w, 160):
        d.line([x * S, 600 * S, (x - 120) * S, h * S], fill=(184, 148, 110), width=3 * S)
    d.rectangle([1040 * S, 90 * S, 1440 * S, 460 * S], fill=(214, 232, 238))
    d.rectangle([1040 * S, 90 * S, 1440 * S, 460 * S], outline=WOOD_D, width=10 * S)
    d.line([1240 * S, 90 * S, 1240 * S, 460 * S], fill=WOOD_D, width=8 * S)
    sh = Image.new('RGBA', im.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).ellipse([90 * S, 740 * S, 1500 * S, 860 * S], fill=(0, 0, 0, 60))
    sh = sh.filter(ImageFilter.GaussianBlur(26 * S))
    im.paste(sh, (0, 0), sh)

    def put(fn, scale, x, y):
        lay, dd = layer()
        fn(dd)
        bb = lay.getbbox()
        lay = lay.crop(bb)
        lay = lay.resize((int(lay.width * scale), int(lay.height * scale)), Image.LANCZOS)
        im.paste(lay, (x * S, y * S), lay)

    put(sofa, 1.0, 120, 330)
    put(lamp, 1.0, 1130, 360)
    put(coffee, 0.75, 460, 600)
    im.resize((w, h), Image.LANCZOS).save(f'{OUT}/hero.webp', quality=84)


BG = {
    'sofa': ((244, 238, 228), (226, 214, 198)), 'dining': ((240, 234, 224), (222, 208, 190)),
    'chair': ((234, 238, 240), (212, 220, 224)), 'desk': ((238, 240, 236), (216, 222, 214)),
    'coffee': ((246, 238, 226), (230, 214, 192)), 'lamp': ((40, 44, 52), (62, 66, 76)),
    'cabinet': ((240, 236, 230), (220, 212, 202)), 'shelf': ((236, 240, 244), (214, 220, 228)),
}
for name, fn in (('sofa', sofa), ('dining', dining), ('chair', chair), ('desk', desk), ('coffee', coffee), ('lamp', lamp), ('cabinet', cabinet), ('shelf', shelf)):
    product(fn, BG[name], name)
hero()
print(sorted(os.listdir(OUT)))
