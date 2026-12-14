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
        # 14 Dec, boss: reels are LISTS with books. More lists in their "{N} libros sobre {tema} para {edad}" pattern
        # (example: "24 libros sobre Felicidad para 7-9 años"), so a list can go out every day for 4 weeks.
        {"key": "reyes:", "title": "{n} libros para regalar en Reyes"},
        {"key": "label:3-5 años", "title": "{n} libros para niños de 3 a 5 años"},
        {"key": "label:5-10 años|5-8 años|Primaria", "title": "{n} libros para niños de 5 a 10 años"},
        {"key": "kind:alto contraste", "title": "{n} libros de alto contraste para bebés"},
        {"key": "kind:pegatinas", "title": "{n} libros de pegatinas para aprender inglés"},
        {"key": "kind:verso para bebés", "title": "{n} cuentos en verso para bebés"},
        {"key": "value:Autoestima|Calma y atención plena|Respeto y diversidad|Pensamiento crítico", "title": "{n} libros sobre emociones para niños"},
        {"key": "value:Familia|Salud y hábitos|Amistad", "title": "{n} cuentos para leer en familia"},
        {"key": "lang:Gallego|Catalán|Español e inglés", "title": "{n} libros en otros idiomas: gallego, catalán e inglés"},
        {"key": "flag:dormir+bebes", "title": "{n} cuentos para dormir a los bebés"},
        {"key": "flag:docente+primaria", "title": "{n} libros para el aula de Primaria"},
        {"key": "flag:navidad+bebes", "title": "{n} regalos de Navidad para bebés"},
        {"key": "flag:navidad+infantil", "title": "{n} regalos de Navidad para niños de 2 a 6 años"},
        # 14 Dec, the patterns that win in 109 competitor reels (examples/instagram/competitor-reels.csv):
        # one topic per book, a hook about the parent's goal, and "comment a word" at the end
        {"key": "pick:hablar", "title": "Cómo hablar con tu hijo sobre…", "style": "valores", "cta": "Comenta HABLAR y te mandamos los enlaces",
         "books": [["El ave rara", "Ser diferente"], ["La mofeta que olía a piruleta", "Cuidar de los demás"], ["Barquito", "No rendirse"],
                   ["La cigarra y la hormiga", "Las consecuencias"], ["La zorra y el cuervo", "No creerse todo"],
                   ["El león y el ratón", "Los pequeños gestos"]]},
        {"key": "pick:criar", "title": "{n} cuentos para criar niños seguros y amables", "style": "infantil", "cta": "Comenta CUENTOS y te mandamos la lista",
         "books": [["Dragona", "Para que se quiera tal como es"], ["¿Por qué no un dinosaurio más?", "Para que valore a sus amigos"],
                   ["El día que me tragué a mi mamá", "Para despedirse de mamá con una sonrisa"],
                   ["La niña del pentagrama", "Para que aprenda a escuchar"], ["La liebre y la tortuga", "Para que entienda que la constancia gana"]]},
        {"key": "pick:dormir", "title": "{n} libros para dormir a bebés de 0 a 2 años", "style": "dormir", "cta": "Comenta DORMIR y te mandamos los enlaces",
         "books": [["Buenas noches pez", None], ["Buenas noches caca", None], ["El bebé ve el amor", None],
                   ["Solo un lento calamar", None], ["Un caracol de ojos gigantes", None]]},
        {"key": "pick:top", "title": "Nuestro top {n} de cuentos con valores", "style": "valores", "rank": True,
         "cta": "Comenta TOP y te mandamos los enlaces",
         "books": [["El ave rara", "Ser diferente es un superpoder"], ["La mofeta que olía a piruleta", "Cuidar de los demás"],
                   ["¿Por qué no un dinosaurio más?", "La amistad"], ["El león y el ratón", "Los pequeños gestos cuentan"],
                   ["Dragona", "Ser tú misma"]]},
        {"key": "pick:mesa", "title": "{n} cuentos para leer en familia estas fiestas", "style": "navidad", "layout": "flatlay",
         "cta": "Comenta FAMILIA y te mandamos los enlaces",
         "books": [["¿Quién muerde en la página verde?", None], ["¿Quién se ha comido a Esteban?", None], ["Barquito", None],
                   ["Ciencia de la caca: Viaje a Popotopía", None], ["Lara Cruz y el barco desaparecido", None]]},
    ]
    return {
        "id": "lista",
        "name": "Book list",
        "what": "Their main page ('{N} mejores libros de ...') as a reel: the list title, one card per book (cover, title, facts, one-line pitch), then the whole list at a glance. One catalogue, many lists, as they do.",
        "seconds_per_book": 3.6,
        "intro_seconds": 2.2,
        "end_seconds": 4.5,
        "min_books": 3,
        "max_books": 8,
        "title_formulas_from_example": site["title_formula"],
        "groups": groups,
        # True = every list ends with "Comenta PALABRA y te mandamos los enlaces" (competitor pattern). OFF until the boss
        # agrees and someone (or an auto-DM tool) answers the comments with the links; the 5 pattern lists have their own ending
        "comment_cta": False,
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
