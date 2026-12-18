# How to post a list reel (one page)

(Español: `PUBLICAR-REELS.md`.)

For whoever posts the factory's list reels on Instagram. About 5 minutes per reel.

## 1. Pick today's reel
- Dashboard home → **See this week**: today's reel is in today's row (lists come first). The full list is in **All tools → Reels**.
- The files are in `reels-factory/output/lista/`: the **.mp4** is the video and the **.jpg** with the same name is the cover.
- A **hand reel** (a hand holds each book) is posted the same way; its files are in `reels-factory/output/hands/cartoon/`; its caption, ready to paste, is in `hands.csv` in that folder (column *caption*). The hand is the cartoon grip the team picked on 18 Dec; before posting, check the video starts with the list title and the hand holds each book by its lower-left corner, thumb along the bottom.

## 2. Check it (30 seconds)
- Watch it once. The book titles are right, the covers aren't cut, and the last screen shows the whole list.
- The covers are drawn at the books' **real size** (the cm under each title). A small board book should look smaller than a big album.
- Open `reels-factory/output/preview.html`, tick **Show what Instagram covers**, and check that no words are under the red.

## 3. Post it (Metricool, web version)
1. Planning → new post → **Instagram → Reel**, then upload the .mp4.
2. **Cover:** upload the .jpg (the title card). It's what the profile grid shows.
3. **Caption:** in **All tools → Reels**, press **Copy caption** on that reel and paste it as it is. It already has the list, the "save it" line and **5 hashtags**. Instagram allows at most 5, so don't add more.
4. **Music:** the video is silent on purpose. Click **Add audio** under "Instagram presets" and choose a calm, popular track. If the song you want isn't offered (Metricool only lists music Instagram allows for apps), schedule it to **publish via notification** and add the song in the Instagram app when the notification comes.
5. **Time:** the date and time shown for that reel (17:30 Madrid). Turn on **Auto-publish** unless you chose "via notification" in step 4.
6. **Schedule.**

## 4. After it's out
- **All tools → Reels → Mark as posted** on that reel, so the planner doesn't offer it again.
- Don't answer comments that ask for links with DMs yet. The "Comenta PALABRA" ending stays off until the boss decides who replies.

## If something is wrong
- A wrong word on screen: **All tools → Reels → ✎ Words on screen**, fix it, then press **🎬 Make the videos**.
- Dates in the past: the home screen shows an orange card with a **Fix the dates** button. Press it.
- A book's size is wrong (or a new book has none): open its page on cuentosconvalor.es, look for **Dimensiones**, and put the two numbers in `reels-factory/book_sizes.json` (width, height in cm). Then press **🎬 Make the videos**.
- Anything else: press **Check everything** on the home screen and send a screenshot.
