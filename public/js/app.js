// ============================================================
//  public/js/app.js — logika async BTMD (progressive enhancement)
//
//  1. Form ber-atribut data-async dikirim lewat fetch. Server tetap menjawab
//     seperti biasa (POST → 303 → halaman baru); kita ambil HTML hasil
//     redirect itu dan hanya mengganti region yang berubah. Validasi, flash
//     message, dan aturan status tetap dirender server — JS tidak menduplikasi
//     logika apa pun. Tanpa JS, form yang sama berjalan dengan reload biasa.
//  2. Lonceng notifikasi memeriksa jumlah belum-dibaca secara berkala,
//     berhenti saat tab tidak terlihat, dan mundur (backoff) saat gagal.
// ============================================================
(() => {
  'use strict';

  const SUBMIT_TIMEOUT_MS = 15000;
  const POLL_BASE_MS = 30000;
  const POLL_MAX_MS = 5 * 60000;
  const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

  document.head.insertAdjacentHTML('beforeend', `<style>
    #toasts{position:fixed;right:1rem;bottom:1rem;z-index:9999;display:grid;gap:.5rem;max-width:min(380px,calc(100vw - 2rem))}
    .toast{padding:.8rem 1rem;border-radius:10px;font-size:.86rem;line-height:1.45;color:#fff;background:var(--ink,#0C3B2B);box-shadow:0 12px 32px rgba(0,0,0,.18);animation:toast-in .2s ease-out}
    .toast-error{background:#7A1C14}
    form.is-busy [type=submit]{opacity:.65;cursor:progress}
    .is-busy [data-busy-hide]{display:none}
    .is-busy [data-busy-show]{display:inline!important}
    @keyframes toast-in{from{opacity:0;transform:translateY(8px)}}
    @media (prefers-reduced-motion:reduce){.toast{animation:none}}
  </style>`);

  // ---------- Toast (diumumkan pembaca layar lewat role status/alert) ----------
  function toast(text, kind = 'info') {
    let host = document.getElementById('toasts');
    if (!host) {
      host = document.createElement('div');
      host.id = 'toasts';
      document.body.append(host);
    }
    const el = document.createElement('div');
    el.className = `toast toast-${kind}`;
    el.setAttribute('role', kind === 'error' ? 'alert' : 'status');
    el.textContent = text;
    host.append(el);
    setTimeout(() => el.remove(), kind === 'error' ? 9000 : 5000);
  }

  // ---------- Form async ----------
  function setBusy(form, busy) {
    form.classList.toggle('is-busy', busy);
    form.toggleAttribute('aria-busy', busy);
    if (busy) form.dataset.busy = '1'; else delete form.dataset.busy;
    form.querySelectorAll('[type=submit]').forEach((b) => { b.disabled = busy; });
  }

  let pushed = false;

  // Ganti region halaman sekarang dengan region yang sama dari HTML baru.
  function swap(selector, html, url) {
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const next = doc.querySelector(selector);
    const current = document.querySelector(selector);
    if (!next || !current) {
      location.assign(url); // layout lain, mis. sesi habis → halaman login
      return;
    }

    current.replaceWith(next);
    // Script hasil DOMParser tidak dieksekusi; buat ulang supaya jalan.
    next.querySelectorAll('script').forEach((old) => {
      const s = document.createElement('script');
      [...old.attributes].forEach((a) => s.setAttribute(a.name, a.value));
      s.textContent = old.textContent;
      old.replaceWith(s);
    });
    // Elemen ber-animasi reveal (termasuk region itu sendiri) langsung tampil; observer lama tidak mengenalnya.
    [next, ...next.querySelectorAll('.reveal')].forEach((el) => { if (el.classList.contains('reveal')) el.classList.add('visible'); });
    document.title = doc.title;

    if (url.split('#')[0] !== location.href.split('#')[0]) {
      history.pushState({ swapped: true }, '', url);
      pushed = true;
    }

    // Pindahkan fokus ke pesan hasil supaya pengguna keyboard & pembaca layar tahu.
    const focusTarget = next.querySelector('.alert, [role="alert"], [role="status"]') || next;
    focusTarget.setAttribute('tabindex', '-1');
    focusTarget.focus({ preventScroll: true });
    focusTarget.scrollIntoView({ block: 'nearest', behavior: reducedMotion ? 'auto' : 'smooth' });
  }

  document.addEventListener('submit', async (e) => {
    const form = e.target;
    // defaultPrevented: mis. onsubmit="return confirm(...)" yang dibatalkan.
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-async') || e.defaultPrevented) return;
    e.preventDefault();
    if (form.dataset.busy) return; // cegah klik ganda

    const region = form.dataset.async || 'main.main';
    const body = new FormData(form, e.submitter);
    setBusy(form, true);
    try {
      // getAttribute: <input name="action"> menimpa properti form.action (DOM clobbering).
      const res = await fetch(new URL(form.getAttribute('action') || location.href, location.href), {
        method: 'POST',
        body,
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }, // error → JSON dari abort(); sukses → HTML biasa
        signal: AbortSignal.timeout(SUBMIT_TIMEOUT_MS),
      });

      if ((res.headers.get('Content-Type') || '').includes('application/json')) {
        const err = (await res.json().catch(() => ({}))).error || {};
        toast((err.message || `Permintaan gagal (${res.status}).`) + (err.request_id ? ` Kode: ${err.request_id}` : ''), 'error');
        return;
      }
      swap(region, await res.text(), res.url);
    } catch (err) {
      toast(err.name === 'TimeoutError'
        ? 'Server terlalu lama merespons. Muat ulang halaman untuk memastikan perubahan tersimpan.'
        : 'Koneksi terputus. Periksa internet Anda lalu coba lagi — isian Anda tidak hilang.', 'error');
    } finally {
      setBusy(form, false);
    }
  });

  // Riwayat dari pushState: muat ulang halaman yang dituju agar selalu segar.
  addEventListener('popstate', () => { if (pushed) location.reload(); });

  // ---------- Polling notifikasi ----------
  const bell = () => document.querySelector('.notif-bell[data-poll]');
  if (!bell()) return;

  const pollUrl = bell().dataset.poll;
  let delay = POLL_BASE_MS;
  let timer = null;
  let inflight = null;
  let lastCount = null;
  let panelStale = false;

  function render(count) {
    const b = bell();
    if (!b) return;
    let badge = b.querySelector('.notif-badge');
    if (count > 0 && !badge) {
      badge = document.createElement('span');
      badge.className = 'notif-badge';
      b.querySelector('summary').append(badge);
    }
    if (badge) {
      if (count > 0) badge.textContent = count > 9 ? '9+' : String(count);
      else badge.remove();
    }
    document.title = (count > 0 ? `(${count > 9 ? '9+' : count}) ` : '') + document.title.replace(/^\(\d+\+?\) /, '');

    if (lastCount !== null && count > lastCount) {
      const n = count - lastCount;
      toast(`${n} notifikasi baru`);
      panelStale = true;
    }
    lastCount = count;
  }

  function schedule() {
    clearTimeout(timer);
    if (!document.hidden) timer = setTimeout(tick, delay);
  }

  async function tick() {
    inflight?.abort();
    inflight = new AbortController();
    try {
      const res = await fetch(pollUrl, { headers: { Accept: 'application/json' }, cache: 'no-store', signal: inflight.signal });
      if (res.status === 401) return; // sesi berakhir: berhenti, tidak perlu membebani server
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      render((await res.json()).unread);
      delay = POLL_BASE_MS;
    } catch (err) {
      if (err.name === 'AbortError') return;
      delay = Math.min(delay * 2, POLL_MAX_MS); // server/jaringan bermasalah: mundur pelan-pelan
    }
    schedule();
  }

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      clearTimeout(timer);
      inflight?.abort();
    } else {
      tick(); // kembali ke tab: langsung segarkan
    }
  });

  // Isi panel diperbarui hanya saat dibuka dan memang ada notifikasi baru.
  document.addEventListener('toggle', async (e) => {
    const b = e.target;
    if (!(b instanceof HTMLDetailsElement) || !b.matches('.notif-bell') || !b.open || !panelStale) return;
    try {
      const html = await (await fetch(location.href, { cache: 'no-store' })).text();
      const fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('.notif-panel');
      if (fresh) b.querySelector('.notif-panel')?.replaceWith(fresh);
      panelStale = false;
    } catch { /* panel lama tetap tampil */ }
  }, true);

  schedule(); // tick pertama menetapkan patokan; badge awal sudah dirender server
})();
