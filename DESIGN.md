# Robot Café design

The same reference is in WordPress under **Appearance > Design guide**. Every value below can be
changed without code in **Appearance > Customize > Robot Café design**. The settings, with their
defaults and reasons, are listed in one place: `theme/robotcafe/inc/design.php`.

## Idea
A fun studio that brands physical objects. GIANT EYE is about light from within; Robot Café is
**made by machines**: the laser, the router, the printer, and the robot mascot from the old site.

## Colours
| Role | Default | From |
|---|---|---|
| Accent | `#c63f5c` raspberry | the robot's body. Buttons, links, laser line, reticle |
| Spark | `#ef9631` orange | the robot's antenna and eyes. Laser dot, glow, scan line |
| Text | `#211b19` | scorched wood |
| Page | `#f6f2ea` | birch plywood / kraft paper |
| Dark sections | `#1d1917` | quote section, footer |
| Blueprint grid | `#2f6fde` | CAD grid behind the page, cursor coordinates |

## Type
Headings **Chakra Petch** (machined, squared, still easy to read), body **DM Sans**, coordinates in the
system monospace. Sans serif throughout.

## Effects
| Effect | Where | Notes |
|---|---|---|
| Laser cursor | mouse only | white-hot dot with an orange glow; a short scorch trail on a canvas; becomes a rotating crosshair over links; X/Y readout beside it |
| Engraved headings | h1/h2 | outline first, then one laser pass fills the letters (`.rc-engrave-h`, added to heading blocks by a filter) |
| Blueprint grid | whole page | 24 px and 120 px lines, strength setting, 0 = off |
| Laser line | header | progress of the page scroll, with a spark at its tip |
| Scan line | photos | sweeps down on hover; on phones when the photo crosses the middle of the screen |
| Robot | services heading, header logo, 404 | blinks, antenna pulses, pupils follow the pointer, wiggles on hover |
| Burn mark | phones | a flash where you tap, fading to scorch |
| Phone menu | under 760 px | full-screen raspberry, blueprint grid, links slide in |

All motion is off for visitors who ask for reduced motion; the cursor is mouse-only.

## Content model
The home page is built from pages so each part is edited normally: **Home** (top; featured image =
background), **Services** (intro) + the **Service** items (tiles; order = Page Attributes > Order),
**Ideas** (one column per kind of customer), **About** (featured image beside the text) and
**Contact** (text + `[robotcafe_quote]`). `/services/`, `/ideas/`, `/about/`, `/contact/` jump to
their section. `/gallery` is a page with a core Gallery block (links to media file, opened by the
theme's lightbox). Old Strikingly links `/#2` and `/#4` land on Services and Contact.

## Files
- `theme/robotcafe/`: style.css, functions.php, inc/design.php, front-page.php, assets/site.js
- `plugins/robotcafe-core/`: Service post type, quote form, quote address, section redirects, first-run setup
