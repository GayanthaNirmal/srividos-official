# Video security — what is possible and what is not

Short version for the client: **a website built only with HTML, CSS and JavaScript
cannot stop a video from being downloaded.** Whatever the browser can play, the
browser has already downloaded. Anyone who opens the developer tools (F12) can see
the file address in the Network tab and save it. Any "disable right click" or
"disable F12" trick can be worked around in under a minute, and screen recording
cannot be blocked at all.

Real protection is done on the **server**, not in the page. Below is what this site
does today, and what has to be added before real paid lessons are published.

---

## 1. What is already in place (front end)

| Measure | What it does | Can it be bypassed? |
|---|---|---|
| `controlsList="nodownload"` | Removes the download button from the player | Yes, the URL is still reachable |
| `disablePictureInPicture`, `disableRemotePlayback` | Removes PiP and cast | Yes |
| Right click / drag blocked on video and thumbnails | Stops "Save video as…" | Yes |
| Ctrl+S / Ctrl+U blocked | Stops save page / view source by shortcut | Yes |

These raise the effort by a few seconds. None of them stop a determined download, so
they must not be described to the client as "the videos are secure". Everything that
actually protects the lesson is in section 2.

Two further measures were built and then removed at the client's request: serving an
unpaid visitor a separate short preview file instead of the full lesson, and a moving
watermark carrying the student id. Both are worth reconsidering - the preview split
is the one measure on this list a browser can enforce honestly, and watermarking is
the only thing that helps once a lesson has already leaked.

## 2. What must be added on the server (this is the actual security)

**a. Signed, short-lived URLs.**
The video must never sit at a fixed public path like `/assets/videos/lesson-04.mp4`.
The player asks the server for the lesson, the server checks the payment for that
student, and returns a URL that carries a signature and expires in 5–10 minutes.
An address copied from the Network tab is dead by the time it is shared.

**b. HLS streaming instead of one MP4 file.**
Cut each lesson into small `.ts`/`.m4s` segments with an `.m3u8` playlist. There is no
single file to hand over — a downloader has to fetch and rejoin hundreds of segments,
and every segment request can be checked against the session token.

**c. Encrypted HLS (AES-128) or DRM.**
With encrypted HLS the segments are useless without a key, and the key request is
authorised per session. Full DRM (Widevine for Chrome/Android, FairPlay for Safari,
PlayReady for Edge) is the only thing that also blocks the screen recorder on many
devices, but it needs a licence server.

**d. One account = one session.**
Store the active session per student. If the same account plays from a second device,
end the first session. This stops one paid account being shared with 50 students,
which is the way tuition class videos actually leak in Sri Lanka.

**e. Server-side unlock records.**
Right now an unlock is written to `localStorage` in the browser, which a student can
edit. The unlocked lesson list must live in the database and be checked on every
request for a video segment.

## 3. The practical recommendation

Do not build a–d yourself. Use a video host that already does all of it and point the
player at their embed:

| Option | Gives you | Rough cost |
|---|---|---|
| **Bunny Stream** | HLS, token auth, DRM add-on, built-in watermark, cheap bandwidth | lowest — good fit for a class site |
| **Cloudflare Stream** | HLS, signed URLs, per-minute pricing | low–mid |
| **Vimeo (Pro / Business)** | Domain locking, private links, simple to manage | mid |
| **AWS S3 + CloudFront** | Signed URLs, full control | mid, more work to set up |

With one of these, the flow becomes:

1. Student pays → the payment gateway confirms to your server
2. Your server writes the unlock to the database
3. The watch page asks your server for the lesson
4. Your server asks the video host for a signed playback token
5. The player streams with that token, which expires shortly after

The page you have now already has the place where these calls go - `payNow()` in
`assets/js/app.js`, plus wherever the player source is set in `initWatch()`.

## 4. What to tell the client

> Videos can be made hard to steal, not impossible. Somebody can always point a phone
> at the screen. What we can guarantee is: an unpaid visitor never receives the file,
> a paid link stops working within minutes, and one account cannot be shared between
> many students.

That is what serious platforms — including Udemy and Coursera — actually promise.
