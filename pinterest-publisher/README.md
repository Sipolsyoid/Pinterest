# pinterest-publisher

Turns the editorial's catalogue into ready-to-publish Pinterest pins: a vertical 1000x1500 image per pin, a Spanish SEO title and description, keywords, the board, the shop link with UTM tags, and a Pinterest bulk-upload CSV with publish dates.

## Run

From the repo folder (Laragon cmder), one line:

```
pip install pillow && python pinterest-publisher\generate.py --media-base https://YOUR-HOST/pins
```

Options: `--start 2026-12-09` (first scheduled day, default tomorrow), `--days 28`, `--no-images` (CSV only), `--covers FOLDER`.

It reads `books.json`, `book_descriptions.json`, the covers (`data/covers/*.webp`; in a fresh clone, where `data/` is git-ignored, `pinterest-publisher/covers/`; or `--covers FOLDER`) and `pinterest-publisher/pins_config.json`, and writes to `pinterest-publisher/output/`:

| File | What it is |
|---|---|
| `pins/*.jpg` | one 1000x1500 image per pin |
| `pins_today.csv` | launch pins with no publish date, so they publish as soon as they're uploaded: the 4 ★ books, their Christmas gift pins, and 3 "Regalos de Navidad" round-ups by age |
| `pins_scheduled.csv` | the next 4 weeks, 2–3 pins a day at 09:00, 14:00 and 20:30 Madrid time |
| `pins.csv` | both together (max 200 rows per Pinterest upload) |
| `preview.jpg` | contact sheet of every pin, in publishing order |

## What goes where

- **Boards:** Libros para bebés (0-2 años), Cuentos infantiles (2-6 años), Libros para Primaria (6-10 años), Cuentos con valores (one section per value: Amistad, Autoestima, Familia, Perseverancia y esfuerzo, Respeto y diversidad, Calma y atención plena, Pensamiento crítico, Salud y hábitos), Regalos de Navidad para niños, Recursos para docentes, Cuentos para dormir. Pinterest creates any board or section that doesn't exist.
- **Pins per book:** a main pin on its age board, plus a value pin, a Christmas pin, a bedtime pin and/or a teacher pin where `pins_config.json` says so.
- **Order:** Christmas gift pins first (all out by 14 Dec, before shipping deadlines), then the rest alternating ages and pin types, and teacher pins last (2–5 Jan, before school restarts).
- **Reyes Magos (6 Jan):** 3 "Regalos de Reyes" round-ups by age on 27 Dec, 30 Dec and 2 Jan at 18:00 Madrid (only if those days fall inside the scheduled window).
- **Edit** hooks, values, boards and keywords in `pins_config.json`, then run again.

## Publish

1. Host the `output/pins/` images at a public URL and run with `--media-base` pointing there (Pinterest downloads each image from the CSV's Media URL).
2. Pinterest business account → Settings → Bulk create Pins → upload `pins_today.csv`, then `pins_scheduled.csv`.
3. Don't open and re-save the CSVs in Excel: it breaks the accents (UTF-8).

## To confirm (guesses)

- **Media URL host:** default is `https://cuentosconvalor.es/static-assets/pinterest/` — that folder doesn't exist yet. Either the web person uploads `output/pins/` there, or use any public host and pass its URL.
- **Shop link:** pins link to the book pages on cuentosconvalor.es (the Spanish shop in books.json), not valorliterary.com (the English rights catalogue).
- **Ages** for Lara Cruz and Ciencia de la caca: the shop pages don't give one, so the pins say "Primaria".
- Descriptions for Lara Cruz, Ciencia de la caca, ¿Quién se ha comido a Esteban? and ¿Por qué no un dinosaurio más? were written from their shop pages (they aren't in book_descriptions.json).

Font: Inter (SIL Open Font License, `fonts/LICENSE-Inter.txt`).
