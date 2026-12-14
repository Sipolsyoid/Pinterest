# Publisher dashboard

One page that shows everything Editorial Cuentos con Valores will publish on **Pinterest** and **Instagram**: the pictures, the texts, the dates, and the files to upload.

It only runs on this computer, needs no login, and **never publishes anything**. Posts only go out when someone uploads the files to Pinterest or loads the plan into Metricool.

## Open it

1. Start **Laragon** (Start All).
2. In the browser, open **http://localhost/pinterest/publisher-dashboard/**

The first time, a short "How to use this page" panel appears at the top. Close it with ✕ and bring it back with **? Help**.

The first time on a computer, a bar asks for **your name**: type it and Save, so the Activity tab shows who did what. *Not now* hides it until the browser is closed. Click 👤 your name at the top to change it. **◐** switches between a light and a dark page (it follows the computer's setting until you choose). **ES / EN** at the top switches the page between English and Spanish (the pins' and posts' own text stays as it is).

## The home screen

The page opens on a simple **home screen**: one big card (✅ ready, ⏰ dates have passed, ⚠️ something needs a look), the giant buttons ⏰ **Fix the dates** (only when needed), 🔍 **Check everything** and 📅 **See this week**, **Coming next** with the next 4 posts and their pictures (click for the large view and **📋 Copy text**), **❓ Need help?** with a printable one-page how-to sheet (`howto.html`). **🧰 All tools** (address `?all`) opens the full dashboard below; **🏠 Home** goes back.

## The four tabs

**Overview**: what goes out today and over the next 7 days, on both channels, in one list. At the top: how many posts go out today, and the result and time of the last Pinterest and Instagram checks. Click any line to see the post large.
- If a date has already passed, a yellow ⚠ box offers **Move the pins / the Instagram plan to start tomorrow**: same pins and posts, same order, new dates.
- **Books: what's planned for each one** (click to open): each book's pins and Instagram posts, and the next date on each channel; ★ books first. Click a book to see its pins.
- **🩺 Self-test** checks everything in about 5 seconds (Python, catalogue, the upload files, the pictures, the Instagram plan, this page) and says what to do about anything that isn't right.

**Pinterest**: every pin.
- **1 Make the pins**: rebuilds all pin pictures and upload files from the book catalogue (about 30 seconds). It asks before replacing anything.
- **2 Check them**: *Quick check* looks at the format rules (titles, text length, dates). *Full check* (1–2 min) also opens every picture and shop link online.
- **3 Download**: the files for Pinterest's bulk upload: launch pins, next 4 weeks, January batch, everything. Don't open and save them in Excel, because it breaks the accents.
- Below the steps: all pins as a **Calendar** or a **Grid**, with filters (Today, This week, January, by board, search). Each board has its own colour.

**Instagram**: every reel 🎬, post 🖼 and story ⏱.
- **1 Make the posts**: rebuilds the posts and the 4-week plan. With videos it takes about 5 minutes and runs in the background with a progress bar. Tick *Keep the reels already made* to finish in seconds.
- **2 Check them**: files present, at most 5 hashtags, captions within Instagram's limit, no dates in the past. *Full check* also opens every media address and link online.
- **3 Download the plan**: spreadsheet (CSV), Metricool file, and the publisher's own preview page.
- **Copy caption** puts the full text, with hashtags, on the clipboard, ready to paste into Instagram or Metricool.

In the large view, the ← → keys move between posts and Esc closes it.

**Activity**: everything done on this page, newest first: who made, checked, downloaded or exported what, and when. Filter by person or today; **Download the log (CSV)**. Copying text isn't logged. The log is kept in `publisher-dashboard\data\` on this computer and never goes to GitHub.

**⬇ Export everything** (top right): one zip with all Pinterest upload files, the Instagram plan (spreadsheet, Metricool file, data) and a README.txt explaining each file. Handy for sending everything to someone in one go.

**🖨 Weekly plan** (on the Overview): one A4 page with the next 7 days of pins and posts, for anyone on the team. Print it or save it as PDF.

## Where things come from

| What | Folder |
|---|---|
| Pins and Pinterest files | `C:\laragon\www\pinterest\pinterest-publisher\output\` |
| Instagram plan | `C:\laragon\www\cuentoconvalores\instagram-publisher\output\` |
| Instagram media online | `C:\laragon\www\pinterest\instagram\` → `raw.githubusercontent.com/Sipolsyoid/Pinterest/main/instagram/` |
| Pin pictures online | `raw.githubusercontent.com/Sipolsyoid/Pinterest/main/pinterest-publisher/output/pins/` |

The pictures go online when the repo is pushed to GitHub. Run a **Full check** after each push.

## If something goes wrong

- **The page doesn't open:** Laragon isn't running. Start it.
- **"Python was not found":** the page uses Laragon's Python (`C:\laragon\bin\python\`). Install Python from python.org with "Add to PATH" ticked, then restart Laragon.
- **"Python needs the image library":** in cmder, run `pip install pillow` (add `imageio-ffmpeg` for Instagram videos).
- **A date is in the past:** press **⏰ Fix the dates** on the home screen.
- **Not sure what's wrong:** press **🔍 Check everything** on the home screen.
- **Full check shows HTTP 404:** those files aren't on GitHub yet. Commit and push, then check again.
