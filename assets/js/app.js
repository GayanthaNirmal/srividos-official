/* ==========================================================================
   Sri-Videos Official - front-end behaviour
   Front-end demo only: unlocks are stored in localStorage, no real payment.
   ========================================================================== */

/* ---------------------------------------------------------------- icons */
const ICON = {
  search: '<svg class="icon" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>',
  heart:  '<svg viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-9.3A3.9 3.9 0 0 1 12 8a3.9 3.9 0 0 1 7 2.7C19 15.6 12 20 12 20z"/></svg>',
  lock:   '<svg viewBox="0 0 24 24"><rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/></svg>',
  play:   '<svg viewBox="0 0 24 24"><path d="M8 5.5v13l11-6.5-11-6.5z"/></svg>',
  check:  '<svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7"/></svg>',
  info:   '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.6"/><path d="M12 11v5.2M12 7.8v.2"/></svg>',
  alert:  '<svg viewBox="0 0 24 24"><path d="M12 4.4 2.9 19.6h18.2L12 4.4z"/><path d="M12 10v4.2M12 17v.2"/></svg>',
  clock:  '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg>',
  eye:    '<svg viewBox="0 0 24 24"><path d="M2.5 12S6 6.5 12 6.5 21.5 12 21.5 12 18 17.5 12 17.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.6"/></svg>',
  file:   '<svg viewBox="0 0 24 24"><path d="M14 3.5H7.5v17h9V6l-2.5-2.5z"/><path d="M14 3.5V6h2.5"/></svg>',
  device: '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="13" height="10" rx="1.5"/><rect x="17" y="9" width="4" height="10" rx="1"/></svg>',
  repeat: '<svg viewBox="0 0 24 24"><path d="M4 11a7 7 0 0 1 12-4.9M20 13a7 7 0 0 1-12 4.9"/><path d="M16 3v3.5h-3.5M8 21v-3.5h3.5"/></svg>',
  fb: '<svg viewBox="0 0 24 24"><path d="M14 9h2.5V6H14c-2.2 0-3.5 1.4-3.5 3.6V11H8.5v3h2V22h3.2v-8h2.4l.4-3h-2.8V9.9c0-.6.2-.9.9-.9z"/></svg>',
  ig: '<svg viewBox="0 0 24 24"><path d="M12 2.2c2.7 0 3 0 4 .1 1 0 1.6.2 2 .4.5.2.9.5 1.3.9.4.4.7.8.9 1.3.2.4.3 1 .4 2 .1 1 .1 1.3.1 4s0 3-.1 4c0 1-.2 1.6-.4 2-.2.5-.5.9-.9 1.3-.4.4-.8.7-1.3.9-.4.2-1 .3-2 .4-1 .1-1.3.1-4 .1s-3 0-4-.1c-1 0-1.6-.2-2-.4a3.6 3.6 0 0 1-1.3-.9 3.6 3.6 0 0 1-.9-1.3c-.2-.4-.3-1-.4-2-.1-1-.1-1.3-.1-4s0-3 .1-4c0-1 .2-1.6.4-2 .2-.5.5-.9.9-1.3.4-.4.8-.7 1.3-.9.4-.2 1-.3 2-.4 1-.1 1.3-.1 4-.1zm0 3.3a6.5 6.5 0 1 0 0 13 6.5 6.5 0 0 0 0-13zm0 2.3a4.2 4.2 0 1 1 0 8.4 4.2 4.2 0 0 1 0-8.4zM18.9 5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0z"/></svg>',
  yt: '<svg viewBox="0 0 24 24"><path d="M22 12s0-3.2-.4-4.7a2.5 2.5 0 0 0-1.8-1.8C18.3 5 12 5 12 5s-6.3 0-7.8.5a2.5 2.5 0 0 0-1.8 1.8C2 8.8 2 12 2 12s0 3.2.4 4.7c.2.9.9 1.6 1.8 1.8C5.7 19 12 19 12 19s6.3 0 7.8-.5a2.5 2.5 0 0 0 1.8-1.8C22 15.2 22 12 22 12zM10 15V9l5.2 3L10 15z"/></svg>',
  x:  '<svg viewBox="0 0 24 24"><path d="M17.5 3h3l-6.6 7.5L21.7 21h-5.9l-4.3-5.6L6.4 21h-3l7-8L2.6 3h6l3.9 5.2L17.5 3zm-1 16.2h1.7L8.1 4.7H6.3l10.2 14.5z"/></svg>'
};

/* ---------------------------------------------------------------- helpers */
const $  = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const money = n => "Rs. " + Number(n).toLocaleString("en-LK");
const catName = id => (CATEGORIES.find(c => c.id === id) || {}).name || id;
const byId = id => LESSONS.find(l => l.id === id);

const store = {
  read(key, def) {
    try { return JSON.parse(localStorage.getItem("srividos:" + key)) ?? def; }
    catch (e) { return def; }
  },
  write(key, val) {
    try { localStorage.setItem("srividos:" + key, JSON.stringify(val)); } catch (e) {}
  }
};

/* Access is all or nothing: paying once opens every video on the site. */
const hasAccess = () => store.read("access", false) === true;
const isUnlocked = id => { const l = byId(id); return !!(l && l.free) || hasAccess(); };
const unlockAll = () => store.write("access", true);

/* ---------------------------------------------------------------- toast */
let toastEl, toastTimer;
function toast(msg) {
  if (!toastEl) {
    toastEl = document.createElement("div");
    toastEl.className = "toast";
    document.body.appendChild(toastEl);
  }
  toastEl.textContent = msg;
  toastEl.classList.add("is-on");
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toastEl.classList.remove("is-on"), 2600);
}

/* ---------------------------------------------------------------- header
   Transparent at the top of the page, hides when scrolling down and comes back
   with a glass background when scrolling up. It sits under the announcement
   strip until that has scrolled away. */
function initHeader() {
  const nav = $(".nav");
  if (!nav) return;
  const topbar = $(".topbar");

  const setHeight = () =>
    document.documentElement.style.setProperty("--nav-h", nav.offsetHeight + "px");
  setHeight();
  window.addEventListener("resize", setHeight);

  let last = window.scrollY;
  let ticking = false;

  const update = () => {
    ticking = false;
    const y = Math.max(0, window.scrollY);
    const strip = topbar ? topbar.offsetHeight : 0;

    /* follow the announcement strip out of view, then pin to the top */
    nav.style.top = Math.max(0, strip - y) + "px";
    nav.classList.toggle("is-stuck", y > strip);

    const past = y > strip + nav.offsetHeight;
    if (y > last && past && !menuIsOpen()) nav.classList.add("is-hidden");
    else if (y < last || !past) nav.classList.remove("is-hidden");

    last = y;
  };

  window.addEventListener("scroll", () => {
    if (!ticking) { ticking = true; requestAnimationFrame(update); }
  }, { passive: true });
  update();
}

/* ---------------------------------------------------------------- mobile menu */
const menuIsOpen = () => {
  const links = $(".nav-links");
  return !!links && links.classList.contains("is-open");
};

function initMenu() {
  const burger = $("[data-menu]");
  const links = $(".nav-links");
  if (!burger || !links) return;

  const setOpen = on => {
    links.classList.toggle("is-open", on);
    burger.setAttribute("aria-expanded", on ? "true" : "false");
    burger.setAttribute("aria-label", on ? "Close menu" : "Open menu");
  };

  burger.addEventListener("click", e => {
    e.stopPropagation();
    setOpen(!menuIsOpen());
  });
  $$("a", links).forEach(a => a.addEventListener("click", () => setOpen(false)));
  document.addEventListener("click", e => {
    if (menuIsOpen() && !e.target.closest(".nav")) setOpen(false);
  });
  document.addEventListener("keydown", e => { if (e.key === "Escape") setOpen(false); });
  window.addEventListener("resize", () => { if (window.innerWidth > 860) setOpen(false); });
}

/* ---------------------------------------------------------------- search */
let searchEl, searchInput, searchList, searchHits = [], searchIdx = 0;

function initSearch() {
  if (!$("[data-search]")) return;

  searchEl = document.createElement("div");
  searchEl.className = "search-overlay";
  searchEl.innerHTML =
    '<div class="search-panel" role="dialog" aria-modal="true" aria-label="Search lessons">' +
      '<div class="search-head">' + ICON.search.replace(' class="icon"', "") +
        '<input type="search" placeholder="Search a lesson, subject or teacher..." data-search-input aria-label="Search">' +
        '<span class="esc">ESC</span>' +
      "</div>" +
      '<div class="search-results" data-search-results></div>' +
      '<div class="search-foot"><span>Enter to open &middot; Up / Down to move</span>' +
        "<span>" + LESSONS.length + " videos</span></div>" +
    "</div>";
  document.body.appendChild(searchEl);

  searchInput = $("[data-search-input]", searchEl);
  searchList  = $("[data-search-results]", searchEl);

  $$("[data-search]").forEach(b => b.addEventListener("click", e => { e.preventDefault(); openSearch(); }));
  searchEl.addEventListener("click", e => { if (e.target === searchEl) closeSearch(); });
  searchInput.addEventListener("input", () => runSearch(searchInput.value));
  searchInput.addEventListener("keydown", e => {
    if (e.key === "Escape") { closeSearch(); return; }
    if (!searchHits.length) return;
    if (e.key === "ArrowDown") { e.preventDefault(); moveSearch(1); }
    if (e.key === "ArrowUp")   { e.preventDefault(); moveSearch(-1); }
    if (e.key === "Enter")     { e.preventDefault(); gotoLesson(searchHits[searchIdx].id); }
  });

  /* "/" opens search, like most video sites */
  document.addEventListener("keydown", e => {
    const typing = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName);
    if (e.key === "/" && !typing) { e.preventDefault(); openSearch(); }
  });
}

function openSearch() {
  if (!searchEl) return;
  searchEl.classList.add("is-open");
  runSearch(searchInput.value);
  setTimeout(() => searchInput.focus(), 40);
}
function closeSearch() { if (searchEl) searchEl.classList.remove("is-open"); }

function runSearch(q) {
  const term = (q || "").trim().toLowerCase();
  searchHits = term
    ? LESSONS.filter(l =>
        (l.title + " " + catName(l.cat) + " " + l.teacher + " " + l.lesson + " " + l.desc)
          .toLowerCase().includes(term))
    : LESSONS.slice(0, 6);
  searchIdx = 0;

  if (!searchHits.length) {
    searchList.innerHTML = '<div class="search-empty">No lesson matches &ldquo;' +
      term.replace(/[<>&]/g, "") + "&rdquo;.<br>Try a subject name like Physics, or a teacher name.</div>";
    return;
  }

  searchList.innerHTML = searchHits.map((l, i) => {
    const owned = isUnlocked(l.id);
    return '<button class="search-row' + (i === 0 ? " is-active" : "") + '" data-hit="' + l.id + '">' +
      '<span class="search-thumb"><video muted playsinline preload="metadata" src="' + l.src + '#t=1"></video></span>' +
      '<span class="txt"><b>' + l.title + "</b><span>" + catName(l.cat) + " &middot; " + l.lesson + " &middot; " + l.duration + "</span></span>" +
      '<span class="flag' + (l.free || owned ? " is-free" : "") + '">' + (l.free || owned ? ICON.play : ICON.lock) + "</span>" +
    "</button>";
  }).join("");

  $$("[data-hit]", searchList).forEach(b =>
    b.addEventListener("click", () => gotoLesson(b.dataset.hit)));
}

function moveSearch(step) {
  searchIdx = (searchIdx + step + searchHits.length) % searchHits.length;
  $$(".search-row", searchList).forEach((r, i) => r.classList.toggle("is-active", i === searchIdx));
  const active = $(".search-row.is-active", searchList);
  if (active) active.scrollIntoView({ block: "nearest" });
}

function gotoLesson(id) {
  closeSearch();
  location.href = "watch.html?v=" + id;
}

/* ---------------------------------------------------------------- content protection
   IMPORTANT: none of this makes the file impossible to download. A browser can only
   raise the effort - the real protection is server side (signed short-lived URLs,
   HLS + token auth or DRM). See SECURITY.md. What this does:
     - the native download / picture-in-picture / cast controls are removed
     - right click, drag-save and the save/view-source shortcuts are blocked */
const PROTECT = {
  blockContextMenu: true,
  blockSaveKeys: true
};

/* ---------------------------------------------------------------- age gate
   Shown before anything else on the first visit. "Yes" is remembered on the
   device; "No" leaves the page blocked with no way through. */
function initAgeGate() {
  const gate = $("[data-age-gate]");
  if (!gate) return;

  $("[data-age-yes]", gate).addEventListener("click", () => {
    store.write("age", "ok");
    document.documentElement.setAttribute("data-age", "ok");
  });

  $("[data-age-no]", gate).addEventListener("click", () => {
    $("[data-age-card]", gate).innerHTML =
      '<div class="lock">' + ICON.lock + "</div>" +
      "<h2>Sorry, you cannot enter</h2>" +
      "<p>You must be at least 18 years of age, or the age of majority in the " +
      "jurisdiction you are accessing this website from, to view this content. " +
      "Please close this page.</p>";
  });
}

function initProtection() {
  if (PROTECT.blockContextMenu) {
    document.addEventListener("contextmenu", e => {
      if (e.target.closest("video, .card-media, .player, .tile")) {
        e.preventDefault();
        toast("Downloading class videos is not allowed");
      }
    });
  }
  document.addEventListener("dragstart", e => {
    if (e.target.tagName === "VIDEO") e.preventDefault();
  });
  if (PROTECT.blockSaveKeys) {
    document.addEventListener("keydown", e => {
      const k = e.key.toLowerCase();
      if ((e.ctrlKey || e.metaKey) && (k === "s" || k === "u")) {
        e.preventDefault();
        toast("This page is protected");
      }
    });
  }
}

/* ---------------------------------------------------------------- hover preview */
/* play the thumbnail on hover, but stop after HOVER_PREVIEW ms */
const HOVER_PREVIEW = 5000;

function hoverPreview(box, video) {
  let stop;
  box.addEventListener("mouseenter", () => {
    clearTimeout(stop);
    video.play().catch(() => {});
    stop = setTimeout(() => video.pause(), HOVER_PREVIEW);
  });
  box.addEventListener("mouseleave", () => {
    clearTimeout(stop);
    video.pause();
    try { video.currentTime = 1; } catch (e) {}
  });
}

/* ---------------------------------------------------------------- cards */
function cardHTML(l, opts = {}) {
  const owned = isUnlocked(l.id);
  const favs  = store.read("favs", []);
  const badge = l.free
    ? '<span class="badge badge--free">Free</span>'
    : (l.badge ? '<span class="badge">' + l.badge + "</span>" : "");
  /* no price on the card - one payment covers every video, so the card only
     says whether this one is free or part of the paid library */
  const price = l.free
    ? '<span class="card-price is-free">Free to watch</span>'
    : owned
      ? '<span class="card-price is-free">Unlocked</span>'
      : "";
  const cta = (l.free || owned) ? ICON.play : ICON.lock;

  return (
    '<article class="card reveal" data-id="' + l.id + '">' +
      '<a class="card-media" href="' + (opts.inline ? "#" : "watch.html?v=" + l.id) + '" data-open="' + l.id + '">' +
        '<video muted playsinline preload="metadata" src="' + l.src + '#t=1"></video>' +
        badge +
        '<span class="card-play"><span>' + ICON.play + "</span></span>" +
        '<span class="card-duration">' + l.duration + "</span>" +
      "</a>" +
      '<button class="fav' + (favs.includes(l.id) ? " is-on" : "") + '" data-fav="' + l.id + '" aria-label="Save lesson">' + ICON.heart + "</button>" +
      '<div class="card-body">' +
        "<div>" +
          '<a class="card-title" href="' + (opts.inline ? "#" : "watch.html?v=" + l.id) + '" data-open="' + l.id + '">' + l.title + "</a>" +
          '<div class="card-sub">' + catName(l.cat) + " &middot; " + l.lesson + "</div>" +
          price +
        "</div>" +
        '<button class="card-cta' + (owned && !l.free ? " is-unlocked" : "") + '" data-open="' + l.id + '" ' +
          'aria-label="' + (l.free || owned ? "Watch now" : "Unlock lesson") + '">' + cta + "</button>" +
      "</div>" +
    "</article>"
  );
}

function mountCards(el, list, opts) {
  if (!el) return;
  el.innerHTML = list.map(l => cardHTML(l, opts)).join("");
  wireCards(el, opts);
  revealScan(el);
}

function wireCards(root, opts = {}) {
  $$(".card-media video", root).forEach(v => hoverPreview(v.closest(".card"), v));
  $$("[data-fav]", root).forEach(b => {
    b.addEventListener("click", e => {
      e.preventDefault();
      const id = b.dataset.fav;
      const favs = store.read("favs", []);
      const i = favs.indexOf(id);
      if (i > -1) { favs.splice(i, 1); b.classList.remove("is-on"); toast("Removed from saved lessons"); }
      else { favs.push(id); b.classList.add("is-on"); toast("Saved to your list"); }
      store.write("favs", favs);
    });
  });
  $$("[data-open]", root).forEach(a => {
    a.addEventListener("click", e => {
      const id = a.dataset.open;
      if (opts.onOpen) { e.preventDefault(); opts.onOpen(id); }
      else if (a.tagName === "BUTTON") { e.preventDefault(); location.href = "watch.html?v=" + id; }
    });
  });
}

/* ---------------------------------------------------------------- reveal */
const revealObserver = ("IntersectionObserver" in window)
  ? new IntersectionObserver(entries => {
      entries.forEach(en => { if (en.isIntersecting) { en.target.classList.add("is-in"); revealObserver.unobserve(en.target); } });
    }, { threshold: 0.08 })
  : null;

function revealScan(root = document) {
  $$(".reveal", root).forEach((el, i) => {
    if (el.classList.contains("is-in")) return;
    if (!revealObserver) { el.classList.add("is-in"); return; }
    el.style.transitionDelay = Math.min(i % 8, 7) * 40 + "ms";
    revealObserver.observe(el);
  });
}

/* ---------------------------------------------------------------- chrome */
function initChrome() {
  /* countdown pill in the announcement strip */
  const cd = $("[data-countdown]");
  if (cd) {
    let left = 48 * 60 + 30;
    const tick = () => {
      const h = Math.floor(left / 3600), m = Math.floor((left % 3600) / 60), s = left % 60;
      cd.textContent = (h ? String(h).padStart(2, "0") + ":" : "") + String(m).padStart(2, "0") + ":" + String(s).padStart(2, "0");
      if (left > 0) left--;
    };
    tick();
    setInterval(tick, 1000);
  }

  /* light / dark switch - the theme itself is set by the inline head script */
  const root = document.documentElement;
  const labelTheme = () => $$("[data-theme-toggle]").forEach(b => {
    const dark = root.getAttribute("data-theme") === "dark";
    b.setAttribute("aria-label", dark ? "Switch to light mode" : "Switch to dark mode");
  });
  labelTheme();
  $$("[data-theme-toggle]").forEach(b => b.addEventListener("click", () => {
    const next = root.getAttribute("data-theme") === "dark" ? "light" : "dark";
    root.setAttribute("data-theme", next);
    store.write("theme", next);
    labelTheme();
  }));

  /* newsletter */
  const form = $("[data-subscribe]");
  if (form) {
    form.addEventListener("submit", e => {
      e.preventDefault();
      const note = $(".form-note", form.parentElement) || $(".form-note");
      const mail = $("input", form).value.trim();
      if (!mail) return;
      if (note) note.textContent = "Thanks! Free lesson updates will be sent to " + mail;
      form.reset();
    });
  }

  buildModal();
  revealScan();
  /* catch anything that was injected after this first scan */
  window.addEventListener("load", () => revealScan());
}

/* ---------------------------------------------------------------- unlock modal */
/* Three steps: choose a method -> card details -> unlocked.
   Everything here is a front-end mock: nothing is sent anywhere and no card
   number is stored - only the last 4 digits are echoed back on the receipt. */
let modalEl, modalLesson, modalOnDone, payMethod = "card", cardBrand = "visa";

/* Client request: no card may go through in the demo - every attempt is declined.
   Set this to false once payNow() is wired to a real payment gateway. */
const FORCE_CARD_DECLINE = true;

const PAY_METHODS = [
  { id: "card",   title: "Card payment",     sub: "Visa, Mastercard or Amex",                off: false },
  { id: "ezcash", title: "eZ Cash / mCash",  sub: "Pay from your mobile reload balance",     off: true  },
  { id: "bank",   title: "Bank deposit",     sub: "Deposit and upload the slip",             off: true  }
];

const CARD_BRANDS = [
  { id: "visa", label: "VISA" },
  { id: "mastercard", label: "Mastercard" },
  { id: "amex", label: "AMEX" },
  { id: "other", label: "Other" }
];

function buildModal() {
  if (modalEl) return;
  modalEl = document.createElement("div");
  modalEl.className = "modal-backdrop";
  modalEl.innerHTML = '<div class="modal" role="dialog" aria-modal="true"></div>';
  document.body.appendChild(modalEl);
  modalEl.addEventListener("click", e => { if (e.target === modalEl) closeModal(); });
  document.addEventListener("keydown", e => { if (e.key === "Escape") closeModal(); });
}

/* id is only used to send the student back to the video they came from -
   the purchase itself is always all access */
function openUnlock(id, onDone) {
  buildModal();
  modalLesson = byId(id) || null;
  modalOnDone = onDone;
  payMethod = "card";
  cardBrand = "visa";
  renderMethodStep();
  modalEl.classList.add("is-open");
}

function closeModal() { if (modalEl) modalEl.classList.remove("is-open"); }

function stepsHTML(now) {
  const names = ["Access", "Payment", "Confirm"];
  return '<div class="steps">' + names.map((n, i) => {
    const state = i < now ? " is-done" : i === now ? " is-now" : "";
    return '<div class="step' + state + '"><span class="dot">' +
      (i < now ? ICON.check : i + 1) + "</span><em>" + n + "</em></div>";
  }).join("") + "</div>";
}

function summaryHTML() {
  const off = ACCESS.was ? ACCESS.was - ACCESS.price : 0;
  return '<div class="sum">' +
    '<div class="sum-row"><span>' + ACCESS.label + " &mdash; all " + LESSONS.length + " videos</span><span>" + money(ACCESS.was || ACCESS.price) + "</span></div>" +
    (off ? '<div class="sum-row"><span>New term discount</span><span>- ' + money(off) + "</span></div>" : "") +
    '<div class="sum-row"><span>Total amount</span><span>' + money(ACCESS.price) + "</span></div>" +
  "</div>";
}

/* ---------- step 1: payment method ---------- */
function renderMethodStep() {
  const l = modalLesson;
  const modal = $(".modal", modalEl);
  modal.classList.remove("modal--wide");
  modal.innerHTML =
    '<button class="close" data-close aria-label="Close">&times;</button>' +
    "<h3>Unlock all videos</h3>" +
    '<p class="modal-sub">One payment opens every video in every subject' +
      (l ? " &mdash; including " + l.title : "") + ".</p>" +
    stepsHTML(1) +
    summaryHTML() +
    '<div class="pay-methods">' + PAY_METHODS.map(payOption).join("") + "</div>" +
    '<div class="notice" data-notice></div>' +
    '<button class="btn btn--dark btn--block" data-next>Confirm &amp; unlock &mdash; ' + money(ACCESS.price) + "</button>" +
    '<p class="demo-note">Demo checkout for the front-end only. No real payment is taken.</p>';

  $$("[data-method]", modal).forEach(b => b.addEventListener("click", () => {
    const m = PAY_METHODS.find(x => x.id === b.dataset.method);
    if (m.off) {
      showNotice(m.title + " is temporarily not available. Please use card payment for now.");
      toast(m.title + " - temporarily not available");
      return;
    }
    payMethod = m.id;
    hideNotice();
    $$("[data-method]", modal).forEach(x => x.classList.toggle("is-sel", x === b));
  }));

  $("[data-close]", modal).addEventListener("click", closeModal);
  $("[data-next]", modal).addEventListener("click", () => {
    if (payMethod !== "card") { showNotice("Please choose card payment to continue."); return; }
    renderCardStep();
  });
}

function payOption(m) {
  return '<button class="pay-method' + (payMethod === m.id ? " is-sel" : "") + (m.off ? " is-off" : "") + '" ' +
    'data-method="' + m.id + '"' + (m.off ? ' aria-disabled="true"' : "") + ">" +
    '<span class="dot"></span>' +
    "<span><b>" + m.title + "</b><span>" + m.sub + "</span></span>" +
    (m.off ? '<span class="tag">Unavailable</span>' : "") +
  "</button>";
}

function showNotice(msg) {
  const n = $("[data-notice]", modalEl);
  if (!n) return;
  n.innerHTML = ICON.info + "<span>" + msg + "</span>";
  n.classList.add("is-on");
}
function hideNotice() {
  const n = $("[data-notice]", modalEl);
  if (n) n.classList.remove("is-on");
}

/* ---------- step 2: card details ---------- */
function renderCardStep() {
  const l = modalLesson;
  const modal = $(".modal", modalEl);
  const thisYear = new Date().getFullYear();
  const months = Array.from({ length: 12 }, (_, i) => String(i + 1).padStart(2, "0"));
  const years  = Array.from({ length: 9 }, (_, i) => thisYear + i);

  modal.classList.add("modal--wide");
  modal.innerHTML =
    '<button class="close" data-close aria-label="Close">&times;</button>' +
    "<h3>Payment details</h3>" +
    '<p class="modal-sub">' + ACCESS.label + " &middot; all " + LESSONS.length + " videos &middot; " + money(ACCESS.price) + "</p>" +
    stepsHTML(1) +

    '<div class="pay-brands">' + CARD_BRANDS.map(b =>
      '<button class="brand-tile' + (cardBrand === b.id ? " is-sel" : "") + '" data-brand="' + b.id + '">' +
        brandMark(b.id) + "<b>" + b.label + "</b></button>"
    ).join("") + "</div>" +

    /* standard cc-* autocomplete tokens so the browser offers the saved cards */
    '<form class="card-form" novalidate autocomplete="on">' +
      '<div class="field" data-f="number">' +
        "<label>Card number *</label>" +
        '<input type="text" inputmode="numeric" name="cardnumber" autocomplete="cc-number" ' +
          'placeholder="0000 0000 0000 0000" maxlength="23" data-card-number>' +
        '<span class="err">Enter a card number (13 - 19 digits)</span>' +
      "</div>" +
      '<div class="field" data-f="name">' +
        "<label>Cardholder name *</label>" +
        '<input type="text" name="ccname" autocomplete="cc-name" placeholder="Name as printed on the card" data-card-name>' +
        '<span class="err">Enter the name on the card</span>' +
      "</div>" +
      '<div class="form-row form-row--3">' +
        '<div class="field" data-f="month">' +
          "<label>Expiry *</label>" +
          '<select name="ccmonth" autocomplete="cc-exp-month" data-card-month><option value="">Month</option>' +
            months.map(m => '<option value="' + m + '">' + m + "</option>").join("") + "</select>" +
          '<span class="err">Required</span>' +
        "</div>" +
        '<div class="field" data-f="year">' +
          "<label>&nbsp;</label>" +
          '<select name="ccyear" autocomplete="cc-exp-year" data-card-year><option value="">Year</option>' +
            years.map(y => '<option value="' + y + '">' + y + "</option>").join("") + "</select>" +
          '<span class="err">Required</span>' +
        "</div>" +
        '<div class="field" data-f="cvc">' +
          "<label>CVC *</label>" +
          '<input type="text" inputmode="numeric" name="cvc" autocomplete="cc-csc" placeholder="123" maxlength="4" data-card-cvc>' +
          '<span class="err">3 - 4 digits</span>' +
        "</div>" +
      "</div>" +
      '<label class="check"><input type="checkbox" data-card-save><span>Save my card for the next lesson</span></label>' +
    "</form>" +

    summaryHTML() +
    '<div class="notice" data-notice></div>' +
    '<button class="btn btn--dark btn--block btn--wide" data-pay>Confirm payment &mdash; ' + money(ACCESS.price) + "</button>" +
    '<button class="btn btn--block btn--plain" data-back>Change payment method</button>' +
    '<p class="demo-note">Demo form - nothing is submitted anywhere and no details are saved. Do not type a real card number.</p>';

  $$("[data-brand]", modal).forEach(b => b.addEventListener("click", () => {
    cardBrand = b.dataset.brand;
    $$("[data-brand]", modal).forEach(x => x.classList.toggle("is-sel", x === b));
  }));

  /* group the number in fours while typing */
  const num = $("[data-card-number]", modal);
  num.addEventListener("input", () => {
    const digits = num.value.replace(/\D/g, "").slice(0, 19);
    num.value = digits.replace(/(.{4})/g, "$1 ").trim();
  });
  const cvc = $("[data-card-cvc]", modal);
  cvc.addEventListener("input", () => { cvc.value = cvc.value.replace(/\D/g, "").slice(0, 4); });

  /* clear the decline warning as soon as anything is edited */
  $(".card-form", modal).addEventListener("input", () => {
    $$(".field", modal).forEach(f => f.classList.remove("is-declined"));
    hideNotice();
  });

  $("[data-close]", modal).addEventListener("click", closeModal);
  $("[data-back]", modal).addEventListener("click", renderMethodStep);
  $("[data-pay]", modal).addEventListener("click", () => payNow(modal, l));
}

function brandMark(id) {
  if (id === "mastercard") {
    return '<svg class="brand-mark" viewBox="0 0 34 20"><circle cx="13" cy="10" r="8"/><circle cx="21" cy="10" r="8" class="o"/></svg>';
  }
  if (id === "amex") {
    return '<svg class="brand-mark" viewBox="0 0 34 20"><rect x="3" y="3" width="28" height="14" rx="2"/><path d="M10 13l3.5-7 3.5 7M12 11h3M20 6h6M20 10h5M20 13.6h6" class="line"/></svg>';
  }
  if (id === "other") {
    return '<svg class="brand-mark" viewBox="0 0 34 20"><rect x="3" y="3" width="28" height="14" rx="2" class="line"/><path d="M3 8h28" class="line"/></svg>';
  }
  return '<svg class="brand-mark" viewBox="0 0 34 20"><path d="M6 14l3-8h2.6l-3 8H6zm7.4-8h2.4l1.2 5.4L18.6 6H21l-3.6 8H15l-1.6-8zm10.2 0H26l2.4 8h-2.3l-.35-1.4h-2.5L22.8 14h-2.3l3.1-8zm.55 5h1.6l-.6-2.5-1 2.5z"/></svg>';
}

function payNow(modal, l) {
  const num   = $("[data-card-number]", modal).value.replace(/\D/g, "");
  const name  = $("[data-card-name]", modal).value.trim();
  const month = $("[data-card-month]", modal).value;
  const year  = $("[data-card-year]", modal).value;
  const cvcv  = $("[data-card-cvc]", modal).value;

  const bad = {
    number: num.length < 13 || num.length > 19,
    name: name.length < 3,
    month: !month,
    year: !year,
    cvc: cvcv.length < 3
  };
  $$(".field", modal).forEach(f => f.classList.toggle("is-bad", !!bad[f.dataset.f]));

  if (Object.values(bad).some(Boolean)) {
    showNotice("Please check the highlighted fields.");
    return;
  }
  hideNotice();

  const btn = $("[data-pay]", modal);
  btn.disabled = true;
  btn.textContent = "Processing payment...";
  setTimeout(() => {
    /* the demo never completes a payment - every card comes back declined */
    if (FORCE_CARD_DECLINE) { declineCard(modal, l); return; }
    unlockAll();
    renderSuccess(num.slice(-4));
  }, 1200);
}

function declineCard(modal, l) {
  const btn = $("[data-pay]", modal);
  btn.disabled = false;
  btn.innerHTML = "Try again &mdash; " + money(ACCESS.price);

  $('.field[data-f="number"]', modal).classList.add("is-declined");

  const n = $("[data-notice]", modal);
  n.className = "notice notice--error is-on";
  n.innerHTML = ICON.alert +
    "<span><b>Card declined - this card is invalid.</b><br>" +
    "The bank did not authorise the payment. Check the card number, expiry and CVC, " +
    "or try a different card.</span>";

  const form = $(".card-form", modal);
  form.classList.remove("shake");
  void form.offsetWidth;          /* restart the animation */
  form.classList.add("shake");

  toast("Payment failed - card invalid");
}

/* ---------- step 3: done ---------- */
function renderSuccess(last4) {
  const l = modalLesson;
  const modal = $(".modal", modalEl);
  modal.classList.remove("modal--wide");
  modal.innerHTML =
    '<button class="close" data-close aria-label="Close">&times;</button>' +
    stepsHTML(2) +
    '<div class="modal-success">' +
      '<div class="tick">' + ICON.check + "</div>" +
      "<h3>All videos unlocked</h3>" +
      "<p>Every video on Sri-Videos is now open on your account" +
      (l ? ", starting with " + l.title : "") +
      ". Watch them as many times as you like until the term ends.</p>" +
      '<div class="receipt">' +
        "<span>" + money(ACCESS.price) + " paid" + (last4 ? " with card ending " + last4 : "") + "</span>" +
        "<span>Ref SV-" + String(Date.now()).slice(-8) + "</span>" +
      "</div>" +
      '<button class="btn btn--dark btn--block" data-close>Start watching</button>' +
    "</div>";
  $$("[data-close]", modal).forEach(b => b.addEventListener("click", () => {
    closeModal();
    if (modalOnDone) modalOnDone(l.id);
  }));
  document.dispatchEvent(new CustomEvent("lesson:unlocked", { detail: l.id }));
}

/* ---------------------------------------------------------------- landing page */
function initHome() {
  mountCards($("[data-new-lessons]"), LESSONS.slice(0, 8));

  /* all access band - the same checkout as the watch page */
  const paintAccess = () => {
    const btn = $("[data-unlock-all]");
    if (!btn) return;
    if (hasAccess()) {
      btn.textContent = "All videos unlocked";
      btn.disabled = true;
      const note = $(".access-note");
      if (note) note.textContent = "you have full access";
    }
  };
  $$("[data-unlock-all]").forEach(b => b.addEventListener("click", () => {
    openUnlock(null, () => { paintAccess(); mountCards($("[data-new-lessons]"), LESSONS.slice(0, 8)); });
  }));
  paintAccess();

  const bento = $("[data-categories]");
  if (bento) {
    const pick = id => CATEGORIES.find(c => c.id === id);
    const cols = [
      ["physics", "combined-maths"],
      ["chemistry", "ict"],
      ["biology", "accounting"]
    ];
    const letters = ["a", "b", "c"];
    bento.innerHTML = cols.map((col, i) =>
      '<div class="bento-col bento-col--' + letters[i] + '">' + col.map(id => tileHTML(pick(id))).join("") + "</div>"
    ).join("");
    $$(".tile video", bento).forEach(v => hoverPreview(v.closest(".tile"), v));
    /* the tiles are injected after initChrome() ran its scan, so scan them here */
    revealScan(bento);
  }
}

function tileHTML(c) {
  const count = LESSONS.filter(l => l.cat === c.id).length;
  return (
    '<a class="tile reveal" href="watch.html?cat=' + c.id + '">' +
      '<video muted loop playsinline preload="metadata" src="' + c.poster + '#t=1"></video>' +
      '<span class="tile-count">' + count + " lessons</span>" +
      '<span class="tile-inner">' +
        "<h3>" + c.name + "</h3>" +
        (c.featured ? "<p>" + c.blurb + '</p><span class="btn btn--light btn--sm">Explore</span>' : "") +
      "</span>" +
    "</a>"
  );
}

/* ---------------------------------------------------------------- watch page */
/* Free preview: 30s of the real lesson, but never more than 40% of a short
   demo clip - so the paywall can still be demonstrated with the sample files. */
const PREVIEW_SECONDS = 30;
const PREVIEW_RATIO = 0.4;

function initWatch() {
  const params  = new URLSearchParams(location.search);
  const catParm = params.get("cat");
  const vidParm = params.get("v");
  let current =
    byId(vidParm) ||
    (catParm ? LESSONS.find(l => l.cat === catParm) : null) ||
    LESSONS[0];

  const video   = $("[data-player]");
  const paywall = $("[data-paywall]");
  const chip    = $("[data-preview-chip]");
  let guard = false;
  let previewLimit = PREVIEW_SECONDS;

  const secs = n => Math.ceil(n) + "s";
  function computeLimit() {
    const d = video.duration;
    previewLimit = (isFinite(d) && d > 0)
      ? Math.min(PREVIEW_SECONDS, Math.max(4, d * PREVIEW_RATIO))
      : PREVIEW_SECONDS;
  }
  function paintPreviewCopy() {
    if (!current) return;
    $("[data-preview-left]").textContent = "Free preview - " + secs(previewLimit);
    $("[data-paywall-note]").textContent =
      "You have watched the free " + secs(previewLimit) + " preview. One payment opens this " +
      current.duration + " class and every other video on the site - not just this one.";
  }
  video.addEventListener("loadedmetadata", () => { computeLimit(); paintPreviewCopy(); });

  function paint(l) {
    current = l;
    const owned = isUnlocked(l.id);

    /* --- breadcrumb + copy --- */
    $("[data-crumb-cat]").textContent = catName(l.cat);
    $("[data-crumb-cat]").href = "watch.html?cat=" + l.cat;
    $("[data-crumb-title]").textContent = l.title;
    $("[data-title]").textContent = l.title;
    $("[data-desc]").textContent = l.desc;
    $("[data-meta]").innerHTML =
      '<span class="pill pill--dark">' + catName(l.cat) + "</span>" +
      '<span class="pill">' + l.lesson + "</span>" +
      '<span class="pill">' + l.duration + "</span>" +
      '<span class="pill">' + (l.free ? "Free lesson" : owned ? "Unlocked" : "Paid lesson") + "</span>";
    $("[data-points]").innerHTML = l.points.map(p => "<li>" + ICON.check + "<span>" + p + "</span></li>").join("");

    /* --- buy card --- */
    $("[data-buy-cat]").innerHTML = catName(l.cat) + " &middot; " + l.lesson;
    $("[data-buy-title]").textContent = l.title;
    $("[data-teacher]").textContent = l.teacher;
    $("[data-avatar]").textContent = l.teacher.charAt(0);
    const open = l.free || owned;
    $("[data-buy-price]").innerHTML = open
      ? (l.free ? "Free" : "Unlocked")
      : money(ACCESS.price) + (ACCESS.was ? "<small>" + money(ACCESS.was) + "</small>" : "");
    $("[data-buy-note]").textContent = l.free
      ? "No payment needed - watch the full class now."
      : owned
        ? "You have full access - every video on the site is open."
        : "This is not the price of one video. One payment unlocks all " +
          LESSONS.length + " videos in every subject.";
    $("[data-owned]").classList.toggle("is-on", owned && !l.free);

    const buyBtn = $("[data-buy]");
    buyBtn.innerHTML = open ? "Play lesson" : ICON.lock + " Unlock all videos &mdash; " + money(ACCESS.price);
    $(".buy-card [data-restart]").textContent = (l.free || owned) ? "Play from the start" : "Watch free preview";

    /* --- player --- */
    video.pause();
    if (video.getAttribute("src") !== l.src) video.src = l.src;
    try { video.currentTime = 0; } catch (e) {}
    paywall.classList.remove("is-open");
    $("[data-paywall-title]").textContent = open ? "" : "Unlock all videos to keep watching";
    $("[data-paywall-price]").innerHTML = money(ACCESS.price) + (ACCESS.was ? "<small>" + money(ACCESS.was) + "</small>" : "");
    chip.classList.toggle("is-on", !(l.free || owned));
    paintPreviewCopy();

    /* --- recommendations --- */
    const same  = LESSONS.filter(x => x.cat === l.cat && x.id !== l.id);
    const other = LESSONS.filter(x => x.cat !== l.cat).slice(0, 4);
    const list  = same.concat(other).slice(0, 8);
    $("[data-rail-title]").textContent = "More from " + catName(l.cat);
    mountCards($("[data-recommended]"), list, { inline: true, onOpen: open });

    document.title = l.title + " - Sri-Videos Official";
  }

  function open(id) {
    const l = byId(id);
    if (!l) return;
    history.pushState({}, "", "watch.html?v=" + id);
    paint(l);
    window.scrollTo({ top: 0, behavior: "smooth" });
    setTimeout(() => { video.play().catch(() => {}); }, 350);
  }

  /* preview gate */
  function gate() {
    video.pause();
    paywall.classList.add("is-open");
    chip.classList.remove("is-on");
  }
  video.addEventListener("timeupdate", () => {
    if (isUnlocked(current.id)) return;
    const left = Math.max(0, previewLimit - video.currentTime);
    $("[data-preview-left]").textContent = "Free preview - " + secs(left) + " left";
    if (video.currentTime >= previewLimit) {
      video.currentTime = Math.max(0, previewLimit - 0.05);
      gate();
    }
  });
  video.addEventListener("ended", () => { if (!isUnlocked(current.id)) gate(); });
  video.addEventListener("seeking", () => {
    if (!isUnlocked(current.id) && video.currentTime > previewLimit && !guard) {
      guard = true;
      video.currentTime = Math.max(0, previewLimit - 0.05);
      paywall.classList.add("is-open");
      setTimeout(() => { guard = false; }, 60);
    }
  });
  video.addEventListener("play", () => {
    if (!isUnlocked(current.id) && video.currentTime >= previewLimit) gate();
  });

  /* buttons that lead to checkout */
  const wantUnlock = () => {
    if (isUnlocked(current.id)) { paywall.classList.remove("is-open"); video.play().catch(() => {}); return; }
    openUnlock(current.id, () => { paint(current); setTimeout(() => video.play().catch(() => {}), 200); });
  };
  $("[data-buy]").addEventListener("click", wantUnlock);
  $("[data-paywall-buy]").addEventListener("click", wantUnlock);
  $$("[data-restart]").forEach(b => b.addEventListener("click", () => {
    paywall.classList.remove("is-open");
    try { video.currentTime = 0; } catch (e) {}
    chip.classList.toggle("is-on", !isUnlocked(current.id));
    video.play().catch(() => {});
  }));

  window.addEventListener("popstate", () => {
    const p = new URLSearchParams(location.search);
    const c = p.get("cat");
    paint(byId(p.get("v")) || (c ? LESSONS.find(l => l.cat === c) : null) || LESSONS[0]);
  });

  paint(current);
}

/* ---------------------------------------------------------------- boot */
document.addEventListener("DOMContentLoaded", () => {
  initAgeGate();
  initChrome();
  initHeader();
  initMenu();
  initSearch();
  initProtection();
  if (document.body.dataset.page === "home") initHome();
  if (document.body.dataset.page === "watch") initWatch();
});
