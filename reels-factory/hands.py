"""List reels with a HAND holding each book (boss, 14 Dec: "hands cartoon or real human").

Two free styles, same lists as factory.py (it is only read, never changed):
  cartoon : an illustrated hand, drawn here, holds the book.            python reels-factory\\hands.py
  real    : clips you filmed of a hand holding a GREEN card              python reels-factory\\hands.py --style real
            (see FILMING-HANDS.md); each cover is pasted onto the card,
            and the fingers stay in front of it.

The book cover is never redrawn: it is only resized, tilted or put in perspective, so it stays exact.
Output: reels-factory/output/hands/<style>/lista-*.mp4 (+ .jpg) and hands.csv. Nothing is published.
Real clips need numpy once, to find the card:  python -m pip install numpy
"""
import argparse
import csv
import glob
import json
import math
import os
import subprocess
import sys

from PIL import Image, ImageChops, ImageDraw, ImageFilter, ImageStat

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HERE)
import factory as fx  # noqa: E402  (read only: lists, benefit, pills, backgrounds, render)

W, H, FPS = fx.W, fx.H, fx.FPS
OUT = os.path.join(fx.OUT, "hands")
CLIPS = os.path.join(HERE, "hand-clips")
SKIN, SKIN_D, LINE = (247, 200, 160), (226, 170, 128), (90, 55, 40)


# ---------- the cover, exact ----------
def clean_cover(path):
    """factory.load_cover + cut off flat padding (some covers have a black or white strip around them)."""
    rgba = fx.load_cover(path).convert("RGBA")
    c = Image.new("RGB", rgba.size, (0, 0, 0))
    c.paste(rgba, mask=rgba.split()[-1])  # see-through corners count as padding
    corner = c.getpixel((2, 2))
    diff = ImageChops.difference(c, Image.new("RGB", c.size, corner)).convert("L").point(lambda v: 255 if v > 28 else 0)
    bb = diff.getbbox()
    if bb:
        c, rgba = c.crop(bb), rgba.crop(bb)

    def pad(box):  # a strip of plain black or plain white = padding, never part of the cover's art
        st = ImageStat.Stat(c.crop(box).convert("L"))
        return st.stddev[0] < 6 and (st.mean[0] < 25 or st.mean[0] > 235)
    l, t, r, b = 0, 0, c.width, c.height
    mx, my = c.width * 0.2, c.height * 0.2  # never cut more than a fifth from a side
    while r > c.width - mx and pad((r - 3, t, r, b)):
        r -= 3
    while l < mx and pad((l, t, l + 3, b)):
        l += 3
    while b > c.height - my and pad((l, b - 3, r, b)):
        b -= 3
    while t < my and pad((l, t, r, t + 3)):
        t += 3
    return rgba.crop((l, t, r, b))  # keeps the rounded corners see-through


# ---------- style 1: cartoon hand ----------
def _capsule(d, box, s):
    x0, y0, x1, y1 = box
    d.rounded_rectangle(box, min(x1 - x0, y1 - y0) // 2, fill=SKIN, outline=LINE, width=6 * s)


def book_in_hand(cover, sleeve, max_w=640, max_h=720):
    """RGBA layer 1000x1400: fingers behind the right edge, the cover, palm + thumb in front, arm going down-right."""
    s = 2  # drawn twice as big, then scaled down: smooth edges
    cw = max_w
    ch = int(cover.height * cw / cover.width)
    if ch > max_h:
        ch, cw = max_h, int(cover.width * max_h / cover.height)
    cov = cover.resize((cw * s, ch * s), Image.LANCZOS)
    LW, LH = 1000 * s, 1400 * s
    layer = Image.new("RGBA", (LW, LH), (0, 0, 0, 0))
    d = ImageDraw.Draw(layer)
    cx0, cy0 = (LW - cw * s) // 2, 40 * s
    cx1, cy1 = cx0 + cw * s, cy0 + ch * s
    for i, fy in enumerate([0.46, 0.58, 0.70, 0.82]):  # fingers behind the book
        y = cy0 + int(ch * s * fy)
        _capsule(d, (cx1 - 60 * s, y, cx1 + (64 - i * 6) * s, y + 64 * s), s)
    sh = Image.new("RGBA", layer.size, (0, 0, 0, 0))
    ImageDraw.Draw(sh).rounded_rectangle([cx0 + 14 * s, cy0 + 18 * s, cx1 + 14 * s, cy1 + 18 * s], 24 * s, fill=(0, 0, 0, 90))
    layer = Image.alpha_composite(layer, sh.filter(ImageFilter.GaussianBlur(14 * s)))
    layer.alpha_composite(cov, (cx0, cy0))
    arm = Image.new("RGBA", layer.size, (0, 0, 0, 0))
    ad = ImageDraw.Draw(arm)
    wx, wy = cx1 + 10 * s, cy1 + 40 * s
    ad.rounded_rectangle([wx - 85 * s, wy - 40 * s, wx + 85 * s, wy + 700 * s], 70 * s, fill=SKIN, outline=LINE, width=6 * s)
    ad.rounded_rectangle([wx - 110 * s, wy + 170 * s, wx + 110 * s, wy + 800 * s], 40 * s, fill=sleeve, outline=LINE, width=6 * s)
    ad.line([wx - 110 * s, wy + 215 * s, wx + 110 * s, wy + 215 * s], fill=LINE, width=5 * s)
    layer = Image.alpha_composite(layer, arm.rotate(28, resample=Image.BICUBIC, center=(wx, wy)))
    d = ImageDraw.Draw(layer)
    d.rounded_rectangle([cx1 - 170 * s, cy1 - 40 * s, cx1 + 70 * s, cy1 + 120 * s], 70 * s, fill=SKIN, outline=LINE, width=6 * s)
    th = Image.new("RGBA", layer.size, (0, 0, 0, 0))
    td = ImageDraw.Draw(th)
    tx, ty = cx1 - 100 * s, cy1 - 60 * s  # thumb rests on the corner only
    td.rounded_rectangle([tx, ty, tx + 120 * s, ty + 62 * s], 31 * s, fill=SKIN, outline=LINE, width=6 * s)
    td.rounded_rectangle([tx + 10 * s, ty + 12 * s, tx + 56 * s, ty + 54 * s], 18 * s, fill=SKIN_D)
    layer = Image.alpha_composite(layer, th.rotate(-18, resample=Image.BICUBIC, center=(tx + 120 * s, ty + 31 * s)))
    return layer.resize((LW // s, LH // s), Image.LANCZOS)


# ---------- style 2: real filmed hand + green card ----------
def clip_frames(mp4):
    """All frames of a clip as 1080x1920 RGB images (scaled to fill, centre-cropped)."""
    vf = f"scale={W}:{H}:force_original_aspect_ratio=increase,crop={W}:{H},fps={FPS}"
    raw = subprocess.run([fx.ffmpeg(), "-loglevel", "error", "-i", mp4, "-vf", vf, "-f", "rawvideo", "-pix_fmt", "rgb24", "-"],
                         capture_output=True, check=True).stdout
    n = len(raw) // (W * H * 3)
    return [Image.frombuffer("RGB", (W, H), raw[i * W * H * 3:(i + 1) * W * H * 3]) for i in range(n)]


def green_mask(im):
    """White where the card is green (so fingers in front of it are NOT white)."""
    r, g, b = im.split()
    m1 = ImageChops.subtract(g, r).point(lambda v: 255 if v > 40 else 0)
    m2 = ImageChops.subtract(g, b).point(lambda v: 255 if v > 40 else 0)
    return ImageChops.multiply(m1, m2)


def find_corners(frames):
    """Card corners per frame (top-left, top-right, bottom-right, bottom-left), smoothed. Needs numpy (once per clip)."""
    try:
        import numpy as np
    except ImportError:
        raise SystemExit("Finding the card needs numpy once: python -m pip install numpy")
    out = []
    for im in frames:
        m = np.asarray(green_mask(im.resize((W // 4, H // 4))))
        ys, xs = np.nonzero(m)
        if len(xs) < 500:
            out.append(out[-1] if out else None)
            continue
        sm, df = xs + ys, xs - ys
        pts = [(xs[sm.argmin()], ys[sm.argmin()]), (xs[df.argmax()], ys[df.argmax()]),
               (xs[sm.argmax()], ys[sm.argmax()]), (xs[df.argmin()], ys[df.argmin()])]
        out.append([[int(x) * 4 + 2, int(y) * 4 + 2] for x, y in pts])
    first = next((c for c in out if c), None)
    if not first:
        raise SystemExit("No green card found in the clip (see FILMING-HANDS.md)")
    out = [c or first for c in out]
    sm = []  # moving average over 5 frames: no jitter
    for i in range(len(out)):
        win = out[max(0, i - 2): i + 3]
        sm.append([[round(sum(c[k][j] for c in win) / len(win)) for j in (0, 1)] for k in range(4)])
    return sm


def load_clips():
    """hand-clips/*.mp4 (+ the card corners, found once and kept in a .json next to the clip)."""
    clips = []
    for mp4 in sorted(glob.glob(os.path.join(CLIPS, "*.mp4"))):
        js = os.path.splitext(mp4)[0] + ".json"
        frames = clip_frames(mp4)
        if os.path.exists(js) and os.path.getmtime(js) >= os.path.getmtime(mp4):
            corners = json.load(open(js, encoding="utf-8"))["corners"]
        else:
            print(f"  finding the card in {os.path.basename(mp4)} (once)")
            corners = find_corners(frames)
            json.dump({"clip": os.path.basename(mp4), "corners": corners}, open(js, "w", encoding="utf-8"))
        c = corners[0]
        w = math.dist(c[0], c[1])
        h = math.dist(c[0], c[3])
        clips.append({"name": os.path.basename(mp4), "frames": frames, "corners": corners, "aspect": w / max(h, 1)})
    if not clips:
        raise SystemExit(f"No clips in {CLIPS}. Film them first: see reels-factory\\FILMING-HANDS.md")
    return clips


def _solve(a, b):
    n = len(b)
    m = [row[:] + [b[i]] for i, row in enumerate(a)]
    for c in range(n):
        p = max(range(c, n), key=lambda r: abs(m[r][c]))
        m[c], m[p] = m[p], m[c]
        for r in range(n):
            if r != c:
                f = m[r][c] / m[c][c]
                m[r] = [x - f * y for x, y in zip(m[r], m[c])]
    return [m[i][n] / m[i][i] for i in range(n)]


def perspective(cover, corners, page=(250, 248, 242)):
    """The cover (exact, aspect kept) on a page the shape of the card, warped onto the card's 4 corners."""
    c = corners
    cw = int(max(math.dist(c[0], c[1]), math.dist(c[3], c[2])))
    ch = int(max(math.dist(c[0], c[3]), math.dist(c[1], c[2])))
    flatp = Image.new("RGB", (cw, ch), page)
    fitc = fx.fit(cover.convert("RGBA"), cw, ch)
    flatp.paste(fitc, ((cw - fitc.width) // 2, (ch - fitc.height) // 2), fitc)
    src = [(0, 0), (cw, 0), (cw, ch), (0, ch)]
    a, b = [], []
    for (x, y), (u, v) in zip(c, src):  # output (x,y) -> input (u,v), as PIL wants
        a.append([x, y, 1, 0, 0, 0, -u * x, -u * y]); b.append(u)
        a.append([0, 0, 0, x, y, 1, -v * x, -v * y]); b.append(v)
    coeffs = _solve(a, b)
    return flatp.transform((W, H), Image.PERSPECTIVE, coeffs, Image.BICUBIC)


# ---------- the reel ----------
def make_hand_lista(tpl, lst, style, clips=None):
    base, secs, bstyle = fx.make_lista(tpl, lst)  # intro card and end card: exactly the factory's
    bg, accent, fg = fx.STYLE[bstyle]
    on = bg if bstyle not in ("navidad", "dormir") else "#1F1F1F"
    intro, per = tpl["intro_seconds"], tpl["seconds_per_book"]
    n = len(lst["books"])
    covers = [clean_cover(b["cover"]) for b in lst["books"]]
    gains = [fx.benefit_box(fx.benefit(b)) for b in lst["books"]]
    ages = [fx.pill(f"Edad recomendada: {b['age_label']}", 44, accent, on) for b in lst["books"]]
    if lst.get("rank"):  # same medals as the factory's ranking lists: 1º gold, 2º silver, 3º bronze
        medal = ["#E8B730", "#B9C0C8", "#C98A4B"]
        nums = [fx.pill(f"{i + 1}º", 52, medal[i] if i < 3 else accent, "#1F1F1F" if i < 3 else on) for i in range(n)]
    else:
        nums = [fx.pill(f"{i + 1} de {n}", 40, accent, on) for i in range(n)]
    if style == "cartoon":
        sleeve = accent
        layers = [book_in_hand(c, sleeve) for c in covers]
    else:  # pick, per book, the filmed card closest to the cover's shape; take turns among equals
        pick = []
        for i, c in enumerate(covers):
            asp = c.width / c.height
            best = sorted(clips, key=lambda k: abs(k["aspect"] - asp))
            same = [k for k in best if abs(k["aspect"] - best[0]["aspect"]) < 0.08]
            pick.append(same[i % len(same)])

    def frame(t):
        i = int((t - intro) // per)
        if t < intro or i >= n:
            return base(t)
        tt = t - intro - per * i
        if style == "cartoon":
            f = fx.background(bstyle)
            fx.sparkle(f, bstyle, t)
            if tt < 0.45:
                dx = int((1 - fx.ease(tt / 0.45)) * 900)  # slides in from the right
            elif tt > per - 0.35:
                dx = -int(fx.ease((tt - per + 0.35) / 0.35) * 1100)  # and out to the left
            else:
                dx = 0
            ang = 2.2 * math.sin(t * 2.4)  # gentle wobble, as if a person holds it
            dy = int(8 * math.sin(t * 3.1))
            rl = layers[i].rotate(ang, resample=Image.BICUBIC, center=(500, 1100))
            y0 = 230 + gains[i].height + 30
            f.alpha_composite(rl, ((W - rl.width) // 2 - 40 + dx, y0 + dy))
        else:
            k = pick[i]
            nf = len(k["frames"])
            j = int(tt * FPS) % (2 * nf - 2 or 1)
            j = j if j < nf else 2 * nf - 2 - j  # play forward then backward: no jump
            cam = k["frames"][j]
            warped = perspective(covers[i], k["corners"][j])
            mask = green_mask(cam).filter(ImageFilter.MaxFilter(3)).filter(ImageFilter.GaussianBlur(1.2))
            f = Image.composite(warped, cam, mask).convert("RGBA")
        a = fx.ease(tt / 0.3) * (1 - fx.ease((tt - per + 0.15) / 0.3))
        fx.put(f, nums[i], 130, a)
        fx.put(f, gains[i], 230, a, 20)
        fx.put(f, ages[i], 1640, fx.ease((tt - 0.4) / 0.4) * a, 15)
        return f
    return frame, secs, bstyle


def custom_lists(path, items):
    """Lists written by hand: [{"id", "title", "style", "cta", "books": [{"title", "label"}]}].
    "label" is the white box for that book (e.g. the topic, "Ser diferente"); without it, the factory's benefit line."""
    by_title = {fx.slug(b["title"]): b for b in items}
    out = []
    for L in json.load(open(path if os.path.isabs(path) else os.path.join(os.getcwd(), path), encoding="utf-8")):
        books = []
        for x in L["books"]:
            b = by_title.get(fx.slug(x["title"]))
            if not b:
                raise SystemExit(f"{L['id']}: no book called {x['title']} in the catalogue")
            books.append(dict(b, label=x["label"]) if x.get("label") else b)
        out.append({"id": L["id"], "title": L["title"], "style": L.get("style", "valores"),
                    "cta": L.get("cta"), "books": books, "key": "custom"})
    return out


def main():
    ap = argparse.ArgumentParser(description="List reels with a hand holding each book (cartoon, or your filmed clips).")
    ap.add_argument("--style", choices=["cartoon", "real"], default="cartoon")
    ap.add_argument("--only", help="only lists whose name contains this, e.g. navidad")
    ap.add_argument("--stills", action="store_true", help="one picture per reel instead of the video (fast)")
    ap.add_argument("--lists", help="a .json file with your own lists instead of the factory's (see hand-lists.json)")
    args = ap.parse_args()
    tpl = fx.load_json(HERE, "templates", "lista.json")
    items = fx.catalogue(args)
    lsts = custom_lists(args.lists, items) if args.lists else fx.lists(tpl, items)
    lsts = [x for x in lsts if not args.only or fx.slug(args.only) in x["id"]]
    if not lsts:
        raise SystemExit("No list matches --only " + str(args.only))
    clips = load_clips() if args.style == "real" else None
    out = os.path.join(OUT, args.style)
    os.makedirs(out, exist_ok=True)
    rows = []
    for n, lst in enumerate(lsts, 1):
        rid = lst["id"] if lst.get("key") == "custom" else f"lista-{lst['id']}"
        frame, secs, _ = make_hand_lista(tpl, lst, args.style, clips)
        print(f"[{n}/{len(lsts)}] {args.style} {rid}")
        fx.render(frame, secs, os.path.join(out, rid + ".mp4"), os.path.join(out, rid + ".jpg"), args.stills)
        rows.append({"id": rid, "style": args.style, "title": lst["title"], "seconds": secs,
                     "books": " | ".join(b["title"] for b in lst["books"]),
                     "video": "" if args.stills else f"hands/{args.style}/{rid}.mp4", "cover": f"hands/{args.style}/{rid}.jpg"})
    with open(os.path.join(out, "hands.csv"), "w", encoding="utf-8-sig", newline="") as f:
        w = csv.DictWriter(f, fieldnames=list(rows[0].keys()))
        w.writeheader()
        w.writerows(rows)
    print(f"Done: {len(rows)} hand reels -> reels-factory/output/hands/{args.style}/ (hands.csv). Nothing was published.")


if __name__ == "__main__":
    main()
