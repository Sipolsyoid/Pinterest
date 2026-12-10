# Pinterest — Editorial Cuentos con Valores

Pinterest publishing for the editorial's children's books.

- `pinterest-publisher/` — turns the catalogue into ready-to-publish pins: 1000x1500 images, Spanish SEO titles and descriptions, boards, shop links with UTM tags, and Pinterest bulk-upload CSVs with publish dates. See `pinterest-publisher/README.md`.
- `books.json`, `book_descriptions.json` — catalogue copy (from the influencer-monitor repo).
- `plan-diciembre-enero.md` — December–January content plan and metrics.
- `publisher-dashboard/` — the team's page for both channels: http://localhost/pinterest/publisher-dashboard/ (see its README).
- `instagram/` — the Instagram pictures and videos, online for scheduling tools.
- `selftest.py` — checks everything in about 5 seconds; run it before every commit (`python selftest.py`, or `--online` to open every link). Also the 🩺 Self-test button on the dashboard.
- `user-guide.md` — for the team: the 2-minute morning routine and what every button does.
- `changes.md` — what changed, newest first, in plain words.

Run (Windows, from this folder): `pip install pillow && python pinterest-publisher\generate.py --media-base https://raw.githubusercontent.com/Sipolsyoid/Pinterest/main/pinterest-publisher/output/pins`
