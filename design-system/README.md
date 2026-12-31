# RIVALO design system

`tokens.json` is the single source of truth for brand values. These hand-maintained mirrors use it:

| Consumer | File |
|---|---|
| Flutter app | `mobile/lib/core/design/tokens.dart` (+ `theme.dart`, `widgets/`) |
| Player website (Laravel, Blade + Tailwind) | `backend/resources/css/app.css` `@theme` block |
| Admin panel and Seller Hub (Filament) | `backend/app/Providers/Filament/AdminPanelProvider.php` (palettes, shared by both panels) + `backend/resources/views/filament/theme.blade.php` |
| Coming-soon page | `website/style.css` `:root` tokens |
| Icons and preview image | `design-system/brand/*.svg`, rendered to `backend/public/` by `node tools/brand/render.mjs` |

When you change a token, update every mirror in the same change.

## Principles
- **Dark first.** Deep navy background, layered navy cards, restrained 1px borders.
- **Palette: Arena Blue.** Navy `#060A16` (background), cards `#111A2E` and `#1D2842`, stadium-light blue `#3478FF`, deep blue `#2763E6` (filled buttons), `#1D4DB8` (pressed), link blue `#5B8FFF`, soft blue `#8DB7FF`.
- **Blue is scarce.** Blue marks the active tab, selection, links, focus and the right half of the Split R. Filled primary buttons are `#2763E6` with white text, `#1D4DB8` when pressed. One primary action per screen.
- **Never white text on `#3478FF`** (4.0:1). Text on bright blue is navy; small blue text uses `#5B8FFF`.
- **Never color alone.** Every status pill has text and an icon. Info blue is close to the brand blue, so info always has an icon and words.
- **Apple-quality UX on iPhone.** HIG type scale, large titles, frosted bars, swipe-back, haptics, 44pt targets.
- **Honest data.** Unbuilt features say "Coming in a future update". No fabricated stats, sponsors or adoption claims.
- **Calm motion.** 180–260ms, exits faster than entrances, nothing when the OS asks for reduced motion.

## Glass chrome (iPhone-style)
- **Tab bar:** five tabs in a floating glass bar (`.dock`, `.dock-tabs`, `.glass-bar`). It shrinks to one round button while scrolling down and opens again when scrolling up or when tapped (`resources/js/app.js`).
- **Page action:** a page can float its main action beside the tab bar with `<x-slot:action>` and a `.dock-action` button (Register, Add to bag). Tablets show only the action; wide screens show neither.
- **Header:** clear at the top of the page, frosted once it scrolls; on phones a small page title replaces the logo. Buttons are round `.glass-btn`.
- **Photos under the header:** mark the photo `data-hero`; on phones it runs up under the header, which switches to dark colors over it.
- **Sheets:** on phones, menus (`details[data-menu] > .menu-sheet`) open as a glass sheet from the bottom.
- **Admin and Seller Hub:** Mac-style: see-through sidebar, solid blue selection, frosted top bar in both themes.
- Write `-webkit-backdrop-filter` **before** `backdrop-filter`: the CSS build keeps only the last of the two, and Chrome needs the unprefixed one.

## Light, dark and system
Players pick **Light**, **Dark** or **System** (follows the phone or computer) in the header's globe menu or in Settings; it's saved per device (cookie `rivalo_theme`, `App\Support\Theme`) and the page carries it as `<html data-theme>`. Dark stays the default.

- Light colors live in `backend/resources/css/app.css` (the `@variant light` block); `light:` works as a Tailwind variant in views.
- Use theme colors (`bg-card`, `text-text-2`, `bg-ink/5` for hover fills), never fixed white or black, on page surfaces.
- Photos, the brand banners and drawn art stay dark in both themes: wrap them in `.dark-zone`.
- Light pairs (computed): text `#0B1222` on `#F2F5FA` ≈ 17:1, secondary `#4A5672` ≈ 6.7:1, tertiary `#5F6B85` ≈ 4.9:1, links `#1F5AD6` ≈ 5.5:1, white on buttons `#2763E6` ≈ 5.2:1.
- Admin and Seller Hub: Filament's own switch in the user menu (dark by default); panel values in `backend/resources/views/filament/theme.blade.php` (`html:not(.dark)`).

## Logo
The **Split R**: one letter, two sides (there is a rival in every match). The left side is off-white `#F2F5FF`, the right side Arena Blue `#3478FF`, split by a slanted cut. Next to it, the name RIVALO in off-white monoline geometric letters. The R alone is the app icon and favicon (`brand/icon.svg`, `brand/icon-maskable.svg`). It's implemented in `<x-wordmark>` (Blade; `:mark="true"` for the R alone) and the `#wordmark` symbol in `website/index.html`.

The Flutter app (`mobile/`) still uses the previous black and red tokens and wordmark; update `tokens.dart` when the app is next worked on.

## Contrast (computed)
| Pair | Ratio |
|---|---|
| Text #F2F5FF on background #060A16 | ≈ 18:1 |
| Secondary #A9B4CC on card #111A2E | ≈ 8.3:1 |
| Tertiary #8390AB on background / card / raised | ≈ 6.2 / 5.4 / 5.0:1 |
| White on #2763E6 (primary button) | ≈ 5.2:1 |
| White on #1D4DB8 (pressed) | ≈ 7.5:1 |
| Link blue #5B8FFF on background / card / raised #1D2842 | ≈ 6.4 / 5.6 / 4.75:1 |
| Accent #3478FF on background #060A16 | ≈ 5.0:1 (on cards 4.4:1: large text and icons only) |
| Navy on accent #3478FF | ≈ 5.0:1 |
| White on accent #3478FF | ≈ 4.0:1 (**not allowed** for text) |

