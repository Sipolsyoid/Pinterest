# Reels factory

Makes Instagram reels in the style of **pequenolector.es**, from our own catalogue.
The boss's steps: example source files → harness → templates → factory → reels. No browsing the website on each run.

```
examples/pequenolector/*.json   the 4 example pages, saved once (structure only, see SOURCE.md)
        │  harness.py            reads the examples, "learns" their rules
        ▼
templates/*.json                ficha, resena, lista: order of the parts, length limits, title formulas
        │  factory.py            fills them with our books (books.json, pins_config.json, covers, book_lines.csv, book_sizes.json)
        ▼
output/<template>/*.mp4 + .jpg  1080x1920, 30 fps, H.264 + silent AAC
output/reels.csv                one row per reel: id, books, seconds, files, caption (5 hashtags), shop link with tracking
output/metricool.json           the dated reels in Metricool's format (videos fetched from GitHub reels/)
output/preview.html             every reel on one page, the profile grid after the next 12, and a "what Instagram covers" tick box
```

## Run (cmder, one line each)

All the commands, in plain words with how long each takes: `COMMANDS.md`.

```
cd /d C:\laragon\www\pinterest && python reels-factory\harness.py
cd /d C:\laragon\www\pinterest && python reels-factory\factory.py --stills
cd /d C:\laragon\www\pinterest && python reels-factory\factory.py
```

`--stills` makes one picture per reel in about 20 seconds: use it to check the words. Without it, the videos (about 5 minutes for all). Several reels are made at once, one per processor core up to 4 (`--workers 1` = one by one).
Dates: one reel a day at 17:30 Madrid for 28 days from tomorrow (`--start`, `--days`, `--time`), ★ books and Christmas first, the Reyes list on the first free day from 27 December; the rest stay in reserve. `--redate` only gives the reels already made new dates (under a second, nothing is drawn): the dashboard's ⚠ box uses it.
To schedule in Metricool: `python reels-factory\factory.py --copy-online` copies the 28 dated reels (about 70 MB since the lists got longer) to `reels\`; push it, then load `output\metricool.json`.
Options: `--template ficha|resena|lista`, `--only barquito`, `--star` (the 4 lead books + the lists).

Every run also writes `output/lists.csv`, the **lists calendar**: one row per dated book list (date, time, list, how many books, the books, video). The self-test warns if there are fewer than 15 lists, if a list has no date while book cards do, or if lists.csv is missing.

**Competitor patterns (14 Dec).** `examples/instagram/competitor-reels.csv` holds 109 competitor list reels (link, account, video type, likes, format). Five lists in `harness.py` use what works there (`pick:` groups: hand-picked books, each with its own `label`): topic per book (*Cómo hablar con tu hijo sobre…*), a "Para que…" box, `"rank": true` (1º/2º/3º badges) and `"layout": "flatlay"` (covers on a wooden table). A list's `cta` replaces the last line of the end card and is added to the caption. **`comment_cta`** in `harness.py` (off by default) gives every list a "Comenta PALABRA y te mandamos los enlaces" ending. Only turn it on once someone, or an auto-DM tool, answers those comments with the links.
**Made for Instagram (15 Dec).** Everything that must be read sits between `SAFE_TOP` and `SAFE_BOTTOM` (190 and 1500 of 1920 px), above Instagram's caption and buttons; the self-test checks every book card and end card, and warns if a holiday list is dated after its holiday. The cover picture (.jpg, also Metricool's `videoThumbnailUrl`) is the list's title card, which fits the profile grid's 3:4 crop, and a list reel shows it whole from the first frame. The end card asks people to save the list ("Guárdala para luego"). How to post: `POSTING-REELS.md` (English), `PUBLICAR-REELS.md` (Spanish).

Needs Pillow and ffmpeg (`python -m pip install pillow imageio-ffmpeg`).

## The 3 templates (what we took from pequenolector.es)

| Template | Their page | Our reel |
|---|---|---|
| **ficha** (9 s) | the book cards in their lists: cover, title, facts (age, language), a one-line pitch, always in the same order | the book, its facts as chips, then the pitch; end card with the shop |
| **resena** (13 s) | "Nuestra reseña": pitch → story ending in a question → format and feeling → when to read it + something to do with the child | the same 4 paragraphs, one per beat, with progress dots |
| **lista** (20–35 s), **the main reel** since 14 Dec | "N libros sobre … para …" (example: *24 libros sobre Felicidad para 7-9 años*): one catalogue sorted many ways (age, topic, moment, series) | the list title, then one card per book in their card order (*1 de 8*, a white box with what the child gets or the topic, cover, title, *Edad recomendada*, 3.6 s each), then the whole list at a glance (a ranking list shows 1º, 2º, 3º badges; a flat-lay list puts the covers on a table): 28 lists (age, bedtime, Christmas, Reyes, in class, values, emotions, family, bilingual, other languages, verse, high contrast, the series, our 4 must-haves, and 5 hand-picked `pick:` lists built on the competitor patterns, e.g. *Cómo hablar con tu hijo sobre…*); a list with the same books as another is skipped |

Left out on purpose: star ratings and page counts (we have no reader ratings or page numbers), and their texts and pictures.

## The words on screen: book_lines.csv

One row per book: `pitch`, `story`, `format`, `when`, `checked`. The first run writes **drafts** built from our catalogue.
Open it in Excel, rewrite what sounds wrong, put your name in `checked`, save, run the factory again.
The factory never overwrites a row that is already there; `python selftest.py` says how many rows are checked.

## Real book sizes: book_sizes.json

The size of each book (width × height in cm), read from its page on cuentosconvalor.es ("Dimensiones"), 16 Dec 2026.
List reels and hand reels draw every cover at its real size compared with the others (29 cm = the biggest), all standing
on the same line, and print the size under the title. A new book with no size gets a middle size; add a row to fix it.
For box sets the size of the box is used.
`python selftest.py` warns if a book has no size yet, or if its size doesn't match the shape of its cover (a typo such as 16 × 28 for a square book; box sets are skipped).
To see all the sizes at once, open `output/preview.html`: it starts with **Book sizes**, every cover side by side from smallest to biggest at its real size.
When the shop changes, `python reels-factory\check_sizes.py` compares every size with *Dimensiones* on cuentosconvalor.es (read only; `--fix` takes the shop's sizes).

## Hand reels: hands.py

The same lists as the factory, but a **hand holds each book** (the boss's competitor example, 14 Dec). `factory.py` is only read, never changed.

```
cd /d C:\laragon\www\pinterest && python reels-factory\hands.py --stills
cd /d C:\laragon\www\pinterest && python reels-factory\hands.py
cd /d C:\laragon\www\pinterest && python reels-factory\hands.py --style real
```

- **cartoon** (default): an illustrated kids'-cartoon left hand (flat colour, one even outline), the grip the team picked on 18 Dec: thumb along the bottom of the cover, fingers folded behind the book. Always the same size, so small books look small next to it. Other grips for trying out: `set "HAND_STYLE=b1"` (or b2, b3, fingers, thumb) before the command; a wrong name stops with the list, and the run says which grip it draws.
- **real**: your own clips of a hand holding a green card (how to film: `FILMING-HANDS.md`, put them in `hand-clips\`). Each cover is pasted onto the card and the fingers stay in front. Needs numpy once: `python -m pip install numpy`.
- Options: `--only navidad` (lists whose name has that word), `--stills` (one picture per reel, fast), `--workers 2` (how many at once; filmed mode uses at most 2 to save memory), `--lists hand-lists.json` (your own lists: a title, a style, an optional `cta`, and books with a `label`).
- Covers are never redrawn, only resized or tilted, and drawn at their real size (`book_sizes.json`).
- Output: `output/hands/<style>/lista-*.mp4` + `.jpg` and `hands.csv`. Nothing is published.

## "Trains the model"

Here it means: every rule in a template comes from an example file and says which one (`derived_from`).
Save another page as an example, run `harness.py`, and the templates follow. No AI model is trained.

Nothing here publishes anything. `output/` is not committed (videos are large); put it online like `instagram/` when the boss picks which reels go out.
