"""pinterest-publisher: turns the catalogue into ready-to-publish Pinterest pins.

Reads ../books.json, ../book_descriptions.json, covers (../data/covers/*.webp, or pinterest-publisher/covers/
in a fresh clone, where data/ is git-ignored) and pins_config.json.
Writes output/pins/*.jpg (1000x1500), output/pins.csv (Pinterest bulk upload, all pins),
output/pins_today.csv (launch pins, no date = publish now), output/pins_scheduled.csv
(the next 4 weeks) and output/preview.jpg (contact sheet).

Run from the repo folder:  python pinterest-publisher\\generate.py --media-base https://YOUR-HOST/pins
"""
import argparse, csv, datetime as dt, json, os, re, unicodedata
from PIL import Image, ImageDraw, ImageFilter, ImageFont

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)
W, H = 1000, 1500

# GUESS: where the pin images will be publicly hosted. Pinterest needs a public link to each image file.
DEFAULT_MEDIA_BASE = "https://cuentosconvalor.es/static-assets/pinterest"

AGE_PHRASE = {"bebes": "bebés de 0 a 2 años", "infantil": "niños de 2 a 6 años", "primaria": "niños de Primaria"}
STYLE = {  # background, accent, text colour
    "bebes": ("#FFF3D6", "#D9892B", "#3A2A12"),
    "infantil": ("#E3F4EC", "#2E8B6A", "#123A2C"),
    "primaria": ("#E2EEFA", "#2F6DB5", "#12294A"),
    "valores": ("#FDE8E4", "#C8553D", "#4A1A10"),
    "navidad": ("#B3202A", "#F5C451", "#FFFFFF"),
    "docentes": ("#EDEAF7", "#5B4BA8", "#221A4A"),
    "dormir": ("#1F2A4D", "#F5D76E", "#FFFFFF"),
}
LABEL = {"bebes": "LIBRO PARA BEBÉS", "infantil": "CUENTO INFANTIL", "primaria": "PARA PRIMARIA",
         "navidad": "IDEA DE REGALO DE NAVIDAD", "reyes": "IDEA DE REGALO DE REYES", "docentes": "RECURSO PARA DOCENTES", "dormir": "CUENTO PARA DORMIR"}
VALUE_PHRASE = {"Familia": "la familia", "Amistad": "la amistad", "Autoestima": "la autoestima",
                "Perseverancia y esfuerzo": "la perseverancia y el esfuerzo", "Respeto y diversidad": "el respeto y la diversidad",
                "Calma y atención plena": "la calma y la atención plena", "Pensamiento crítico": "el pensamiento crítico",
                "Salud y hábitos": "la salud y los buenos hábitos"}
BASE_KEYWORDS = ["cuentos con valores", "libros infantiles", "cuentos infantiles"]


def font(weight, size):
    for p in [os.path.join(HERE, "fonts", f"Inter-{weight}.otf"), f"C:/Windows/Fonts/{'arialbd' if weight != 'Medium' else 'arial'}.ttf",
              "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf"]:
        if os.path.exists(p):
            return ImageFont.truetype(p, size)
    return ImageFont.load_default()


def slug(s):
    s = unicodedata.normalize("NFKD", s).encode("ascii", "ignore").decode()
    return re.sub(r"[^a-z0-9]+", "-", s.lower()).strip("-")


def cover_key(s):
    return re.sub(r"[¿?:]", "", s).strip().lower()


def wrap(draw, text, f, width):
    lines, cur = [], ""
    for word in text.split():
        t = (cur + " " + word).strip()
        if draw.textlength(t, font=f) <= width:
            cur = t
        else:
            lines.append(cur); cur = word
    lines.append(cur)
    return lines


def fit_text(draw, text, weight, max_size, width, max_lines):
    size = max_size
    while size > 30:
        f = font(weight, size)
        lines = wrap(draw, text, f, width)
        if len(lines) <= max_lines:
            return f, lines
        size -= 4
    return f, lines


def load_cover(path):
    im = Image.open(path).convert("RGBA")
    bbox = im.split()[-1].getbbox()
    return im.crop(bbox) if bbox else im


def paste_cover(canvas, cover, box):
    x0, y0, x1, y1 = box
    cw, ch = cover.size
    scale = min((x1 - x0) / cw, (y1 - y0) / ch)
    c = cover.resize((int(cw * scale), int(ch * scale)), Image.LANCZOS)
    px, py = x0 + ((x1 - x0) - c.width) // 2, y0 + ((y1 - y0) - c.height) // 2
    shadow = Image.new("RGBA", canvas.size, (0, 0, 0, 0))
    sh = Image.new("RGBA", c.size, (0, 0, 0, 110)); sh.putalpha(c.split()[-1].point(lambda a: min(a, 110)))
    shadow.paste(sh, (px + 14, py + 22))
    canvas.alpha_composite(shadow.filter(ImageFilter.GaussianBlur(18)))
    canvas.alpha_composite(c, (px, py))


def decorate(draw, style):
    import random
    rnd = random.Random(style)
    if style == "navidad":
        for _ in range(70):
            x, y, r = rnd.randint(0, W), rnd.randint(0, H), rnd.randint(3, 9)
            draw.ellipse((x - r, y - r, x + r, y + r), fill=(255, 255, 255, 70))
    if style == "dormir":
        for _ in range(60):
            x, y, r = rnd.randint(0, W), rnd.randint(0, H), rnd.randint(2, 5)
            draw.ellipse((x - r, y - r, x + r, y + r), fill=(245, 215, 110, 120))


def render(style, label, headline, covers, badge, cfg, out_path):
    bg, accent, fg = STYLE[style]
    img = Image.new("RGBA", (W, H), bg)
    overlay = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    decorate(ImageDraw.Draw(overlay), style)
    img.alpha_composite(overlay)
    d = ImageDraw.Draw(img)
    # label
    lf = font("Bold", 30)
    d.text((W // 2, 92), label, font=lf, fill=accent, anchor="mm")
    d.line((W // 2 - 60, 125, W // 2 + 60, 125), fill=accent, width=4)
    # headline
    hf, lines = fit_text(d, headline, "ExtraBold", 78, W - 140, 3)
    y = 160
    for ln in lines:
        d.text((W // 2, y), ln, font=hf, fill=fg, anchor="ma")
        y += int(hf.size * 1.18)
    # covers
    top = max(y + 30, 420)
    box_bottom = 1250
    if len(covers) == 1:
        paste_cover(img, covers[0], (110, top, W - 110, box_bottom))
    else:
        cols = 2
        cw, ch = (W - 160) // cols, (box_bottom - top) // ((min(len(covers), 4) + 1) // 2)
        for i, c in enumerate(covers[:4]):
            x0 = 80 + (i % cols) * cw; y0 = top + (i // cols) * ch
            paste_cover(img, c, (x0 + 15, y0 + 15, x0 + cw - 15, y0 + ch - 15))
    # badge
    d = ImageDraw.Draw(img)
    if badge:
        bf = font("Bold", 40)
        tw = d.textlength(badge, font=bf)
        bx0, by0 = W // 2 - tw // 2 - 36, 1290
        d.rounded_rectangle((bx0, by0, bx0 + tw + 72, by0 + 72), radius=36, fill=accent)
        d.text((W // 2, by0 + 36), badge, font=bf, fill=bg if style not in ("navidad", "dormir") else "#1F1F1F", anchor="mm")
    # brand
    d.text((W // 2, 1410), cfg["brand"], font=font("Bold", 32), fill=fg, anchor="mm")
    d.text((W // 2, 1452), cfg["site"], font=font("Medium", 28), fill=accent if style not in ("navidad",) else "#FFE9A8", anchor="mm")
    img.convert("RGB").save(out_path, "JPEG", quality=88, optimize=True)


def cut(s, n):
    return s if len(s) <= n else s[: n - 1].rsplit(" ", 1)[0] + "…"


def fit_title(s, n=100):
    """Pinterest titles: max 100 characters. Drop the last part after ', ' or ': ' (a subtitle or the kind of book)
    instead of cutting a word in half; only cut with … if nothing can be dropped."""
    while len(s) > n:
        i = max(s.rfind(", "), s.rfind(": "))
        if i < 20:
            return cut(s, n)
        s = s[:i]
    return s


def build_pins(cfg, books, descs, covers_dir):
    boards = cfg["boards"]
    cover_files = {cover_key(os.path.splitext(f)[0]): os.path.join(covers_dir, f) for f in os.listdir(covers_dir)}
    pins = []
    for b in books:
        t = b["title"]; c = cfg["books"].get(t)
        if not c:
            print("no pins_config entry, skipped:", t); continue
        text = (descs.get(t) or {}).get("text") or c.get("text")
        if not text:
            print("no description, skipped:", t); continue
        cover = cover_files.get(cover_key(t))
        if not cover:
            print("no cover, skipped:", t); continue
        age, ap = c["age"], AGE_PHRASE[c["age"]]
        if c["age_label"] not in ("Primaria",) and "años" in c["age_label"]:
            ap = ("bebés" if age == "bebes" else "niños") + " de " + c["age_label"].replace("-", " a ")
        sentence = text[0].upper() + text[1:]
        kw = c.get("keywords", []) + BASE_KEYWORDS
        common = dict(book=t, cover=cover, star=c.get("star"), age=age, badge=c["age_label"], text=text)

        def add(kind, board, label, style, headline, title, desc, extra_kw, campaign):
            pins.append(dict(common, kind=kind, board=board, label=label, style=style, headline=headline,
                             title=fit_title(title), description=cut(desc, 500),
                             keywords=", ".join(dict.fromkeys(extra_kw + kw)),
                             link=f"{b['link']}?utm_source=pinterest&utm_medium=social&utm_campaign={campaign}",
                             file=f"{slug(t)}-{kind}.jpg"))

        kind = c["kind"] if ("años" in c["kind"] or "años" not in c["age_label"]) else f"{c['kind']} ({c['age_label']})"
        add("main", boards[age], LABEL[age], age, c["hook"],
            f"{t}: {kind}",
            f"{t}: {sentence} Un libro de {cfg['brand']}. Descubre más cuentos con valores en {cfg['site']}.",
            [], "catalogo")
        if c.get("value"):
            v = c["value"]; vp = VALUE_PHRASE.get(v, v.lower())
            add("valor", f"{boards['valores']}/{v}", f"CUENTO CON VALORES · {v.upper()}", "valores", c.get("value_hook", v),
                f"Cuento sobre {vp} para {ap}: {t}",
                f"¿Buscas un cuento para trabajar {vp}? {t} es {text} Ideal para leer en casa o en el aula.",
                [f"cuentos sobre {vp}", "educar en valores"], "valores")
        if c.get("navidad"):
            add("navidad", boards["navidad"], LABEL["navidad"], "navidad", f"Regalo de Navidad para {ap}",
                f"Regalo de Navidad para {ap}: {t}",
                f"Idea de regalo de Navidad para {ap}: {t}, {text} Un regalo que se lee una y otra vez, de {cfg['brand']}.",
                ["regalos de navidad para niños", "libros para regalar en navidad", "regalos reyes magos niños"], "navidad")
        if c.get("dormir"):
            add("dormir", boards["dormir"], LABEL["dormir"], "dormir", c["hook"],
                f"Cuento para dormir a {ap}: {t}",
                f"Para la rutina de la noche: {t}, {text} Cuentos para dormir de {cfg['brand']}.",
                ["cuentos para dormir", "rutina de sueño"], "dormir")
        if c.get("docente"):
            add("docentes", boards["docentes"], LABEL["docentes"], "docentes", c["docente"],
                f"Recurso para el aula: {t}, {c['kind']}",
                f"Para docentes de Infantil y Primaria: {t}, {text} Un recurso para el aula de {cfg['brand']}.",
                ["recursos para docentes", "recursos para el aula", "plan lector"], "docentes")
    # Christmas round-ups by age, linking to the catalogue
    for age in ("bebes", "infantil", "primaria"):
        group = [p for p in pins if p["kind"] == "navidad" and p["age"] == age][:4]
        if len(group) < 2:
            continue
        names = ", ".join(p["book"] for p in group)
        pins.append(dict(book=f"Regalos {age}", covers=[p["cover"] for p in group], star=None, age=age, kind="navidad-lista",
                         board=boards["navidad"], label=LABEL["navidad"], style="navidad",
                         headline=f"Libros para regalar en Navidad a {AGE_PHRASE[age]}", badge=None,
                         title=fit_title(f"Regalos de Navidad para {AGE_PHRASE[age]}: libros con valores"),
                         description=cut(f"Ideas de regalo de Navidad y Reyes para {AGE_PHRASE[age]}: {names}. Cuentos con valores de {cfg['brand']}.", 500),
                         keywords=", ".join(["regalos de navidad para niños", "libros para regalar en navidad", "regalos reyes magos niños"] + BASE_KEYWORDS),
                         link=f"{cfg['catalogue_link']}?utm_source=pinterest&utm_medium=social&utm_campaign=navidad",
                         file=f"regalos-navidad-{age}.jpg"))
    # Reyes Magos (6 Jan, the main gift day in Spain): the same round-ups, scheduled late Dec / early Jan
    for age in ("bebes", "infantil", "primaria"):
        group = [p for p in pins if p["kind"] == "navidad" and p["age"] == age][:4]
        if len(group) < 2:
            continue
        names = ", ".join(p["book"] for p in group)
        pins.append(dict(book=f"Reyes {age}", covers=[p["cover"] for p in group], star=None, age=age, kind="reyes-lista",
                         board=boards["navidad"], label=LABEL["reyes"], style="navidad",
                         headline=f"Libros para regalar en Reyes a {AGE_PHRASE[age]}", badge=None,
                         title=fit_title(f"Regalos de Reyes para {AGE_PHRASE[age]}: libros con valores"),
                         description=cut(f"¿Qué pedir a los Reyes Magos? Ideas de regalo para {AGE_PHRASE[age]}: {names}. "
                                         f"Cuentos con valores para leer juntos todo el año, de {cfg['brand']}.", 500),
                         keywords=", ".join(["regalos reyes magos niños", "libros para regalar en reyes", "carta a los reyes magos"] + BASE_KEYWORDS),
                         link=f"{cfg['catalogue_link']}?utm_source=pinterest&utm_medium=social&utm_campaign=reyes",
                         file=f"regalos-reyes-{age}.jpg"))
    # Reyes Magos for each ★ book: the last-minute gift pins, 3-5 Jan (the shopping peak before 6 Jan)
    for p in [p for p in pins if p["kind"] == "navidad" and p["star"] is not None]:
        pins.append(dict(p, kind="reyes", label=LABEL["reyes"],
                         headline=p["headline"].replace("Regalo de Navidad", "Regalo de Reyes"),
                         title=fit_title(p["title"].replace("Regalo de Navidad", "Regalo de Reyes")),
                         description=cut("¿Qué pedir a los Reyes Magos? " + p["description"].replace("Idea de regalo de Navidad", "Idea de regalo de Reyes"), 500),
                         keywords=", ".join(dict.fromkeys(["regalos reyes magos niños", "libros para regalar en reyes", "carta a los reyes magos"] + p["keywords"].split(", "))),
                         link=p["link"].replace("utm_campaign=navidad", "utm_campaign=reyes"),
                         file=p["file"].replace("-navidad.jpg", "-reyes.jpg")))
    return pins


PAZ_VALUES = ("Amistad", "Respeto y diversidad", "Calma y atención plena", "Autoestima", "Familia")


def build_january(cfg, books, pins):
    """January batch: bedtime-routine pins (new-year reading habit) and Día de la Paz (30 Jan) pins for teachers."""
    boards, out = cfg["boards"], []
    links = {b["title"]: b["link"] for b in books}
    for p in [p for p in pins if p["kind"] == "main"]:
        t, c = p["book"], cfg["books"][p["book"]]
        age = p["age"]; ap = AGE_PHRASE[age]
        if "años" in c["age_label"]:
            ap = ("bebés" if age == "bebes" else "niños") + " de " + c["age_label"].replace("-", " a ")
        common = dict(book=t, cover=p["cover"], star=None, age=age, badge=p["badge"], date="")

        def add(kind, board, label, style, headline, title, desc, kw, campaign):
            out.append(dict(common, kind=kind, board=board, label=label, style=style, headline=headline,
                            title=fit_title(title), description=cut(desc, 500),
                            keywords=", ".join(dict.fromkeys(kw + c.get("keywords", []) + BASE_KEYWORDS)),
                            link=f"{links[t]}?utm_source=pinterest&utm_medium=social&utm_campaign={campaign}",
                            file=f"{slug(t)}-{kind}.jpg"))
        if c.get("dormir"):
            add("rutina", boards["dormir"], "PROPÓSITO DE AÑO NUEVO · LEER CADA NOCHE", "dormir",
                "Este año, un cuento cada noche",
                f"{t}: cuento para la rutina de lectura antes de dormir",
                f"Propósito de año nuevo: leer cada noche con {ap}. {t}, {p['text']} Cuentos para dormir de {cfg['brand']}.",
                ["rutina de lectura", "propósitos de año nuevo niños", "cuentos para dormir"], "enero")
        if c.get("value") in PAZ_VALUES and age != "bebes":  # Día de la Paz is a school day: Infantil and Primaria
            vp = VALUE_PHRASE[c["value"]]
            add("paz", boards["docentes"], "DÍA DE LA PAZ · 30 DE ENERO", "docentes",
                f"Un cuento sobre {vp} para el Día de la Paz",
                f"{t}: cuento sobre {vp} para el Día de la Paz",
                f"Para preparar el Día Escolar de la No Violencia y la Paz (30 de enero) con {ap}, en el aula o en casa: {t}, {p['text']} "
                f"Un cuento para hablar de {vp}, de {cfg['brand']}.",
                ["día de la paz", "día escolar de la no violencia y la paz", "actividades día de la paz infantil", "cuentos sobre la paz"],
                "dia-de-la-paz")
    return out


def schedule_january(jan, year):
    """Bedtime-routine pins 6–17 Jan, Día de la Paz pins 18–29 Jan, one a day at 14:00 Madrid (13:00 UTC)."""
    for kind, first, last in (("rutina", 6, 17), ("paz", 18, 29)):
        group = [p for p in jan if p["kind"] == kind]
        span = last - first + 1
        for i, p in enumerate(group):
            day = first + (i * span) // max(len(group), 1)
            p["date"] = dt.datetime(year, 1, day, 13, 0).strftime("%Y-%m-%dT%H:%M:%S")
    return sorted(jan, key=lambda p: p["date"])


def schedule(pins, start, days, slots_utc):
    """Launch pins (★ main + ★ Navidad + round-ups) get no date: they publish on upload.
    Navidad pins go first (before 21 Dec), teacher pins last (back to school in January), the rest in between."""
    for p in pins:
        p["date"] = ""
    launch = sorted([p for p in pins if (p["star"] is not None and p["kind"] in ("main", "navidad")) or p["kind"] == "navidad-lista"],
                    key=lambda p: (p["kind"] != "main", p["kind"] == "navidad-lista", p["star"] if p["star"] is not None else 9))
    reyes = [p for p in pins if p["kind"] == "reyes-lista"]
    reyes_star = sorted([p for p in pins if p["kind"] == "reyes"], key=lambda p: p["star"])
    rest = [p for p in pins if p not in launch and p not in reyes and p not in reyes_star]
    nav = [p for p in rest if p["kind"] == "navidad"]
    doc = [p for p in rest if p["kind"] == "docentes"]
    other = [p for p in rest if p["kind"] not in ("navidad", "docentes")]
    other.sort(key=lambda p: (p["star"] is None, ))  # ★ value pins first
    # main pins: alternate bebés / infantil / primaria
    mains = [p for p in other if p["kind"] == "main"]
    by_age = {a: [p for p in mains if p["age"] == a] for a in ("bebes", "infantil", "primaria")}
    rr = []
    while any(by_age.values()):
        for a in by_age:
            if by_age[a]:
                rr.append(by_age[a].pop(0))
    rr.sort(key=lambda p: "(galego)" in p["book"] or "(català)" in p["book"])  # other languages last
    other = [p for p in other if p["kind"] != "main"] + rr
    # round-robin by kind so the feed stays varied
    buckets = {}
    for p in other:
        buckets.setdefault(p["kind"], []).append(p)
    mixed = []
    while any(buckets.values()):
        for k in ("main", "valor", "dormir"):
            if buckets.get(k):
                mixed.append(buckets[k].pop(0))
    slots = [dt.datetime.combine(start + dt.timedelta(days=i), t) for i in range(days) for t in slots_utc]
    total = len(nav) + len(doc) + len(mixed)
    per_day = len(slots_utc)
    while total > len(slots):
        per_day += 1
        slots = [dt.datetime.combine(start + dt.timedelta(days=i), dt.time(8 + j * 12 // per_day)) for i in range(days) for j in range(per_day)]
    # pick evenly spaced slots for total pins
    step = len(slots) / total
    chosen = [slots[int(i * step)] for i in range(total)]
    # Navidad: interleave into the first slots, every other slot
    order, ni, mi = [], 0, 0
    first_part = len(chosen) - len(doc)
    for i in range(first_part):
        if ni < len(nav) and (i % 2 == 0 or mi >= len(mixed)):
            order.append(nav[ni]); ni += 1
        else:
            order.append(mixed[mi]); mi += 1
    order += doc
    for p, when in zip(order, chosen):
        p["date"] = when.strftime("%Y-%m-%dT%H:%M:%S")
    # Reyes round-ups: 27 Dec, 30 Dec and 2 Jan at 18:00 Madrid (a free slot), if inside the scheduled window
    end = start + dt.timedelta(days=days)
    year = start.year if start.month == 12 else start.year - 1
    reyes_days = [dt.date(year, 12, 27), dt.date(year, 12, 30), dt.date(year + 1, 1, 2)]
    for p, d in zip(reyes, reyes_days):
        if start <= d < end:
            p["date"] = dt.datetime.combine(d, dt.time(17, 0)).strftime("%Y-%m-%dT%H:%M:%S")
            order.append(p)
    # ★ books' Reyes pins: 3, 4 and 5 Jan at 18:00 Madrid, the 4th on 5 Jan at 12:00 Madrid
    star_slots = [(dt.date(year + 1, 1, 3), dt.time(17, 0)), (dt.date(year + 1, 1, 4), dt.time(17, 0)),
                  (dt.date(year + 1, 1, 5), dt.time(11, 0)), (dt.date(year + 1, 1, 5), dt.time(17, 0))]
    for p, (d, t) in zip(reyes_star, star_slots):
        if start <= d < end:
            p["date"] = dt.datetime.combine(d, t).strftime("%Y-%m-%dT%H:%M:%S")
            order.append(p)
    order.sort(key=lambda p: p["date"])
    return launch, order


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--media-base", default=DEFAULT_MEDIA_BASE, help="public URL of the folder where output/pins/*.jpg will be hosted")
    ap.add_argument("--start", default=None, help="first scheduled day YYYY-MM-DD (default: tomorrow)")
    ap.add_argument("--days", type=int, default=28)
    ap.add_argument("--no-images", action="store_true")
    ap.add_argument("--january", action="store_true", help="also build the January batch (pins_enero.csv): bedtime-routine and Día de la Paz pins")
    ap.add_argument("--covers", default=None, help="folder of cover .webp files (default: data/covers, else pinterest-publisher/covers)")
    a = ap.parse_args()
    cfg = json.load(open(os.path.join(HERE, "pins_config.json"), encoding="utf-8"))
    books = json.load(open(os.path.join(ROOT, "books.json"), encoding="utf-8"))["books"]
    descs = json.load(open(os.path.join(ROOT, "book_descriptions.json"), encoding="utf-8"))["books"]
    out = os.path.join(HERE, "output"); os.makedirs(os.path.join(out, "pins"), exist_ok=True)
    covers_dir = a.covers or next((d for d in (os.path.join(ROOT, "data", "covers"), os.path.join(HERE, "covers")) if os.path.isdir(d)), None)
    if not covers_dir:
        raise SystemExit("No covers found: put the .webp covers in data/covers or pinterest-publisher/covers, or pass --covers FOLDER")
    pins = build_pins(cfg, books, descs, covers_dir)
    start = dt.date.fromisoformat(a.start) if a.start else dt.date.today() + dt.timedelta(days=1)
    # 09:00, 14:00 and 20:30 Madrid time in winter (UTC+1)
    launch, scheduled = schedule(pins, start, a.days, [dt.time(8, 0), dt.time(13, 0), dt.time(19, 30)])
    jan = schedule_january(build_january(cfg, books, pins), start.year + (1 if start.month == 12 else 0)) if a.january else []
    if not a.no_images:
        cache = {}
        for p in pins + jan:
            paths = p.get("covers") or [p["cover"]]
            covers = [cache.setdefault(x, load_cover(x)) for x in paths]
            render(p["style"], p["label"], p["headline"], covers, p["badge"], cfg, os.path.join(out, "pins", p["file"]))
        thumbs = [Image.open(os.path.join(out, "pins", p["file"])).resize((200, 300)) for p in launch + scheduled]
        cols = 10
        sheet = Image.new("RGB", (cols * 200, ((len(thumbs) + cols - 1) // cols) * 300), "white")
        for i, t in enumerate(thumbs):
            sheet.paste(t, ((i % cols) * 200, (i // cols) * 300))
        sheet.save(os.path.join(out, "preview.jpg"), quality=85)
    head = ["Title", "Media URL", "Pinterest board", "Description", "Link", "Publish date", "Keywords"]
    base = a.media_base.rstrip("/")

    def write(name, rows):
        with open(os.path.join(out, name), "w", encoding="utf-8", newline="") as f:
            w = csv.writer(f); w.writerow(head)
            for p in rows:
                w.writerow([p["title"], f"{base}/{p['file']}", p["board"], p["description"], p["link"], p["date"], p["keywords"]])
    write("pins.csv", launch + scheduled)
    write("pins_today.csv", launch)
    write("pins_scheduled.csv", scheduled)
    if jan:
        write("pins_enero.csv", jan)
        print(f"January batch: {len(jan)} pins, {jan[0]['date'][:10]} to {jan[-1]['date'][:10]} in pins_enero.csv")
    print(f"{len(pins)} pins: {len(launch)} to publish now, {len(scheduled)} scheduled "
          f"{scheduled[0]['date'][:10]} to {scheduled[-1]['date'][:10]}. Output in {out}")


if __name__ == "__main__":
    main()
