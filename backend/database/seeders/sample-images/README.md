# Sample photos (development only)

`SampleImagesSeeder` copies the pictures in this folder onto the `[SAMPLE]` records. It only fills a
photo that is empty, so a photo changed in the admin panel is kept. A missing file is skipped.

```
php artisan storage:link
php artisan db:seed --class=SampleImagesSeeder
```

Made so far: the tournament and news covers (AI-generated in Canva) the two shop logos and the two
team badges (drawn as vector art, not AI). Product, sponsor and player photos are still to make; until then
those records show the RIVALO artwork.

Every file is a JPEG named `<folder>/<key>.jpg`. Use only pictures you made or own: no real people,
no real brands, logos or club crests. Every prompt below adds: *no text, no logos, no watermark*.

## tournaments/ (16:9, about 1600×900)

| File | Prompt |
| --- | --- |
| `sample-padel-doubles-open.jpg` | Indoor padel court at night, glass walls, red and black lighting, two players mid-rally, cinematic sports photo |
| `sample-9-ball-night.jpg` | Close-up of a pool table under a hanging lamp, racked billiard balls, dark room with red accent light |
| `sample-7v7-league-cup.jpg` | Small-sided football pitch under floodlights at dusk, players in black and red kits, wide shot |
| `sample-paid-entry-draft-blocked-by-compliance-flag.jpg` | Empty sports hall with a trophy on a table, moody black and red light |

## news/ (16:9)

| File | Prompt |
| --- | --- |
| `welcome.jpg` | Group of friends with padel rackets, a cue and a football celebrating at a sports venue, warm evening light (used by the English and Arabic welcome articles) |
| `padel-registration.jpg` | Padel rackets and balls on a bench next to a court |
| `check-in.jpg` | Venue front desk with a phone showing a QR code being scanned |
| `nine-ball-waitlist.jpg` | For now a copy of the 9-Ball Night cover |
| `building-your-team.jpg` | For now a copy of the 7v7 League Cup cover |

## products/ (1:1, about 1200×1200, plain dark background)

`rivalo-home-jersey.jpg` (black and red football jersey), `rivalo-training-tee.jpg` (black training
t-shirt), `rivalo-cap.jpg` (black cap with red stitching), `padel-balls-3.jpg` (tube of three yellow
padel balls), `cue-chalk.jpg` (blue cue chalk cubes), `corner-pocket-maple-cue.jpg` (maple pool cue),
`corner-pocket-cue-case.jpg` (black leather cue case), `padel-point-overgrip.jpg` (rolled racket
overgrips), `padel-point-wristband.jpg` (red sports wristband).

## sellers/ (1:1, simple logo-style mark)

`sample-corner-pocket-cues.jpg` (crossed cues and a ball), `sample-padel-point-supplies.jpg` (padel racket mark).

## teams/ (1:1)

`padel-pair-a.jpg`, `padel-pair-b.jpg`: simple badge marks, red on black.

## sponsors/ (1:1)

`sponsor-a.jpg`, `sponsor-b.jpg`: abstract placeholder marks.

## players/ (1:1, about 512×512)

`sample_player01.jpg` … `sample_player12.jpg`, plus `sample_admin.jpg`, `sample_organizer.jpg`,
`sample_referee.jpg`, `sample_support.jpg`, `sample_seller_cues.jpg`, `sample_seller_padel.jpg`:
AI-generated portraits of people who do not exist, in sportswear, plain background.
