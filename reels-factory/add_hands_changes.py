"""
Adds the hand reels lines to changes.md, keeping everything already there (yours included).
Run from the repo folder:  python reels-factory\\add_hands_changes.py
Safe to run again: lines already there are not added twice.
"""
import os

HERE = os.path.dirname(os.path.abspath(__file__))
PATH = os.path.join(os.path.dirname(HERE), "changes.md")
WEEK = "## Week of 14 December 2026"
INTRO = "**Monday 14 December:** list reels with a **hand holding each book**, as the boss asked (\"hands cartoon or real human\"), free options only."
LINES = [
    "- **Cartoon hand** (`reels-factory/hands.py`): the same lists as the factory, each book held by a drawn hand that slides in and moves gently; white box on top, age at the bottom, the factory's intro and end cards. The cover is only resized or tilted, never redrawn, so it stays exact. Output in `reels-factory/output/hands/cartoon/`.",
    "- **Real hand, filmed once** (`hands.py --style real`): film 4 short phone clips of a hand holding a green card (`reels-factory/FILMING-HANDS.md`), put them in `reels-factory/hand-clips/`, and every list gets your real hand, with the cover on the card and the fingers in front. Needs `python -m pip install numpy` once.",
    "- **Your own lists** (`hands.py --lists reels-factory\\hand-lists.json`): a list name, then each book with its own white-box label, e.g. the 3 pattern examples (*Cómo hablar con tu hijo sobre…*, *5 cuentos para criar niños seguros y amables*, *5 libros para dormir a bebés de 0 a 2 años*).",
]

with open(PATH, encoding="utf-8") as f:
    text = f.read()
if INTRO not in text:
    block = INTRO + "\n" + "\n".join(LINES) + "\n\n"
    if WEEK + "\n" in text:
        text = text.replace(WEEK + "\n\n", WEEK + "\n\n" + block, 1) if WEEK + "\n\n" in text else text.replace(WEEK + "\n", WEEK + "\n\n" + block, 1)
    else:
        i = text.find("## Week")
        block = WEEK + "\n\n" + block
        text = text[:i] + block + text[i:] if i >= 0 else text.rstrip() + "\n\n" + block
else:
    missing = [l for l in LINES if l not in text]
    if missing:
        text = text.replace(INTRO + "\n", INTRO + "\n" + "\n".join(missing) + "\n", 1)
with open(PATH, "w", encoding="utf-8") as f:
    f.write(text)
print("changes.md: hand reels lines are in.")
