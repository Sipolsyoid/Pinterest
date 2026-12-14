# Demo — Pinterest + Instagram publisher for Cuentos con Valores (9 min)

Open **http://localhost/pinterest/publisher-dashboard/** in the browser on this PC (Laragon running). Everything below is clicks, no commands.

1. **Goal (30 s).** Pinterest and Instagram bring parents and teachers in Spain to our shop. Pinterest pins are found by search ("cuentos con valores", "regalos de Navidad/Reyes", "recursos para primaria") and saved for months; Instagram keeps the books in front of followers.

2. **Made for the team (45 s).** The first time, the page asks for **your name**; the **Activity** tab then shows who made, checked, downloaded or exported what, and when (CSV download). **ES / EN** switches the whole page to Spanish. **? Help** opens a short guide.

3. **Home screen (45 s).** The page opens on one big card and giant buttons, "so easy a 5-year-old could use it": ⏰ **Fix the dates** when the card asks, 🔍 **Check everything** (all good in 5 seconds), 📅 **See this week**, and **Coming next** with the next 4 posts' pictures. Click a picture: large view with **📋 Copy text**. **❓ Need help?** → **🖨 how-to sheet**, one printed page for next to the PC. **🧰 All tools** opens everything below; **🏠 Home** comes back.

   **Overview tab (1 min).** One screen for both channels: how many pins and posts are planned, what goes out today and this week, and the last **Pinterest and Instagram** checks ("✔ Ready"). If a date has passed while we wait for the account, a ⚠ box offers **Move to start tomorrow**: same pins and posts, new dates. **🩺 Self-test** checks everything in 5 seconds: today **15 passed, 0 failed**.

4. **Pinterest tab: Make → Check → Download (1.5 min).**
   - **Make pins**: one click builds 109 pins (11 launch, 83 scheduled 11 Dec – 7 Jan, 15 in January) in ~10 s.
   - **Check** / **Full check** (opens every picture and shop link: 214 today) → "Ready for Pinterest bulk upload".
   - **Download** the CSVs: launch, scheduled, January, all.
   - Calendar or grid, coloured by board; filters. Click a pin for a big preview with **Copy title / description / link**.
   - Plan: Christmas gift pins out by 16 Dec; **Reyes Magos**: 3 gift round-ups (27 Dec, 30 Dec, 2 Jan) and a "Regalo de Reyes" pin for each ★ book on 3–5 Jan; teacher pins 2–5 Jan; bedtime pins 6–17 Jan; Día de la Paz pins 18–28 Jan. 2–3 a day at 09:00 / 14:00 / 20:30 Madrid.

5. **Instagram tab: same 3 steps (1 min).** 106 posts (39 reels, 28 posts, 39 stories) from 11 Dec. **Check** confirms every file, 5 hashtags per caption, links with tracking. Reels / posts / stories badges, filters, **Copy caption / hashtags / link**. Pictures and videos are online on GitHub, so Metricool can fetch them.

6. **Reels tab: the reels factory (2 min), your new logic.**
   - **Examples, then harness, then templates, then factory.** 4 pequenolector.es pages saved once (home, a list, a review, the categories): only their structure, not their texts. The harness turns them into 3 templates, each saying which example it came from; the factory fills them with our 39 books: **101 reels**, and the main ones are **23 book lists** in pequenolector's list style (their example: *24 libros sobre Felicidad para 7-9 años*): the list title, one card per book, then the whole list. Play *8 libros para regalar en Navidad*. 39 book cards and 39 reviews wait in reserve. No browsing the site on a run.
   - Play a ★ reel: Lara Cruz book card, then its review (pitch → story ending in a question → format → when to read + something to ask the child, the same order as pequenolector's "Nuestra reseña").
   - **✎ Words on screen**: change a line, save: the name goes in *checked*, the pictures are remade, Activity logs it. "Training" = the team's checked words + the examples; no AI model is trained.
   - Suggested dates (one a day at 17:30, ★ and Christmas first) and a **Metricool** file, like Instagram.
   - **Mark as posted** on one reel: it shows ✔ with the name on the Overview and the Weekly plan, the filters **Still to post / Posted** split the grid, and **Move to start tomorrow** leaves it alone.

7. **For everyone (30 s).** **🖨 Weekly plan**: one A4 page with the next 7 days (pins, posts and the daily factory reel), to print or save as PDF. **⬇ Export everything**: one zip with all files, the reels plan included. The Overview's **Books** table shows, per book, its pins, posts, factory reels and the next date of each. The page also fits a narrow window (it only answers this PC, by design).

8. **Going live (30 s).** Only blocker: the Pinterest business account (your decision on the email). Then Settings → Bulk create Pins → upload the launch and scheduled CSVs, ~5 minutes. Nothing is published until then.

9. **Measure (30 s).** Weekly: impressions, saves, outbound clicks, shop visits from `utm_source=pinterest`. What changed each day is in `changes.md`.

**Asks for the boss:** Pinterest account email; OK that pins link to cuentosconvalor.es; does "the factory trains the model" mean what we built (templates learn from the examples and the team's checked words), or a real AI model; OK to put the 28 dated reels online (about 45 MB on GitHub) for Metricool.

*Backup if the browser fails:* `python selftest.py --online` in cmder (C:\laragon\www\pinterest) gives the same result.
