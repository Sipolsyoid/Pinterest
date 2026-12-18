"""
Factory: fills the reel templates (templates/*.json, made by harness.py from the pequenolector.es examples)
with our books and makes the reels.

    cd /d C:\\laragon\\www\\pinterest && python reels-factory\\factory.py              (all reels, about 5 min)
    cd /d C:\\laragon\\www\\pinterest && python reels-factory\\factory.py --stills     (one picture per reel, seconds)
    ... --template lista        only one kind of reel (ficha, resena, lista)
    ... --only barquito         only the reels of books whose name contains this
    ... --star                  only the 4 lead books (and the lists)

Reads:  books.json, book_descriptions.json, pinterest-publisher/pins_config.json, pinterest-publisher/covers/,
        reels-factory/templates/*.json, reels-factory/book_lines.csv (the words on screen, one row per book)
Writes: reels-factory/output/<template>/*.mp4 + *.jpg, output/reels.csv (one row per reel, with suggested date, caption and link),
        output/metricool.json (the dated reels, for Metricool), output/preview.html (every reel on one page)
        --copy-online also copies the dated reels to reels/ at the top of the repo, the folder that goes online with git push

book_lines.csv is made the first time, with draft lines built from the catalogue (checked = empty).
The team can rewrite any line in Excel and put their name in "checked"; the factory never overwrites a row.
Nothing is published: the reels go out only when someone uploads them or loads reels.csv in Metricool.
"""

import argparse
import csv
import glob
import html
import json
import math
import os
import random
import re
import shutil
import subprocess
import sys
import unicodedata
from datetime import datetime, timedelta

from PIL import Image, ImageChops, ImageColor, ImageDraw, ImageFilter, ImageFont

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)
PP = os.path.join(ROOT, "pinterest-publisher")
OUT = os.path.join(HERE, "output")
LINES = os.path.join(HERE, "book_lines.csv")
W, H, FPS = 1080, 1920, 30
SITE, BRAND = "cuentosconvalor.es", "Editorial Cuentos con Valores"
CATALOGUE = "https://cuentosconvalor.es/libros-infantiles-ilustrados/"
MEDIA_BASE = "https://raw.githubusercontent.com/Sipolsyoid/Pinterest/main/reels"  # where reels/ is online after a push
UTM = "utm_source=instagram&utm_medium=reel&utm_campaign=reels-factory&utm_content={id}"

STYLE = {  # background, accent, text: the same palette as the pins and the Instagram posts
    "bebes": ("#FFF3D6", "#D9892B", "#3A2A12"),
    "infantil": ("#E3F4EC", "#2E8B6A", "#123A2C"),
    "primaria": ("#E2EEFA", "#2F6DB5", "#12294A"),
    "valores": ("#FDE8E4", "#C8553D", "#4A1A10"),
    "navidad": ("#B3202A", "#F5C451", "#FFFFFF"),
    "docentes": ("#EDEAF7", "#5B4BA8", "#221A4A"),
    "dormir": ("#1F2A4D", "#F5D76E", "#FFFFFF"),
}
LABEL = {"bebes": "LIBRO PARA BEBÉS", "infantil": "CUENTO INFANTIL", "primaria": "PARA PRIMARIA"}
HASHTAGS = {
    "bebes": ["#librosparabebes", "#librosinfantiles", "#primeraslecturas", "#lecturaenfamilia"],
    "infantil": ["#cuentosinfantiles", "#librosinfantiles", "#educacioninfantil", "#leerconniños"],
    "primaria": ["#librosinfantiles", "#educacionprimaria", "#animacionalalectura", "#leerconniños"],
    "navidad": ["#regalosdenavidad", "#librosinfantiles", "#regalosparaniños", "#reyesmagos"],
    "dormir": ["#cuentosparadormir", "#librosparabebes", "#rutinadesueño", "#lecturaenfamilia"],
    "docentes": ["#recursosdocentes", "#maestros", "#animacionalalectura", "#planlector"],
    "valores": ["#educarenvalores", "#librosinfantiles", "#crianza", "#leerconniños"],
}
QUESTION = {  # the story beat ends with a question (pequenolector's review always does)
    "Perseverancia y esfuerzo": "¿Lo conseguirá?",
    "Amistad": "¿Quién ayudará a quién?",
    "Autoestima": "¿Se atreverá a ser como es?",
    "Familia": "¿Qué hará la familia?",
    "Respeto y diversidad": "¿Y si ser diferente fuera lo mejor?",
    "Calma y atención plena": "¿Qué se oye si escuchamos con calma?",
    "Pensamiento crítico": "¿Hay que creerse todo lo que nos dicen?",
    "Salud y hábitos": "¿Adónde va todo lo que comemos?",
}
AFTER = {  # ...and the review ends with something to ask or do with the child
    "Perseverancia y esfuerzo": "Después, pregúntale: ¿qué te costó mucho y al final conseguiste?",
    "Amistad": "Después, pregúntale: ¿cómo ayudas tú a tus amigos?",
    "Autoestima": "Después, pregúntale: ¿qué es lo que más te gusta de ti?",
    "Familia": "Después, pregúntale: ¿qué es lo que más te gusta hacer en familia?",
    "Respeto y diversidad": "Después, pregúntale: ¿en qué eres diferente y especial?",
    "Calma y atención plena": "Después, cerrad los ojos un minuto: ¿qué sonidos oís?",
    "Pensamiento crítico": "Después, pregúntale: ¿cómo sabes si algo es verdad?",
    "Salud y hábitos": "Después, pregúntale: ¿qué comida te da más energía?",
}
AFTER_AGE = {
    "bebes": "Después, señalad juntos lo que veis en cada página.",
    "infantil": "Después, pídele que te cuente su página favorita.",
    "primaria": "Después, pregúntale qué habría hecho en el lugar del protagonista.",
}
LINE_FIELDS = ["book", "pitch", "story", "format", "when", "checked"]


# ---------- drawing ----------
_fonts = {}


def font(weight, size):
    key = (weight, size)
    if key not in _fonts:
        f = None
        for p in [os.path.join(PP, "fonts", f"Inter-{weight}.otf"),
                  f"C:/Windows/Fonts/{'arialbd' if weight != 'Medium' else 'arial'}.ttf",
                  "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf"]:
            if os.path.exists(p):
                f = ImageFont.truetype(p, size)
                break
        _fonts[key] = f or ImageFont.load_default()
    return _fonts[key]


def slug(s):
    s = unicodedata.normalize("NFKD", s).encode("ascii", "ignore").decode()
    return re.sub(r"[^a-z0-9]+", "-", s.lower()).strip("-")


def wrap(d, text, f, width):
    lines, cur = [], ""
    for word in text.split():
        t = (cur + " " + word).strip()
        if d.textlength(t, font=f) <= width or not cur:
            cur = t
        else:
            lines.append(cur)
            cur = word
    lines.append(cur)
    return lines


def text_block(text, weight, size, width, max_lines, color, align="center"):
    d = ImageDraw.Draw(Image.new("RGB", (8, 8)))
    while True:
        f = font(weight, size)
        lines = wrap(d, text, f, width)
        fits = all(d.textlength(ln, font=f) <= width for ln in lines)  # one long word can be wider than the box
        if (len(lines) <= max_lines and fits) or size <= 30:
            break
        size -= 4
    lh = int(f.size * 1.2)
    img = Image.new("RGBA", (width, lh * len(lines) + 14), (0, 0, 0, 0))
    dd = ImageDraw.Draw(img)
    for i, ln in enumerate(lines):
        if align == "center":
            dd.text((width // 2, i * lh), ln, font=f, fill=color, anchor="ma")
        else:
            dd.text((0, i * lh), ln, font=f, fill=color, anchor="la")
    return img


def pill(text, size, bg, fg):
    f = font("Bold", size)
    tw = int(ImageDraw.Draw(Image.new("RGB", (8, 8))).textlength(text, font=f))
    h = int(size * 1.8)
    img = Image.new("RGBA", (tw + h, h), (0, 0, 0, 0))
    d = ImageDraw.Draw(img)
    d.rounded_rectangle((0, 0, img.width - 1, h - 1), radius=h // 2, fill=bg)
    d.text((img.width // 2, h // 2), text, font=f, fill=fg, anchor="mm")
    return img


def card(width, height, fill, radius=36):
    img = Image.new("RGBA", (width, height), (0, 0, 0, 0))
    ImageDraw.Draw(img).rounded_rectangle((0, 0, width - 1, height - 1), radius=radius, fill=fill)
    return img


def load_cover(path):
    im = Image.open(path).convert("RGBA")
    bbox = im.split()[-1].getbbox()
    return im.crop(bbox) if bbox else im


def fit(c, w, h):
    s = min(w / c.width, h / c.height)
    return c.resize((max(1, int(c.width * s)), max(1, int(c.height * s))), Image.LANCZOS)


# ---------- real sizes (16 Dec, boss: "use real size of book to show diff", like cuentosconvalor.es shows them) ----------
_SIZES = None
MAX_CM = 29.0  # the biggest book we sell (¿Quién se ha comido a Esteban?, Pegaplaneta): it fills the whole cover box


def size_cm(title):
    """(width, height) in cm from book_sizes.json (read from the shop's "Dimensiones"), or None if we don't know it."""
    global _SIZES
    if _SIZES is None:
        path = os.path.join(HERE, "book_sizes.json")
        _SIZES = load_json(path)["books"] if os.path.exists(path) else {}
    v = _SIZES.get(title)
    return tuple(v["cm"]) if v and v.get("cm") and all(v["cm"]) else None


def real_fit(c, title, w, h):
    """fit() the cover into w x h, then shrink it by the book's real size: a 29 cm book fills the box, a 16 cm one
    gets 16/29 of it, so a list shows Barquito (16 x 16 cm) clearly smaller than El ave rara (21,5 x 28 cm)."""
    cm = size_cm(title)
    k = max(cm) / MAX_CM if cm else 0.75
    return fit(c, max(1, int(w * k)), max(1, int(h * k)))


def note_missing_sizes(titles):
    """Prints which books have no real size yet (they get a middle size); used by factory.py and hands.py."""
    nosize = sorted({x for x in titles if not size_cm(x)})
    if nosize:
        one = len(nosize) == 1
        print(f"Note: {len(nosize)} {'book has' if one else 'books have'} no real size yet and {'gets' if one else 'get'} a middle size: "
              f"{', '.join(nosize[:5])}{' ...' if len(nosize) > 5 else ''}. "
              f"Add {'it' if one else 'them'} to reels-factory\\book_sizes.json (Dimensiones on cuentosconvalor.es).", flush=True)


def size_label(title):
    """'16 × 16 cm', '21,5 × 28 cm' (Spanish decimal comma), or '' if unknown."""
    cm = size_cm(title)
    if not cm:
        return ""
    num = lambda v: (f"{v:.1f}".rstrip("0").rstrip(".")).replace(".", ",")
    return f"{num(cm[0])} × {num(cm[1])} cm"


def shadow(c, blur=20, off=(12, 22), alpha=110):
    pad = blur * 3
    out = Image.new("RGBA", (c.width + pad * 2, c.height + pad * 2), (0, 0, 0, 0))
    sh = Image.new("RGBA", c.size, (0, 0, 0, alpha))
    sh.putalpha(c.split()[-1].point(lambda a: min(a, alpha)))
    out.paste(sh, (pad + off[0], pad + off[1]))
    out = out.filter(ImageFilter.GaussianBlur(blur))
    out.alpha_composite(c, (pad, pad))
    return out


def fade(layer, a):
    if a >= 1:
        return layer
    l = layer.copy()
    l.putalpha(l.split()[-1].point(lambda v: int(v * max(a, 0))))
    return l


def ease(x):
    x = min(max(x, 0.0), 1.0)
    return 1 - (1 - x) ** 3


_bg = {}


def background(style):
    if style not in _bg:
        _bg[style] = _make_background(style)
    return _bg[style].copy()


_wood = {}


def wood():
    """A warm table seen from above, for the 'flat lay' list type (competitor reels: books laid on a table)."""
    if "w" not in _wood:
        rnd = random.Random(7)
        img = Image.new("RGB", (W, H), (176, 128, 84))
        d = ImageDraw.Draw(img)
        y = 0
        while y < H:  # planks
            h = rnd.randint(230, 320)
            tone = rnd.randint(-14, 14)
            d.rectangle((0, y, W, y + h), fill=(176 + tone, 128 + tone, 84 + tone // 2))
            for _ in range(26):  # grain
                gy = y + rnd.randint(0, h)
                c = rnd.randint(-28, -8)
                d.line([(x, gy + 6 * math.sin(x / rnd.randint(90, 200) + rnd.random() * 6)) for x in range(0, W + 40, 40)],
                       fill=(176 + tone + c, 128 + tone + c, 84 + tone // 2 + c), width=rnd.randint(1, 3))
            d.line((0, y + h - 1, W, y + h - 1), fill=(120, 84, 52), width=3)
            y += h
        _wood["w"] = img.filter(ImageFilter.GaussianBlur(1.2)).convert("RGBA")
    return _wood["w"].copy()


def boxed(layer, pad=28, radius=22):
    box = card(layer.width + pad * 2, layer.height + pad, "#FFFFFF", radius)
    box.alpha_composite(layer, (pad, pad // 2))
    return box


def _make_background(style):
    bg, accent, _ = STYLE[style]
    img = Image.new("RGBA", (W, H), bg)
    blobs = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(blobs)
    r, g, b = ImageColor.getrgb(accent)
    rnd = random.Random(style)
    for _ in range(5):
        x, y, rr = rnd.randint(-100, W), rnd.randint(-100, H), rnd.randint(160, 340)
        d.ellipse((x - rr, y - rr, x + rr, y + rr), fill=(r, g, b, 26))
    img.alpha_composite(blobs.filter(ImageFilter.GaussianBlur(40)))
    return img


def sparkle(img, style, t, seed=3):
    if style not in ("navidad", "dormir"):
        return
    d = ImageDraw.Draw(img, "RGBA")
    rnd = random.Random(seed)
    for _ in range(70):
        x0, y0, sp, ph = rnd.uniform(0, W), rnd.uniform(0, H), rnd.uniform(40, 120), rnd.uniform(0, 6.3)
        if style == "navidad":
            y, x, r = (y0 + sp * t) % H, x0 + 12 * math.sin(t * 1.3 + ph), 5
            d.ellipse((x - r, y - r, x + r, y + r), fill=(255, 255, 255, 90))
        else:
            a = int(70 + 70 * (0.5 + 0.5 * math.sin(t * 3 + ph)))
            d.ellipse((x0 - 3, y0 - 3, x0 + 3, y0 + 3), fill=(245, 215, 110, a))


def put(f, layer, y, a=1.0, rise=0, x=None):
    if a <= 0:
        return
    f.alpha_composite(fade(layer, a), ((W - layer.width) // 2 if x is None else x, int(y + rise * (1 - a))))


# ---------- data ----------
def load_json(*p):
    with open(os.path.join(*p), encoding="utf-8") as f:
        return json.load(f)


def language(title, kind):
    if "(galego)" in title:
        return "Gallego"
    if "(català)" in title:
        return "Catalán"
    if "bilingüe" in kind:
        return "Español e inglés"
    return "Español"


def cap(s):
    s = s.strip()
    return s[:1].upper() + s[1:]


def sentence(t):
    """A hook as a full sentence: keeps its own ! or ?, adds a full stop otherwise."""
    t = t.strip()
    return t if t[-1:] in "!?" else t.rstrip(".…") + "."


def draft_line(title, b, desc):
    """First draft of the words on screen, built only from our catalogue (pins_config + book_descriptions)."""
    age = b["age"]
    span = b["age_label"].split()[0].replace("-", " a ")  # "2-4 años" is said "de 2 a 4 años" in kind
    age_txt = "" if b["age_label"].lower() in b["kind"].lower() or span in b["kind"] else f", {b['age_label']}"
    pitch = f"{sentence(b['hook'])} {cap(b['kind'])}{age_txt}."
    if len(pitch) > 150:
        pitch = f"{sentence(b['hook'])} {b['age_label']}."
    story = "Es " + desc.rstrip(".") + "." if desc else cap(b.get("value_hook", b["hook"])) + "."
    q = QUESTION.get(b.get("value", ""), "¿Qué pasará al pasar la página?")
    story = story + " " + q
    feel = b.get("value_hook") or b["hook"]
    fmt = f"{cap(b['kind'])}. {feel.rstrip('.')}."
    if b.get("dormir"):
        when = "Para leerlo en voz alta antes de dormir."
    elif b.get("navidad"):
        when = "Un regalo para Navidad y Reyes que se lee una y otra vez."
    elif b.get("docente"):
        when = "Funciona en casa y en clase."
    elif age == "primaria":
        when = "Pueden leerlo solos o en voz alta, en familia."
    else:
        when = "Para leerlo juntos, en voz alta."
    when += " " + AFTER.get(b.get("value", ""), AFTER_AGE[age])
    return {"book": title, "pitch": pitch, "story": story, "format": fmt, "when": when, "checked": ""}


def book_lines(books_cfg, descs):
    rows = {}
    if os.path.exists(LINES):
        with open(LINES, encoding="utf-8-sig", newline="") as f:
            for r in csv.DictReader(f):
                rows[r["book"]] = r
    added = 0
    for title, b in books_cfg.items():
        if title not in rows:
            rows[title] = draft_line(title, b, descs.get(title, {}).get("text", "") or b.get("text", ""))
            added += 1
    if added:
        with open(LINES, "w", encoding="utf-8-sig", newline="") as f:
            w = csv.DictWriter(f, fieldnames=LINE_FIELDS)
            w.writeheader()
            for title in books_cfg:
                w.writerow({k: rows[title].get(k, "") for k in LINE_FIELDS})
        print(f"book_lines.csv: {added} draft rows added (checked = empty). Edit them in Excel, then run again.")
    return rows


def catalogue(args):
    books = {b["title"]: b for b in load_json(ROOT, "books.json")["books"]}
    cfg = load_json(PP, "pins_config.json")["books"]
    descs = load_json(ROOT, "book_descriptions.json")["books"]
    lines = book_lines(cfg, descs)
    covers = {}
    for p in glob.glob(os.path.join(PP, "covers", "*.webp")):
        covers[unicodedata.normalize("NFC", os.path.splitext(os.path.basename(p))[0]).lower()] = p
    out = []
    for title, b in cfg.items():
        key = unicodedata.normalize("NFC", re.sub(r"[¿?:]", "", title)).strip().lower()
        cp = covers.get(unicodedata.normalize("NFC", title).lower()) or next(
            (v for k, v in covers.items() if re.sub(r"[¿?:]", "", k).strip() == key), None)
        if not cp:
            print(f"  no cover for {title}: skipped")
            continue
        link = books.get(title, {}).get("link", "https://" + SITE)
        out.append(dict(b, title=title, cover=cp, link=link, lang=language(title, b["kind"]), lines=lines[title]))
    return out


# ---------- the 3 templates ----------
def end_card(f, it, t, t0, style, cover_small=None):
    bg, accent, fg = STYLE[style]
    on = bg if style not in ("navidad", "dormir") else "#1F1F1F"
    p = ease((t - t0) / 0.5)
    y = 340
    if cover_small is not None:
        put(f, cover_small, y - 60, p, 60)
        y += cover_small.height - 40
    put(f, text_block("Descúbrelo en", "Medium", 50, W - 160, 1, fg), y, p)
    y += 90
    put(f, pill(SITE, 56, accent, on), y, ease((t - t0 - 0.3) / 0.5))
    y += 130
    put(f, text_block("Enlace en la bio", "Bold", 46, W - 160, 1, fg), y, ease((t - t0 - 0.5) / 0.5))
    y += 80
    put(f, text_block(BRAND, "Bold", 40, W - 160, 1, fg), y, ease((t - t0 - 0.6) / 0.5))


def make_ficha(tpl, it):
    style = "navidad" if it.get("navidad") and "star" in it else it["age"]
    bg, accent, fg = STYLE[style]
    on = bg if style not in ("navidad", "dormir") else "#1F1F1F"
    cover = load_cover(it["cover"])
    beats = {b["show"]: b for b in tpl["beats"]}
    pitch_max = beats["pitch"].get("max_chars", 150)
    lab = pill(LABEL[it["age"]] if style != "navidad" else "IDEA DE REGALO", 32, accent, on)
    big = shadow(fit(cover, 700, 700))
    title = text_block(it["title"], "ExtraBold", 66, W - 160, 2, fg)
    chips = [pill(c, 34, "#FFFFFF" if style not in ("navidad", "dormir") else "#00000055", fg if style not in ("navidad", "dormir") else "#FFFFFF")
             for c in (f"Edad: {it['age_label']}", f"Idioma: {it['lang']}")]
    kind = text_block(cap(it["kind"]), "Medium", 38, W - 200, 2, fg)
    pitch = it["lines"]["pitch"][:pitch_max]
    pitch_l = text_block(pitch, "Bold", 54, W - 160, 4, fg)
    small = shadow(fit(cover, 420, 480), 16)
    end_t = beats["end"]["at"]
    ty = 330 + big.height + 10  # title right under the cover, whatever its shape

    def frame(t):
        f = background(style)
        sparkle(f, style, t)
        a = 1 - ease((t - end_t) / 0.4)
        if a > 0:
            put(f, lab, 240, ease(t / 0.4) * a)
            rise = ease((t - beats["cover"]["at"]) / 0.8)
            zoom = 1 + 0.04 * max(0, t - 1) / end_t
            c = big.resize((int(big.width * zoom), int(big.height * zoom)), Image.BILINEAR)
            put(f, c, 330 - (c.height - big.height) // 2, rise * a, 300)
            put(f, title, ty, ease((t - beats["title"]["at"]) / 0.5) * a, 40)
            fa = ease((t - beats["facts"]["at"]) / 0.4) * a
            x = (W - sum(c.width for c in chips) - 20) // 2
            for c in chips:
                put(f, c, ty + title.height + 20, fa, 20, x)
                x += c.width + 20
            pa = ease((t - beats["pitch"]["at"]) / 0.5) * a
            put(f, kind, ty + title.height + 120, fa * (1 - pa))
            put(f, pitch_l, ty + title.height + 110, pa, 30)
        if t > end_t:
            end_card(f, it, t, end_t, style, small)
        return f
    return frame, tpl["seconds"], style


def make_resena(tpl, it):
    style = "valores" if it.get("value") else it["age"]
    bg, accent, fg = STYLE[style]
    on = bg if style not in ("navidad", "dormir") else "#1F1F1F"
    cover = load_cover(it["cover"])
    head = pill(tpl.get("heading", "Nuestra reseña").upper(), 34, accent, on)
    small = shadow(fit(cover, 380, 430), 16)
    title = text_block(it["title"], "ExtraBold", 50, W - 200, 2, fg)
    beats = [b for b in tpl["beats"] if b["show"] in ("pitch", "story", "format", "when")]
    end_t = next(b["at"] for b in tpl["beats"] if b["show"] == "end")
    paper = "#FFFFFF" if style not in ("navidad", "dormir") else "#2B3A66"
    texts = []
    for b in beats:
        txt = it["lines"][b["show"]]
        if b.get("max_chars"):
            txt = txt[:b["max_chars"]]
        layer = text_block(txt, "Bold" if b["show"] == "pitch" else "Medium", 50, W - 260, 7, fg if paper == "#FFFFFF" or style == "dormir" else fg)
        box = card(W - 160, layer.height + 90, paper)
        box.alpha_composite(layer, ((box.width - layer.width) // 2, 45))
        texts.append((b["at"], box))
    dots = len(texts)

    def frame(t):
        f = background(style)
        sparkle(f, style, t)
        a = 1 - ease((t - end_t) / 0.4)
        if a > 0:
            put(f, head, 230, ease(t / 0.4) * a)
            put(f, small, 300, ease((t - 0.3) / 0.6) * a, 80)
            put(f, title, 300 + small.height - 80, ease((t - 0.5) / 0.5) * a)
            y = 300 + small.height - 80 + title.height + 30
            for i, (at, box) in enumerate(texts):
                nxt = texts[i + 1][0] if i + 1 < len(texts) else end_t
                ba = ease((t - at) / 0.45) * (1 - ease((t - nxt) / 0.3)) * a
                put(f, box, y, ba, 40)
            # progress dots, like paragraphs of the review
            d = ImageDraw.Draw(f)
            x0 = W // 2 - (dots * 34) // 2
            for i, (at, _) in enumerate(texts):
                on_ = t >= at
                d.ellipse((x0 + i * 34, 1500, x0 + i * 34 + 18, 1518), fill=accent if on_ else fg + "44" if fg.startswith("#") and len(fg) == 7 else accent)
        if t > end_t:
            end_card(f, it, t, end_t, style, shadow(fit(cover, 420, 480), 16))
        return f
    return frame, tpl["seconds"], style


def lists(tpl, items):
    """Group our catalogue the many ways pequenolector does (age, value, moment, series)."""
    out = []
    for g in tpl["groups"]:
        kind, _, val = g["key"].partition(":")
        if kind == "age":
            sel = [b for b in items if b["age"] == val and b["lang"] == "Español" or (b["age"] == val and "bilingüe" in b["kind"])]
            style = val
        elif kind == "flag":
            val, _, age = val.partition("+")  # "flag:navidad+bebes" = that flag, that age
            sel = [b for b in items if b.get(val) and (not age or b["age"] == age)]
            style = {"docente": "docentes"}.get(val, val)
        elif kind == "reyes":  # the Christmas books the Navidad list leaves out first, then the rest
            nav = [b for b in items if b.get("navidad")]
            sel = list(reversed(nav))
            style = "navidad"
        elif kind == "label":
            sel = [b for b in items if b["age_label"] in val.split("|")]
            style = sel[0]["age"] if sel else "infantil"
        elif kind == "lang":
            sel = [b for b in items if b["lang"] in val.split("|")]
            style = "infantil"
        elif kind == "has":
            sel = [b for b in items if b.get(val)]
            style = "valores"
        elif kind == "value":
            sel = [b for b in items if b.get("value") in val.split("|")]
            style = "valores"
        elif kind == "kind":
            sel = [b for b in items if val in b["kind"]]
            style = sel[0]["age"] if sel else "infantil"
        elif kind == "star":
            sel = [b for b in items if "star" in b]
            style = "navidad"
        elif kind == "pick":  # 14 Dec, competitor patterns: hand-picked books, each with its own label (topic or "para que...")
            by = {b["title"]: b for b in items}
            sel = [dict(by[t], label=label) if label else by[t] for t, label in g["books"] if t in by]
            style = g.get("style", "valores")
        else:
            if val == "fábulas":
                sel = [b for b in items if "fábula" in b["kind"]]
            else:
                sel = [b for b in items if b["title"].startswith(val)]
            style = sel[0]["age"] if sel else "infantil"
        if kind not in ("reyes", "pick"):
            sel = sorted(sel, key=lambda b: (b.get("star", 99), items.index(b)))
        sel = sel[: tpl["max_books"]]
        if len(sel) < tpl["min_books"]:
            continue
        if any({b["title"] for b in sel} == {b["title"] for b in x["books"]} for x in out):
            continue  # same books as a list we already have: not a new list
        out.append({"id": slug(g["title"].format(n=len(sel))), "title": g["title"].format(n=len(sel)),
                    "books": sel, "style": style, "key": g["key"], **({"cta": g.get("cta") or comment_cta(kind, style, tpl)} if g.get("cta") or comment_cta(kind, style, tpl) else {}), **({"rank": True} if g.get("rank") else {}), **({"layout": g["layout"]} if g.get("layout") else {})})
    return out


CTA_WORD = {"bebes": "BEBÉ", "infantil": "CUENTOS", "primaria": "LECTOR", "valores": "VALORES", "navidad": "NAVIDAD",
            "docentes": "AULA", "dormir": "DORMIR"}


def comment_cta(kind, style, tpl):
    """Competitor pattern 6 (14 Dec): 'Comenta PALABRA y te mandamos los enlaces' gets ~10x more comments.
    On for every list when the lista template says comment_cta (someone must then answer the comments with the links)."""
    if not tpl.get("comment_cta"):
        return ""
    word = "REYES" if kind == "reyes" else CTA_WORD.get(style, "LISTA")
    return f"Comenta {word} y te mandamos los enlaces"


SAFE_TOP, SAFE_BOTTOM = 190, 1500  # Instagram reels: what is above / below is covered by its header, caption and buttons


def cover_box(lst):
    """16 Dec: the size of the cover box for a list (a 29 cm book fills it; smaller books get their share): as big as
    700 px, but small enough that the tallest card of the list (number, white box, covers, title, size, age) still
    ends above SAFE_BOTTOM."""
    other = 0
    for b in lst["books"]:
        h = pill("1 de 8", 44, "#000", "#fff").height + 16 + benefit_box(benefit(b)).height + 4 - 20
        h += text_block(b["title"], "ExtraBold", 56, W - 160, 2, "#000").height
        if size_label(b["title"]):
            h += text_block(size_label(b["title"]), "Bold", 36, W - 160, 1, "#000").height - 4
        h += 12 + pill("Edad recomendada: 0-2 años", 40, "#000", "#fff").height
        other = max(other, h)
    tallest = max((max(size_cm(b["title"]) or (21.75,)) for b in lst["books"]), default=MAX_CM) / MAX_CM
    room = SAFE_BOTTOM - SAFE_TOP - other - 120 - 6  # 120 = the shadow margin above and below the cover
    return int(max(300, min(700, room / max(tallest, 0.3))))


def safe_zone_problems():
    """Book cards of the list reels whose box + cover + title + age would not fit above SAFE_BOTTOM (used by the self-test)."""
    tpl = load_json(HERE, "templates", "lista.json")
    items = catalogue(argparse.Namespace(only=None, star=False, book_row=None, template=None))
    out, seen = [], set()
    for lst in lists(tpl, items):
        if lst.get("layout") == "flatlay":
            continue
        # 16 Dec: the covers stand in one slot as tall as the list's biggest book (real sizes), then title, size, age
        box = cover_box(lst)
        slot = max(shadow(real_fit(load_cover(b["cover"]), b["title"], box, box)).height for b in lst["books"])
        for b in lst["books"]:
            key = (lst["id"], b["title"], benefit(b))
            if key in seen:
                continue
            seen.add(key)
            y = SAFE_TOP + pill("1 de 8", 44, "#000", "#fff").height + 16 + benefit_box(benefit(b)).height + 4
            y += slot - 20
            y += text_block(b["title"], "ExtraBold", 56, W - 160, 2, "#000").height
            if size_label(b["title"]):
                y += text_block(size_label(b["title"]), "Bold", 36, W - 160, 1, "#000").height - 4
            y += 12 + pill("Edad recomendada: 0-2 años", 40, "#000", "#fff").height
            if y > SAFE_BOTTOM:
                out.append(f"{lst['title']}: {b['title']} ({y} px)")
        if lst.get("layout") != "flatlay" and not lst.get("cta"):  # 15 Dec: the end card too (list, site, save button, link line)
            y = 420 + text_block(lst["title"], "ExtraBold", 64, W - 160, 3, "#000").height + 24
            y += sum(text_block(f"{i + 1}. {b['title'].split(':')[0]}", "Bold", 42, W - 200, 1, "#000").height + 8 for i, b in enumerate(lst["books"]))
            y += 30 + 104 + pill("Guárdala para luego", 46, "#FFF", "#000").height + 8 + text_block("Todos los libros: enlace en la bio", "Bold", 38, W - 160, 1, "#000").height
            if y > SAFE_BOTTOM:
                out.append(f"{lst['title']}: end card ({y} px)")
    return out

def benefit(b):
    """What the child gets from the book, short: the first sentence of the team's pitch
    (e.g. 'Alto contraste para sus primeros ojos'); if that one tells the plot (long), the first one of the format line."""
    if b.get("label"):  # a list can give each book its own label (e.g. the topic, in "Cómo hablar con tu hijo sobre...")
        return b["label"]
    first = lambda x: re.split(r"(?<=[.!?])\s", (x or "").strip())[0].rstrip(".")
    text = first(b["lines"]["pitch"])
    if len(text) > 60 and b["lines"].get("format"):
        text = first(b["lines"]["format"])
    if len(text) > 70:
        text = text[:70].rsplit(" ", 1)[0].rstrip(",;:") + "…"
    return text


def benefit_box(text):
    t = text_block(text.upper(), "Bold", 46, W - 260, 3, "#1F1F1F")
    box = card(t.width + 60, t.height + 40, "#FFFFFF", 18)
    box.alpha_composite(t, (30, 22))
    return box


def make_lista(tpl, lst):
    style = lst["style"]
    bg, accent, fg = STYLE[style]
    on = bg if style not in ("navidad", "dormir") else "#1F1F1F"
    intro, per, endd = tpl["intro_seconds"], tpl["seconds_per_book"], tpl["end_seconds"]
    n = len(lst["books"])
    total = intro + per * n + endd
    # 15 Dec: big title, the cover picture is read on the profile grid at a third of the phone width
    title = text_block(lst["title"], "ExtraBold", 132, W - 120, 4, fg)
    sub = pill("UNA LISTA DE " + BRAND.upper(), 28, accent, on)
    count = text_block(f"{n} libros, uno a uno", "Bold", 44, W - 160, 1, fg)  # what follows, like their list heading
    # one card per book, the parts of a pequenolector list card in their order: cover, title, facts, one-line pitch
    # one card per book, in the layout of the list reels that do best on Instagram (14 Dec, competitors.json):
    # a white box on top with what the child gets from the book, the cover, its title, the recommended age at the bottom
    box = cover_box(lst)
    covers = [shadow(real_fit(load_cover(b["cover"]), b["title"], box, box)) for b in lst["books"]]
    slot = max(c.height for c in covers)  # 16 Dec: every cover stands on the same line, so the sizes compare
    sizes = [text_block(size_label(b["title"]), "Bold", 36, W - 160, 1, fg) if size_label(b["title"]) else None for b in lst["books"]]
    names = [text_block(b["title"], "ExtraBold", 56, W - 160, 2, fg) for b in lst["books"]]
    gains = [benefit_box(benefit(b)) for b in lst["books"]]
    ages = [pill(f"Edad recomendada: {b['age_label']}", 40, accent, on) for b in lst["books"]]
    if lst.get("rank"):  # competitor type "ranking": 1º, 2º, 3º with gold, silver and bronze, then the rest
        medal = ["#E8B730", "#B9C0C8", "#C98A4B"]
        nums = [pill(f"{i + 1}º", 52, medal[i] if i < 3 else accent, "#1F1F1F" if i < 3 else on) for i in range(n)]
    else:
        nums = [pill(f"{i + 1} de {n}", 44, accent, on) for i in range(n)]
    strip = Image.new("RGBA", (W, 260), (0, 0, 0, 0))
    x = 60
    for b in lst["books"]:
        c = shadow(real_fit(load_cover(b["cover"]), b["title"], 150, 200), 8, (4, 8))
        strip.alpha_composite(c, (x - 24, 256 - c.height))  # real sizes, standing on one line
        x += (W - 120) // n
    flat = lst.get("layout") == "flatlay"
    if flat:  # competitor type "hands-only stack or flat lay": covers laid on a table, the pile grows book by book
        dark = "#1F1F1F"
        title = boxed(text_block(lst["title"], "ExtraBold", 120, W - 220, 4, dark))
        count = boxed(text_block(f"{n} libros, uno a uno", "Bold", 44, W - 300, 1, dark))
        names = [boxed(text_block(b["title"], "ExtraBold", 52, W - 260, 2, dark)) for b in lst["books"]]
        sizes = [boxed(text_block(size_label(b["title"]), "Bold", 36, W - 300, 1, dark)) if size_label(b["title"]) else None
                 for b in lst["books"]]
        rnd = random.Random(lst["id"])
        tilt = [rnd.uniform(-4, 4) for _ in range(n)]
        covers = [shadow(real_fit(load_cover(b["cover"]), b["title"], 640, 680).rotate(tilt[i], expand=True, resample=Image.BICUBIC), 24, (14, 26), 140)
                  for i, b in enumerate(lst["books"])]
        pile = [shadow(real_fit(load_cover(b["cover"]), b["title"], 230, 260).rotate(rnd.uniform(-12, 12), expand=True, resample=Image.BICUBIC), 10, (6, 10), 120)
                for b in lst["books"]]
        spots = [(60 + (i % 4) * 240 + rnd.randint(-20, 20), 1650 + (i // 4) * 60 + rnd.randint(-15, 15)) for i in range(n)]
    end_t = intro + per * n
    save_pill = pill("Guárdala para luego", 46, "#FFFFFF", "#1F1F1F")
    link_line = text_block("Todos los libros: enlace en la bio", "Bold", 38, W - 160, 1, fg)
    end_title = text_block(lst["title"], "ExtraBold", 64, W - 160, 3, fg)
    if flat:
        end_title = boxed(text_block(lst["title"], "ExtraBold", 64, W - 220, 3, "#1F1F1F"))
    rows_ = [text_block(f"{i + 1}. {b['title'].split(':')[0]}", "Bold", 42, W - 260 if flat else W - 200, 1, "#1F1F1F" if flat else fg)
             for i, b in enumerate(lst["books"])]
    end_list = Image.new("RGBA", (W, sum(r.height + 8 for r in rows_)), (0, 0, 0, 0))
    yy = 0
    for r in rows_:
        end_list.alpha_composite(r, ((W - r.width) // 2, yy))
        yy += r.height + 8

    def frame(t):
        if flat:
            f = wood()
            done = min(n, max(0, int((t - intro) // per)))
            for i in range(done):  # books already shown lie on the table at the bottom
                f.alpha_composite(pile[i], spots[i])
        else:
            f = background(style)
            sparkle(f, style, t)
        if t < intro + 0.3:
            a = 1 - ease((t - intro) / 0.3)
            # 15 Dec: the whole title card is there from the first frame (no fade-in): the first second decides the swipe
            put(f, sub, 330, a)
            put(f, title, max(420, 420 + (660 - title.height) // 2), a)
            put(f, strip, 1110, a)
            put(f, count, 1410, a)
        for i in range(n):
            t0 = intro + per * i
            if t0 - 0.2 <= t < t0 + per + 0.2:
                a = ease((t - t0) / 0.3) * (1 - ease((t - t0 - per + 0.15) / 0.3))
                # inside Instagram's safe zone (15 Dec): its header covers the top ~180 px, the caption and buttons the
                # bottom ~420 px and the right edge, so everything that must be read sits between SAFE_TOP and SAFE_BOTTOM
                put(f, nums[i], SAFE_TOP, a)
                y = SAFE_TOP + nums[i].height + 16
                put(f, gains[i], y, a, 20)
                y += gains[i].height + 4
                cs = slot if not flat else covers[i].height
                put(f, covers[i], y + cs - covers[i].height, ease((t - t0 - 0.15) / 0.3) * a, 80)
                y += cs - 20
                put(f, names[i], y, ease((t - t0 - 0.3) / 0.4) * a, 30)
                y += names[i].height
                if sizes[i] is not None:  # the real size, as the shop gives it
                    put(f, sizes[i], y - 4, ease((t - t0 - 0.4) / 0.4) * a, 15)
                    y += sizes[i].height - 4
                put(f, ages[i], min(y + 12, SAFE_BOTTOM - ages[i].height), ease((t - t0 - 0.5) / 0.4) * a, 15)
        if t > end_t and flat:
            p = ease((t - end_t) / 0.5)
            put(f, end_title, 300, p)
            y = 300 + end_title.height + 30
            put(f, boxed(end_list.crop(end_list.getbbox()), 40), y, ease((t - end_t - 0.2) / 0.5))
            y += end_list.height + 60
            put(f, pill(SITE, 52, accent, on), y, ease((t - end_t - 0.5) / 0.5))
            put(f, boxed(text_block(lst.get("cta") or "Enlace en la bio · Guárdala para luego", "Bold", 40, W - 260, 2, "#1F1F1F")),
                y + 110, ease((t - end_t - 0.7) / 0.5))
        elif t > end_t:
            # the whole list at a glance, as on their list page: the list name, then every book in it
            p = ease((t - end_t) / 0.5)
            put(f, strip, SAFE_TOP, p)  # 15 Dec: below Instagram's header (it was at 150, the covers' tops were hidden)
            put(f, end_title, 420, p)
            y = 420 + end_title.height + 24
            put(f, end_list, y, ease((t - end_t - 0.2) / 0.5))
            y += end_list.height + 30
            put(f, pill(SITE, 52, accent, on), y, ease((t - end_t - 0.5) / 0.5))
            if lst.get("cta"):
                put(f, text_block(lst["cta"], "Bold", 40, W - 160, 2, fg), y + 110, ease((t - end_t - 0.7) / 0.5))
            else:  # 15 Dec: "save it" is the ask that list reels live on, so it gets its own white button, the link line under it
                put(f, save_pill, y + 104, ease((t - end_t - 0.7) / 0.5))
                put(f, link_line, y + 104 + save_pill.height + 8, ease((t - end_t - 0.9) / 0.5))
        return f
    # the cover picture is the list's title card, not book 1 (15 Dec): it is what the profile grid shows, and the grid
    # crops reels to 3:4 (y 240-1680), which the title, the covers strip and the count all sit inside
    frame.cover_t = intro - 0.3
    return frame, round(total, 1), style


# ---------- suggested dates: one reel a day, at a time that doesn't clash with the Instagram plan (20:00) ----------
def plan(rows, meta, start, days, slot, taken=()):
    """Lists first (boss, 11 Dec: "show LISTs with books"): the Christmas and ★ lists until 23 Dec, then every other list,
    one a day; book cards and reviews only after the lists run out. The rest stay in reserve (no date)."""
    from datetime import date, timedelta
    xmas_end = date(start.year if start.month == 12 else start.year - 1, 12, 23)
    by_id = {r["id"]: r for r in rows}
    m = lambda rid: meta.get(rid, {})
    is_xmas = lambda rid: str(m(rid).get("list", "")).startswith("flag:navidad")
    # 18 Dec: the Christmas lists before the ★ list, so when few days are left before Christmas they still go out
    first = sorted((rid for rid in by_id if m(rid).get("list") == "star:" or is_xmas(rid)), key=lambda rid: not is_xmas(rid))
    reyes_from = date(xmas_end.year, 12, 27)  # the Reyes list goes out between Christmas and 6 January
    reyes_end = date(xmas_end.year + 1, 1, 5)
    # 18 Dec: a holiday list never gets a date after its holiday (it used to land in January when dates moved): it waits
    # in reserve for next year instead
    off = lambda x, d: (is_xmas(x) and d > xmas_end) or (m(x).get("list") == "reyes:" and not reyes_from <= d <= reyes_end)
    rest = {k: [rid for rid in by_id if m(rid).get("kind") == k and rid not in first] for k in ("lista", "resena", "ficha")}
    # the lists built on the competitor patterns (pick:) go first after Christmas: they are the ones that do best
    rest["lista"].sort(key=lambda rid: not str(m(rid).get("list", "")).startswith("pick:"))
    order, used = [], set()
    d = start
    for i in range(days):
        while d.isoformat() in taken:  # a day that already has a posted reel
            d += timedelta(days=1)
        pool = first if d <= xmas_end else None
        pick = None
        if pool:
            pick = next((x for x in pool if x not in used), None)
        if pick is None and d >= reyes_from:  # 15 Dec: the Reyes list goes out on the first free day from 27 December, not
            # whenever its turn comes (it had drifted to 6 January 17:30, after the gifts are given)
            pick = next((x for x in by_id if m(x).get("list") == "reyes:" and x not in used and not off(x, d)), None)
        if pick is None:
            k = "lista" if any(x not in used and not off(x, d) for x in rest["lista"]) else ("resena", "ficha")[i % 2]
            cands = [x for x in rest[k] + rest["resena"] + rest["ficha"] + rest["lista"] + first if x not in used and not off(x, d)]
            last = by_id[order[-1][0]]["books"] if order else ""
            pick = next((x for x in cands if by_id[x]["books"] != last), cands[0] if cands else None)  # not the same book 2 days running
        if pick is None:
            break
        used.add(pick)
        order.append((pick, d))
        d += timedelta(days=1)
    for r in rows:
        r["date"] = ""
    for rid, day in order:
        by_id[rid]["date"] = f"{day.isoformat()} {slot}"
    dated = sorted([r for r in rows if r["date"]], key=lambda r: r["date"])
    return dated + [r for r in rows if not r["date"]]


# ---------- output ----------
def ffmpeg():
    exe = shutil.which("ffmpeg")
    if exe:
        return exe
    try:
        import imageio_ffmpeg
        return imageio_ffmpeg.get_ffmpeg_exe()
    except ImportError:
        raise SystemExit("No ffmpeg. Run: python -m pip install imageio-ffmpeg")


def render(frame, seconds, mp4, jpg, stills):
    thumb_t = getattr(frame, "cover_t", None) or min(3.6, seconds / 2)
    if stills:
        frame(thumb_t).convert("RGB").save(jpg, "JPEG", quality=88)
        return
    proc = subprocess.Popen([ffmpeg(), "-y", "-loglevel", "error", "-f", "rawvideo", "-pix_fmt", "rgb24",
                             "-s", f"{W}x{H}", "-r", str(FPS), "-i", "-", "-f", "lavfi", "-i", "anullsrc=r=44100:cl=stereo",
                             "-shortest", "-c:v", "libx264", "-preset", "medium", "-crf", "22", "-pix_fmt", "yuv420p",
                             "-c:a", "aac", "-b:a", "96k", "-movflags", "+faststart", mp4], stdin=subprocess.PIPE)
    for i in range(int(seconds * FPS)):
        t = i / FPS
        rgb = frame(t).convert("RGB")
        if abs(t - thumb_t) < 0.5 / FPS:
            rgb.save(jpg, "JPEG", quality=88)
        proc.stdin.write(rgb.tobytes())
    proc.stdin.close()
    if proc.wait() != 0:
        raise SystemExit(f"ffmpeg failed on {mp4}")


def caption(kind, it=None, lst=None):
    if kind == "lista":
        groups = {"dormir": "dormir", "navidad": "navidad", "docentes": "docentes", "valores": "valores"}
        tags = ["#cuentosconvalores"] + HASHTAGS[groups.get(lst["style"], lst["style"])][:4]
        # competitor pattern: "label: book (age)" when the books have labels, then "comment a word" if the list has one
        body = "\n".join(f"{i + 1}. " + (f"{b['label']}: " if b.get("label") else "") + f"{b['title']} ({b['age_label']})"
                         for i, b in enumerate(lst["books"]))
        cta = f"💬 {lst['cta']}.\n" if lst.get("cta") else ""
        return f"{lst['title']} 📚\n\n{body}\n\n{cta}📌 Guarda esta lista para tu próxima compra de libros.\n👉 Todos en {SITE} (enlace en la bio).\n\n" + " ".join(tags)
    group = "navidad" if it.get("navidad") and "star" in it else ("valores" if kind == "resena" and it.get("value") else it["age"])
    tags = ["#cuentosconvalores"] + HASHTAGS[group][:4]
    L = it["lines"]
    if kind == "ficha":
        body = f"{L['pitch']}\n\n📖 {it['title']} · {it['age_label']} · {it['lang']}"
    else:
        body = f"Nuestra reseña de «{it['title']}» 📖\n\n{L['story']}\n\n{L['when']}"
    return f"{body}\n\n📌 Guárdalo para tu próxima compra de libros.\n👉 {SITE} (enlace en la bio).\n\n" + " ".join(tags)


def with_utm(link, rid):
    return link + ("&" if "?" in link else "?") + UTM.format(id=rid)


def metricool(rows, base):
    """The dated reels in Metricool's scheduling format (same as instagram-publisher's metricool.json)."""
    mc = []
    for r in rows:
        if not r["date"] or not r["video"]:
            continue
        when = r["date"].replace(" ", "T") + ":00"
        info = {"autoPublish": True, "draft": False, "providers": [{"network": "instagram"}],
                "media": [f"{base}/{r['video']}"], "text": r["caption"],
                "publicationDate": {"dateTime": when, "timezone": "Europe/Madrid"},
                "instagramData": {"type": "REEL", "showReelOnFeed": True}, "videoThumbnailUrl": f"{base}/{r['cover']}",
                "firstCommentText": "", "shortener": False, "smartLinkData": {"ids": []}, "descendants": [], "mediaAltText": []}
        mc.append({"id": r["id"], "date": when, "type": "REEL", "book": r["books"], "info": info})
    with open(os.path.join(OUT, "metricool.json"), "w", encoding="utf-8") as f:
        json.dump(mc, f, ensure_ascii=False, indent=1)
    return mc


def copy_online(rows):
    """Copies the dated reels (video + cover) to reels/ at the top of the repo, the folder that goes online with git push."""
    dest = os.path.join(ROOT, "reels")
    n = 0
    for r in rows:
        if r["date"] and r["video"]:
            for rel in (r["video"], r["cover"]):
                os.makedirs(os.path.join(dest, os.path.dirname(rel)), exist_ok=True)
                shutil.copy2(os.path.join(OUT, rel), os.path.join(dest, rel))
                n += 1
    return n


def size_span(titles):
    """'16-25 cm': the smallest and biggest book of a list (longest side, as drawn), or '' if no sizes are known."""
    cms = [max(size_cm(x)) for x in titles if size_cm(x)]
    if not cms:
        return ""
    lo, hi = min(cms), max(cms)
    return (f"{lo:g} cm" if lo == hi else f"{lo:g}-{hi:g} cm").replace(".", ",")


def lists_calendar(rows):
    """lists.csv: one row per dated book list (date, list, how many books, the books, their real sizes), for Excel or the boss."""
    with open(os.path.join(OUT, "lists.csv"), "w", encoding="utf-8-sig", newline="") as f:
        w = csv.writer(f)
        w.writerow(["date", "time", "list", "books", "titles", "video", "sizes", "smallest_to_biggest"])
        for r in rows:
            if r["template"] == "lista":
                t = r["books"].split(" | ")
                # 17 Dec: each book's real size (as drawn in the reel) and the range, e.g. "16-29 cm"
                span = size_span(t)
                sizes = " · ".join(f"{x} ({size_label(x) or '?'})" for x in t)
                w.writerow([r["date"][:10], r["date"][11:16], r["title"], len(t), " · ".join(t), r["video"], sizes, span])


def preview(rows, stills):
    cards = []
    for r in rows:
        media = (f'<img src="{html.escape(r["cover"])}" loading="lazy">' if stills else
                 f'<video src="{html.escape(r["video"])}" poster="{html.escape(r["cover"])}" controls preload="none"></video>')
        span = size_span(r["books"].split(" | ")) if r["template"] == "lista" else ""  # 17 Dec: real sizes, smallest to biggest
        cards.append(f'<div class="c"><b>{html.escape(r["template"])}</b> · {html.escape(r["title"])} · {r["seconds"]} s'
                     + (f'<div class="sz">Real sizes: {html.escape(span)}</div>' if span else "") +
                     f'<div class="ph">{media}<i class="ig"></i></div><pre>{html.escape(r["caption"])}</pre></div>')
    # 15 Dec: the profile grid after the next 12 dated reels go out, newest top left, each cover cut to 3:4 like Instagram does
    nxt = sorted((r for r in rows if r.get("date")), key=lambda r: r["date"])[:12][::-1]
    tiles = "".join(f'<div class="t" title="{html.escape(r["date"] + " · " + r["title"])}"><img src="{html.escape(r["cover"])}" loading="lazy">'
                    f'<span>{html.escape(r["date"][5:10])}</span></div>' for r in nxt)
    grid = (f'<h2>Profile grid after the next {len(nxt)} reels</h2><p>How the Instagram profile will look: newest top left, '
            'each cover cut to 3:4 like Instagram does.</p><div class="pg">' + tiles + '</div><h2>All reels</h2>') if nxt else ""
    # 17 Dec: every book at its real size, smallest to biggest (the boss's point: Barquito 16 cm vs El ave rara 28 cm)
    shelf = ""
    try:
        books = catalogue(argparse.Namespace(only=None, star=False, book_row=None, template=None))
        books = sorted((b for b in books if size_cm(b["title"]) and b.get("cover")), key=lambda b: (max(size_cm(b["title"])), b["title"]))
        def rel(p):
            return os.path.relpath(p, OUT).replace(os.sep, "/")

        def trimmed(b):
            """A copy of the cover without the plain white or black border some shop pictures have (output/sizes/)."""
            dst = os.path.join(OUT, "sizes", slug(b["title"]) + ".jpg")
            if not os.path.exists(dst) or os.path.getmtime(dst) < os.path.getmtime(b["cover"]):
                rgba = load_cover(b["cover"]).convert("RGBA")
                c = Image.new("RGB", rgba.size, (255, 255, 255))
                c.paste(rgba, mask=rgba.split()[-1])
                corner = c.getpixel((2, 2))
                diff = ImageChops.difference(c, Image.new("RGB", c.size, corner)).convert("L").point(lambda v: 255 if v > 28 else 0)
                bb = diff.getbbox()
                if bb and (bb[2] - bb[0]) * (bb[3] - bb[1]) > 0.4 * c.width * c.height:  # never cut into the cover itself
                    c = c.crop(bb)
                os.makedirs(os.path.dirname(dst), exist_ok=True)
                c.thumbnail((400, 400))
                c.save(dst, quality=88)
            return rel(dst)
        shelf = ('<h2>Book sizes</h2><p>Every book at its real size compared with the others, smallest to biggest '
                 '(longest side; from Dimensiones on cuentosconvalor.es). This is how the reels draw them.</p><div class="sh">' +
                 "".join(f'<div class="bk" title="{html.escape(b["title"])}"><div class="bx" style="width:{max(size_cm(b["title"])) * 8:.0f}px;'
                         f'height:{max(size_cm(b["title"])) * 8:.0f}px"><img src="{html.escape(trimmed(b))}" loading="lazy"></div>'
                         f'<small>{html.escape(b["title"][:28])}<br>{html.escape(size_label(b["title"]))}</small></div>' for b in books) + "</div>")
    except Exception as e:  # the preview must never fail because of this section
        print(f"(book sizes section skipped: {e})")
    page = ("<!doctype html><meta charset=utf-8><title>Reels factory preview</title><style>"
            "body{font:14px system-ui;margin:20px;background:#f6f6f6}.g{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px}"
            ".c{background:#fff;padding:10px;border-radius:10px}img,video{width:100%;border-radius:6px;margin:6px 0}"
            "pre{white-space:pre-wrap;font:12px system-ui;color:#444}.sz{color:#2f6b4f;font-size:12px;margin-top:3px}"
            # 15 Dec: what Instagram covers on a reel (header on top, caption + buttons at the bottom and right), see SAFE_TOP/SAFE_BOTTOM
            ".ph{position:relative}.ig{display:none;position:absolute;left:0;right:0;top:6px;bottom:6px;pointer-events:none;border-radius:6px;"
            f"background:linear-gradient(#ff000055 0 {SAFE_TOP / H * 100:.1f}%,transparent 0 {SAFE_BOTTOM / H * 100:.1f}%,#ff000055 0),"
            "linear-gradient(90deg,transparent 0 88%,#ff000033 0) bottom/100% 45% no-repeat}"  # like, comment, share buttons
            ".pg{display:grid;grid-template-columns:repeat(3,1fr);gap:3px;max-width:420px;margin-bottom:24px}"
            ".t{position:relative;aspect-ratio:3/4;overflow:hidden;background:#ddd}.t img{width:100%;height:100%;object-fit:cover;margin:0;border-radius:0}"
            ".t span{position:absolute;left:4px;bottom:4px;background:#000a;color:#fff;font-size:11px;padding:1px 5px;border-radius:4px}"
            ".sh{display:flex;flex-wrap:wrap;align-items:flex-end;gap:14px;background:#fff;padding:14px;border-radius:10px;margin-bottom:24px}"
            ".bk{text-align:center;width:min-content}.bx{display:flex;align-items:flex-end;justify-content:center}"
            ".bx img{max-width:100%;max-height:100%;width:auto;margin:0;border-radius:3px}.bk small{display:block;font-size:10px;color:#555;min-width:90px}"
            "body.safe .ig{display:block}label{background:#fff;padding:6px 10px;border-radius:8px;cursor:pointer}</style>"
            f"<h1>Reels factory: {len(rows)} reels</h1><p>Made {datetime.now():%Y-%m-%d %H:%M} from the pequenolector.es templates. "
            "Nothing here is published.</p><p><label><input type=checkbox onchange=\"document.body.classList.toggle('safe',this.checked)\"> "
            "Show what Instagram covers (red: its header, caption and buttons; keep text out of it)</label></p>"
            + shelf + grid + "<div class=g>" + "".join(cards) + "</div>")
    with open(os.path.join(OUT, "preview.html"), "w", encoding="utf-8") as f:
        f.write(page)


def _make_one(job):
    """Makes one reel (video + cover, or only the cover with --stills); a top-level function so several can run at once."""
    tpl, kind, rid, it, lst, stills = job
    mp4 = os.path.join(OUT, kind, rid + ".mp4")
    jpg = os.path.join(OUT, kind, rid + ".jpg")
    make = {"ficha": lambda: make_ficha(tpl, it), "resena": lambda: make_resena(tpl, it), "lista": lambda: make_lista(tpl, lst)}[kind]
    frame, secs, _ = make()
    render(frame, secs, mp4, jpg, stills)
    return secs


def main():
    ap = argparse.ArgumentParser(description="Make reels from the templates and our catalogue.")
    ap.add_argument("--template", choices=["ficha", "resena", "lista"], help="only this kind of reel")
    ap.add_argument("--only", help="only books whose name contains this (no accents needed)")
    ap.add_argument("--book-row", type=int, help="only the book on this row of book_lines.csv (1 = first book); used by the dashboard")
    ap.add_argument("--star", action="store_true", help="only the 4 lead books (and the lists)")
    ap.add_argument("--stills", action="store_true", help="one picture per reel instead of the video (fast)")
    ap.add_argument("--start", help="first suggested date, YYYY-MM-DD (default tomorrow)")
    ap.add_argument("--days", type=int, default=28, help="how many days get a reel (default 28; the rest stay in reserve)")
    ap.add_argument("--media-base", default=MEDIA_BASE, help="where the reels/ folder is online (for metricool.json)")
    ap.add_argument("--copy-online", action="store_true", help="copy the dated reels to reels/ in the repo, ready to push")
    ap.add_argument("--workers", type=int, default=0, help="how many reels to make at once (default: one per core, up to 4; 1 = one by one)")
    ap.add_argument("--redate", action="store_true", help="only give the reels already made new dates from --start (seconds, nothing is drawn)")
    ap.add_argument("--time", default="17:30", help="time of day, Madrid (default 17:30; the Instagram plan uses 20:00)")
    args = ap.parse_args()

    tpls = {}
    for p in glob.glob(os.path.join(HERE, "templates", "*.json")):
        t = load_json(p)
        tpls[t["id"]] = t
    if not tpls:
        raise SystemExit("No templates yet. Run first: python reels-factory\\harness.py")
    items = catalogue(args)
    note_missing_sizes(b["title"] for b in items)  # 17 Dec: said at the start of every run, not only in the self-test
    items_one = []
    if args.book_row:
        with open(LINES, encoding="utf-8-sig", newline="") as f:
            names = [r["book"] for r in csv.DictReader(f)]
        if not 1 <= args.book_row <= len(names):
            raise SystemExit(f"--book-row {args.book_row}: book_lines.csv has {len(names)} books")
        items_one = [b for b in items if b["title"] == names[args.book_row - 1]]
    sel = items_one if args.book_row else [b for b in items if (not args.only or slug(args.only) in slug(b["title"])) and (not args.star or "star" in b)]

    # what the planner needs to know about every possible reel (cheap: nothing is drawn)
    meta = {}
    for it in items:
        for k in ("ficha", "resena"):
            meta[f"{slug(it['title'])}-{k}"] = {"kind": k, "star": it.get("star"), "navidad": bool(it.get("navidad"))}
    if "lista" in tpls:
        for lst in lists(tpls["lista"], items):
            meta[f"lista-{lst['id']}"] = {"kind": "lista", "list": lst["key"]}

    jobs = []
    for kind in (() if args.redate else ("ficha", "resena")):
        if kind in tpls and args.template in (None, kind):
            for it in sel:
                jobs.append((kind, f"{slug(it['title'])}-{kind}", it, None))
    if "lista" in tpls and args.template in (None, "lista") and not args.only and not args.book_row and not args.redate:
        for lst in lists(tpls["lista"], items):
            jobs.append(("lista", f"lista-{lst['id']}", None, lst))

    rows = []
    for kind in {j[0] for j in jobs}:
        os.makedirs(os.path.join(OUT, kind), exist_ok=True)
    # 15 Dec: several reels at once, one per processor core (drawing the frames is the slow part); --workers 1 = one by one
    workers = args.workers or max(1, min(4, (os.cpu_count() or 2) - 1))
    work = [(tpls[kind], kind, rid, it, lst, args.stills) for kind, rid, it, lst in jobs]
    if workers > 1 and len(work) > 1:
        from concurrent.futures import ProcessPoolExecutor
        with ProcessPoolExecutor(workers) as pool:
            results = pool.map(_make_one, work, chunksize=1)
            secs_all = []
            for n, ((kind, rid, _, _), secs) in enumerate(zip(jobs, results), 1):
                print(f"[{n}/{len(jobs)}] {kind:7} {rid}", flush=True)  # the dashboard reads "[n/N]" for its progress bar
                secs_all.append(secs)
    else:
        secs_all = []
        for n, w in enumerate(work, 1):
            print(f"[{n}/{len(jobs)}] {w[1]:7} {w[2]}", flush=True)
            secs_all.append(_make_one(w))
    for (kind, rid, it, lst), secs in zip(jobs, secs_all):
        link = lst and CATALOGUE or it["link"]  # a list goes to the whole illustrated-books catalogue
        rows.append({
            "date": "", "id": rid, "template": kind, "title": lst["title"] if lst else it["title"],
            "books": " | ".join(b["title"] for b in lst["books"]) if lst else it["title"],
            "star": "★" if (it and "star" in it) or (lst and any("star" in b for b in lst["books"])) else "",
            "seconds": secs, "video": "" if args.stills else f"{kind}/{rid}.mp4", "cover": f"{kind}/{rid}.jpg",
            "caption": caption(kind, it, lst), "link": with_utm(link, rid),
            "lines_checked": "" if lst else it["lines"].get("checked", ""),
        })
    # a partial run (--template, --only, --star) updates its own rows and keeps the others
    old = os.path.join(OUT, "reels.csv")
    if args.redate:
        if not os.path.exists(old):
            raise SystemExit("No reels yet: make them first (python reels-factory\\factory.py)")
        with open(old, encoding="utf-8-sig", newline="") as f:
            rows = list(csv.DictReader(f))
        args.stills = not any(r["video"] for r in rows)
    elif (args.template or args.only or args.star or args.book_row) and os.path.exists(old):
        with open(old, encoding="utf-8-sig", newline="") as f:
            redone = args.template if args.template == "lista" else None  # every list was remade: drop lists that no longer exist
            kept = [r for r in csv.DictReader(f) if r["id"] not in {x["id"] for x in rows} and r["template"] != redone
                    and os.path.exists(os.path.join(OUT, r["cover"]))]
        rows = kept + rows
    start = datetime.strptime(args.start, "%Y-%m-%d").date() if args.start else (datetime.now() + timedelta(days=1)).date()
    # reels the team marked as posted (dashboard ✔ Posted) keep their date; the others are planned around them
    posted = load_json(OUT, "posted.json") if os.path.exists(os.path.join(OUT, "posted.json")) else {}
    done = [r for r in rows if r["id"] in posted and r.get("date")]
    todo = [r for r in rows if r not in done]
    rows = sorted(done, key=lambda r: r["date"]) + plan(todo, meta, start, args.days - len([r for r in done if r["date"][:10] >= start.isoformat()]), args.time,
                                                       taken={r["date"][:10] for r in done})
    with open(os.path.join(OUT, "reels.csv"), "w", encoding="utf-8-sig", newline="") as f:
        w = csv.DictWriter(f, fieldnames=list(rows[0].keys()) if rows else ["id"])
        w.writeheader()
        w.writerows(rows)
    preview(rows, args.stills)
    lists_calendar(rows)
    mc = metricool([r for r in rows if r["id"] not in posted], args.media_base.rstrip("/"))  # posted ones are out already
    if args.copy_online:
        print(f"Copied {copy_online(rows)} files of the {len(mc)} dated reels to reels/ (push it, then Metricool can fetch them)")
    print(f"metricool.json: {len(mc)} dated reels.")
    print(f"Done: {len(rows)} reels -> reels-factory/output/ (reels.csv, preview.html). Nothing was published.")


if __name__ == "__main__":
    main()
