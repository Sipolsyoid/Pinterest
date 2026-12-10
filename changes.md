# What changed

The newest week first. Each line is something the team will notice on the dashboard or in the files; the commits have the details. Nothing here publishes anything: the pins go live only when the files are uploaded to Pinterest, and the Instagram plan only when it is loaded in Metricool.

## Week of 7 December 2026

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
