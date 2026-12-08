# Pinterest: Dec–Jan content plan, hosting and metrics

Editorial Cuentos con Valores · drafted 8 Dec 2026 · (GUESS) marks anything not yet confirmed

## 1. What is ready (pinterest-publisher)

Folder `C:\laragon\www\cuentoconvalores\pinterest-publisher` (generated today 15:17 Riga):

- 87 pins, 1000x1500 JPG, in `output/pins/` (contact sheet: `output/preview.jpg`)
- `pins_today.csv`: 11 launch pins with no date (publish on upload): the 4 ★ books (main + Christmas gift pin each) and 3 "Regalos de Navidad" round-ups by age
- `pins_scheduled.csv`: 76 pins, 9 Dec → 5 Jan, 2–3 a day at 09:00 / 14:00 / 20:30 Madrid (written in UTC, as Pinterest requires)
- Checked: all titles ≤ 100 chars (max 99), descriptions ≤ 500 (max 365), 87 rows < 200 limit, columns match Pinterest's template, all 40 shop links return 200 (with UTM tags `utm_source=pinterest`).
- Not working yet: **Media URL**. The default host `cuentosconvalor.es/static-assets/pinterest/` returns 404 (folder doesn't exist).

## 2. Image hosting for Media URL (pick one)

The GitHub repo zuravlov/Influencer-monitor is private (404 when logged out), so its raw links won't work for Pinterest.

| Option | Time | Notes |
|---|---|---|
| **A. New public GitHub repo `cuentos-pins` (recommended today)** | ~5 min | github.com/new → public → "uploading an existing file" → drag all 87 JPGs from `output/pins/` (web limit 100 files) → Commit. Then use the ready CSVs `pins_today_github.csv` / `pins_scheduled_github.csv` (Media URL = `https://raw.githubusercontent.com/zuravlov/cuentos-pins/main/<file>.jpg`). (GUESS: account name zuravlov; if different, rerun the one-liner below.) Only book covers, already public on the shop. |
| B. Web person uploads `output/pins/` to `cuentosconvalor.es/static-assets/pinterest/` | depends on them | Best long term (own domain). The original CSVs already point there. |
| C. No hosting for launch | ~10 min | Create the 11 launch pins by hand in Pinterest (Create → Pin, upload JPG, paste title/description/link from `pins_today.csv`). Bulk CSV only for the 76 scheduled pins. |

Other host, one line in cmder from the repo folder:
`python pinterest-publisher\generate.py --media-base https://HOST/FOLDER --no-images --start 2026-12-09`

Test before uploading: open one Media URL in a private window. It must show the image, not a page.

## 3. December–January content plan

| Dates | Focus | What goes out |
|---|---|---|
| 8 Dec (launch) | ★ books + Christmas | 11 launch pins; boards created by the upload |
| 9–14 Dec | Regalos de Navidad | All Christmas gift pins out by 14 Dec (shipping deadlines), mixed with main book pins |
| 15–24 Dec | Last-minute gifts, bedtime | Book pins by age, "Cuentos para dormir", value pins |
| 25 Dec–5 Jan | **Reyes Magos** (6 Jan is the main gift day in Spain) | Scheduled: book + value pins. **Gap:** no Reyes-specific pins yet → add 3 round-ups retitled "Regalos de Reyes para…" (bebés / infantil / primaria), 27 Dec, 30 Dec, 2 Jan |
| 2–5 Jan | Vuelta al cole | 10 teacher pins (fables + activities, bilingual, acoso escolar) already scheduled |
| 6–31 Jan (next batch, to build ~2 Jan) | New-year routines, teachers | Bedtime routines, "cuentos para trabajar las emociones", Día de la Paz (30 Jan) value pins for teachers, rerun generate.py with `--start 2027-01-06` |

Always on: Instagram claimed on Pinterest auto-publishes new IG posts as pins. Cadence 2–3 pins/day; new pins (fresh images) beat repins.

## 4. What to measure (Pinterest Analytics + shop analytics)

Review every Monday, 15 min. First 4 weeks = baseline, so targets are GUESSES.

| Metric | Where | Watch for |
|---|---|---|
| Impressions | Pinterest Analytics → Overview | Trend week over week; new accounts are slow for 2–4 weeks |
| Saves | Analytics, by pin and board | Save rate = saves / impressions; > 1% is a good pin (GUESS) |
| Outbound clicks | Analytics | Outbound CTR = clicks / impressions; > 0.5% (GUESS) |
| Shop sessions & sales from Pinterest | Shop analytics, `utm_source=pinterest`, campaigns `navidad` / `catalogo` / `valores` / `docentes` | The real business result |

Weekly decision: top 5 pins by saves get a new image variant; boards with no saves after 3 weeks get fewer pins.

## 5. Open questions for the boss

1. Existing Pinterest account, or which email to create the business account with?
2. Links go to cuentosconvalor.es (Spanish shop), not valorliterary.com (rights catalogue). OK?
3. Hosting: OK to put pin images in a public GitHub repo today (option A)?
4. Ages for Lara Cruz and Ciencia de la caca: pins say "Primaria" (GUESS).

## 6. Council review

- **Constraint (what fails):** Media URL 404 blocks the whole bulk upload; a brand-new account posting 87 pins with the same domain can be flagged as spam (GUESS: low risk, but upload today's 11 first, scheduled batch after); Excel re-save breaks accents; no account/email decision = nothing publishes.
- **Assumption Ripper:** Assumes parents in Spain buy Christmas books via Pinterest in December; the Pinterest audience in Spain is smaller than Instagram's. Assumes links to the shop convert; check the shop's mobile checkout. Assumes "Regalos de Navidad" peaks before 14 Dec, but Spain's gift day is 6 Jan.
- **Expansionist:** Reyes Magos window is the bigger upside; teacher boards are evergreen and get saved for months (Pinterest pins keep earning long after posting, unlike IG); idea pins with inside pages; Catalan and Galician editions can get their own small boards.
- **Outsider:** Who actually searches Pinterest for a children's book — mums, teachers? Do we know any of our buyers came from Pinterest? Why would someone click instead of saving?
- **Executor (tomorrow morning):** check Analytics for the 11 launch pins; confirm the scheduled batch is visible in "Scheduled"; make the 3 Reyes pins; ask the web person for option B.

**Chairman's verdict:** the generator and CSVs are ready and valid; the only blocker is image hosting. Use option A now (or C for the 11 launch pins if GitHub takes too long), upload today's pins first, then the scheduled batch. Add Reyes Magos pins this week, and judge success on saves and outbound clicks after 4 weeks, not on impressions.
