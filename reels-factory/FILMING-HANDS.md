# Filming the hand clips (5 minutes, phone only)

These clips are filmed once and reused for every list reel. The factory puts the real cover on the green card, and your fingers stay in front of it.

## What you need
- Bright green paper or card (plain, matte, not shiny). The best option is to **wrap a real book in it**, which looks the most natural.
  - 1 square one, about 21 x 21 cm (for our baby books)
  - 1 upright one, about 17 x 24 cm (for the taller books)
- A phone and something to lean it on (a stack of books is fine).

## How to film
1. Hold the phone **vertically** (9:16), at 1080p and 30 fps (the normal video setting). Don't use slow motion or filters.
2. Put the phone on the stand. It must not move.
3. Use daylight near a window. Make sure there's no strong shadow and no shine on the green.
4. Use a plain background (a wall, a table or a blurred shelf), with **nothing green** in it.
5. Hold the book in the middle of the picture, filling about half the screen's width, and keep **all 4 corners visible**.
6. Keep your thumb on the edge or the corner, not across the middle.
7. Move very gently (a small tilt or a breath), with no fast moves.
8. Each clip should be **6 to 8 seconds** long.

## Which clips
| File name | Card | What the hand does |
|---|---|---|
| square-1.mp4 | square | holds it from below, thumb in front at the bottom-right corner |
| square-2.mp4 | square | holds it from the side (right edge) |
| upright-1.mp4 | upright | holds it from below |
| upright-2.mp4 | upright | holds it from the side |

You can also film two more with the other hand or a different angle for variety (optional).

## How to send them
Upload them in the project thread. Or put them in `C:\laragon\www\pinterest\reels-factory\hand-clips\` and say "clips are there".

## Then (done by the factory)
```
python reels-factory\hands.py --style real --only navidad
```
The first run finds the card in each clip once (needs `python -m pip install numpy`). After that, every list reel can use your hand: `reels-factory/output/hands/real/`.
Without clips, `python reels-factory\hands.py` makes the same lists with the cartoon hand.
