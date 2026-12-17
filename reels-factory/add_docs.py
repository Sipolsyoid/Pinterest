"""
Adds the reels lines to user-guide.md without touching anything else in it (other people edit it too).
Run from the repo folder:  python reels-factory\\add_docs.py
Safe to run again: a line that is already there is not changed or added twice.
"""
import os

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
GUIDE = os.path.join(ROOT, "user-guide.md")

# (text the line starts with, what to add at the end of that line, a few words that say it is already there)
ADD = [
    ("3. **Download**: *reels.csv*",
     " *Lists calendar* (one row per day: date, list name, how many books, the books; for Excel or the boss).",
     "*Lists calendar*"),
]

# (text the line starts with, a whole new line to put right after it, a few words that say it is already there)
AFTER = [
    ("Each reel plays in place; filter by kind",
     "\n**Real sizes (16 Dec):** every cover is drawn at its real size compared with the others (Barquito 16 × 16 cm looks small, El ave rara 21 × 28 cm looks big), "
     "and the size is printed under the title. The sizes come from *Dimensiones* on each book's page on cuentosconvalor.es and live in `reels-factory/book_sizes.json`. "
     "**Hand reels:** the same lists with a hand holding each book are made with one cmder line, `python reels-factory\\hands.py` (see the reels README).",
     "**Real sizes (16 Dec):**"),
    ("| Reels tab: a reel shows a picture, not a video",
     "| Reels: a book looks the wrong size, or the self-test says a book has no size | Open the book on cuentosconvalor.es, copy *Dimensiones* (width × height in cm) into `reels-factory/book_sizes.json`, then press **🎬 Make the videos** |",
     "a book looks the wrong size"),
    ("| Reels: a book looks the wrong size",
     "| Self-test: *changed after the reels were made, so the videos and preview.html are out of date* | Someone edited the sizes or the words on screen after the last videos: press **🎬 Make the videos** on the Reels tab |",
     "out of date* |"),
]

with open(GUIDE, encoding="utf-8") as f:
    lines = f.read().replace("\r\n", "\n").split("\n")
done = 0
for start, extra, mark in ADD:
    for i, ln in enumerate(lines):
        if ln.startswith(start) and mark not in ln:
            lines[i] = ln.rstrip() + extra
            done += 1
for start, new, mark in AFTER:
    if any(mark in ln for ln in lines):
        continue
    for i, ln in enumerate(lines):
        if ln.startswith(start):
            lines[i + 1:i + 1] = new.split("\n")
            done += 1
            break
with open(GUIDE, "w", encoding="utf-8") as f:
    f.write("\n".join(lines))
print(f"user-guide.md: {done} line(s) updated." if done else "user-guide.md: already up to date.")
