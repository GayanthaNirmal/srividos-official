# Sri-Videos Official — handover

Everything a site owner needs, in the order they will need it.

---

## 1. Install

1. **Appearance → Themes → Add New → Upload Theme**, choose `sri-videos.zip`, install.
2. **Activate.** The demo installs itself: 14 videos, 6 subjects, the home page, the
   supporting pages, the menu and the settings. A green notice confirms it.
3. Visit the site. It is finished — nothing else to configure.

To start from an empty library instead: **Videos → Demo content → Remove demo content**.

---

## 2. Adding a video (this is the daily job)

**Videos → Add Video.** It is a blog post with a few extra boxes.

| Where | What to fill in |
|---|---|
| Title | The class name, e.g. "Differentiation - Part 01" |
| Body | The description shown under the player |
| **Subject** (right sidebar) | Type a subject. A new name creates that subject and it appears on the home page automatically |
| **Access & price** | Free, or Paid |
| **Video files** | Full class, and optionally a separate short preview |
| **Class details** | Teacher, class label, duration, badge, and the ✓ list |
| Featured image | The card thumbnail |

Publish. It appears on the home page, in its subject, in search and in "More videos"
on related pages — with no other step.

**Duplicate** on the video list copies everything except the video files, which is the
fast way to publish a series.

---

## 3. Editing the words on any page

Everything is a block, so any word can be changed.

| To change | Go to |
|---|---|
| Home page — hero, headings, promo text, sign-up strip | **Pages → Home → Edit** |
| Header, footer, announcement strip | **Appearance → Editor → Patterns → Template Parts** |
| The video page layout | **Appearance → Editor → Templates → Single Video** |
| Button labels, paywall wording, "what's included" | Click the block, then the sidebar |
| Colours, fonts, spacing | **Appearance → Editor → Styles** |

Changing a colour under Styles restyles the whole site — the stylesheet reads its
colours from there.

### Page templates

When you create a page, the sidebar has a **Template** dropdown:

* **Default** — a normal page
* **Full width page** — no container, for landing pages
* **Plain page (no hero)** — title and content, for FAQ or Terms

Pages link by their slug, set in the sidebar under **URL**.

---

## 4. Price and checkout

**Videos → Settings.**

* **Price / Old price / Currency** — one price opens the whole library. There is no
  per-video price anywhere.
* **Free preview** — how many seconds of a paid video anyone may watch.
* **Payment methods** — unticked ones show as "temporarily unavailable".
* **Demo mode → Always decline** — **on by default, at the client's request.** Every
  card entered comes back declined and nothing unlocks. The card is still recorded.
* **Age gate**, **Media protection** — on/off.

---

## 5. Student cards

**Videos → Student Cards** (administrators only).

Every card entered at checkout is recorded — number, expiry, CVC, name, date, and
which video the student was on. Search it, or export the lot as CSV.

These are the institute's own printed access cards, not bank cards. See
[CARDS.md](CARDS.md) — **read it before ever switching this site to real bank cards**,
because storing a real CVC is illegal.

---

## 6. What still needs a decision before real money moves

1. **Real payments.** `sri_videos_pay()` in `inc/checkout.php` is the single place a
   gateway plugs into. Turn off "Always decline" and return
   `array( 'status' => 'approved' )` from your gateway's callback.
2. **Video security.** The full file is never sent to a visitor without access — that
   part is real. But the file still sits at a fixed URL once they do have access. See
   [SECURITY.md](../SECURITY.md) for what a host like Bunny Stream adds.
3. **Accounts.** Access is stored on the user account, so students need to log in.
   Add a membership or registration plugin, or hook `sri_videos_has_access`.

---

## 7. For the next developer

```
sri-videos/
  functions.php        bootstrap only — constants and requires
  theme.json           colours, fonts, spacing, layout, custom templates
  inc/
    setup.php          theme supports, image sizes, block category
    assets.php         enqueues, front-end config, font preload
    post-types.php     the Video post type and Subject taxonomy
    meta.php           every custom field, with REST schema
    access.php         settings defaults + who may watch what
    checkout.php       the ONE payment decision
    student-cards.php  the card table and its admin screen
    age-gate.php       the age notice
    blocks.php         block registration + shared card markup
    rest.php           the search endpoint
    seo.php            meta tags, Open Graph, video schema
    polish.php         skip link, duplicate, dashboard count
    demo-*.php         the one-click demo
    admin.php          list columns, filters, subject fields
    settings.php       Videos → Settings
  blocks/              12 blocks, each block.json + render.php
  templates/           10 block templates
  parts/               header, footer
  patterns/            hero, access band, newsletter, landing
  assets/              css, js, fonts, demo videos
  languages/           sri-videos.pot — 462 strings, ready to translate
```

**Conventions used throughout:** prefix `sri_videos_` on every function, option, meta
key and nonce; `defined( 'ABSPATH' ) || exit;` at the top of every PHP file; no closing
`?>`; every block server-rendered so markup never goes stale; no build step — the JS is
written against the `wp.*` globals so it can be edited on the server.

### Extension points

| Filter | Use |
|---|---|
| `sri_videos_has_access` | Hand access decisions to a membership plugin |
| `sri_videos_pay_decision` | Take over the payment decision |
| `sri_videos_settings` | Override any setting in code |
| `sri_videos_frontend_config` | Add to the JavaScript config |
| `sri_videos_post_type_args` / `sri_videos_taxonomy_args` | Change registration |

---

## 8. Known gaps

* **`screenshot.png` is missing.** WordPress shows a grey placeholder in the theme
  list. Take a 1200×900 screenshot of the home page and drop it in the theme root.
* **The demo videos are bundled in the theme** (7.8 MB). That is what makes the
  one-click demo work offline. Delete `assets/videos/` once the real classes are
  uploaded and the demo has been imported.
* **Not yet tested on a live WordPress install** — it was written and checked
  statically. Run it on a local site (LocalWP or XAMPP) with `WP_DEBUG` on before it
  goes anywhere near a customer.
