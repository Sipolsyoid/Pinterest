# Example source: pequenolector.es

Saved **once** on 11 Dec 2026 (boss: "neserfot website", don't browse it every run).
The harness reads only these files; nothing in the factory opens the website.

What is kept: the **structure** of their pages (which parts a page has, in which order,
how long each part is, how titles are built), written in our own words.
What is not kept: their reviews, pictures or book lists. Those are their work, and this
repo is public, so we copy the pattern, not the content.

Pages looked at:

| Page | URL | Saved as |
|---|---|---|
| Home | https://pequenolector.es/ | `site.json` |
| A list ("99 mejores libros de Peppa Pig para niños") | https://pequenolector.es/list/99-mejores-libros-de-peppa-pig-para-ninos.html | `list-page.json` |
| A book ("Peppa y los reyes magos") | https://pequenolector.es/book/peppa-pig-un-cuento-8448866452.html | `book-page.json` |
| All categories | https://pequenolector.es/collections.html | `categories.json` |

14 Dec 2026, boss: "show me one list name and books inside that u take as example". Opened once more, with the
team's OK, to note one list's name and its first book titles (titles only):

- *24 libros sobre Felicidad para 7-9 años* (https://pequenolector.es/list/35-libros-sobre-felicidad-para-7-9-anos.html):
  La isla de las pequeñas verdades · Laberintos I · El secreto del cocodrilo · Chistes locos y tontos para niños de 8 años ·
  El secreto de Daniel · El gran reto de Nico · La pastelería mágica · Versos para comérselos …
  Each card: cover, title, stars, author, short pitch, Idioma / Edad de lectura / Extensión, buy buttons.
  Our list reel follows that card order (cover, title, facts, one-line pitch).

To refresh: open the same 4 pages, update the JSON by hand, run `python reels-factory/harness.py`.
