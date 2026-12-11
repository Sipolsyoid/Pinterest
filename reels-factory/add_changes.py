"""
Adds today's lines to changes.md, keeping everything already there (yours included).
Run from the repo folder:  python reels-factory\\add_changes.py
Safe to run again: a line that is already there is not added twice.
"""
import os

HERE = os.path.dirname(os.path.abspath(__file__))
PATH = os.path.join(os.path.dirname(HERE), "changes.md")
DAY = "**Friday 11 December:**"
INTRO = DAY + " new **reels factory** (`reels-factory/`), in the style of pequenolector.es, as the boss asked.\n"
LINES = [
    "- **Example source files:** 4 pequenolector.es pages (home, a book list, a book review, all categories) saved once as `examples/pequenolector/*.json`. Only the structure is kept (parts, order, lengths, title formulas), not their texts or pictures. Nothing browses the site on a run.",
    "- **Harness** (`harness.py`): reads the examples and writes 3 templates, each saying which example it came from: **ficha** (book card, 9 s), **reseña** (their \"Nuestra reseña\" in 4 beats, 14 s), **lista** (\"N libros de … para niños\", numbered covers).",
    "- **Factory** (`factory.py`): fills the templates with our 39 books: 39 fichas, 39 reseñas, 10 lists (by age, bedtime, Christmas, in class, values, Pegaplaneta, the caterpillars, the fables), with captions (5 hashtags), shop links with tracking, `reels.csv` and `preview.html`. ★ books first in every list.",
    "- **The words on screen** are in `book_lines.csv`, one row per book, drafts from our catalogue (the 4 ★ books rewritten by hand): the team rewrites any line in Excel and signs it in `checked`.",
    "- **Reels tab** on the dashboard: every reel playable, filter by kind, Copy caption, Shop page, ⬇ book_lines.csv, ⬇ reels.csv and ⬇ Metricool, and **Make the reels** (templates + one picture per reel in about 20 s; videos with one cmder line). Logged in Activity.",
    "- **Suggested dates** in reels.csv and on the Reels tab: one reel a day at 17:30 Madrid (the Instagram plan keeps 20:00), 28 days from tomorrow: the 4 ★ books and the Christmas list first, until 23 Dec; then lists, reviews and book cards in turn, never the same book two days running. The other 60 stay in reserve.",
    "- **Metricool file** for the 28 dated reels (`output/metricool.json`), same format as the Instagram plan. Metricool fetches the videos from GitHub: `factory.py --copy-online` puts them (about 45 MB) in `reels/`, ready to push. Not pushed yet: waiting for the go-ahead.",
    "- **Overview shows the reels too:** a *factory reels this week* count, a *Reels only* filter, and each dated reel in the 7-day list; click one to play it large with Copy caption.",
    "- **✎ Words on screen** on the Reels tab: pick a book, rewrite its 4 lines (the pitch is kept to 150 characters, like pequenolector), save: your name goes in *checked*, its pictures are remade at once, and the edit shows in Activity. No Excel needed.",
    "- **5 more book lists** (15 in all), like pequenolector's *Emociones y Valores* and *Formatos de Libro*: effort, friendship, bilingual español-inglés, stories in verse, and *Nuestros 4 imprescindibles* (the ★ books, dated 17 Dec, right after the Christmas list). Value lists need at least 3 books, so family and self-esteem wait for one more book each.",
    "- **user-guide.md** has a *Reels* section and a new line in *When something goes wrong*; **demo-script.md** has a 2-minute Reels step and the 2 new questions for the boss (what \"trains the model\" means; OK to put the dated reels online).",
    "- **Reels caption check** in the self-test, like Instagram's: exactly 5 hashtags, no two reels with the same caption, under Instagram's 2,200 characters, every link to the shop with tracking, every dated reel a real video; `--online` also opens every reel's shop link. Book lists now link to the whole illustrated-books catalogue instead of the home page.",
    "- **ES / EN** now covers the Reels tab, the words editor and the reels on the Overview (Ficha del libro, Nuestra reseña, Lista de libros…); the reels' own Spanish text is unchanged.",
    "- **🎬 Make the videos** button on the Reels tab: the reel videos (about 7 minutes) are made in the background with a progress bar, like the Instagram posts, so nobody needs cmder. Logged in Activity.",
    "- **🖨 Weekly plan** now shows the dated factory reels (Instagram, 17:30) next to the pins, and the **Books** table on the Overview has *Factory reels* and *Next reel* columns.",
    "- **⬇ Export everything** now also holds the factory reels plan (reels/reels.csv and reels/metricool.json), and the Weekly plan marks reels about the ★ books with a star.",
    "- **User guide** and **demo script**: the Weekly plan, Export and Books table now mention the factory reels.",
    "- **⚠ Dates passed** box now covers the factory reels too, with **Move the factory reels to start tomorrow** (same reels, new dates, under a second; logged in Activity). The self-test warns when a reel date has passed.",
    "- **Mark as posted** on each reel (Reels tab): ticks it off with your name and the time, the Reels tab counts how many are on Instagram, and **Move** leaves a posted reel's date alone (it is not in the Metricool file any more). Logged in Activity.",
    "- **Overview** shows ✔ Posted on reels already ticked off, and the reels counter says how many of this week's reels are still to post.",
    "- **🖨 Weekly plan** shows ✔ posted by (name) on reels already ticked off.",
    "- **Reels tab filters**: *Still to post* and *Posted*, together with the kind buttons (e.g. reviews still to post).",
    "- **Demo script** and **user guide**: Mark as posted and the new filters.",
    "- **Self-test** has a new *reels* line (examples → templates → lines → last run).",
]

with open(PATH, encoding="utf-8") as f:
    text = f.read().replace("\r\n", "\n")
if DAY not in text:
    head = "## Week of 7 December 2026\n\n"
    block = INTRO + "\n".join(LINES) + "\n\n"
    text = text.replace(head, head + block, 1) if head in text else text.rstrip() + "\n\n" + block
    added = len(LINES)
else:
    start = text.index(DAY)
    end = text.find("\n\n", start)
    end = len(text) if end < 0 else end
    block = text[start:end]
    missing = [l for l in LINES if l[:40] not in block]
    if missing:
        text = text[:end] + "\n" + "\n".join(missing) + text[end:]
    added = len(missing)
with open(PATH, "w", encoding="utf-8") as f:
    f.write(text)
print(f"changes.md: {added} line(s) added for Friday 11 December." if added else "changes.md: already up to date.")
