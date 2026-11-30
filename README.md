# Sri-Videos Official — front-end demo

Two-page video-selling front end for a tuition class library.
Pure HTML / CSS / JavaScript — no build step, no framework, no backend.

    index.html   Landing page  (hero, new lessons, subjects + all-access price, promo, newsletter, footer)
    watch.html   Video page    (player + paywall, buy panel, lesson details, recommended lessons)

## Run it

Any static server works. The included one supports video seeking (HTTP range requests):

```bash
node serve.js
```

Then open http://localhost:4322

Opening `index.html` straight from the file system also works, but some browsers
block video seeking over `file://`, so the server is the better option.

## How the paid / free logic works

* Every lesson in `assets/js/data.js` carries `free: true` or `free: false`. Prices are
  site wide, not per lesson - see **Pricing** below.
* A **free** lesson plays end to end.
* A **paid** lesson plays a short free preview, then the player is covered by the
  paywall: price, "Unlock & Continue" and "Watch preview again". Seeking past the
  preview is blocked too.
* Preview length is `PREVIEW_SECONDS` (30s) in `assets/js/app.js`, capped at 40% of
  the clip so the paywall is still visible with the short demo videos.
* "Unlock" opens a three step demo checkout:
  1. **Payment method** — card payment is the only live option. eZ Cash / mCash and
     bank deposit are shown with an "Unavailable" tag; clicking one shows a
     "temporarily not available" notice instead of selecting it. Flip `off: false`
     in `PAY_METHODS` (`assets/js/app.js`) when they go live.
  2. **Card details** — brand tiles, card number (auto grouped in fours), cardholder,
     expiry, CVC, with inline validation.
  3. **Result** — the demo always ends in a decline: whatever card is typed, the
     payment comes back as *"Card declined - this card is invalid"*, nothing is
     unlocked and the student can try again. This is deliberate
     (`FORCE_CARD_DECLINE = true` in `assets/js/app.js`). Set it to `false` to get
     the confirmation/receipt screen back once a real gateway is connected.
* **No payment is taken, nothing is submitted anywhere and no card details are
  stored** — the form is a mock and only the last 4 typed digits are echoed on the
  receipt. The unlock is just one flag written to `localStorage`. Replace
  `payNow()` / `unlockAll()` in `app.js` with your real payment gateway and a
  server-side check when you go live.
* Thumbnails play on hover and stop after 5 seconds (`HOVER_PREVIEW` in `app.js`).

## Age gate

Both pages open with a full screen "Notice to Users" age confirmation card before
anything else is reachable.

* **Yes** — remembered in `localStorage` (`srividos:age`), the gate never shows again
  on that device, and the page scrolls normally
* **No** — the card is replaced with "Sorry, you cannot enter" and there is no way
  through; the answer is not saved, so a reload asks again

A small script in the `<head>` applies the saved answer before the first paint, so the
site is never visible behind the gate. Markup lives in `index.html` / `watch.html`
(`data-age-gate`), the logic in `initAgeGate()` and the styling under
`/* age gate */` in the stylesheet.

Note: this is a client side gate. Anyone can clear it from the developer tools - it is
a declaration, not an identity check, which is all a front end can do.

## Layout width

The shell fills the browser window with only a thin grey frame around it
(`--gutter`, 10px on desktop / 6px on phones). On screens wider than 1800px the
backgrounds still run edge to edge, but the text and cards stop growing at
`--content-max` (1720px) so the cards do not become huge.

To go back to the boxed layout of the reference design, set one variable in
`assets/css/style.css`:

```css
:root { --shell-max: 1240px; }
```

## Dark / light mode

The sun / moon button in the nav switches the theme. The choice is saved in
`localStorage` and a small script in the `<head>` of each page applies it before the
first paint, so there is no white flash on reload. With no saved choice the site
follows the device setting (`prefers-color-scheme`).

Colours live in `assets/css/style.css`: `:root` is the light palette and
`:root[data-theme="dark"]` overrides the same tokens for dark. `--invert-bg` /
`--invert-fg` are the "opposite" surface — black pill with white text in light mode,
white pill with black text in dark mode.

## Pricing - one payment, all videos

There is **one price for the whole site**, not a price per video or per subject.
Paying once opens every lesson.

* The price lives in `ACCESS` (`assets/js/data.js`): `price: 99`, `was: 199` - the
  crossed out price also produces the "New term discount - Rs. 100" line in checkout.
* A lesson only carries `free: true/false`. There are no per lesson prices.
* Access is stored as a single flag (`srividos:access`), so `isUnlocked()` returns
  true for every lesson once it is set.
* Cards therefore show **Free to watch / Members only / Unlocked** instead of a price.
  The price appears in one place on the landing page - the all access band inside the
  "Browse by Subject" section - and again on the watch page and in checkout.

There is no cart and no login — those pages do not exist, so the nav only carries
Search and the theme switch.

## Changing the content

| What                              | Where                                  |
|-----------------------------------|----------------------------------------|
| Lessons, teachers, videos         | `assets/js/data.js` → `LESSONS`        |
| The one site-wide price           | `assets/js/data.js` → `ACCESS`         |
| Subjects / category tiles         | `assets/js/data.js` → `CATEGORIES`     |
| Colours, spacing, radius          | `assets/css/style.css` → `:root`       |
| Nav, hero copy, footer            | `index.html` / `watch.html`            |
| Lesson videos                     | `assets/videos/` (then point `src` at them) |

Fonts are self-hosted in `assets/fonts/`: **Neue Montreal** for headings and buttons,
**Inter** for body text.

## Video protection

What the page does today:

* download / picture-in-picture / cast controls removed from the player
* right click, drag-save and Ctrl+S / Ctrl+U blocked on videos and thumbnails

Toggle these in `PROTECT` (`assets/js/app.js`). Both are deterrents only.

**Read [SECURITY.md](SECURITY.md) before promising the client that the videos are
safe.** A front end cannot stop a download - whatever the browser plays, the browser
has already fetched. Real protection needs the server: signed short-lived URLs, HLS
segments with token auth, one-session-per-account, and unlocks stored in a database
instead of `localStorage`. SECURITY.md lists the hosting options and what to say to
the client.
