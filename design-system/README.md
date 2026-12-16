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
- **Dark first.** Black background, near-black cards, restrained 1px borders.
- **Palette** ([source](https://colorhunt.co/palette/000000830000bc0202ff0000)): black `#000000`, maroon `#830000`, crimson `#BC0202`, red `#FF0000`.
- **Red is scarce.** Red `#FF0000` marks the active tab, selection, links, focus and the V in the wordmark. Filled primary buttons are crimson `#BC0202` with white text, maroon `#830000` when pressed. One primary action per screen.
- **Never white text on `#FF0000`** (4.0:1). Text on red is black.
- **Never color alone.** Every status pill has text and an icon.
- **Apple-quality UX on iPhone.** HIG type scale, large titles, frosted bars, swipe-back, haptics, 44pt targets.
- **Honest data.** Sample data is labeled. Unbuilt features say "Coming in a future update". No fabricated stats, sponsors or adoption claims.
- **Calm motion.** 180–260ms, exits faster than entrances, nothing when the OS asks for reduced motion.

## Wordmark
Temporary vector treatment: uppercase monoline geometric letters in off-white with a red **V** (same geometry as `website/index.html` symbol `#wordmark`). Replace it when final logo assets arrive. It's implemented in `RivaloWordmark` (Flutter) and `<x-wordmark>` (Blade).

## Contrast (computed)
| Pair | Ratio |
|---|---|
| Text #F5F5F5 on background #000000 | ≈ 19:1 |
| Secondary #B8B8B8 on surface #141414 | ≈ 9.3:1 |
| Tertiary #8F8F8F on background / surface / raised | ≈ 6.5 / 5.7 / 5.1:1 |
| White on crimson #BC0202 (primary button) | ≈ 6.7:1 |
| White on maroon #830000 (pressed) | ≈ 10.7:1 |
| Red #FF0000 on background #000000 | ≈ 5.3:1 |
| Red #FF0000 on surface #141414 | ≈ 4.6:1 (small text OK; on raised #1F1F1F only 4.1:1, large text only) |
| Black on red #FF0000 | ≈ 5.3:1 |
| White on red #FF0000 | ≈ 4.0:1 (**not allowed** for text) |
