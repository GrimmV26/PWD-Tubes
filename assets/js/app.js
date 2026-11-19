/**
 * app.js: skrip umum untuk semua halaman
 *  - efek salju (canvas)
 *  - toast sakuga untuk pesan sukses
 *  - tombol sakuga dengan data-href (pindah halaman setelah animasi sempat tampil)
 *  - form .fx-form (jeda singkat sebelum submit) + dialog konfirmasi (data-confirm)
 */
(() => {
  'use strict';
  const wait = (ms) => new Promise((r) => setTimeout(r, ms));
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const IMPACT_MS = 420;     // lama menunggu supaya efek tombol sakuga sempat terlihat

  /* ---------------- Salju ---------------- */
  const Snow = {
    start(canvas, opts = {}) {
      if (!canvas || reduceMotion) return null;
      const ctx = canvas.getContext('2d');
      let w = 0, h = 0, dpr = 1, flakes = [], raf = 0, running = true;
      const density = opts.density || 11000;

      const resize = () => {
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        w = canvas.clientWidth; h = canvas.clientHeight;
        canvas.width = w * dpr; canvas.height = h * dpr;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        const n = Math.round((w * h) / density);
        while (flakes.length < n) flakes.push(make(true));
        flakes.length = n;
      };
      const make = (anywhere) => {
        const z = Math.random();                      // kedalaman: kecil = jauh
        return { x: Math.random() * w, y: anywhere ? Math.random() * h : -10, r: 0.8 + z * 2.6,
                 vy: 18 + z * 55, sway: 8 + Math.random() * 22, ph: Math.random() * 6.28, a: 0.35 + z * 0.55 };
      };
      let last = performance.now();
      const frame = (t) => {
        if (!running) return;
        const dt = Math.min(0.05, (t - last) / 1000); last = t;
        const color = getComputedStyle(document.body).getPropertyValue('--snow').trim() || '255,255,255';
        ctx.clearRect(0, 0, w, h);
        for (const f of flakes) {
          f.y += f.vy * dt; f.ph += dt * 0.9;
          const x = f.x + Math.sin(f.ph) * f.sway;
          if (f.y > h + 10) Object.assign(f, make(false), { x: Math.random() * w });
          ctx.beginPath();
          ctx.fillStyle = `rgba(${color},${f.a})`;
          ctx.arc(x, f.y, f.r, 0, 6.2832);
          ctx.fill();
        }
        raf = requestAnimationFrame(frame);
      };
      resize();
      window.addEventListener('resize', resize);
      raf = requestAnimationFrame(frame);
      return {
        stop() { running = false; cancelAnimationFrame(raf); ctx.clearRect(0, 0, w, h); },
        resume() { if (!running) { running = true; last = performance.now(); raf = requestAnimationFrame(frame); } },
      };
    },
  };
  window.Snow = Snow;

  /* ---------------- Dialog konfirmasi ---------------- */
  // Memakai <div> biasa (bukan <dialog>) supaya efek tombol sakuga tetap terlihat di atasnya.
  function confirmBox(message) {
    return new Promise((resolve) => {
      const wrap = document.createElement('div');
      wrap.className = 'modal confirm';
      wrap.innerHTML = `<div class="modal-card glass" role="alertdialog" aria-modal="true">
          <p class="big"></p>
          <div class="form-actions">
            <sakuga-button data-yes>Ya, lanjutkan</sakuga-button>
            <sakuga-button variant="secondary" data-no>Batal</sakuga-button>
          </div></div>`;
      wrap.querySelector('.big').textContent = message;
      document.body.appendChild(wrap);
      const done = async (v) => {
        document.removeEventListener('keydown', onKey, true);
        if (v) await wait(IMPACT_MS);
        wrap.remove();
        resolve(v);
      };
      const onKey = (e) => { if (e.key === 'Escape') { e.stopPropagation(); done(false); } };
      document.addEventListener('keydown', onKey, true);
      wrap.addEventListener('click', (e) => {
        if (e.target.closest('[data-yes]')) done(true);
        else if (e.target.closest('[data-no]') || e.target === wrap) done(false);
      });
    });
  }
  window.confirmBox = confirmBox;

  /* ---------------- Tombol pindah halaman ---------------- */
  document.addEventListener('click', async (ev) => {
    const el = ev.target.closest && ev.target.closest('[data-href]');
    if (!el || el.hasAttribute('disabled') || el._going) return;
    if (el.closest('.confirm')) return;
    el._going = true;
    try {
      if (el.dataset.confirm && !(await confirmBox(el.dataset.confirm))) return;
      if (!el.dataset.confirm) await wait(IMPACT_MS);
      window.location.href = el.dataset.href;
    } finally {
      setTimeout(() => { el._going = false; }, 600);
    }
  });

  /* ---------------- Form dengan jeda animasi + konfirmasi ---------------- */
  document.addEventListener('submit', async (ev) => {
    const form = ev.target;
    if (!(form instanceof HTMLFormElement) || !form.classList.contains('fx-form') || form._go) return;
    ev.preventDefault();
    if (form._busy) return;
    form._busy = true;
    if (form.dataset.confirm) {
      if (!(await confirmBox(form.dataset.confirm))) { form._busy = false; return; }
    } else {
      await wait(IMPACT_MS);
    }
    form._go = true;
    form.submit();
  });

  /* ---------------- Toast sakuga (pesan sukses) ---------------- */
  async function showFlash() {
    const list = Array.isArray(window.__FLASH) ? window.__FLASH : [];
    const toast = document.getElementById('toast');
    if (!list.length || !toast) return;
    await customElements.whenDefined('sakuga-toast');
    for (const msg of list) {
      toast.show(msg);
      await wait(3000);
    }
  }

  /* ---------------- Inisialisasi ---------------- */
  document.addEventListener('DOMContentLoaded', () => {
    const body = document.body;
    if (body.dataset.salju === '1' && !body.classList.contains('layout-game')) {
      Snow.start(document.getElementById('snow'));
    }
    showFlash();
  });
})();
