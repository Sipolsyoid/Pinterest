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
SAFE_TOP, SAFE_BOTTOM = getattr(fx, "SAFE_TOP", 190), getattr(fx, "SAFE_BOTTOM", 1500)  # what Instagram doesn't cover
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
# 16 Dec, boss: "fix the cartoon hand, find some target pictures". Target pose (samples/hands/reference/): a left hand
# from the lower left, the thumb lying on the front of the cover near its lower-left corner, the palm and the other
# fingers behind the book, wrist and forearm going down-left out of the frame. The hand is always the same size, so
# the book in it shows its real size (factory.size_cm): Barquito 16 x 16 cm looks small, El ave rara 21,5 x 28 big.
PX_PER_CM = 22  # a 29 cm book is 638 px; an adult hand is ~19 cm long, the thumb ~6 cm
SKIN_L = (252, 214, 182)  # light side
LINE = (176, 112, 82)       # soft brown outline, thinner than before


def _taper(p0, r0, p1, r1, steps=20):
    """Outline of a tapered capsule: a circle of radius r0 at p0 joined to a circle of radius r1 at p1."""
    (x0, y0), (x1, y1) = p0, p1
    a = math.atan2(y1 - y0, x1 - x0)
    pts = []
    for k in range(steps + 1):  # round tip
        t = a - math.pi / 2 + math.pi * k / steps
        pts.append((x1 + r1 * math.cos(t), y1 + r1 * math.sin(t)))
    for k in range(steps + 1):  # round base
        t = a + math.pi / 2 + math.pi * k / steps
        pts.append((x0 + r0 * math.cos(t), y0 + r0 * math.sin(t)))
    return pts


def _at(o, ang, dist):
    return (o[0] + dist * math.cos(math.radians(ang)), o[1] + dist * math.sin(math.radians(ang)))


def _blob(size, shapes, fill, out, ow):
    """One skin-coloured shape from several polygons/ellipses, with ONE outline around the whole (no seams inside)."""
    m = Image.new("L", size, 0)
    md = ImageDraw.Draw(m)
    for kind, data in shapes:
        (md.polygon if kind == "poly" else md.ellipse)(data, fill=255)
    edge = m.filter(ImageFilter.MaxFilter(ow * 2 + 1))
    img = Image.new("RGBA", size, out + (0,))
    img.putalpha(edge)
    body = Image.new("RGBA", size, fill + (255,))
    img.paste(body, (0, 0), m)
    return img, m


def book_in_hand(cover, sleeve, title=None, max_w=640, max_h=640):
    """RGBA layer 1300x1900 (book area 1000 wide). The book's bottom edge is on y=760 of the layer; its size comes
    from the real cm (or max_w x max_h when unknown); a left hand holds its lower-left corner."""
    s = 2
    cm = fx.size_cm(title) if title else None
    k = (max(cm) * PX_PER_CM / max(cover.width, cover.height)) if cm else min(max_w / cover.width, max_h / cover.height)
    cw, ch = max(1, int(cover.width * k)), max(1, int(cover.height * k))
    LW, LH = 1300 * s, 1900 * s
    S = lambda v: int(v * s)
    cx0 = (1000 * s - cw * s) // 2 + S(40)
    cy1 = S(760)
    cy0, cx1 = cy1 - ch * s, cx0 + cw * s
    corner = (cx0, cy1)
    E = lambda c, rx, ry: ("ell", [c[0] - rx, c[1] - ry, c[0] + rx, c[1] + ry])
    sleeve_rgb = ImageColor_rgb(sleeve)

    # behind the book: forearm, palm, four fingers spread on the back cover (they only show round a small book)
    wrist = (corner[0] - S(18), corner[1] + S(120))
    far = _at(wrist, 116, S(1200))
    palm_c = (corner[0] + S(40), corner[1] + S(10))
    shapes = [("poly", _taper(far, S(112), wrist, S(74))), E(palm_c, S(100), S(92))]
    for i, ang in enumerate((-62, -46, -30, -14)):  # index ... little finger, fanning up and to the right
        b0 = _at(palm_c, ang - 10, S(55))
        shapes.append(("poly", _taper(b0, S(30), _at(b0, ang, S(150 - abs(i - 1) * 14)), S(25))))
    back, _ = _blob((LW, LH), shapes, SKIN_D, LINE, S(4))
    # the sleeve over the forearm
    sl = Image.new("RGBA", (LW, LH), (0, 0, 0, 0))
    c0 = _at(wrist, 116, S(260))
    slv, _ = _blob((LW, LH), [("poly", _taper(_at(wrist, 116, S(1300)), S(132), c0, S(104)))], sleeve_rgb, LINE, S(4))
    back = Image.alpha_composite(back, slv)
    ImageDraw.Draw(back).line([_at(c0, 26, S(104)), _at(c0, 206, S(104))], fill=LINE + (255,), width=S(4))  # cuff seam

    layer = Image.new("RGBA", (LW, LH), (0, 0, 0, 0))
    layer = Image.alpha_composite(layer, back)
    sh = Image.new("RGBA", (LW, LH), (0, 0, 0, 0))
    ImageDraw.Draw(sh).rounded_rectangle([cx0 + S(12), cy0 + S(16), cx1 + S(12), cy1 + S(16)], S(18), fill=(0, 0, 0, 95))
    layer = Image.alpha_composite(layer, sh.filter(ImageFilter.GaussianBlur(S(14))))
    layer.alpha_composite(cover.resize((cw * s, ch * s), Image.LANCZOS), (cx0, cy0))

    # in front: the heel of the hand below the corner and the thumb lying on the cover, pointing up and right
    base = (corner[0] - S(20), corner[1] + S(30))
    tip = _at(base, -44, S(175))
    front, fm = _blob((LW, LH), [("poly", _taper(base, S(54), tip, S(29))), E((corner[0] - S(30), corner[1] + S(70)), S(66), S(60))],
                      SKIN, LINE, S(4))
    fd = ImageDraw.Draw(front)
    hi = Image.new("RGBA", (LW, LH), (0, 0, 0, 0))
    ImageDraw.Draw(hi).polygon(_taper(_at(base, -44, S(40)), S(20), _at(base, -44, S(140)), S(13)), fill=SKIN_L + (150,))
    front = Image.alpha_composite(front, hi.filter(ImageFilter.GaussianBlur(S(6))))
    crease = [_at(base, -44, S(60)), _at(base, -44 + 90, S(30))]
    ImageDraw.Draw(front).line(crease, fill=SKIN_D + (255,), width=S(4))  # knuckle crease
    nail = Image.new("RGBA", (S(52), S(40)), (0, 0, 0, 0))
    ImageDraw.Draw(nail).rounded_rectangle([S(3), S(3), S(49), S(37)], S(15), fill=(255, 228, 216, 255), outline=(214, 150, 130, 255), width=S(2))
    nail = nail.rotate(44, resample=Image.BICUBIC, expand=True)
    nc = _at(tip, 180 - 44, S(4))
    front.alpha_composite(nail, (int(nc[0] - nail.width / 2), int(nc[1] - nail.height / 2)))
    layer = Image.alpha_composite(layer, front)
    return layer.resize((LW // s, LH // s), Image.LANCZOS)


def ImageColor_rgb(c):
    from PIL import ImageColor
    return ImageColor.getrgb(c)[:3]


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
        layers, offs = [], []
        for c, b in zip(covers, lst["books"]):  # crop to the hand + book (with room for the wobble): rotating half the pixels = 2x faster
            L = book_in_hand(c, sleeve, b["title"])
            x0, y0, x1, y1 = L.getbbox() or (0, 0) + L.size
            box = (max(0, x0 - 40), max(0, y0 - 40), min(L.width, x1 + 40), min(L.height, y1 + 40))
            layers.append(L.crop(box))
            offs.append(box[:2])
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
            ox, oy = offs[i]
            rl = layers[i].rotate(ang, resample=Image.BILINEAR, center=(500 - ox, 1100 - oy))
            y0 = SAFE_TOP + 90 + gains[i].height + 20
            x, y = (W - 1000) // 2 - 40 + dx + ox, y0 + dy + oy
            cx, cy = max(0, -x), max(0, -y)  # alpha_composite wants the part that is on screen
            if cx < rl.width and cy < rl.height and x + rl.width > 0 and x < W and y < H:
                f.alpha_composite(rl, (x + cx, y + cy), (cx, cy))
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
        fx.put(f, nums[i], SAFE_TOP + 10, a)
        fx.put(f, gains[i], SAFE_TOP + 90, a, 20)
        fx.put(f, ages[i], SAFE_BOTTOM - ages[i].height - 10, fx.ease((tt - 0.4) / 0.4) * a, 15)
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


def _make_one(job):
    """Makes one hand reel; top-level so several can run at once. Real mode loads the clips here, in the worker."""
    tpl, lst, style, out, stills = job
    rid = lst["id"] if lst.get("key") == "custom" else f"lista-{lst['id']}"
    clips = load_clips() if style == "real" else None
    frame, secs, _ = make_hand_lista(tpl, lst, style, clips)
    fx.render(frame, secs, os.path.join(out, rid + ".mp4"), os.path.join(out, rid + ".jpg"), stills)
    return rid, secs, lst


def main():
    ap = argparse.ArgumentParser(description="List reels with a hand holding each book (cartoon, or your filmed clips).")
    ap.add_argument("--style", choices=["cartoon", "real"], default="cartoon")
    ap.add_argument("--only", help="only lists whose name contains this, e.g. navidad")
    ap.add_argument("--stills", action="store_true", help="one picture per reel instead of the video (fast)")
    ap.add_argument("--workers", type=int, default=0, help="how many reels to make at once (default: one per core, up to 4; 1 = one by one)")
    ap.add_argument("--lists", help="a .json file with your own lists instead of the factory's (see hand-lists.json)")
    args = ap.parse_args()
    tpl = fx.load_json(HERE, "templates", "lista.json")
    items = fx.catalogue(args)
    lsts = custom_lists(args.lists, items) if args.lists else fx.lists(tpl, items)
    lsts = [x for x in lsts if not args.only or fx.slug(args.only) in x["id"]]
    if not lsts:
        raise SystemExit("No list matches --only " + str(args.only))
    fx.note_missing_sizes(b["title"] for x in lsts for b in x["books"])  # 17 Dec: like factory.py
    out = os.path.join(OUT, args.style)
    os.makedirs(out, exist_ok=True)
    if args.style == "real":
        load_clips()  # fail early, before any worker starts, if the clips folder is empty
    workers = args.workers or max(1, min(4, (os.cpu_count() or 2) - 1))
    if args.style == "real":
        workers = min(workers, 2)  # each worker keeps the filmed clips in memory (~1 GB per clip)
    jobs = [(tpl, lst, args.style, out, args.stills) for lst in lsts]
    rows = []
    if workers <= 1 or len(jobs) == 1:
        done = (_make_one(j) for j in jobs)
    else:
        from concurrent.futures import ProcessPoolExecutor
        pool = ProcessPoolExecutor(max_workers=workers)
        done = pool.map(_make_one, jobs)
    for n, (rid, secs, lst) in enumerate(done, 1):
        print(f"[{n}/{len(lsts)}] {args.style} {rid}", flush=True)
        rows.append({"id": rid, "style": args.style, "title": lst["title"], "seconds": secs,
                     "books": " | ".join(b["title"] for b in lst["books"]),
                     "video": "" if args.stills else f"hands/{args.style}/{rid}.mp4", "cover": f"hands/{args.style}/{rid}.jpg",
                     # 17 Dec: ready to paste, same caption as the factory's list reels (5 hashtags, shop link with tracking)
                     "caption": fx.caption("lista", None, lst), "link": fx.with_utm(fx.CATALOGUE, f"hand-{rid}")})
    made = len(rows)
    path = os.path.join(out, "hands.csv")
    if args.only and os.path.exists(path):  # 17 Dec: a partial run (--only) keeps the other hand reels already made
        with open(path, encoding="utf-8-sig", newline="") as f:
            ids = {r["id"] for r in rows}
            rows = [r for r in csv.DictReader(f) if r["id"] not in ids and os.path.exists(os.path.join(fx.OUT, r["cover"]))] + rows
    with open(path, "w", encoding="utf-8-sig", newline="") as f:
        w = csv.DictWriter(f, fieldnames=list(rows[-1].keys()), extrasaction="ignore", restval="")
        w.writeheader()
        w.writerows(rows)
    print(f"Done: {made} hand reels -> reels-factory/output/hands/{args.style}/ (hands.csv has {len(rows)}). Nothing was published.")


if __name__ == "__main__":
    main()
