# Reels: todos los comandos en una página

(English: `COMMANDS.md`.)

Casi todo esto también es un botón del panel (**Todas las herramientas → Reels**). Usa estos comandos si prefieres cmder o si no hay botón.
Cada línea empieza en la carpeta del repositorio: pégala entera.

## Cada día
| Qué quieres | Comando | Tiempo |
|---|---|---|
| ¿Está todo bien? | `cd /d C:\laragon\www\pinterest && python selftest.py` | segundos |
| Lo mismo, y además abrir en línea cada enlace de la tienda, cada imagen y cada tamaño de libro | `cd /d C:\laragon\www\pinterest && python selftest.py --online` | ~2 min |
| Han pasado fechas: mover los reels para empezar mañana | `cd /d C:\laragon\www\pinterest && python reels-factory\factory.py --redate` | segundos |

## Crear los reels
| Qué quieres | Comando | Tiempo |
|---|---|---|
| Revisar las palabras (una imagen por reel) | `cd /d C:\laragon\www\pinterest && python reels-factory\factory.py --stills` | ~20 s |
| Crear todos los vídeos | `cd /d C:\laragon\www\pinterest && python reels-factory\factory.py` | ~6 min |
| Solo las listas de libros | `cd /d C:\laragon\www\pinterest && python reels-factory\factory.py --template lista` | ~6 min |
| Solo la ficha y la reseña de un libro (sin tildes) | `cd /d C:\laragon\www\pinterest && python reels-factory\factory.py --only barquito` | ~1 min |
| Reels con mano (mano dibujada) | `cd /d C:\laragon\www\pinterest && python reels-factory\hands.py` | ~1 min cada uno |
| Reels con mano grabada por vosotros | `cd /d C:\laragon\www\pinterest && python reels-factory\hands.py --style real` | ~1 min cada uno |
| Solo algunas listas con mano (p. ej. Navidad) | `cd /d C:\laragon\www\pinterest && python reels-factory\hands.py --only navidad` | |
| Probar otra forma de sujetar el libro (por defecto, la que eligió el equipo) | `cd /d C:\laragon\www\pinterest && set "HAND_STYLE=b1" && python reels-factory\hands.py --only navidad` (otras: b2, b3, fingers, thumb; cerrad la ventana después para volver a la de por defecto) | |

## Tamaños de los libros
| Qué quieres | Comando | Tiempo |
|---|---|---|
| Comparar nuestros tamaños con la tienda (solo lee; resultado también en `output\sizes-check.csv`) | `cd /d C:\laragon\www\pinterest && python reels-factory\check_sizes.py` | ~25 s |
| Tomar los tamaños de la tienda y rehacer los vídeos | `cd /d C:\laragon\www\pinterest && python reels-factory\check_sizes.py --fix && python reels-factory\factory.py` | ~7 min |

## Poner los reels en línea para Metricool
| Qué quieres | Comando | Tiempo |
|---|---|---|
| Copiar los 28 reels con fecha a `reels\` (luego push) | `cd /d C:\laragon\www\pinterest && python reels-factory\factory.py --copy-online` | ~1 min |

## Dónde está cada cosa
- Vídeos y portadas: `reels-factory\output\lista\` (reels de lista), `reels-factory\output\hands\cartoon\` (reels con mano).
- Todo en una página: `reels-factory\output\preview.html`. Empieza con **Book sizes**: todas las portadas de la más pequeña a la más grande, a su tamaño real.
- Calendario para Excel: `reels-factory\output\lists.csv`. Textos: `reels.csv` y `hands.csv`.
- Cómo publicar: `PUBLICAR-REELS.md` (español), `POSTING-REELS.md` (inglés).

Nada de esto publica nada en Instagram.
