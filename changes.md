# What changed

The newest week first. Each line is something the team will notice on the dashboard or in the files; the commits have the details. Nothing here publishes anything: the pins go live only when the files are uploaded to Pinterest, and the Instagram plan only when it is loaded in Metricool.

## Week of 14 December 2026

**Thursday 17 December:** keeping the real book sizes right.
- **Size check against the shop:** `python reels-factory\check_sizes.py` opens every book's page on cuentosconvalor.es and compares *Dimensiones* with `book_sizes.json` (about 25 seconds; today 36 the same, 0 different, 3 box sets with no size on the shop). `--fix` takes the shop's sizes.
- **Past dates no longer stop a commit:** when the only Pinterest problem is dates that passed overnight, the self-test shows it as *to look at* (WARN) instead of *failed*, so the morning commit goes through. Press *Fix the dates* on the home screen as before.
- **Online check includes the sizes:** `python selftest.py --online` (cmder; the dashboard's quick check stays offline) now also compares the real book sizes with the shop and says if any differ.
- **Hand reels have captions:** `hands.csv` now has a ready-to-paste *caption* (same style as the list reels: the books with their labels, 5 hashtags) and a shop *link* with tracking, so a hand reel can be posted without writing anything. Both posting guides say where to find it.
- **Lists calendar shows real sizes:** `lists.csv` (⬇ Lists calendar on the Reels tab) has two new columns: each book with its size, and the range from smallest to biggest (e.g. *16-25 cm*), so you can see at a glance which lists mix small and big books. Filled on the next video run or date move.
- **Preview shows real sizes:** in `output/preview.html` each list reel says *Real sizes: 16-25 cm* under its title (or one size when all books are the same).
- **Self-test checks hand reel captions:** the same rules as the list reels (exactly 5 hashtags, under 2,200 characters, a shop link with tracking), and a warning if `hands.csv` was made before captions existed.
- **Command cheat sheet:** `reels-factory/COMMANDS.md`, every reels command on one page in plain words (daily check, making videos, hand reels, book sizes, putting reels online), with how long each takes.
- **Cheat sheet in Spanish:** `reels-factory/COMANDOS.md`, the same page for the team in Spain (dashboard names as in the Spanish screen).
- **Book sizes on the preview page:** `output/preview.html` starts with all 39 covers side by side from smallest (La oruga, 10 cm) to biggest (Esteban and Pegaplaneta, 29 cm), at their real sizes, with each size under the title: the boss's size point in one picture.
- **Book sizes picture is exact:** covers with a plain white or black border on the shop get it trimmed (copies in `output/sizes/`), so each cover on the page is exactly its real size compared with the others.
- **Docs point to the sizes picture:** the reels README and both cheat sheets say where to see all book sizes at once (top of `output/preview.html`).
- **Missing sizes said up front:** every factory run starts with a note naming the books that have no real size yet (they get a middle size), so you don't need the self-test to find out. The hand reels (`hands.py`) say it too.
- **Self-test spots out-of-date reels:** a warning when `book_sizes.json` or `book_lines.csv` was changed after the reels were made, so nobody posts or checks an old video or an old preview page.
- **User guide:** *When something goes wrong* has a row for that warning (press Make the videos).

**Thursday 17 December:** keeping the real book sizes right; and a more professional dashboard look (nothing moved, every button is where it was).
- **Size check against the shop:** `python reels-factory\check_sizes.py` opens every book's page on cuentosconvalor.es and compares *Dimensiones* with `book_sizes.json` (about 25 seconds; today 36 the same, 0 different, 3 box sets with no size on the shop). `--fix` takes the shop's sizes.
- **Past dates no longer stop a commit:** when the only Pinterest problem is dates that passed overnight, the self-test shows it as *to look at* (WARN) instead of *failed*, so the morning commit goes through. Press *Fix the dates* on the home screen as before.
- **Online check includes the sizes:** `python selftest.py --online` (cmder; the dashboard's quick check stays offline) now also compares the real book sizes with the shop and says if any differ.
- **Hand reels have captions:** `hands.csv` now has a ready-to-paste *caption* (same style as the list reels: the books with their labels, 5 hashtags) and a shop *link* with tracking, so a hand reel can be posted without writing anything. Both posting guides say where to find it.
- **Lists calendar shows real sizes:** `lists.csv` (⬇ Lists calendar on the Reels tab) has two new columns: each book with its size, and the range from smallest to biggest (e.g. *16-25 cm*), so you can see at a glance which lists mix small and big books. Filled on the next video run or date move.
- **Preview shows real sizes:** in `output/preview.html` each list reel says *Real sizes: 16-25 cm* under its title (or one size when all books are the same).
- **Self-test checks hand reel captions:** the same rules as the list reels (exactly 5 hashtags, under 2,200 characters, a shop link with tracking), and a warning if `hands.csv` was made before captions existed.
- **Command cheat sheet:** `reels-factory/COMMANDS.md`, every reels command on one page in plain words (daily check, making videos, hand reels, book sizes, putting reels online), with how long each takes.
- **Cheat sheet in Spanish:** `reels-factory/COMANDOS.md`, the same page for the team in Spain (dashboard names as in the Spanish screen).
- **Book sizes on the preview page:** `output/preview.html` starts with all 39 covers side by side from smallest (La oruga, 10 cm) to biggest (Esteban and Pegaplaneta, 29 cm), at their real sizes, with each size under the title: the boss's size point in one picture.
- **Home screen:** a small brand line on top, the calm green colours, clean line icons instead of emoji, a white status card with a coloured edge and a *Next step* label, flatter buttons. Works in light and dark.
- **All tools page:** the same colours and font; tabs are quieter (the open one is green), cards have soft shadows, buttons and filters are green when chosen. Channel colours (Pinterest red, Instagram pink) stay on the tags.
- **Weekly plan page:** the same green and font, a green edge on top of the sheet, a green Print button. It prints exactly as before.
- **Help sheet (Help on the home screen):** the same look as the home screen, with the same icons as the big buttons, so what you print matches what you see.
- **On a phone:** the All tools page no longer scrolls sideways (the tabs wrap onto two rows, so *Activity* is visible: before, the page was 459 px wide on a 375 px phone), and the *Your name* box on the home screen has its own row instead of being squeezed.
- **Reels and Activity tabs have proper margins:** they were glued to the left edge of the window (0 px), unlike the other tabs; now they line up with Overview, Pinterest and Instagram (24 px).
- **Story tags have their colour back:** the *Story* tag on Instagram posts and the old-dates box had a broken colour code, so they showed no background; fixed. In dark mode the Reel, Post, Story and *Goes live on upload* tags now use soft dark colours instead of bright pastel ones.
- **Dark mode, last bright spots:** the pink placeholder for pictures not made yet, the red striped *missing picture* box and the grey track of the progress bars now use dark tones too.
- **Spanish screen, two leftovers translated:** the Activity tab showed half-English lines (*Moved the pines to start desde 11 dic*), now *Movió los pines para empezar desde 11 dic*; on the Overview, *lanzamiento pin* is now *pin de lanzamiento*.
- **Home screen with the keyboard:** your name at the top (to change it) can now be reached with Tab and opened with Enter; before, it only worked with a mouse. Every link and button on the home screen shows a clear green outline when reached with Tab.
- **Weekly plan in Spanish:** with the dashboard set to *Español*, *See this week* now shows the whole page in Spanish (title, days, counts, post types, footer), ready to print for the team in Spain. In English it is unchanged.

**Wednesday 16 December:** the boss's feedback on the hand reels: real book sizes and a better cartoon hand.
- **Books at their real size:** new `reels-factory/book_sizes.json` with the size of all 39 books, read from each book's page on cuentosconvalor.es. List reels and hand reels now draw every cover at its real size compared with the others (Barquito 16 x 16 cm is clearly smaller than El ave rara 21,5 x 28 cm), standing on the same line, like the shop's own book list.
- **Size under each title:** list cards show the size ("16 × 16 cm") under the book's name.
- **Covers always fit:** each list picks the biggest cover size that still keeps every card inside the part of the screen Instagram doesn't cover (self-test still checks it).
- **New cartoon hand:** redrawn from reference photos (in `samples/hands/reference/` in the project files): a left hand from the lower left, thumb in front of the book, fingers behind it, one clean outline. The hand is always the same size, so small and big books look small and big.
- **Hand reels made faster:** `hands.py` makes several reels at once (`--workers`, like the factory) and turns a smaller picture of the hand, so 3 hand reels took 3 minutes instead of about 15 in our test. Filmed (real) mode uses at most 2 at once, to save memory.
- **Self-test checks book sizes:** a warning if a book has no real size in `reels-factory/book_sizes.json` yet (it would get a guessed middle size), with where to find it.
- **Lists of small books shown bigger:** in a list where every book is small (e.g. all baby books, 16 x 16 cm), the biggest book of the list now fills the space, so the covers are readable; sizes between the books of one list stay true and the cm label is unchanged (switch: `LIST_SCALE` in factory.py).
- **Posting guides mention real sizes:** POSTING-REELS.md and PUBLICAR-REELS.md say what to check (small books look small) and how to fix a wrong or missing size (Dimensiones on the shop page -> book_sizes.json).
- **README explains the hand reels:** a *Hand reels* section in `reels-factory/README.md` (the 3 commands, cartoon or filmed, options, real sizes, where the videos go).
- **User guide explains real sizes:** the Reels section says covers are drawn at their real size and where the sizes come from, mentions the hand reels, and *When something goes wrong* has a row for a book that looks the wrong size.
- **Self-test checks the hand lists:** a warning if a book in `reels-factory/hand-lists.json` is not in the catalogue (a typo there used to stop `hands.py --lists` halfway).
- **Posting guides cover hand reels:** POSTING-REELS.md and PUBLICAR-REELS.md say where the hand reels are and which caption to use.
- **Self-test checks size against cover shape:** a warning if a book's cm don't match the shape of its cover (e.g. a square book typed as 16 × 28), so a typo in `book_sizes.json` is caught before the videos. All 39 books pass today (box sets are skipped: their photo is the box).

**Tuesday 15 December:** home screen.
- **Much simpler (after feedback that it was confusing):** home now shows only the big card, the 2–3 big buttons, and **🧰 All tools** / **❓ Help** at the bottom. *Coming next*, *Today at this computer* and the question list moved off home (the week view, the Activity tab and the printed help sheet still have them). The card itself says *Press "Check everything" once today* until someone has.
- **Calmer full dashboard (🧰 All tools):** the long *How to use this page* box starts closed (**? Help** opens it) and the two red *Check again* boxes are gone from the Overview; 🔍 *Check everything* on home does that job.
- **Last check, who and when:** under the big card, *Checked today at 09:35 · sīpols · 15 passed, 1 to look at*. If nobody has pressed **🔍 Check everything** yet today, it says so in orange.
- **★ on lead books:** the *Coming next* pictures show a gold star on posts about the 4 lead books, like the weekly plan.
- **Says what has passed:** the orange card now names it, e.g. *6 pins, 8 Instagram posts and 2 reels with a date in the past*. **See everything →** under *Today at this computer* opens the Activity tab, every button is big enough to tap on a phone, and the how-to sheet says *Once a day: Check everything*.

**Tuesday 15 December:** reels polish while the real-hand clips are filmed.
- **Inside Instagram's safe zone:** the list cards keep the title, age and text out of the bottom strip and right edge that Instagram covers with the caption and buttons (box, cover and age now end above y 1450 of 1920).
- **Self-test checks the safe zone:** a warning if a book card's white box, cover, title and age would not fit above Instagram's caption and buttons (then shorten that line in book_lines.csv).
- **Preview shows what Instagram covers:** a tick box on top of `output/preview.html` lays red over the parts of each reel that Instagram's header, caption and buttons hide.
- **List cover = the list's title card:** the picture Instagram shows on the profile grid is now the title, the row of covers and "N libros, uno a uno" (it was book 1's card), all inside the grid's 3:4 crop.
- **Preview shows the profile grid:** `output/preview.html` starts with how the Instagram profile will look after the next 12 reels (newest top left, covers cut to 3:4, date on each).
- **Bigger list titles on the cover:** the title card's words are about a third bigger so they can be read on the profile grid; a word too long for the line now makes the text smaller instead of running off the edge.
- **Title card from the first frame:** a list reel now opens on its full title card (no fade-in), because the first second decides whether people keep watching.
- **Clearer last screen:** the list's end card starts below Instagram's header (the covers' tops were hidden), "Guárdala para luego" is now a white button with "Todos los libros: enlace en la bio" under it, and the self-test checks that the end card fits above the caption.
- **How to post a list reel:** new one-page `reels-factory/POSTING-REELS.md` for whoever posts: pick, check, post in Metricool (cover, caption with 5 hashtags, music via Add audio), mark as posted.
- **Posting guide in Spanish:** `reels-factory/PUBLICAR-REELS.md`, the same page for the team, with the dashboard's Spanish button names.
- **Reyes list on time:** "8 libros para regalar en Reyes" now goes out on the first free day from 27 December (27 Dec); it had drifted to 6 January at 17:30, after the gifts are given.
- **Self-test checks holiday dates:** a warning if a Navidad list is dated after 24 December or the Reyes list on or after 6 January.
- **Videos made faster:** the factory makes several reels at once (one per processor core, up to 4), so the 28 list videos took 6 minutes instead of 8.5 in our test; the dashboard's progress bar works as before (`--workers 1` = one by one).

**Monday 14 December:** list reels with a **hand holding each book**, as the boss asked ("hands cartoon or real human"), free options only.
- **Cartoon hand** (`reels-factory/hands.py`): the same lists as the factory, each book held by a drawn hand that slides in and moves gently; white box on top, age at the bottom, the factory's intro and end cards. The cover is only resized or tilted, never redrawn, so it stays exact. Output in `reels-factory/output/hands/cartoon/`.
- **Real hand, filmed once** (`hands.py --style real`): film 4 short phone clips of a hand holding a green card (`reels-factory/FILMING-HANDS.md`), put them in `reels-factory/hand-clips/`, and every list gets your real hand, with the cover on the card and the fingers in front. Needs `python -m pip install numpy` once.
- **Your own lists** (`hands.py --lists reels-factory\hand-lists.json`): a list name, then each book with its own white-box label, e.g. the 3 pattern examples (*Cómo hablar con tu hijo sobre…*, *5 cuentos para criar niños seguros y amables*, *5 libros para dormir a bebés de 0 a 2 años*).

**Monday 14 December:** a **simple home screen**, as the boss asked ("even a 5-year-old could use it").
- Opening the dashboard now shows one big card (✅ *Everything is ready* or ⏰ *Some dates have passed*) and three giant buttons: ⏰ **Fix the dates** (only when needed, about 1 minute, does pins, Instagram and reels in one go), 🔍 **Check everything** (the self-test, 5 seconds) and 📅 **See this week**.
- **Coming next:** the next 4 posts with their pictures, day, time and channel.
- English or Spanish with one button, light or dark, and it works on a phone.
- Everything else is one click away: **🧰 All tools** (and **🏠 Home** to come back).
- **Clear answers:** each big button says what it does when you point at it, and finishing shows one big 🎉 *All good!* or *Dates fixed! Nothing was published.*
- **🧰 All tools** is a real button now (for files and details), and **👥 Today at this computer** shows the last 3 things people did today, so nobody fixes the dates twice.
- **Says what to do:** the big card always ends with a 👉 line (*Nothing to do now. Open this page again tomorrow morning.*). Click a *Coming next* picture to see it large with its text and a big **📋 Copy text** button, ready to paste into Pinterest or Instagram.
- **In Spanish too:** *Hoy en este ordenador* now reads in Spanish (*Revisión: 16 correctas…*, *Abrió el plan semanal*), and a **❓ Need help?** box answers the 3 questions people ask: does a button publish anything (no), did I break the dates (no, press the orange button), what if something is red.
- **🖨 How-to sheet** (`publisher-dashboard/howto.html`): one A4 page in English and Spanish with the 4 steps as big pictures, to print and stick next to the computer. Opens from *Need help?*
- **First-time friendly:** the name box says why it asks (*So the team can see who did what*) and clicking your name changes it; an empty plan shows 📭 *Nothing planned for the next 7 days* with what to do, instead of *0 posts*; everything works with the keyboard alone (Tab, Enter, Esc) with a clear orange focus ring.
- First use: Fix the dates moved 6 pins, 8 Instagram posts and 2 reels to start 15 Dec; Check everything passed 16 of 16.

**Monday 14 December:** reels are now **lists with books**, as the boss asked after the first samples.
- **Example list named:** pequenolector.es *24 libros sobre Felicidad para 7-9 años* (opened once with the team's OK; only the list name, the book titles and the card layout were noted). Their card: cover, title, author, short pitch, then Idioma / Edad / Extensión.
- **New list reel:** the list title, then one card per book (*1 de 8*, cover, title, Edad and Idioma, the one-line pitch), and at the end the whole list at a glance with every title and cuentosconvalor.es. About 3.6 s per book, 20–35 s per reel.
- **23 lists** instead of 15: Reyes, 3 to 5 years, high contrast for babies, verse for babies, emotions, reading as a family, other languages (Galician, Catalan, English), Christmas gifts for babies and for 2 to 6 years. A list with exactly the same books as another is skipped.
- **Plan is lists first:** one list a day at 17:30 Madrid, the Christmas lists and *Nuestros 4 imprescindibles* first, the Reyes list after 27 December; book cards and reviews only after the 23 lists (they stay ready in reserve).
- **Reels tab:** *Book list* is the first filter, the lists come first in date order, and the reel planned for today has a green **Today** tag.
- **Lists calendar** (`output/lists.csv`, ⬇ *Lists calendar* on the Reels tab, also in ⬇ Export): one row per day with the date, the list name, how many books and the books, for Excel or the boss.
- **Lists calendar** in the user guide (Reels, step 3) and the factory README; `add_docs.py` adds the guide line without touching the rest of the guide.
- **Self-test** checks the lists too: at least 15 book lists, no list left without a date while book cards have one, and the lists calendar is made.
- **List reels open with the book count** (*8 libros, uno a uno*) under the covers, so viewers know what follows. The Metricool note now says about 70 MB for the 28 dated reels (lists are longer).
- **Competitors on Instagram:** 9 Spanish children's book publishers and shops (NubeOcho, Flamboyant, Kalandraka, Babidi-bú, Cuento de Luz, Combel, Infantilandia, Musarañas, Pequeño Lector) saved in `examples/instagram/competitors.json`, as the boss asked; their reel formats get filled in once watched.
- **List reels in the competitor style:** each book card now has a white box on top with what the child gets from the book (from the team's pitch in book_lines.csv), a bigger cover, the title, and *Edad recomendada* at the bottom, like the list reels that do best on Instagram.
- **Competitor patterns:** analysed the 109 reels (topic per book and parent-goal hooks win; a 'comment a word' ending multiplies comments). A list can now give each book its own label and end with its own call to action; The 3 examples are now regular lists (26 lists), planned 19-21 December right after the Christmas lists; their captions list 'label: book (age)' and the 'Comenta...' line.
- **8 video types:** the 109 competitor reels sorted into 8 types (hand + cover + hook box, topic per book, creator to camera, hands-only stack, talking head, haul/shelf, ranking, text slide), with count, median likes and whether our factory can make each; new *type* column in `competitor-reels.csv`, summary in `competitors.json`.
- **Ranking lists:** a list can show 1º, 2º, 3º badges in gold, silver and bronze instead of *1 de 5* (competitor type 'ranking'); new list *Nuestro top 5 de cuentos con valores* (27 lists).
- **Flat lay lists:** a list can use a table background (competitor type 'hands-only stack or flat lay'): each cover lies on the table and the books already shown pile up at the bottom; new list *5 cuentos para leer en familia estas fiestas* (28 lists).
- **Self-test checks the pattern lists:** a warning if a list built on the competitor patterns (topic per book, ranking, flat lay...) has not been made yet.
- **'Comenta PALABRA' ending is a switch:** only the 5 pattern lists end with it for now. `comment_cta` in harness.py turns it on for every list (one word per list: BEBÉ, CUENTOS, NAVIDAD...), but only once someone or an auto-DM tool answers the comments with the links (boss to decide).

## Week of 7 December 2026

**Friday 11 December:** new **reels factory** (`reels-factory/`), in the style of pequenolector.es, as the boss asked.
- **Example source files:** 4 pequenolector.es pages (home, a book list, a book review, all categories) saved once as `examples/pequenolector/*.json`. Only the structure is kept (parts, order, lengths, title formulas), not their texts or pictures. Nothing browses the site on a run.
- **Harness** (`harness.py`): reads the examples and writes 3 templates, each saying which example it came from: **ficha** (book card, 9 s), **reseña** (their "Nuestra reseña" in 4 beats, 14 s), **lista** ("N libros de … para niños", numbered covers).
- **Factory** (`factory.py`): fills the templates with our 39 books: 39 fichas, 39 reseñas, 10 lists (by age, bedtime, Christmas, in class, values, Pegaplaneta, the caterpillars, the fables), with captions (5 hashtags), shop links with tracking, `reels.csv` and `preview.html`. ★ books first in every list. Test run: the 18 reels of the 4 lead books + lists made and checked (1080x1920, H.264, 9–15 s).
- **The words on screen** are in `book_lines.csv`, one row per book, drafts from our catalogue: the team rewrites any line in Excel and signs it in `checked`.
- **Reels tab** on the dashboard: every reel playable, filter by kind, Copy caption, Shop page, ⬇ book_lines.csv and ⬇ reels.csv, and **Make the reels** (templates + one picture per reel in about 20 s; videos with one cmder line). Logged in Activity.
- **Suggested dates** in reels.csv and on the Reels tab: one reel a day at 17:30 Madrid (the Instagram plan keeps 20:00), 28 days from tomorrow: the 4 ★ books and the Christmas list first, until 23 Dec; then lists, reviews and book cards in turn, never the same book two days running. The other 60 stay in reserve. Options: `--start`, `--days`, `--time`.
- **Metricool file** for the 28 dated reels (`output/metricool.json`, ⬇ Metricool on the Reels tab), same format as the Instagram plan. Metricool fetches the videos from GitHub: `factory.py --copy-online` puts the 28 dated reels (about 45 MB) in `reels/`, ready to push. Not pushed yet: waiting for the go-ahead.
- **Self-test** has a new *reels* line (examples → templates → lines → last run).
- **Overview shows the reels too:** a *factory reels this week* count, a *Reels only* filter, and each dated reel in the 7-day list; click one to play it large with Copy caption.
- **✎ Words on screen** on the Reels tab: pick a book, rewrite its 4 lines (the pitch is kept to 150 characters, like pequenolector), save: your name goes in *checked*, its pictures are remade at once, and the edit shows in Activity. No Excel needed.
- **5 more book lists** (15 in all), like pequenolector's *Emociones y Valores* and *Formatos de Libro*: effort, friendship, bilingual español-inglés, stories in verse, and *Nuestros 4 imprescindibles* (the ★ books, dated 17 Dec, right after the Christmas list). Value lists need at least 3 books, so family and self-esteem wait for one more book each.
- **user-guide.md** has a *Reels* section and a new line in *When something goes wrong*; **demo-script.md** has a 2-minute Reels step and the 2 new questions for the boss (what "trains the model" means; OK to put the dated reels online).
- **Reels caption check** in the self-test, like Instagram's: exactly 5 hashtags, no two reels with the same caption, under Instagram's 2,200 characters, every link to the shop with tracking, every dated reel a real video; `--online` also opens every reel's shop link. Book lists now link to the whole illustrated-books catalogue instead of the home page.
- **ES / EN** now covers the Reels tab, the words editor and the reels on the Overview (Ficha del libro, Nuestra reseña, Lista de libros…); the reels' own Spanish text is unchanged.
- **🎬 Make the videos** button on the Reels tab: the reel videos (about 7 minutes) are made in the background with a progress bar, like the Instagram posts, so nobody needs cmder. Logged in Activity.
- **🖨 Weekly plan** now shows the dated factory reels (Instagram, 17:30) next to the pins, and the **Books** table on the Overview has *Factory reels* and *Next reel* columns.
- **⬇ Export everything** now also holds the factory reels plan (reels/reels.csv and reels/metricool.json), and the Weekly plan marks reels about the ★ books with a star.
- **User guide** and **demo script**: the Weekly plan, Export and Books table now mention the factory reels.
- **⚠ Dates passed** box now covers the factory reels too, with **Move the factory reels to start tomorrow** (same reels, new dates, under a second; logged in Activity). The self-test warns when a reel date has passed.
- **Mark as posted** on each reel (Reels tab): ticks it off with your name and the time, the Reels tab counts how many are on Instagram, and **Move** leaves a posted reel's date alone (it is not in the Metricool file any more). Logged in Activity.
- **Overview** shows ✔ Posted on reels already ticked off, and the reels counter says how many of this week's reels are still to post.
- **🖨 Weekly plan** shows ✔ posted by (name) on reels already ticked off.
- **Reels tab filters**: *Still to post* and *Posted*, together with the kind buttons (e.g. reviews still to post).
- **Demo script** and **user guide**: Mark as posted and the new filters.

**Thursday 10 December (in numbers):** 109 pins ready (11 launch, 83 scheduled 11 Dec – 7 Jan, 15 in the January batch), 106 Instagram posts (39 reels, 28 posts, 39 stories), full online check: 214 pin pictures and shop links open. Self-test: 15 passed, 0 to look at, 0 failed.

- **For the whole team, not one person.** The printable plan is now just **🖨 Weekly plan**. The first time someone opens the dashboard it asks for **their name** (it stays in that browser), and the new **Activity** tab shows who made, checked, downloaded or exported what, and when, with filters and a CSV. The log stays on this computer and never goes to GitHub.
- **Español / English.** The **ES / EN** button at the top shows the whole page in Spanish; the pins' and posts' own text stays as it is. English stays the default.
- **Dates that have passed.** While the Pinterest account isn't set up, the plan's first dates pass every day and Pinterest refuses pins dated in the past (this morning's 09:00 pin made the check fail). The Overview now says so and offers **Move the pins / the Instagram plan to start tomorrow**: same pins and posts, same order, new dates; the pictures don't change. Used today: pins from 11 Dec, Instagram from 11 Dec.
- **Reyes Magos.** Each ★ book (Lara Cruz y el barco desaparecido, Barquito, Ciencia de la caca, ¿Quién muerde en la página verde?) gets its own "Regalo de Reyes" pin on 3–5 Jan, the last days before the 6th, on top of the 3 Reyes gift round-ups (27 Dec, 30 Dec, 2 Jan).
- **Titles no longer cut mid-word.** 2 titles went over Pinterest's 100 characters and ended in "…"; long titles now drop their last part instead ("…: Ciencia de la caca").
- **Content check:** no duplicate titles or descriptions, 5–12 search words per pin, every Instagram caption with exactly 5 hashtags, every link with tracking tags and pointing to its own book.
- **🩺 Self-test** on the Overview (or `python selftest.py` in cmder): 15 checks in about 5 seconds (Python, catalogue and covers, the 4 upload files, titles, pictures, the Instagram plan and its files, the dashboard), each with what to do when something is wrong. `--online` also opens every picture and link.
- **Books table** on the Overview (like *Influencers per book*): for each of the 39 books, its Pinterest pins and Instagram posts and the next date on each; ★ books first with their total (17 pins, 13 Instagram posts). Click a book to see its pins. Every book has something planned.
- **Dark mode**, like the Influencer monitor: the page follows the computer's light or dark setting; the **◐** button at the top switches it for that browser.
- **Works with the keyboard and screen readers:** Tab reaches every pin, post, book and stat, Enter opens it, Esc closes the large view and goes back to where you were; every picture says which pin or post it is.
- **Weekly plan marks what matters:** ★ next to the 4 lead books (11 of this week's 35 posts) and a 🎁 tag on Christmas and Reyes gift pins; the footer says who prepared it. Still one A4 page.
- **user-guide.md** for the team, with a 2-minute morning routine: open the dashboard, move the dates if the ⚠ box asks, press Self-test.
- **Clearer errors:** when something fails, the message always says what to do next.

**Wednesday 9 December:** the dashboard got its Overview, the Make / Check / Download steps on both tabs, the calendar and grid views with filters, the big preview with copy buttons, the help panel, the phone layout, **⬇ Export everything** (one zip) and the printable weekly plan. Instagram pictures and videos (145 files, 82 MB) went online on GitHub, so scheduling tools can fetch them; full check: 106 posts, 249 links open.

**Tuesday 8 December:** the Pinterest publisher: pins made from the book catalogue, 4 weeks scheduled, a January batch, the upload files checked against Pinterest's rules, the pictures online on GitHub, and the first version of the dashboard.

## Waiting on

- **The Pinterest business account** (which email): then Settings → Bulk create Pins → upload `pins_today.csv`, then `pins_scheduled.csv`. About 5 minutes.
