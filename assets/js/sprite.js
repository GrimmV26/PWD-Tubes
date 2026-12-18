// Renderer Sprite / Tachie karakter lengkap sama mapping ekspresinya
(() => {
  'use strict';

  const EKSPRESI = ['biasa', 'senang', 'sedih', 'kaget', 'malu'];
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  window.Sprite = {
    ekspresi: EKSPRESI,
    html(id, c, ex, aset) {
      const map = (aset && aset.sprite && aset.sprite[String(id).toLowerCase()]) || {};
      const file = map[String(ex).toLowerCase()] || map._;
      if (file) return `<img class="ch-img" src="${esc(file)}" alt="${esc((c && c.nama) || id)}" draggable="false">`;
      console.warn('[sprite] tidak ada file untuk "' + id + '" ekspresi "' + ex + '" (taruh ' + id + '_' + ex + '.png di assets/img/sprite/)');
      return '';
    },
  };
})();
