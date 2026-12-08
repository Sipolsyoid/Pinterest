# Demo 19:30 — Pinterest for Cuentos con Valores (5 min)

1. **Goal (30 s).** Pinterest brings parents and teachers in Spain to our shop: they search "cuentos con valores", "libros para bebés", "regalos de Navidad/Reyes", "recursos para primaria" and save pins for months.

2. **One command builds everything (1 min).** In cmder:
   `cd /d C:\laragon\www\pinterest && python pinterest-publisher\generate.py --start 2026-12-09 --january --media-base https://raw.githubusercontent.com/Sipolsyoid/Pinterest/main/pinterest-publisher/output/pins`
   → 90 pins + 15 January pins in ~10 s. Open `pinterest-publisher\output\preview.jpg` (all pins in publishing order).

3. **What one pin contains (1 min).** Open `output\pins\barquito-navidad.jpg` and the matching row in `pins_today.csv`: Spanish title with search words, description, board, shop link with UTM tags (so we see Pinterest sales in shop analytics), publish date.

4. **Plan built into the CSV (1 min).**
   - Today: 11 pins — the 4 ★ books + their Christmas gift pins + 3 gift round-ups by age.
   - 9 Dec → 5 Jan: 79 pins, 2–3 a day at 09:00 / 14:00 / 20:30 Madrid. All Christmas gift pins out by 14 Dec; 3 "Regalos de Reyes" pins 27 Dec–2 Jan; teacher pins 2–5 Jan before school.
   - January batch (`pins_enero.csv`, 15 pins): "read every night" bedtime pins 6–17 Jan, Día de la Paz (30 Jan) pins for teachers 18–28 Jan.
   - Boards: bebés / infantil / primaria / by value (8 sections) / Regalos de Navidad / Recursos para docentes / Cuentos para dormir.

5. **Checked and ready (30 s).** `python pinterest-publisher\check.py --urls` → "OK: ready for Pinterest bulk upload" (format rules + every image and shop link opens). Images hosted free on GitHub.

6. **Going live (30 s).** Needs only the business account (your decision on the email): Settings → Bulk create Pins → upload `pins_today.csv`, then `pins_scheduled.csv`. ~5 minutes.

7. **Measure (30 s).** Weekly: impressions, saves, outbound clicks, shop visits from `utm_source=pinterest`. Plan in `plan-diciembre-enero.md`. Instagram publisher uses the same catalogue; calendars checked so the same book isn't pushed on both channels the same day (one deliberate overlap, 4 Jan).

**Asks for the boss:** account email; OK that pins link to cuentosconvalor.es.
