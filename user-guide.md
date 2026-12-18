# User guide

This guide is for the people who use the publisher dashboard. Nothing here needs technical knowledge, and nothing on the dashboard publishes anything: pins go out only when the files are uploaded to Pinterest, and Instagram posts only when the plan is loaded in Metricool.

Open **http://localhost/pinterest/publisher-dashboard/** on the office computer (Laragon must be running: *Start All*). The dashboard only answers that computer.

The first time you open it, a bar at the top asks for **your name**. Write it and click *Save*: everything you do is then logged with your name in the **Activity** tab (it stays in that browser; click 👤 at the top to change it). *Not now* hides the bar until the browser is closed.

At the top: **ES / EN** switches the page to Spanish or English, **◐** switches light or dark, **? Help** shows a short guide, **⬇ Export everything** downloads one zip with all the files.

---

## Every morning (1 minute)

The dashboard opens on the **home screen**: one big card and a few giant buttons.

1. If the card has an orange edge and says **Some dates have passed**, press the orange **Fix the dates** button. It keeps the same posts in the same order and only moves the dates to start tomorrow (about 1 minute). Until the Pinterest account is set up, the first dates pass every day.
2. Press the green **Check everything** button (once a day is enough). *All good!* means everything is ready. Anything else is listed with what to do. Until someone does, the card says *Press "Check everything" once today*.
3. Need it on paper? **See this week** gives one A4 page with the next 7 days: ★ marks the 4 lead books, 🎁 the Christmas and Reyes gift pins. If the dashboard is set to *Español*, this page is in Spanish too.

At the bottom: **All tools** opens the full dashboard (tabs, downloads, Activity; **🏠 Home** brings you back) and **Help** opens a one-page how-to sheet to print and keep next to the computer. Under *Next step* the card always says the one thing to do now.

---

## Overview

- **Go out today**, **Pinterest pins this week**, **Instagram posts this week**, and the last check of each channel (**✔ Ready**, **Check again** if something changed since, or **✖ Problems**). Click a stat to open its tab.
- The list of the next 7 days: click any line to see the post large.
- **Books: what's planned for each one** (click to open): for each book, its pins and Instagram posts and the next date on each channel; ★ books first. Click a book to see its pins.

## Pinterest

Three steps at the top:

1. **Make the pins**: rebuilds every pin picture and upload file from the book catalogue (about 30 seconds). It asks before replacing anything.
2. **Check them**: *Quick check* (a few seconds) looks at Pinterest's rules; *Full check* (1–2 minutes) also opens every picture and shop link.
3. **Download** the upload files: *Launch pins* first, then *Next 4 weeks*; the *January batch* in early January. Don't open and save them in Excel: it breaks the accents.

Below: every pin as a **Calendar** or a **Grid**, with filters (today, this week, January, by board, search). Click a pin for the large view with **Copy title / description / link**.

## Instagram

The same three steps: **Make the posts** (tick *Keep the reels already made* to finish in seconds), **Check them**, **Download the plan** (spreadsheet, Metricool file). Each reel 🎬, post 🖼 and story ⏱ has **Copy caption** (with hashtags), **Copy hashtags only** and **Copy link**, ready to paste into Instagram or Metricool.

## Reels (the reels factory)

Reels in the style of **pequenolector.es**: 4 of its pages were saved once as examples, the dashboard turns them into 3 kinds of reel (**Book card**, **Our review**, **Book list**) and fills them with our books. Nothing browses the website and nothing is published.

1. **✎ Words on screen**: pick a book, read its 4 lines (pitch, story, format, when to read it), rewrite what sounds wrong and press *Save*. Your name goes in *checked* and the book's pictures are remade at once. The pitch is one line, at most 150 characters.
2. **Make the reels**: remakes the 3 kinds of reel as pictures in about 20 seconds, to check the words. **🎬 Make the videos** makes the real reels in about 7 minutes, with a progress bar; you can keep using the page meanwhile.
3. **Download**: *reels.csv* (every reel with its suggested date, caption and link), *Metricool* (the 28 dated reels), *book_lines.csv* (the words, for Excel). *Lists calendar* (one row per day: date, list name, how many books, the books; for Excel or the boss).

Each reel plays in place; filter by kind and by **Still to post / Posted**; **Copy caption**, **Shop page** and **Mark as posted** under each one (tick it once the reel is on Instagram: your name and the time are kept, and moving the dates leaves it alone). Suggested dates: one **book list** a day at 17:30 Madrid (Instagram posts keep 20:00), the Christmas lists first, Reyes after 27 December; book cards and reviews come after the 23 lists and wait in reserve. The Overview lists the dated reels with the pins and posts.

**Real sizes (16 Dec):** every cover is drawn at its real size compared with the others (Barquito 16 × 16 cm looks small, El ave rara 21 × 28 cm looks big), and the size is printed under the title. The sizes come from *Dimensiones* on each book's page on cuentosconvalor.es and live in `reels-factory/book_sizes.json`. **Hand reels:** the same lists with a hand holding each book are made with one cmder line, `python reels-factory\hands.py` (see the reels README).

## Activity

Everything done on the dashboard, newest first: who made, checked, moved, downloaded or exported what, and when. Filter by person or today; **Download the log (CSV)**. Copying text isn't logged.

---

## Keyboard

**Tab** moves between pins, posts, books and buttons; **Enter** opens; in the large view **← →** go to the previous / next and **Esc** closes.

## When something goes wrong

| What you see | What to do |
|---|---|
| The page doesn't open | Start Laragon (*Start All*) |
| ⚠ Some dates have already passed | Press the *Move … to start tomorrow* button |
| Full check: pictures don't open (404) | The newest pictures aren't on GitHub yet: commit and push, then check again |
| "Python was not found" / "needs the image library" | Ask whoever looks after the computer; the self-test says what to install |
| Reels tab: a reel shows a picture, not a video | Only the pictures were remade: press **🎬 Make the videos** on the Reels tab |
| Reels: a book looks the wrong size, or the self-test says a book has no size | Open the book on cuentosconvalor.es, copy *Dimensiones* (width × height in cm) into `reels-factory/book_sizes.json`, then press **🎬 Make the videos** |
| Self-test: *changed after the reels were made, so the videos and preview.html are out of date* | Someone edited the sizes or the words on screen after the last videos: press **🎬 Make the videos** on the Reels tab |
| Not sure what's wrong | Press **🩺 Self-test** and follow the line under anything that isn't PASS |

What changed and when is in **changes.md**.
