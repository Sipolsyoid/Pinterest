"""Checks the Pinterest bulk-upload CSVs before uploading.

Run from the repo folder:  python pinterest-publisher\\check.py          (rules only)
                           python pinterest-publisher\\check.py --urls   (also opens every Media URL and Link)

Rules (Pinterest bulk create): columns Title, Media URL, Pinterest board, Description, Link, Publish date, Keywords;
title <= 100 chars, description <= 500, max 200 rows per file, publish date empty or YYYY-MM-DD[THH:MM:SS] (UTC),
Media URL a public link to a .jpg/.png file.
"""
import argparse, csv, datetime as dt, os, sys, urllib.request

HERE = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.join(HERE, "output")
HEAD = ["Title", "Media URL", "Pinterest board", "Description", "Link", "Publish date", "Keywords"]


def status(url):
    req = urllib.request.Request(url, method="HEAD", headers={"User-Agent": "pinterest-publisher-check"})
    try:
        with urllib.request.urlopen(req, timeout=20) as r:
            return r.status, r.headers.get("Content-Type", "")
    except Exception as e:
        return getattr(e, "code", "ERR"), str(e)[:60]


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--urls", action="store_true", help="also check that every Media URL and Link opens")
    a = ap.parse_args()
    problems, checked = [], {}
    for name in ("pins_today.csv", "pins_scheduled.csv", "pins.csv", "pins_enero.csv"):
        path = os.path.join(OUT, name)
        if name == "pins_enero.csv" and not os.path.exists(path):
            continue
        if not os.path.exists(path):
            problems.append(f"{name}: missing (run generate.py first)"); continue
        with open(path, encoding="utf-8", newline="") as f:
            rows = list(csv.reader(f))
        if rows[0] != HEAD:
            problems.append(f"{name}: columns are {rows[0]}")
        body = rows[1:]
        if len(body) > 200:
            problems.append(f"{name}: {len(body)} rows, Pinterest takes max 200 per upload")
        now = dt.datetime.now(dt.timezone.utc).replace(tzinfo=None)
        for i, r in enumerate(body, 2):
            t, media, board, desc, link, date, kw = r
            if len(t) > 100: problems.append(f"{name}:{i} title {len(t)} chars")
            if len(desc) > 500: problems.append(f"{name}:{i} description {len(desc)} chars")
            if not media.lower().endswith((".jpg", ".jpeg", ".png")): problems.append(f"{name}:{i} Media URL is not an image file")
            if not board: problems.append(f"{name}:{i} no board")
            if date:
                try:
                    d = dt.datetime.fromisoformat(date)
                    if d < now: problems.append(f"{name}:{i} publish date {date} is in the past")
                except ValueError:
                    problems.append(f"{name}:{i} bad publish date {date}")
            if a.urls:
                for u in (media, link):
                    if u not in checked:
                        checked[u] = status(u)
                        code = checked[u][0]
                        if code != 200: problems.append(f"{name}:{i} {code} {u}")
        print(f"{name}: {len(body)} rows checked")
    if a.urls:
        print(f"{len(checked)} links opened")
    if problems:
        print("\nPROBLEMS:"); print("\n".join(problems)); sys.exit(1)
    print("OK: ready for Pinterest bulk upload")


if __name__ == "__main__":
    main()
