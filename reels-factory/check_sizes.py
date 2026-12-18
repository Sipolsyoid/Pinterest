"""
Compares book_sizes.json with the shop: opens every book's page on cuentosconvalor.es and reads "Dimensiones".
Run from the repo folder:  python reels-factory\\check_sizes.py
It only reads the shop and prints what differs; nothing is changed. Add --fix to write the shop's sizes into
book_sizes.json (a book the shop has no size for is left as it is). Then press Make the videos.
Every run also writes output/sizes-check.csv (book, our size, shop size, result) for Excel.
"""
import argparse
import csv
import json
import os
import re
import sys
import urllib.request

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HERE)
import factory as fx  # noqa: E402  (read only: the catalogue and its shop links)

PATH = os.path.join(HERE, "book_sizes.json")
DIM = re.compile(r"Dimensiones:\s*([\d.,]+)\s*x\s*([\d.,]+)\s*cm", re.I)


def shop_size(url):
    req = urllib.request.Request(url.split("?")[0], headers={"User-Agent": "Mozilla/5.0 (reels-factory size check)"})
    html = urllib.request.urlopen(req, timeout=20).read().decode("utf-8", "replace")
    html = re.sub(r"<!--.*?-->", "", html, flags=re.S)  # the shop's HTML has comments in the middle of the text
    m = DIM.search(html)
    return tuple(float(v.replace(",", ".")) for v in m.groups()) if m else None


def main():
    ap = argparse.ArgumentParser(description="Compare book_sizes.json with the shop's Dimensiones.")
    ap.add_argument("--fix", action="store_true", help="write the shop's sizes into book_sizes.json")
    args = ap.parse_args()
    data = json.load(open(PATH, encoding="utf-8"))
    items = fx.catalogue(argparse.Namespace(only=None, star=False, book_row=None, template=None))
    same = changed = unknown = 0
    rows = []
    cm = lambda v: f"{v[0]:g} x {v[1]:g}" if v else ""
    for b in items:
        ours = (data["books"].get(b["title"]) or {}).get("cm")
        try:
            shop = shop_size(b["link"])
        except Exception as e:
            print(f"?  {b['title']}: shop page did not open ({e})")
            unknown += 1
            rows.append([b["title"], cm(ours), "", "shop page did not open"])
            continue
        if not shop:
            print(f"?  {b['title']}: no Dimensiones on the shop page" + (f" (we keep {ours[0]:g} x {ours[1]:g} cm)" if ours else ""))
            unknown += 1
            rows.append([b["title"], cm(ours), "", "no size on the shop"])
        elif ours and sorted(ours) == sorted(shop):
            same += 1
            rows.append([b["title"], cm(ours), cm(shop), "same"])
        else:
            was = f"{ours[0]:g} x {ours[1]:g}" if ours else "none"
            print(f"!  {b['title']}: ours {was} cm, shop {shop[0]:g} x {shop[1]:g} cm")
            changed += 1
            rows.append([b["title"], cm(ours), cm(shop), "fixed" if args.fix else "different"])
            if args.fix:
                data["books"].setdefault(b["title"], {})["cm"] = list(shop)
    out = os.path.join(HERE, "output", "sizes-check.csv")
    os.makedirs(os.path.dirname(out), exist_ok=True)
    with open(out, "w", encoding="utf-8-sig", newline="") as f:
        w = csv.writer(f)
        w.writerow(["book", "our size (cm)", "shop size (cm)", "result"])
        w.writerows(rows)
    print(f"\n{same} the same, {changed} different, {unknown} not checked. Saved: reels-factory/output/sizes-check.csv")
    if args.fix and changed:
        with open(PATH, "w", encoding="utf-8") as f:
            json.dump(data, f, ensure_ascii=False, indent=1)
        print("book_sizes.json updated. Press Make the videos (or run factory.py) to redraw the reels.")
    elif changed:
        print("Run again with --fix to take the shop's sizes.")


if __name__ == "__main__":
    main()
