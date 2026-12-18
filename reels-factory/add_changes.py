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

MON = "**Monday 14 December:**"
MON_INTRO = MON + " reels are now **lists with books**, as the boss asked after the first samples.\n"
MON_LINES = [
    "- **Example list named:** pequenolector.es *24 libros sobre Felicidad para 7-9 años* (opened once with the team's OK; only the list name, the book titles and the card layout were noted). Their card: cover, title, author, short pitch, then Idioma / Edad / Extensión.",
    "- **New list reel:** the list title, then one card per book (*1 de 8*, cover, title, Edad and Idioma, the one-line pitch), and at the end the whole list at a glance with every title and cuentosconvalor.es. About 3.6 s per book, 20–35 s per reel.",
    "- **23 lists** instead of 15: Reyes, 3 to 5 years, high contrast for babies, verse for babies, emotions, reading as a family, other languages (Galician, Catalan, English), Christmas gifts for babies and for 2 to 6 years. A list with exactly the same books as another is skipped.",
    "- **Plan is lists first:** one list a day at 17:30 Madrid, the Christmas lists and *Nuestros 4 imprescindibles* first, the Reyes list after 27 December; book cards and reviews only after the 23 lists (they stay ready in reserve).",
    "- **Reels tab:** *Book list* is the first filter, the lists come first in date order, and the reel planned for today has a green **Today** tag.",
    "- **Lists calendar** (`output/lists.csv`, ⬇ *Lists calendar* on the Reels tab, also in ⬇ Export): one row per day with the date, the list name, how many books and the books, for Excel or the boss.",
    "- **Lists calendar** in the user guide (Reels, step 3) and the factory README; `add_docs.py` adds the guide line without touching the rest of the guide.",
    "- **List reels open with the book count** (*8 libros, uno a uno*) under the covers, so viewers know what follows. The Metricool note now says about 70 MB for the 28 dated reels (lists are longer).",
    "- **Competitors on Instagram:** 9 Spanish children's book publishers and shops (NubeOcho, Flamboyant, Kalandraka, Babidi-bú, Cuento de Luz, Combel, Infantilandia, Musarañas, Pequeño Lector) saved in `examples/instagram/competitors.json`, as the boss asked, with what each one's reels look like, plus 109 competitor list reels in the style the boss picked (`examples/instagram/competitor-reels.csv`: link, account, likes, format, language). Structure only, nothing copied.",
    "- **List reels in the competitor style:** each book card now has a white box on top with what the child gets from the book (from the team's pitch in book_lines.csv), a bigger cover, the title, and *Edad recomendada* at the bottom, like the list reels that do best on Instagram.",
    "- **Competitor patterns:** analysed the 109 reels (topic per book and parent-goal hooks win; a 'comment a word' ending multiplies comments). A list can now give each book its own label and end with its own call to action; The 3 examples are now regular lists (26 lists), planned 19-21 December right after the Christmas lists; their captions list 'label: book (age)' and the 'Comenta...' line.",
    "- **8 video types:** the 109 competitor reels sorted into 8 types (hand + cover + hook box, topic per book, creator to camera, hands-only stack, talking head, haul/shelf, ranking, text slide), with count, median likes and whether our factory can make each; new *type* column in `competitor-reels.csv`, summary in `competitors.json`.",
    "- **Ranking lists:** a list can show 1º, 2º, 3º badges in gold, silver and bronze instead of *1 de 5* (competitor type 'ranking'); new list *Nuestro top 5 de cuentos con valores* (27 lists).",
    "- **Flat lay lists:** a list can use a table background (competitor type 'hands-only stack or flat lay'): each cover lies on the table and the books already shown pile up at the bottom; new list *5 cuentos para leer en familia estas fiestas* (28 lists).",
    "- **Self-test checks the pattern lists:** a warning if a list built on the competitor patterns (topic per book, ranking, flat lay...) has not been made yet.",
    "- **'Comenta PALABRA' ending is a switch:** only the 5 pattern lists end with it for now. `comment_cta` in harness.py turns it on for every list (one word per list: BEBÉ, CUENTOS, NAVIDAD...), but only once someone or an auto-DM tool answers the comments with the links (boss to decide).",
    "- **Self-test** checks the lists too: at least 15 book lists, no list left without a date while book cards have one, and the lists calendar is made.",
]

with open(PATH, encoding="utf-8") as f:
    text = f.read().replace("\r\n", "\n")
added = 0
TUE = "**Tuesday 15 December:**"
TUE_INTRO = TUE + " reels polish while the real-hand clips are filmed.\n"
TUE_LINES = [
    "- **Inside Instagram's safe zone:** the list cards keep the title, age and text out of the bottom strip and right edge that Instagram covers with the caption and buttons (box, cover and age now end above y 1450 of 1920).",
    "- **Self-test checks the safe zone:** a warning if a book card's white box, cover, title and age would not fit above Instagram's caption and buttons (then shorten that line in book_lines.csv).",
    "- **Preview shows what Instagram covers:** a tick box on top of `output/preview.html` lays red over the parts of each reel that Instagram's header, caption and buttons hide.",
    "- **List cover = the list's title card:** the picture Instagram shows on the profile grid is now the title, the row of covers and \"N libros, uno a uno\" (it was book 1's card), all inside the grid's 3:4 crop.",
    "- **Preview shows the profile grid:** `output/preview.html` starts with how the Instagram profile will look after the next 12 reels (newest top left, covers cut to 3:4, date on each).",
    "- **Bigger list titles on the cover:** the title card's words are about a third bigger so they can be read on the profile grid; a word too long for the line now makes the text smaller instead of running off the edge.",
    "- **Title card from the first frame:** a list reel now opens on its full title card (no fade-in), because the first second decides whether people keep watching.",
    "- **Clearer last screen:** the list's end card starts below Instagram's header (the covers' tops were hidden), \"Guárdala para luego\" is now a white button with \"Todos los libros: enlace en la bio\" under it, and the self-test checks that the end card fits above the caption.",
    "- **How to post a list reel:** new one-page `reels-factory/POSTING-REELS.md` for whoever posts: pick, check, post in Metricool (cover, caption with 5 hashtags, music via Add audio), mark as posted.",
    "- **Posting guide in Spanish:** `reels-factory/PUBLICAR-REELS.md`, the same page for the team, with the dashboard's Spanish button names.",
    "- **Reyes list on time:** \"8 libros para regalar en Reyes\" now goes out on the first free day from 27 December (27 Dec); it had drifted to 6 January at 17:30, after the gifts are given.",
    "- **Self-test checks holiday dates:** a warning if a Navidad list is dated after 24 December or the Reyes list on or after 6 January.",
    "- **Videos made faster:** the factory makes several reels at once (one per processor core, up to 4), so the 28 list videos took 6 minutes instead of 8.5 in our test; the dashboard's progress bar works as before (`--workers 1` = one by one).",
]

WED = "**Wednesday 16 December:**"
WED_INTRO = WED + " the boss's feedback on the hand reels: real book sizes and a better cartoon hand.\n"
WED_LINES = [
    "- **Books at their real size:** new `reels-factory/book_sizes.json` with the size of all 39 books, read from each book's page on cuentosconvalor.es. List reels and hand reels now draw every cover at its real size compared with the others (Barquito 16 x 16 cm is clearly smaller than El ave rara 21,5 x 28 cm), standing on the same line, like the shop's own book list.",
    "- **Size under each title:** list cards show the size (\"16 × 16 cm\") under the book's name.",
    "- **Covers always fit:** each list picks the biggest cover size that still keeps every card inside the part of the screen Instagram doesn't cover (self-test still checks it).",
    "- **New cartoon hand:** redrawn from reference photos (in `samples/hands/reference/` in the project files): a left hand from the lower left, thumb in front of the book, fingers behind it, one clean outline. The hand is always the same size, so small and big books look small and big.",
    "- **Hand reels made faster:** `hands.py` makes several reels at once (`--workers`, like the factory) and turns a smaller picture of the hand, so 3 hand reels took 3 minutes instead of about 15 in our test. Filmed (real) mode uses at most 2 at once, to save memory.",
    "- **Self-test checks book sizes:** a warning if a book has no real size in `reels-factory/book_sizes.json` yet (it would get a guessed middle size), with where to find it.",
    "- **Posting guides mention real sizes:** POSTING-REELS.md and PUBLICAR-REELS.md say what to check (small books look small) and how to fix a wrong or missing size (Dimensiones on the shop page -> book_sizes.json).",
    "- **README explains the hand reels:** a *Hand reels* section in `reels-factory/README.md` (the 3 commands, cartoon or filmed, options, real sizes, where the videos go).",
    "- **User guide explains real sizes:** the Reels section says covers are drawn at their real size and where the sizes come from, mentions the hand reels, and *When something goes wrong* has a row for a book that looks the wrong size.",
    "- **Self-test checks the hand lists:** a warning if a book in `reels-factory/hand-lists.json` is not in the catalogue (a typo there used to stop `hands.py --lists` halfway).",
    "- **Posting guides cover hand reels:** POSTING-REELS.md and PUBLICAR-REELS.md say where the hand reels are and which caption to use.",
    "- **Self-test checks size against cover shape:** a warning if a book's cm don't match the shape of its cover (e.g. a square book typed as 16 × 28), so a typo in `book_sizes.json` is caught before the videos. All 39 books pass today (box sets are skipped: their photo is the box).",
]

THU = "**Thursday 17 December:**"
THU_INTRO = THU + " keeping the real book sizes right.\n"
THU_LINES = [
    "- **Size check against the shop:** `python reels-factory\\check_sizes.py` opens every book's page on cuentosconvalor.es and compares *Dimensiones* with `book_sizes.json` (about 25 seconds; today 36 the same, 0 different, 3 box sets with no size on the shop). `--fix` takes the shop's sizes.",
    "- **Past dates no longer stop a commit:** when the only Pinterest problem is dates that passed overnight, the self-test shows it as *to look at* (WARN) instead of *failed*, so the morning commit goes through. Press *Fix the dates* on the home screen as before.",
    "- **Online check includes the sizes:** `python selftest.py --online` (cmder; the dashboard's quick check stays offline) now also compares the real book sizes with the shop and says if any differ.",
    "- **Hand reels have captions:** `hands.csv` now has a ready-to-paste *caption* (same style as the list reels: the books with their labels, 5 hashtags) and a shop *link* with tracking, so a hand reel can be posted without writing anything. Both posting guides say where to find it.",
    "- **Lists calendar shows real sizes:** `lists.csv` (⬇ Lists calendar on the Reels tab) has two new columns: each book with its size, and the range from smallest to biggest (e.g. *16-25 cm*), so you can see at a glance which lists mix small and big books. Filled on the next video run or date move.",
    "- **Preview shows real sizes:** in `output/preview.html` each list reel says *Real sizes: 16-25 cm* under its title (or one size when all books are the same).",
    "- **Self-test checks hand reel captions:** the same rules as the list reels (exactly 5 hashtags, under 2,200 characters, a shop link with tracking), and a warning if `hands.csv` was made before captions existed.",
    "- **Command cheat sheet:** `reels-factory/COMMANDS.md`, every reels command on one page in plain words (daily check, making videos, hand reels, book sizes, putting reels online), with how long each takes.",
    "- **Cheat sheet in Spanish:** `reels-factory/COMANDOS.md`, the same page for the team in Spain (dashboard names as in the Spanish screen).",
    "- **Book sizes on the preview page:** `output/preview.html` starts with all 39 covers side by side from smallest (La oruga, 10 cm) to biggest (Esteban and Pegaplaneta, 29 cm), at their real sizes, with each size under the title: the boss's size point in one picture.",
    "- **Book sizes picture is exact:** covers with a plain white or black border on the shop get it trimmed (copies in `output/sizes/`), so each cover on the page is exactly its real size compared with the others.",
    "- **Docs point to the sizes picture:** the reels README and both cheat sheets say where to see all book sizes at once (top of `output/preview.html`).",
    "- **Missing sizes said up front:** every factory run starts with a note naming the books that have no real size yet (they get a middle size), so you don't need the self-test to find out. The hand reels (`hands.py`) say it too.",
    "- **Self-test spots out-of-date reels:** a warning when `book_sizes.json` or `book_lines.csv` was changed after the reels were made, so nobody posts or checks an old video or an old preview page.",
    "- **User guide:** *When something goes wrong* has a row for that warning (press Make the videos).",
    "- **Size check saved for Excel:** `check_sizes.py` also writes `output/sizes-check.csv` (book, our size, shop size, result: same / different / no size on the shop).",
    "- **Fix: partial hand reel runs keep the others:** `hands.py --only navidad` used to drop the other hand reels from `hands.csv`; it now keeps them and only replaces the ones it remade.",
]

FRI = "**Friday 18 December:**"
FRI_INTRO = FRI + " a cuter cartoon hand.\n"
FRI_LINES = [
    "- **Cartoon hand, the grip the team picked:** flat skin colour and one even dark outline; the thumb lies along the bottom of the cover, the fingers are folded behind the book as one round mitten shape, and the sleeve has a cuff. Same size as before, so real book sizes still show. Other grips can be tried with HAND_STYLE (b1, b2, b3, fingers, thumb). Sample: `samples/patterns/navidad-hand-v8-old-B.mp4` in the project files.",
    "- **Hand reels 7 times faster to draw:** the outline is now worked out only round the hand, not the whole picture (one book in the hand: 33 s before, 4.4 s now, same picture to the pixel).",
    "- **Cheat sheets: trying another grip:** COMMANDS.md and COMANDOS.md now have one line on how to make a hand reel with another way of holding the book, then go back to the default.",
    "- **A mistyped grip name is caught:** if HAND_STYLE is not one of the grips, hands.py stops with the list of names instead of quietly drawing a different hand.",
    "- **Self-test spots unfinished hand reels:** if a hand reel in hands.csv has no video or cover (a run that was stopped), Check everything says so and how to finish it.",
    "- **hands.csv keeps every hand reel:** a run with your own lists (--lists) or of all lists no longer drops the hand reels made before from hands.csv (only --only did); a reel whose files were deleted drops out.",
    "- **Holiday lists never land after their holiday:** when the dates move (Fix the dates), a Christmas list that no longer fits before 24 December now waits in reserve instead of getting a date in January, and the Reyes list only goes out between 27 December and 5 January. The Christmas lists also go before *Nuestros 4 imprescindibles*, so they still fit when few days are left. Tested with start dates 19, 22 and 24 December and 7 January.",
]

# 17 Dec clean-up (safe to run again): an earlier run added a second Thursday block after the dashboard merged the
# Thursday heading, and a line about bigger small-book lists that was never kept (true scale stays everywhere).
text = "\n".join(l for l in text.split("\n") if not l.startswith(("- **Lists of small books shown bigger:**", "- **Cuter cartoon hand:**", "- **Cartoon hand like in kids' cartoons:**")))
_heads = [l for l in text.split("\n") if l.startswith(THU_INTRO.strip()[:55])]
if len(_heads) > 1 and THU_INTRO.strip() in _heads:  # keep the merged heading (it has the dashboard lines too)
    _k = text.index(THU_INTRO.strip() + "\n")
    _e = text.find("\n\n", _k)
    text = text[:_k] + text[_e + 2:] if _e >= 0 else text[:_k]

for day, intro, lines, week in ((DAY, INTRO, LINES, "## Week of 7 December 2026\n\n"), (MON, MON_INTRO, MON_LINES, "## Week of 14 December 2026\n\n"), (TUE, TUE_INTRO, TUE_LINES, "## Week of 14 December 2026\n\n"), (WED, WED_INTRO, WED_LINES, "## Week of 14 December 2026\n\n"), (THU, THU_INTRO, THU_LINES, "## Week of 14 December 2026\n\n"), (FRI, FRI_INTRO, FRI_LINES, "## Week of 14 December 2026\n\n")):
    mark = intro.strip()[:55]  # our own intro line: another entry may start with the same day (e.g. the home screen)
    if mark not in text:
        block = intro + "\n".join(lines) + "\n\n"
        if week in text:
            text = text.replace(week, week + block, 1)
        elif "## Week of" in text:  # a new week goes on top, above the older weeks
            k = text.index("## Week of")
            text = text[:k] + week + block + text[k:]
        else:
            text = text.rstrip() + "\n\n" + week + block
        added += len(lines)
    else:
        start = text.index(mark)
        end = text.find("\n\n", start)
        end = len(text) if end < 0 else end
        missing = [l for l in lines if l[:40] not in text[start:end]]
        if missing:
            text = text[:end] + "\n" + "\n".join(missing) + text[end:]
        added += len(missing)
with open(PATH, "w", encoding="utf-8") as f:
    f.write(text)
print(f"changes.md: {added} line(s) added." if added else "changes.md: already up to date.")
