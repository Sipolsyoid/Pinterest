"""
Adds Friday 11 December's lines to changes.md, keeping everything already there.
Run once from the repo folder:  python reels-factory\\add_changes.py
Running it again changes nothing (it checks first).
"""
import os

HERE = os.path.dirname(os.path.abspath(__file__))
PATH = os.path.join(os.path.dirname(HERE), "changes.md")
ENTRY = '**Friday 11 December:** new **reels factory** (`reels-factory/`), in the style of pequenolector.es, as the boss asked.\n- **Example source files:** 4 pequenolector.es pages (home, a book list, a book review, all categories) saved once as `examples/pequenolector/*.json`. Only the structure is kept (parts, order, lengths, title formulas), not their texts or pictures. Nothing browses the site on a run.\n- **Harness** (`harness.py`): reads the examples and writes 3 templates, each saying which example it came from: **ficha** (book card, 9 s), **reseña** (their "Nuestra reseña" in 4 beats, 14 s), **lista** ("N libros de … para niños", numbered covers).\n- **Factory** (`factory.py`): fills the templates with our 39 books: 39 fichas, 39 reseñas, 10 lists (by age, bedtime, Christmas, in class, values, Pegaplaneta, the caterpillars, the fables), with captions (5 hashtags), shop links with tracking, `reels.csv` and `preview.html`. ★ books first in every list. Test run: the 18 reels of the 4 lead books + lists made and checked (1080x1920, H.264, 9–15 s).\n- **The words on screen** are in `book_lines.csv`, one row per book, drafts from our catalogue: the team rewrites any line in Excel and signs it in `checked`.\n- **Reels tab** on the dashboard: every reel playable, filter by kind, Copy caption, Shop page, ⬇ book_lines.csv and ⬇ reels.csv, and **Make the reels** (templates + one picture per reel in about 20 s; videos with one cmder line). Logged in Activity.\n- **Suggested dates** in reels.csv and on the Reels tab: one reel a day at 17:30 Madrid (the Instagram plan keeps 20:00), 28 days from tomorrow: the 4 ★ books and the Christmas list first, until 23 Dec; then lists, reviews and book cards in turn, never the same book two days running. The other 60 stay in reserve. Options: `--start`, `--days`, `--time`.\n- **Metricool file** for the 28 dated reels (`output/metricool.json`, ⬇ Metricool on the Reels tab), same format as the Instagram plan. Metricool fetches the videos from GitHub: `factory.py --copy-online` puts the 28 dated reels (about 45 MB) in `reels/`, ready to push. Not pushed yet: waiting for the go-ahead.\n- **Self-test** has a new *reels* line (examples → templates → lines → last run).\n\n'

with open(PATH, encoding="utf-8") as f:
    text = f.read()
if "**Friday 11 December:**" in text:
    print("changes.md already has Friday 11 December: nothing to do.")
else:
    head = "## Week of 7 December 2026\n\n"
    if head in text:
        text = text.replace(head, head + ENTRY, 1)
    else:
        text = text.rstrip() + "\n\n" + ENTRY
    with open(PATH, "w", encoding="utf-8") as f:
        f.write(text)
    print("changes.md: added Friday 11 December.")
