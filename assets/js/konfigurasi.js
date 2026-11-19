/**
 * konfigurasi.js: pratinjau langsung di halaman Konfigurasi
 * (kecepatan ketik, ukuran huruf, dan tema berubah seketika saat slider/pilihan digeser).
 */
(() => {
  'use strict';
  document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-config');
    const prev = document.getElementById('preview');
    const txt = document.getElementById('preview-text');
    if (!form || !prev || !txt) return;

    const full = Array.from(txt.dataset.full || '');
    let timer = 0;
    const value = (name) => { const f = form.querySelector('[name="' + name + '"]'); return f ? Number(f.value) || 0 : 0; };

    function type() {
      clearTimeout(timer);
      const speed = value('kecepatan_teks');
      txt.style.fontSize = value('ukuran_font') + 'px';
      if (!speed) { txt.textContent = full.join(''); timer = setTimeout(type, 2500); return; }
      let i = 0;
      txt.textContent = '';
      const tick = () => {
        i++;
        txt.textContent = full.slice(0, i).join('');
        timer = setTimeout(i >= full.length ? type : tick, i >= full.length ? 2400 : speed);
      };
      tick();
    }

    // slider sakuga memancarkan event input/change seperti input biasa
    form.addEventListener('input', type);
    form.addEventListener('change', (e) => {
      if (e.target && e.target.name === 'tema') prev.dataset.tema = e.target.value;
      type();
    });
    type();
  });
})();
