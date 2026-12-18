// Renderer Background & Event CG (Computer Graphics) di panggung VN
(() => {
  'use strict';

  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  window.CG = {
    has: (nama, aset) => !!(aset && aset.cg && aset.cg[String(nama).toLowerCase()]),
    html(nama, aset) {
      nama = nama == null ? nama : String(nama).toLowerCase();
      const file = aset && aset.cg && aset.cg[nama];
      if (file) return `<img class="cg-img" src="${esc(file)}" alt="" draggable="false">`;
      if (nama) console.warn('[cg] tidak ada file bernama "' + nama + '" (taruh di assets/img/cg/)');
      return '';
    },
  };
})();
