# Himalayan Editorial — Warm Smoked Glass

The public home page uses the "Himalayan Editorial: Warm Smoked Glass" visual
system. It extends the admin "After Dark" tokens in `tailwind.config.js` with
full-bleed photography, tight bento seams, and restrained smoked glass. Landing
styles live in `resources/css/app.css`, and motion is vanilla JavaScript
(`resources/js/app.js`) plus Alpine for the navigation state. No animation
package is required.

## Tokens

| Role | Token | Value |
|---|---|---|
| Deep canvas | `espresso-deep` | `#1A0C08` |
| Editorial espresso | `espresso` | `#30140E` |
| Smoked panel | `espresso-panel` | `#24120D` |
| Light canvas | `surface` | `#F7F1E6` |
| Low container | `surface-container-low` | `#FAF5EC` |
| Gold accent | `marigold-gold` | `#E8A23A` |
| Warm accent | `terracotta` | `#D67E59` |
| Hairline | `gold-hairline` | `#D4A359` |
| On dark | `on-espresso` | `#F7F1E6` |
| Muted on dark | `on-espresso-muted` | `#C8B9A6` |
| Pine | `himalayan-pine` | `#2E4A3B` |

Type: `font-headline` (Fraunces) for display and section headings, `font-body`
/ `font-label` (Figtree) for copy and controls, and `font-devanagari-sans` for
Devanagari accent text. Use `text-display-lg` / `text-display-lg-mobile` for the
hero and `text-headline-lg` / `text-headline-lg-mobile` for section titles.

## Glass recipes

Defined in `resources/css/app.css`:

- `.glass-espresso` — `rgba(26, 12, 8, 0.62)` fill, `rgba(212, 163, 89, 0.45)`
  hairline, inset top highlight, deep drop shadow, `blur(22px)`.
- `.glass-cream` — `rgba(247, 241, 230, 0.78)` fill, white hairline, soft
  espresso shadow, `blur(20px)`.

Use glass only on selected surfaces: the floating nav, hero editorial panel and
search capsule, light district count chips, and gallery caption. Photo tiles
and bento cards use scrims and solid espresso bars instead of stacking glass on
glass. Always keep a dark scrim or solid bar behind text overlays.

## No-gap layout rules

- Sections run edge to edge. Do not wrap bento sections in a max-width shell
  with side gutters.
- Bento seams are 8px (`gap-2`) on districts/gallery and 10px (`gap-2.5`) on
  venues. Use hairline dividers for interior splits.
- **Districts:** 12-column grid at `lg` — Kathmandu spans 7 columns and
  `lg:min-h-[680px]`; Lalitpur and Bhaktapur stack in a 5-column column at
  `lg:min-h-[336px]` each so `336 × 2 + 8 = 680`.
- **Venues:** 12-column grid at `lg`. Six featured venues use spans
  `8 + 4 / 4 + 4 / 4 / 12`; fewer venues fall back to balanced spans
  (`1 → 12`, `2/4 → 6`, default `4`). The venue section header and footer are
  full-bleed with horizontal padding only.
- **Packages:** three equal columns at `lg` with hairline vertical divides; the
  middle (Party) card is smoked espresso and the outer two are light.
- **Gallery:** 12-column, 2-row mosaic at `md` with fixed `540px` height; use
  absolute-fill images so mobile auto-height rows never grow from intrinsic image
  dimensions.

Control sizes: links and icon buttons are at least 44px; primary buttons and
form controls are at least 48px. Headings and body copy use `text-balance` /
`text-pretty` to avoid orphans.

## Motion

Motion uses CSS transforms/opacity/filter and a single one-time
`IntersectionObserver`. Content remains visible when JavaScript is unavailable.

| Effect | Recipe |
|---|---|
| Hero line rise | `.hero-line` clips; `.hero-line-inner` rises `translateY(115% → 0)` over 900ms with `cubic-bezier(0.22, 1, 0.36, 1)` and 110ms stagger. |
| Hero panel enter | `.hero-fade` fades/rises 16px over 800ms, `--hero-delay: 100ms`. |
| Scroll reveal | `.motion-ready [data-reveal]` starts at `opacity: 0`, `translateY(20px)`; adds `.is-visible` over 700ms with the same easing. Stagger with `--reveal-delay` at 70–90ms per card. Observer: `threshold: 0.08`, `rootMargin: 0px 0px -8% 0px`, unobserves after reveal. |
| Nav scroll state | Alpine sets `scrolled` when `window.scrollY > 24`; the header tightens top padding and the pill darkens (300ms). |
| Photo hover | Image `scale(1.05)` over 700ms; `.sheen::after` diagonal light sweep 700ms. |
| Arrow nudge | `group-hover:translate-x-1` over 180ms. |

`prefers-reduced-motion: reduce` disables marquee, reveals, hero line/panel
animations, sheen, and transitions. The head script only adds `motion-ready`
when reduced motion is not requested.

## Imagery

Home assets live in `public/images/home/` as compressed JPEGs converted from
Google Stitch exports; see `public/images/home/CREDITS.md`. The Stitch hero
source contained baked-in garbled text in its bottom-left corner, so
`hero-hall.jpg` has a matching espresso vignette baked into that corner before
compression. If the hero image is ever replaced, check the bottom-left corner
at desktop, tablet, and mobile crops for leftover text.
