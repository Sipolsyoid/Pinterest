# Reels: every command on one page

(Español: `COMANDOS.md`.)

Most of this is also a button on the dashboard (**All tools → Reels**). Use these when you prefer cmder, or when a button isn't there.
Each line starts in the repo folder: paste it whole.

## Every day
| What you want | Command | Time |
|---|---|---|
| Is everything OK? | `cd /d C:\laragon\www\pinterest && python selftest.py` | seconds |
| The same, plus every shop link, picture and book size online | `cd /d C:\laragon\www\pinterest && python selftest.py --online` | ~2 min |
| Dates have passed: move the reels to start tomorrow | `cd /d C:\laragon\www\pinterest && python reels-factory\factory.py --redate` | seconds |

## Making the reels
| What you want | Command | Time |
|---|---|---|
| Check the words (one picture per reel) | `cd /d C:\laragon\www\pinterest && python reels-factory\factory.py --stills` | ~20 s |
| Make all the videos | `cd /d C:\laragon\www\pinterest && python reels-factory\factory.py` | ~6 min |
| Only the book lists | `cd /d C:\laragon\www\pinterest && python reels-factory\factory.py --template lista` | ~6 min |
| Only one book's card and review (no accents needed) | `cd /d C:\laragon\www\pinterest && python reels-factory\factory.py --only barquito` | ~1 min |
| Hand reels (cartoon hand) | `cd /d C:\laragon\www\pinterest && python reels-factory\hands.py` | ~1 min each |
| Hand reels with your filmed clips | `cd /d C:\laragon\www\pinterest && python reels-factory\hands.py --style real` | ~1 min each |
| Only some hand lists (e.g. Christmas) | `cd /d C:\laragon\www\pinterest && python reels-factory\hands.py --only navidad` | |
| Try another way of holding the book (the default is the one the team picked) | `cd /d C:\laragon\www\pinterest && set "HAND_STYLE=b1" && python reels-factory\hands.py --only navidad` (other grips: b2, b3, fingers, thumb; close the window afterwards to go back to the default) | |

## Book sizes
| What you want | Command | Time |
|---|---|---|
| Compare our sizes with the shop (reads only; result also in `output\sizes-check.csv`) | `cd /d C:\laragon\www\pinterest && python reels-factory\check_sizes.py` | ~25 s |
| Take the shop's sizes, then remake the videos | `cd /d C:\laragon\www\pinterest && python reels-factory\check_sizes.py --fix && python reels-factory\factory.py` | ~7 min |

## Putting reels online for Metricool
| What you want | Command | Time |
|---|---|---|
| Copy the 28 dated reels to `reels\` (then push) | `cd /d C:\laragon\www\pinterest && python reels-factory\factory.py --copy-online` | ~1 min |

## Where things are
- Videos and covers: `reels-factory\output\lista\` (list reels), `reels-factory\output\hands\cartoon\` (hand reels).
- Everything on one page: `reels-factory\output\preview.html`. It starts with **Book sizes**: all covers from smallest to biggest, at their real sizes.
- Calendar for Excel: `reels-factory\output\lists.csv`. Captions: `reels.csv` and `hands.csv`.
- How to post: `POSTING-REELS.md` (English), `PUBLICAR-REELS.md` (Spanish).

Nothing here publishes anything to Instagram.
