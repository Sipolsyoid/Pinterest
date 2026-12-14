"""
Adds the reels lines to user-guide.md without touching anything else in it (other people edit it too).
Run from the repo folder:  python reels-factory\\add_docs.py
Safe to run again: a line that is already there is not changed.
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

with open(GUIDE, encoding="utf-8") as f:
    lines = f.read().replace("\r\n", "\n").split("\n")
done = 0
for start, extra, mark in ADD:
    for i, ln in enumerate(lines):
        if ln.startswith(start) and mark not in ln:
            lines[i] = ln.rstrip() + extra
            done += 1
with open(GUIDE, "w", encoding="utf-8") as f:
    f.write("\n".join(lines))
print(f"user-guide.md: {done} line(s) updated." if done else "user-guide.md: already up to date.")
