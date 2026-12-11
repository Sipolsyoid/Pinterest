"""
Harness: reads the saved example pages (examples/*/*.json) and writes the reel templates (templates/*.json).

    cd /d C:\\laragon\\www\\pinterest && python reels-factory\\harness.py

It never opens a website. "Training" here means: every rule in a template (order of the parts,
length limits, title formulas, age groups) is taken from the examples, and each template says
which example file it came from. Change or add an example, run this again, and the templates follow.
Then run factory.py to make the reels.
"""

import glob
import json
import os
from datetime import datetime

HERE = os.path.dirname(os.path.abspath(__file__))
EX = os.path.join(HERE, "examples")
OUT = os.path.join(HERE, "templates")


def load_examples():
    pages = {}
    for path in sorted(glob.glob(os.path.join(EX, "*", "*.json"))):
        with open(path, encoding="utf-8") as f:
            data = json.load(f)
        data["_file"] = os.path.relpath(path, HERE).replace("\\", "/")
        pages[data["page"]] = data
    missing = {"site", "list", "book", "categories"} - set(pages)
    if missing:
        raise SystemExit(f"Missing example pages: {', '.join(sorted(missing))}. See examples/pequenolector/SOURCE.md")
    return pages


def ficha(p):
    """One book, scanned like a card in their lists: cover, title, facts, one-line pitch."""
    lst = p["list"]
    order = [x for x in lst["card_order"] if x not in ("stars", "inside_preview", "buy_buttons", "author")]
    return {
        "id": "ficha",
        "name": "Book card",
        "what": "One book shown the way their list cards show it: the same parts in the same order, so it can be scanned in seconds.",
        "seconds": 9,
        "beats": [
            {"at": 0.0, "show": "label", "text": "{label}"},
            {"at": 0.3, "show": "cover"},
            {"at": 0.9, "show": "title", "text": "{book}"},
            {"at": 1.8, "show": "facts", "items": ["Edad: {age_label}", "Idioma: {language}", "{kind_short}"]},
            {"at": 3.2, "show": "pitch", "text": "{pitch}", "max_chars": lst["pitch"]["first_sentence_max_chars"]},
            {"at": 6.6, "show": "end"},
        ],
        "card_order_from_example": order,
        "fact_labels": lst["facts"]["labels"],
        "left_out": "Stars and page counts: we have no reader ratings or page numbers in our catalogue, so we don't show them.",
        "derived_from": [lst["_file"]],
    }


def resena(p):
    """'Nuestra reseña' told in 4 beats: pitch, story ending in a question, the feeling, when to read + what to do after."""
    b = p["book"]
    paras = b["review"]["paragraphs"]
    beats, t = [{"at": 0.0, "show": "label", "text": "{heading}"}, {"at": 0.3, "show": "cover_small"}], 1.0
    for para in paras:
        beat = {"at": round(t, 1), "show": para["role"], "text": "{" + para["role"] + "}", "rule": para["what"]}
        if "max_chars" in para:
            beat["max_chars"] = para["max_chars"]
        if para.get("ends_with_question"):
            beat["ends_with_question"] = True
        beats.append(beat)
        t += 2.6
    beats.append({"at": round(t, 1), "show": "end"})
    return {
        "id": "resena",
        "name": "Our review",
        "what": "Their book review, as a reel: one paragraph per beat, always ending with something to do with the child.",
        "seconds": round(t + 2.4),
        "heading": "Nuestra reseña",
        "beats": beats,
        "derived_from": [b["_file"]],
    }


def lista(p):
    """'N mejores libros de ... para niños': their main page type, made from our catalogue sorted many ways."""
    site, cats, lst = p["site"], p["categories"], p["list"]
    groups = [
        {"key": "age:bebes", "title": "{n} libros para bebés de 0 a 2 años"},
        {"key": "age:infantil", "title": "{n} cuentos para niños de 2 a 6 años"},
        {"key": "age:primaria", "title": "{n} libros para niños de Primaria"},
        {"key": "flag:dormir", "title": "{n} cuentos para dormir"},
        {"key": "flag:navidad", "title": "{n} libros para regalar en Navidad"},
        {"key": "flag:docente", "title": "{n} libros para trabajar en clase"},
        {"key": "has:value", "title": "{n} cuentos con valores para niños"},
        {"key": "series:Pegaplaneta", "title": "Los {n} libros de Pegaplaneta"},
        {"key": "series:La oruga", "title": "Las {n} orugas: la serie completa"},
        {"key": "series:fábulas", "title": "{n} fábulas de siempre, contadas de nuevo"},
        # like their "Emociones y Valores" and "Formatos de Libro" collections (categories.json)
        {"key": "value:Perseverancia y esfuerzo", "title": "{n} cuentos sobre el esfuerzo y no rendirse"},
        {"key": "value:Amistad", "title": "{n} cuentos sobre la amistad"},
        {"key": "value:Familia", "title": "{n} cuentos sobre la familia"},
        {"key": "value:Autoestima", "title": "{n} cuentos para quererse a uno mismo"},
        {"key": "kind:bilingüe", "title": "{n} libros bilingües español-inglés"},
        {"key": "kind:verso", "title": "{n} cuentos en verso para leer en voz alta"},
        {"key": "star:", "title": "Nuestros {n} imprescindibles"},
    ]
    return {
        "id": "lista",
        "name": "Book list",
        "what": "Their main page ('{N} mejores libros de ...') as a reel: a numbered run of covers. One catalogue, many lists, as they do.",
        "seconds_per_book": 1.4,
        "intro_seconds": 1.6,
        "end_seconds": 2.2,
        "min_books": 3,
        "max_books": 8,
        "title_formulas_from_example": site["title_formula"],
        "groups": groups,
        "age_map_from_example": cats["by_age"],
        "derived_from": [site["_file"], cats["_file"], lst["_file"]],
    }


def main():
    pages = load_examples()
    os.makedirs(OUT, exist_ok=True)
    made = []
    for tpl in (ficha(pages), resena(pages), lista(pages)):
        tpl["made"] = datetime.now().strftime("%Y-%m-%d %H:%M")
        tpl["tone"] = pages["site"]["tone"]
        path = os.path.join(OUT, tpl["id"] + ".json")
        with open(path, "w", encoding="utf-8") as f:
            json.dump(tpl, f, ensure_ascii=False, indent=1)
        made.append(tpl["id"])
    print(f"Read {len(pages)} example pages, wrote {len(made)} templates: {', '.join(made)} -> reels-factory/templates/")


if __name__ == "__main__":
    main()
