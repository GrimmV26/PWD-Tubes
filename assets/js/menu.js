// Pengisi key visual sisi kanan Title Screen (BGM menu + CG atau duo tachie heroine)
(() => {
  'use strict';

  const BG_MENU = 'atap-salju';
  const el = document.getElementById('menu-art');
  if (!el || !window.CG || !window.Sprite) {
    return;
  }

  const baca = (k) => {
    try {
      return JSON.parse(el.dataset[k] || '{}');
    } catch (e) {
      return {};
    }
  };

  const chars = baca('chars');
  const aset = baca('aset');

  if (window.BGM && aset && aset.bgm && aset.bgm['main-menu']) {
    const vol = Number(el.dataset.volume);
    window.BGM.init(aset);
    window.BGM.volume((Number.isFinite(vol) ? vol : 50) / 100);
    window.BGM.play('Main-Menu');
  }

  if (window.CG.has('menu', aset)) {
    el.innerHTML = `<div class="art-bg">${window.CG.html('menu', aset)}</div>`;
    return;
  }

  const ekspresi = ['biasa', 'sedih'];
  const tokoh = Object.keys(chars).slice(0, 2).map((id, i) =>
    `<div class="art-ch art-ch-${i}">${window.Sprite.html(id, chars[id], ekspresi[i], aset)}</div>`
  );
  el.innerHTML = `<div class="art-bg">${window.CG.html(BG_MENU, aset)}</div>${tokoh.join('')}`;
})();
