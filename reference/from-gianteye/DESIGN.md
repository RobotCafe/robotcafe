# GIANT EYE design

The look of gianteye.ca: what each part is, why, and where to change it.

**To change the design without code:** wp-admin > Appearance > Customize > **GIANT EYE design**.
Changes show in a live preview and reach visitors only after Publish.
**To see it all at once:** wp-admin > Appearance > **Design guide** (current values, defaults, swatches).

The settings are defined once, in `theme/gianteye/inc/design.php` (`gianteye_design_settings()`).
That one list drives the Customizer panel, the CSS variables, the script settings and the
Design guide page. Add a setting there and it appears in all four.

## Principles
- **Image first.** Black page, little chrome, large images; text steps back.
- **Same structure and addresses as the Wix site.** Work > collections > artworks.
- **Light from within.** The background glows faintly, like the light-based work. Keep it subtle.
- **Motion is a reward, not a requirement.** Cursor, wobble, fade-ins and drifting glow are all
  off for visitors who set "reduce motion"; the cursor is mouse-only.
- **Readable type.** One sans-serif family. The serif (Playfair Display) was dropped because it
  was hard to read on black.
- **Rounded corners mean "click me".** Only images that open another page are rounded.

## Colours
| Role | Default | Setting | CSS variable |
|---|---|---|---|
| Accent: header, glow, light line | `#5f21ca` (hsl 262 72% 46%) | Accent colour | `--violet` (hue), `--sat`, `--lit` |
| Accent at page bottom | hue minus 38° (blue) | Colour drift while scrolling | `--drift` |
| Background | `#000000` | Page background | `--bg` |
| Second glow (teal of the iris) | `#18b9cc` | Second glow colour | `--glow2-rgb` |
| Third glow (amber) | hsl 45 90% 55%, fixed | none | in `style.css` |
| Text | `#ffffff` | none | `--fg` |
| Muted text (dates, footer) | `#b5b5b5` | none | `--muted` |
| Lines | `#2a2a2a` | none | `--line` |

The accent's lightness is held between 22% and 58% so the white menu text stays readable.

## Type
| Use | Default | Setting |
|---|---|---|
| Headings, logo, tile titles | Space Grotesk 500 (logo 700, letter-spacing .16em) | Heading font |
| Body, menu, captions | Space Grotesk 400, 15px / 1.55 | Body font |

Choices: Space Grotesk, Inter, DM Sans, Manrope, IBM Plex Sans, Archivo, Playfair Display.
Loaded from Google Fonts; only the chosen ones are loaded.

## Shape
- Corner roundness 14px (`--radius`) on collection tiles, artwork tiles, blog list images.
- Images inside an artwork page stay square.

## Header
- Sticky. Accent gradient: solid on the left, fading to transparent on the right, over a 12px blur.
- On scroll: tightens from 64 to 52px after 80px; the hue drifts by the drift setting over the
  page; a 1px line of light along the bottom grows with how far down the page you are.
- Driven by `--scroll` (0 to 1 over the page) and `--top` (0 to 1 over the first 240px), set in
  `assets/site.js`.

## Light from within
- `body::before`: three radial glows (accent 10%, teal 6%, amber 3%, times the glow brightness,
  default 110%), drifting and breathing over 48s. Turn the motion off with "Glow drifts and breathes".
- `body::after`: a 5% accent glow that trails the mouse very slowly ("Glow follows the mouse").

## Cursor and motion
- Cursor: a lens that shows a crisp negative of what is under it (`backdrop-filter: invert(1)` with a
  little extra contrast and colour; `mix-blend-mode: difference` in older browsers).
  14px; 4x over links; 6.4x over image tiles; shrinks over text fields; hidden over videos.
- Wobble: spring physics on size and on a stretch along the direction of travel (at most about
  1.3x at 100%).
- Magnetic pull: menu items and buttons lean up to 8px, tiles up to 10px toward the cursor.
- Fade-in: images rise 18px and fade in as they scroll into view.

## Mobile and touch
A phone has no cursor and no hover, so touch and scroll take their place:
- **Menu:** full screen in the accent colour, about 25% transparent over a strong blur; large links
  slide in one after another.
- **Tap ripple:** a negative circle blooms where you touch (setting: Tap ripple).
- **Tiles light up:** the tile in the middle of the screen glows in the accent colour, and the
  background light glides toward it (setting: Tiles light up as you scroll).
- **Press:** tiles sink to 95% while a finger is on them and spring back when it lifts.
- Header gradient, scroll line, glow and fade-ins work the same as on desktop.

## Where things live
| File | What |
|---|---|
| `theme/gianteye/inc/design.php` | Settings list, Customizer panel, CSS variables, Design guide page |
| `theme/gianteye/style.css` | All styles; defaults for every variable in `:root` |
| `theme/gianteye/assets/site.js` | Menu, lightbox, cursor, wobble, fade-in, scroll effects |
