# Pinterest — Editorial Cuentos con Valores

Pinterest publishing for the editorial's children's books.

- `pinterest-publisher/` — turns the catalogue into ready-to-publish pins: 1000x1500 images, Spanish SEO titles and descriptions, boards, shop links with UTM tags, and Pinterest bulk-upload CSVs with publish dates. See `pinterest-publisher/README.md`.
- `books.json`, `book_descriptions.json` — catalogue copy (from the influencer-monitor repo).
- `plan-diciembre-enero.md` — December–January content plan and metrics.

Run (Windows, from this folder): `pip install pillow && python pinterest-publisher\generate.py --media-base https://raw.githubusercontent.com/Sipolsyoid/Pinterest/main/pinterest-publisher/output/pins`
