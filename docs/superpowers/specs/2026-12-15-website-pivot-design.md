# RIVALO: website first, app later (design)

Date: 2026-12-15 · Status: **draft for owner approval**

## 1. Intent

RIVALO launches as a **website** that players use in any browser, on phone or computer, and can add to their phone's Home Screen like an app (a PWA). The Android and iPhone apps are built **only after RIVALO takes off**. A new color palette is part of the relaunch.

Why: a website is faster and cheaper to launch, needs no app-store review, and every tournament, result, player and news page gets a link that can be shared. That is how RIVALO is meant to spread. Store apps are worth their cost once there is proven demand.

## 2. Where things stand today

| Part | Today | In this plan |
|---|---|---|
| Player side | Flutter app (Android/iOS), about 45 screens, talks to `/api/v1` | **Rebuilt as a website** inside the Laravel app |
| Admin panel | Website (Filament 5) at `/admin`, about 60 screens | **Kept**, recolored |
| Seller Hub | Website (Filament 5) at `/seller` | **Kept**, recolored |
| Coming-soon page | Static `website/` folder | Its content becomes the website's home page; the folder is retired |
| Backend | Laravel 13: services, policies, API, jobs | **Unchanged** business rules; the API stays for the future app |

Everything runs on one server and one domain: `rivalo.example` (players), `/admin` (staff), `/seller` (sellers). The domain name is still to be chosen.

## 3. Goals

1. Players can do everything on the website that they can do in the app today (the screen map in `docs/03-SCREEN-MAP.md`, "Mobile" section), in English, Arabic (right to left) and Kurdish.
2. Public pages (tournaments, fixtures and results, rankings, teams, player profiles, news, policy pages) can be opened without an account, show a proper preview card when shared (WhatsApp, Instagram, X, Telegram), and can be found on Google.
3. On a phone the site feels like an app: bottom tab bar, fast pages, installable to the Home Screen, check-in QR pass works offline once opened.
4. New color palette across the website, admin panel and Seller Hub, from one source (`design-system/tokens.json`).
5. Ready for a real launch: the project's `php artisan rivalo:launch-check` passes on the production server.

## 4. Non-goals (not in this plan)

- Rebuilding or merging the admin panel or Seller Hub. They keep Filament and get the new colors only.
- New player features beyond what the app has today, except what the web needs (sharing, install, web notifications).
- Card payments, online entry-fee payment, wallets, betting. The store stays cash on pickup or delivery.
- Publishing the Flutter app to the stores. It is frozen until Phase 8.
- Deciding the open owner decisions (D1–D7, D9, D10, D20, D23, D24). The website shows the same drafts and switches the app does.

## 5. Anti-goals (would be a failure even if it works)

- A public page or preview card that shows anything private: email, phone, privacy-hidden names or history, moderation data, sponsor amounts, seller contacts. Public pages follow the same whitelists as `PublicProfileResource`, `TournamentResource` and the other API Resources.
- Business rules written a second time in the website. Every action calls the same `app/Services/*` and `app/Policies/*` the API and admin use.
- Breaking the API or its 206 tests. The future app depends on it.
- A slow, heavy site. A first visit to a tournament page on a mid-range phone on 4G should show content in about 2 seconds.
- Guessing an open decision (points tables, prize shares, paid entry) to make a page look finished.

## 6. Constraints

- Stack already in the repo: Laravel 13, PHP 8.3+, Filament 5.10, Livewire 4.4, Tailwind 4, Vite 8, PostgreSQL 16 (SQLite only for local quick start and tests).
- Rules in `backend/CLAUDE.md` apply: services own business rules, transactions with row locks for capacity/money/points, audit records, money as integer minor units, permission + scope authorization, whitelisted output, open decisions stay drafts, `paid_entry_participation` stays off.
- Feature flags keep working: `store_enabled`, `marketplace_enabled`, `paid_entry_participation`.
- Languages per decision D8: website in English, Arabic, Kurdish (Kurmanji, Latin script); admin and Seller Hub in English and Arabic.
- iPhone: web notifications only work after the person adds the site to the Home Screen (iOS 16.4+). Everything else must work without installing.
- Develop in a short folder path on Windows (for example `C:\code\rivalo`). Paths longer than 260 characters break Filament's asset step and the Flutter build.

## 7. Approaches considered

| Approach | Trade-off | Decision |
|---|---|---|
| A. Ship the Flutter app as the website (Flutter web) | Fastest, same code as the later app. But slow first load (canvas rendering, several MB), shared links have no preview card, pages are not found on Google, text feels unlike a website. Works against the virality goal. | Rejected |
| B. Rebuild the player side as a real website on the same backend | Fast, shareable, searchable, feels native to the web. Costs a rebuild of about 45 screens. The Flutter app already exists for later. | **Chosen by the owner** |
| C. Flutter web app for signed-in use plus light public pages for sharing | Cheaper, shareable links. Two front ends to keep in step, and the signed-in experience still has the Flutter web drawbacks. | Rejected in favour of B |
| Merge admin and Seller Hub into the player website | One sign-in, one look. Means rebuilding about 70 working, tested admin screens by hand for little gain. | Rejected (my call; owner can reopen) |

### How B is built (my calls, owner can change)

- **Inside the existing Laravel app, not a separate front-end project.** Blade pages with **Livewire 4** for interactive parts, **Alpine.js** for small UI behavior, **Tailwind 4** for styling. All of these are already installed (Livewire and Alpine come with Filament). One deploy, server-rendered HTML (good for speed, sharing and Google), and direct use of the services and policies.
- **Sign-in for players uses the normal web session** (the `web` guard, database sessions, CSRF protection) on the same `users` table. API tokens stay for the API. Staff keep mandatory MFA in `/admin`; players do not need MFA (same as the app today).
- **"Sign out other devices"** lists and ends the player's website sessions (database sessions) and app tokens together.
- **Language:** chosen from the signed-in user's setting, else a cookie, else the browser language. Shared links can carry `?lang=ar` / `?lang=kmr` so a preview card appears in the language it was shared in. Arabic pages render `dir="rtl"`.
- **Clean, stable URLs** that also become the app's deep links later:
  `/tournaments`, `/tournaments/{slug}`, `/tournaments/{slug}/fixtures`, `/matches/{id}`, `/rankings`, `/teams/{slug}`, `/u/{username}`, `/news`, `/news/{slug}`, `/store`, `/store/p/{slug}`, `/store/s/{slug}`, `/legal/{slug}`, and signed-in areas under `/me/...` (profile, settings, teams, invitations, entries, check-in pass, points, badges, inbox, bag, checkout, orders, selling).
- **PWA:** web manifest, icons, a service worker that caches the app shell, an offline page and the check-in pass, and an "Add to Home Screen" hint.
- **Web notifications:** the existing `PushProvider` gets a Web Push (VAPID) driver next to `log` and `fcm`; the inbox keeps working without it.
- **Design system on the web:** Blade components that match the app's patterns (cards, status pills with text plus icon, buttons with 44 px targets, loading/empty/error/offline states, bottom sheets), styled from the tokens.

## 8. Phases

Each phase is one working session (or a few). Each ends with tests passing and something visible.

### Phase 0: Ground work
- Clone to a short path. Fix the missing `backend/tests/Unit` folder so `php artisan test` runs.
- Owner decisions needed now: **the new color palette** (blocks Phase 1) and **the domain name** (needed by Phase 6).
- Done when: tests run with the documented command; palette chosen.

### Phase 1: New colors
- Update `design-system/tokens.json`, then its mirrors: admin and Seller Hub theme, `backend/resources/css`, the coming-soon page. `mobile/lib/core/design/tokens.dart` is updated too so the frozen app does not drift.
- New icons, favicon and preview-card image in the new colors. Check contrast (text at least 4.5:1).
- Done when: admin, Seller Hub and the site skeleton all show the new palette from one source.

### Phase 2: Website foundation
- Layout (bottom tab bar on phones, top navigation on desktop), the web design-system components, three languages with right-to-left Arabic, language switch.
- Sign up, email verification, sign in, forgot/reset password, sign out, guest browsing, choose sports (onboarding).
- PWA basics: manifest, icons, service worker, offline page.
- Done when: a new player can create an account and sign in on a phone browser in all three languages, and the site can be added to the Home Screen.

### Phase 3: Public pages (shareable)
- Home (featured news, next tournaments, sport shortcuts), tournaments list and detail (rules, schedule, venue, prizes, consenting sponsors, entrants), fixtures and bracket, match page, rankings, team pages, player profiles (honoring privacy settings), news and articles, policy pages.
- Preview cards (Open Graph and X tags) with title, image and description per page; sitemap and `robots.txt`.
- Done when: every public page works signed out, its preview card renders correctly, and tests prove no private field appears in the HTML or tags.
- **The site can go live read-only after this phase** if you want an early start.

### Phase 4: Player features
- Profile, edit profile and photo, settings (privacy, notifications, language, sessions, password, blocked players, delete account).
- Teams: create, invite, invitations, leave, remove, captain transfer, disband.
- Tournament registration (individual, pair, team, roster), my entry, **check-in QR pass (works offline once opened)**, cancel.
- Matches: submit a result, dispute. Points history, badges, inbox with unread count, report and block.
- Done when: everything in the "Mobile" screen map outside the store works on the website, with tests per action.

### Phase 5: Store and sellers
- Store home, product, bag, checkout (pickup or delivery, cash), my orders and order page, shops and "Sold by", "Sell on RIVALO" application. Still behind `store_enabled` and `marketplace_enabled`.
- Done when: a customer can place and follow an order on the website, and all store and marketplace tests pass.

### Phase 6: Launch
- Web Push driver and notification prompt. Real email sending.
- Production server: PostgreSQL, HTTPS, the chosen domain, queue worker, scheduler, object storage for photos, backups.
- Security pass on the website (sessions, CSRF, rate limits, headers, private-data leaks), update `docs/08-SECURITY.md`.
- Legal review of Terms and Privacy (D6), support email, then the pilot event from `docs/09-PILOT-RUNBOOK.md`.
- Done when: `rivalo:launch-check` has no FAIL on the production server and the pilot has run.

### Phase 7: Grow and measure
- Share buttons and invite links, privacy-friendly visitor statistics.
- Agree on the numbers that mean "it's taking off" (for example weekly active players, registrations per tournament, Home Screen installs), which trigger Phase 8.

### Phase 8: Store apps (when the numbers say so)
- Bring the Flutter app up to date with the website (new colors, any features added since), add Firebase, release signing, the real app ID, store listings and review. The API and URLs from this plan are reused as-is.

## 9. Left to the builder

- Exact Livewire component boundaries, caching of public pages, image sizes, and how the bracket is drawn on the web.
- Whether to use a PWA build plugin or a hand-written service worker.
- Page-by-page test lists, following the existing feature tests as the pattern.
