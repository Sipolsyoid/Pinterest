"""
Self-test: checks the whole publisher in one go and says what is wrong in plain words.

    cd /d C:\\laragon\\www\\pinterest && python selftest.py            (about 5 seconds)
    cd /d C:\\laragon\\www\\pinterest && python selftest.py --online   (also opens every picture and link: about 4 min)

Run it before every commit. It only reads: nothing is made, changed, uploaded or published.
Each line is PASS, WARN (works, but worth a look) or FAIL (something is broken), with what to do when not PASS.

Checks:
  python     the Python version and the picture library (Pillow)
  catalogue  books.json, book_descriptions.json and a cover for every book in pins_config.json
  pins       the 4 upload files: Pinterest's rules, dates not passed, titles not cut, every picture made
  instagram  the plan (schedule.json): every picture/video in instagram/, 5 hashtags, links with tracking, dates
  reels      the reels factory: example pages saved, templates made from them, book_lines.csv, the last reels.csv
  dashboard  the page's file, the activity log kept out of git, the page answers on http://localhost
  online     (--online only) every pin picture, Instagram file and shop link opens
"""

import argparse
import csv
import glob
import json
import os
import re
import subprocess
import sys
import urllib.request
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parent
PIN = ROOT / "pinterest-publisher"
PINOUT = PIN / "output"
DASH = ROOT / "publisher-dashboard"
RESULTS = []


def say(status, area, what, fix=""):
    RESULTS.append(status)
    print(f"{status:<4}  {area:<9}  {what}" + (f"\n                 -> {fix}" if fix else ""), flush=True)


def check(area, what, fn):
    """Run one check; an error inside it is a FAIL with the error, never the end of the self-test."""
    try:
        fn()
    except Exception as e:  # noqa: BLE001
        say("FAIL", area, f"{what}: {type(e).__name__}: {e}")


def read_csv(path):
    with open(path, encoding="utf-8-sig", newline="") as f:
        return list(csv.DictReader(f))


def ig_dir():
    for r in (ROOT, ROOT.parent / "cuentoconvalores"):
        if (r / "instagram-publisher" / "output" / "schedule.json").is_file():
            return r / "instagram-publisher" / "output"
    return None


# ---------- reels factory ----------
RF = ROOT / "reels-factory"


def reels():
    ex = sorted((RF / "examples").glob("*/*.json"))
    tpl = sorted((RF / "templates").glob("*.json"))
    if len(ex) < 4:
        return say("FAIL", "reels", f"only {len(ex)} example pages saved (need 4)", "See reels-factory\\examples\\pequenolector\\SOURCE.md")
    if len(tpl) < 3:
        return say("FAIL", "reels", f"only {len(tpl)} templates", "Run: python reels-factory\\harness.py")
    if max(p.stat().st_mtime for p in ex) > min(p.stat().st_mtime for p in tpl):
        say("WARN", "reels", "an example page changed after the templates were made", "Run: python reels-factory\\harness.py")
    for p in tpl:
        t = json.loads(p.read_text(encoding="utf-8"))
        for src in t.get("derived_from", []):
            if not (RF / src).is_file():
                return say("FAIL", "reels", f"template {p.stem} comes from {src}, which is missing", "Restore the example file, or run harness.py")
    lines = RF / "book_lines.csv"
    if not lines.is_file():
        return say("WARN", "reels", "book_lines.csv not made yet", "Run: python reels-factory\\factory.py --stills")
    rows = read_csv(lines)
    long_ = [r["book"] for r in rows if len(r["pitch"]) > 150]
    if long_:
        say("WARN", "reels", f"{len(long_)} pitch lines over 150 characters, e.g. {long_[0]}", "Shorten them in reels-factory\\book_lines.csv")
    # 16 Dec: covers are drawn at their real size; a book with no size gets a guessed middle size
    try:
        sys.path.insert(0, str(RF))
        import factory as _rf
        nosize = [r["book"] for r in rows if not _rf.size_cm(r["book"])]
        if nosize:
            say("WARN", "reels", f"{len(nosize)} books have no real size yet (a middle size is guessed), e.g. {nosize[0]}",
                "Add the size from the book's page on cuentosconvalor.es (Dimensiones) to reels-factory\\book_sizes.json")
    except Exception as e:  # never let this check break the self-test
        say("WARN", "reels", f"book size check could not run: {e}", "Check reels-factory\\book_sizes.json")
    # 16 Dec: every book in the hand lists must be in the catalogue, or hands.py --lists stops halfway
    try:
        hl = RF / "hand-lists.json"
        if hl.is_file():
            known = {_rf.slug(r["book"]) for r in rows}
            lost = [f'{L["id"]}: {x["title"]}' for L in json.loads(hl.read_text(encoding="utf-8"))
                    for x in L.get("books", []) if _rf.slug(x["title"]) not in known]
            if lost:
                say("WARN", "reels", f"{len(lost)} books in hand-lists.json are not in the catalogue, e.g. {lost[0]}",
                    "Write the title exactly as in book_lines.csv (accents and ¿? don't matter)")
    except Exception as e:  # never let this check break the self-test
        say("WARN", "reels", f"hand lists check could not run: {e}", "Check reels-factory\\hand-lists.json")
    # 17 Dec: hand reel captions (hands.csv) follow the same rules as the list reels
    hc = sorted((RF / "output" / "hands").glob("*/hands.csv"))
    hrows = [r for f in hc for r in read_csv(f)]
    if hrows and "caption" in hrows[0]:
        bad = [r["id"] for r in hrows if len(re.findall(r"#\w+", r["caption"])) != 5 or len(r["caption"]) > 2200
               or "utm_source=" not in r.get("link", "")]
        if bad:
            say("WARN", "reels", f"{len(bad)} hand reel captions break Instagram's rules (5 hashtags, 2,200 characters, tracked link), e.g. {bad[0]}",
                "Run: python reels-factory\\hands.py again (add --style real for filmed hands)")
    elif hrows:
        say("WARN", "reels", "hands.csv has no captions yet (made by an older hands.py)", "Run: python reels-factory\\hands.py again (add --style real for filmed hands)")
    # 18 Dec: every hand reel listed in hands.csv has its video and cover on disk (a stopped run leaves gaps)
    gone = [r["id"] for r in hrows if not r.get("video") or not (RF / "output" / r["video"]).is_file()
            or not (RF / "output" / r.get("cover", "")).is_file()]
    if gone:
        say("WARN", "reels", f"{len(gone)} hand reels in hands.csv have no video or cover yet, e.g. {gone[0]}",
            "Run: python reels-factory\\hands.py again (with the same --lists / --only as last time)")
    # 16 Dec: a size typed wrong (e.g. 16 x 28 for a square book) shows as a cover whose shape doesn't match its cm
    try:
        import argparse as _ap
        odd = []
        for b in _rf.catalogue(_ap.Namespace(only=None, star=False, book_row=None, template=None)):
            cm, info = _rf.size_cm(b["title"]), _rf._SIZES.get(b["title"], {})
            if not cm or info.get("box_set"):
                continue  # box sets: the photo is the box or a stack, not one book
            c = _rf.load_cover(b["cover"])
            img, ratio = c.width / c.height, cm[0] / cm[1]
            if min(abs(img / ratio - 1), abs(img * ratio - 1)) > 0.15:  # the shop lists some sizes height first
                odd.append(f'{b["title"]} ({_rf.size_label(b["title"])}, cover {c.width}x{c.height})')
        if odd:
            say("WARN", "reels", f"{len(odd)} books' sizes don't match the shape of their cover, e.g. {odd[0]}",
                "Check Dimensiones on the book's page on cuentosconvalor.es and fix reels-factory\\book_sizes.json")
    except Exception as e:  # never let this check break the self-test
        say("WARN", "reels", f"size shape check could not run: {e}", "Check reels-factory\\book_sizes.json")
    # 17 Dec: sizes or words edited after the reels were made -> the videos and preview.html are out of date
    rc = RF / "output" / "reels.csv"
    if rc.is_file():
        newer = [f.name for f in (RF / "book_sizes.json", RF / "book_lines.csv") if f.is_file() and f.stat().st_mtime > rc.stat().st_mtime + 60]
        if newer:
            say("WARN", "reels", f"{' and '.join(newer)} changed after the reels were made, so the videos and preview.html are out of date",
                "Press Make the videos (or run: python reels-factory\\factory.py)")
    out = RF / "output" / "reels.csv"
    made = ""
    if out.is_file():
        rr = read_csv(out)
        missing = [r["id"] for r in rr if not (RF / "output" / r["cover"]).is_file() or (r["video"] and not (RF / "output" / r["video"]).is_file())]
        bad_tags = [r["id"] for r in rr if len(re.findall(r"#\w+", r["caption"])) != 5]
        if missing:
            return say("FAIL", "reels", f"{len(missing)} reels in reels.csv have no file, e.g. {missing[0]}", "Run: python reels-factory\\factory.py")
        if bad_tags:
            return say("FAIL", "reels", f"{len(bad_tags)} captions without exactly 5 hashtags, e.g. {bad_tags[0]}", "Check HASHTAGS in factory.py")
        caps = [r["caption"] for r in rr]
        dup = sorted({r["id"] for r in rr if caps.count(r["caption"]) > 1})
        if dup:
            say("WARN", "reels", f"{len(dup)} reels share the same caption, e.g. {dup[0]}", "Rewrite one of them in book_lines.csv (✎ Words on screen)")
        long_cap = [r["id"] for r in rr if len(r["caption"]) > 2200]
        if long_cap:
            return say("FAIL", "reels", f"{len(long_cap)} captions over Instagram's 2,200 characters, e.g. {long_cap[0]}", "Shorten the story or when line in book_lines.csv")
        nolink = [r["id"] for r in rr if not r["link"].startswith("https://cuentosconvalor.es") or "utm_source=" not in r["link"]]
        if nolink:
            return say("FAIL", "reels", f"{len(nolink)} reels without a shop link with tracking, e.g. {nolink[0]}", "Run: python reels-factory\\factory.py")
        novid = [r["id"] for r in rr if r.get("date") and not r["video"]]
        if novid:
            say("WARN", "reels", f"{len(novid)} dated reels are only a picture, no video yet, e.g. {novid[0]}", "Run: python reels-factory\\factory.py")
        today = datetime.now().strftime("%Y-%m-%d")
        pf = RF / "output" / "posted.json"
        posted = json.loads(pf.read_text(encoding="utf-8")) if pf.exists() else {}
        past = [r["id"] for r in rr if r.get("date") and r["date"][:10] < today and r["id"] not in posted]
        if past:
            say("WARN", "reels", f"{len(past)} factory reels are dated before today, e.g. {past[0]}", "Press 'Move the factory reels to start tomorrow' on the dashboard")
        # the boss's main reel since 14 Dec: book lists, one a day
        li = [r for r in rr if r["template"] == "lista"]
        dated = [r for r in rr if r.get("date")]
        first_other = next((r["date"][:10] for r in dated if r["template"] != "lista"), None)
        # (18 Dec: a Christmas or Reyes list after its holiday waits in reserve on purpose)
        late = [r["id"] for r in li if not r.get("date") and first_other and not re.search(r"navidad|reyes", r["id"])]
        if len(li) < 15:
            say("WARN", "reels", f"only {len(li)} book lists (the boss wants lists)", "Run: python reels-factory\\factory.py --template lista")
        elif late:
            say("WARN", "reels", f"{len(late)} book lists have no date while book cards do, e.g. {late[0]}", "Run: python reels-factory\\factory.py --redate")
        # the lists built on the competitor patterns (topic per book, ranking, flat lay...): made and with a date
        lt = RF / "templates" / "lista.json"
        picks = [g["title"] for g in json.loads(lt.read_text(encoding="utf-8")).get("groups", []) if g["key"].startswith("pick:")] if lt.exists() else []
        pat = [re.compile("^" + re.escape(t).replace(re.escape("{n}"), r"\d+") + "$") for t in picks]
        missing = [t for t, rx in zip(picks, pat) if not any(rx.match(r["title"]) for r in li)]
        if missing:
            say("WARN", "reels", f"{len(missing)} competitor-pattern lists are not made yet, e.g. {missing[0].replace('{n}', 'N')}", "Run: python reels-factory\\factory.py --template lista")
        # 15 Dec: a holiday list is no use after the holiday (the Reyes list had slipped to 6 January, 17:30)
        def _too_late(r):
            d, t = r.get("date", "")[:10], (r["id"] + " " + r["title"]).lower()
            if not d:
                return False
            if "navidad" in t and d[5:] > "12-24" and d[5:] < "12-32":
                return True
            return "reyes" in t and (d[5:] >= "01-06" and d[5:] < "12-01")
        late_h = [f"{r['title']} ({r['date'][:10]})" for r in li if _too_late(r)]
        if late_h:
            say("WARN", "reels", f"{len(late_h)} holiday lists are dated after their holiday, e.g. {late_h[0]}", "Run: python reels-factory\\factory.py --redate")
        # 15 Dec: what must be read stays inside Instagram's safe zone (above its caption and buttons)
        try:
            sys.path.insert(0, str(RF))
            import factory as _rf
            over = _rf.safe_zone_problems()
            if over:
                say("WARN", "reels", f"{len(over)} book cards go below Instagram's safe zone, e.g. {over[0]}", "Shorten the white-box line or the title in book_lines.csv")
        except Exception as e:  # never let this check break the self-test
            say("WARN", "reels", f"safe-zone check could not run: {e}", "Run: python reels-factory\\factory.py --template lista")
        if not (RF / "output" / "lists.csv").exists():
            say("WARN", "reels", "lists.csv (the lists calendar) is not made yet", "Run: python reels-factory\\factory.py --redate")
        made = f", last run {len(rr)} reels, {len(li)} book lists ({sum(1 for r in rr if r['video'])} videos)"
    checked = sum(1 for r in rows if r.get("checked", "").strip())
    say("PASS", "reels", f"{len(ex)} example pages -> {len(tpl)} templates, {len(rows)} books in book_lines.csv ({checked} checked by the team){made}")


# ---------- python ----------
def python_version():
    v = sys.version_info
    ok = v >= (3, 9)
    say("PASS" if ok else "FAIL", "python", f"Python {v.major}.{v.minor}.{v.micro}", "" if ok else "Install Python 3.9 or newer from python.org")


def pillow():
    try:
        import PIL  # noqa: F401
        say("PASS", "python", f"Pillow {PIL.__version__} (makes the pictures)")
    except ImportError:
        say("WARN", "python", "Pillow is not installed: the pins can't be made again", "In cmder: python -m pip install pillow")


# ---------- catalogue ----------
def catalogue():
    books = json.load(open(ROOT / "books.json", encoding="utf-8"))["books"]
    descs = json.load(open(ROOT / "book_descriptions.json", encoding="utf-8"))["books"]
    say("PASS", "catalogue", f"{len(books)} books, {len(descs)} descriptions")


def covers():
    cfg = json.load(open(PIN / "pins_config.json", encoding="utf-8"))
    have = {Path(p).stem.lower() for p in glob.glob(str(PIN / "covers" / "*.webp"))}
    clean = lambda t: re.sub(r'[¿?¡!:,"]', "", t).replace("  ", " ").strip().lower()
    missing = [t for t in cfg["books"] if clean(t) not in have]
    if missing:
        say("WARN", "catalogue", f"{len(missing)} books have no cover: {', '.join(missing[:4])}", "Put the cover (.webp) in pinterest-publisher\\covers")
    else:
        say("PASS", "catalogue", f"a cover for each of the {len(cfg['books'])} books")


# ---------- pins ----------
def pin_rules():
    r = subprocess.run([sys.executable, str(PIN / "check.py")], capture_output=True, text=True, encoding="utf-8", errors="replace")
    last = (r.stdout.strip().splitlines() or ["(no output)"])[-1]
    if r.returncode == 0:
        say("PASS", "pins", f"Pinterest's rules: {last}")
    else:
        probs = [l.strip() for l in r.stdout.splitlines() if ":" in l and "rows checked" not in l][:3]
        fix = "Dates passed: press 'Move the pins to start tomorrow' on the dashboard" if "in the past" in r.stdout else "Open the dashboard, Pinterest tab, step 2 for the full list"
        # 17 Dec: dates that passed overnight are a WARN, not a FAIL, so they don't stop the morning commit
        tail = r.stdout.split("PROBLEMS:", 1)[-1]
        real = [l for l in tail.splitlines() if l.strip() and "is in the past" not in l]
        status = "WARN" if "PROBLEMS:" in r.stdout and not real else "FAIL"
        say(status, "pins", "Pinterest's rules: " + "; ".join(probs or [last]), fix)


def pin_rows():
    files = {n: PINOUT / n for n in ("pins_today.csv", "pins_scheduled.csv", "pins.csv", "pins_enero.csv")}
    counts = {n: len(read_csv(p)) for n, p in files.items() if p.is_file()}
    say("PASS" if len(counts) == 4 else "WARN", "pins", ", ".join(f"{n} {c}" for n, c in counts.items()),
        "" if len(counts) == 4 else "Make the pins on the dashboard with 'Also make the January batch' ticked")


def pin_titles():
    cut = [r["Title"] for n in ("pins.csv", "pins_enero.csv") if (PINOUT / n).is_file() for r in read_csv(PINOUT / n) if r["Title"].endswith("…")]
    say("PASS" if not cut else "WARN", "pins", "no title cut off mid-word" if not cut else f"{len(cut)} titles end in '…': {cut[0][:60]}",
        "" if not cut else "Make the pins again (generate.py shortens long titles cleanly)")


def pin_pictures():
    rows = [r for n in ("pins.csv", "pins_enero.csv") if (PINOUT / n).is_file() for r in read_csv(PINOUT / n)]
    missing = [r["Media URL"].rsplit("/", 1)[-1] for r in rows if not (PINOUT / "pins" / r["Media URL"].rsplit("/", 1)[-1]).is_file()]
    say("PASS" if not missing else "FAIL", "pins", f"all {len(rows)} pin pictures are in output\\pins" if not missing else f"{len(missing)} pictures missing: {missing[0]}",
        "" if not missing else "Make the pins again on the dashboard")


# ---------- instagram ----------
def ig_plan():
    d = ig_dir()
    if not d:
        say("WARN", "instagram", "no Instagram plan (schedule.json) found", "Make the posts on the dashboard, Instagram tab")
        return
    plan = json.load(open(d / "schedule.json", encoding="utf-8"))
    media = ROOT / "instagram"
    missing = [p["file"] for p in plan if not (media / p["file"]).is_file()]
    tags = [p["id"] for p in plan if p.get("caption") and len(re.findall(r"#\w+", p["caption"])) > 5]
    nolink = [p["id"] for p in plan if p.get("link") and "utm_" not in p["link"]]
    now = datetime.now(timezone.utc)
    past = 0
    for p in plan:
        if p["date"] and p["date"] != "backlog":
            t = datetime.fromisoformat(p["date"])
            if t.tzinfo is None:
                t = t.astimezone()
            past += t < now
    say("PASS" if not missing else "FAIL", "instagram", f"{len(plan)} posts, every picture/video is in instagram\\" if not missing else f"{len(missing)} files missing in instagram\\: {missing[0]}",
        "" if not missing else "Copy the Instagram output into C:\\laragon\\www\\pinterest\\instagram and commit it")
    say("PASS" if not tags else "FAIL", "instagram", "captions have at most 5 hashtags" if not tags else f"{len(tags)} captions with more than 5 hashtags")
    say("PASS" if not nolink else "WARN", "instagram", "every link has tracking tags (utm)" if not nolink else f"{len(nolink)} links without tracking tags")
    say("PASS" if not past else "WARN", "instagram", "no date has passed" if not past else (f"{past} post is" if past == 1 else f"{past} posts are") + " dated before now",
        "" if not past else "Press 'Move the Instagram plan to start tomorrow' on the dashboard")


# ---------- dashboard ----------
def dash_file():
    php = sorted(glob.glob("C:/laragon/bin/php/php-*/php.exe"))
    if not (DASH / "index.php").is_file():
        say("FAIL", "dashboard", "publisher-dashboard\\index.php is missing")
        return
    if php:
        r = subprocess.run([php[-1], "-l", str(DASH / "index.php")], capture_output=True, text=True)
        ok = r.returncode == 0
        say("PASS" if ok else "FAIL", "dashboard", "index.php has no PHP errors" if ok else "index.php: " + r.stdout.strip()[:120])
    else:
        say("PASS", "dashboard", "index.php is there (PHP not found here to test it)")


def dash_log_private():
    gi = DASH / "data" / ".gitignore"
    tracked = ""
    try:
        tracked = subprocess.run(["git", "ls-files", "publisher-dashboard/data"], cwd=ROOT, capture_output=True, text=True).stdout
    except FileNotFoundError:
        pass
    leak = [l for l in tracked.splitlines() if not l.endswith((".gitignore", ".htaccess"))]
    ok = gi.is_file() and not leak
    say("PASS" if ok else "FAIL", "dashboard", "the activity log stays on this computer (not in git)" if ok else "the activity log could end up on GitHub",
        "" if ok else "Restore publisher-dashboard\\data\\.gitignore, then: git rm --cached publisher-dashboard/data/activity.jsonl")


def dash_answers():
    try:
        with urllib.request.urlopen("http://localhost/pinterest/publisher-dashboard/", timeout=10) as r:
            say("PASS", "dashboard", f"http://localhost/pinterest/publisher-dashboard/ answers ({r.status})")
    except Exception as e:  # noqa: BLE001
        say("WARN", "dashboard", f"the page doesn't answer: {str(e)[:60]}", "Start Laragon (Start All)")


# ---------- online ----------
def online():
    r = subprocess.run([sys.executable, str(PIN / "check.py"), "--urls"], capture_output=True, text=True, encoding="utf-8", errors="replace")
    opened = re.search(r"(\d+) links opened", r.stdout)
    say("PASS" if r.returncode == 0 else "FAIL", "online", f"pins: {opened.group(1) if opened else '?'} pictures and shop links open" if r.returncode == 0 else "pins: some pictures or links don't open",
        "" if r.returncode == 0 else "Push the latest commit (new pictures are online only after git push), then run again")
    out = RF / "output" / "reels.csv"
    if out.is_file():
        links = sorted({r["link"].split("?")[0] for r in read_csv(out)})
        bad = []
        for u in links:
            try:
                urllib.request.urlopen(urllib.request.Request(u, method="HEAD", headers={"User-Agent": "publisher-selftest"}), timeout=20).close()
            except Exception as e:  # noqa: BLE001
                bad.append(f"{getattr(e, 'code', 'ERR')} {u}")
        say("PASS" if not bad else "FAIL", "online", f"reels: all {len(links)} shop links open" if not bad else f"reels: {len(bad)} shop links don't open, e.g. {bad[0][:90]}",
            "" if not bad else "Check the book's link in books.json")
    # 17 Dec: the real book sizes still match "Dimensiones" on the shop (reels-factory/check_sizes.py, read only)
    try:
        sys.path.insert(0, str(RF))
        import argparse as _ap
        import check_sizes as _cs
        import factory as _rf
        sizes = json.loads((RF / "book_sizes.json").read_text(encoding="utf-8"))["books"]
        diff, seen = [], 0
        for b in _rf.catalogue(_ap.Namespace(only=None, star=False, book_row=None, template=None)):
            try:
                shop = _cs.shop_size(b["link"])
            except Exception:  # noqa: BLE001  (a page that doesn't open is already in the shop-links line above)
                continue
            ours = (sizes.get(b["title"]) or {}).get("cm")
            if shop:
                seen += 1
                if not ours or sorted(ours) != sorted(shop):
                    diff.append(f'{b["title"]} (shop {shop[0]:g} x {shop[1]:g} cm)')
        say("PASS" if not diff else "WARN", "online", f"reels: {seen} book sizes match the shop" if not diff else f"reels: {len(diff)} book sizes differ from the shop, e.g. {diff[0]}",
            "" if not diff else "Run: python reels-factory\\check_sizes.py --fix, then Make the videos")
    except Exception as e:  # never let this check break the self-test
        say("WARN", "online", f"reels: size check against the shop could not run: {e}", "Run: python reels-factory\\check_sizes.py")
    d = ig_dir()
    if not d:
        return
    plan = json.load(open(d / "schedule.json", encoding="utf-8"))
    urls = sorted({u for p in plan for u in (p.get("media_url"), p.get("link")) if u})
    bad = []
    for u in urls:
        try:
            req = urllib.request.Request(u, method="HEAD", headers={"User-Agent": "publisher-selftest"})
            urllib.request.urlopen(req, timeout=20).close()
        except Exception as e:  # noqa: BLE001
            bad.append(f"{getattr(e, 'code', 'ERR')} {u}")
    say("PASS" if not bad else "FAIL", "online", f"instagram: all {len(urls)} files and links open" if not bad else f"instagram: {len(bad)} don't open, e.g. {bad[0][:90]}",
        "" if not bad else "Push the instagram\\ folder, or check the shop page still exists")


def main():
    ap = argparse.ArgumentParser(description="Checks the whole publisher. Only reads.")
    ap.add_argument("--online", action="store_true", help="also open every picture, file and link (about 4 minutes)")
    a = ap.parse_args()
    if hasattr(sys.stdout, "reconfigure"):
        sys.stdout.reconfigure(encoding="utf-8")
    print(f"Self-test {datetime.now():%Y-%m-%d %H:%M} (only reads; nothing is made, changed or published)\n", flush=True)
    for area, what, fn in [
        ("python", "Python", python_version), ("python", "Pillow", pillow),
        ("catalogue", "catalogue", catalogue), ("catalogue", "covers", covers),
        ("pins", "Pinterest rules", pin_rules), ("pins", "upload files", pin_rows), ("pins", "titles", pin_titles), ("pins", "pictures", pin_pictures),
        ("instagram", "Instagram plan", ig_plan),
        ("reels", "reels factory", reels),
        ("dashboard", "index.php", dash_file), ("dashboard", "activity log", dash_log_private), ("dashboard", "page", dash_answers),
    ] + ([("online", "online", online)] if a.online else []):
        check(area, what, fn)
    passed, warn, fail = RESULTS.count("PASS"), RESULTS.count("WARN"), RESULTS.count("FAIL")
    print(f"\n{passed} passed, {warn} to look at, {fail} failed", flush=True)
    sys.exit(1 if fail else 0)


if __name__ == "__main__":
    main()
