// Pengatur BGM (Background Music) VN: loop mulus + crossfade antar track
(() => {
  'use strict';

  const FADE_MS = 900;
  let files = {};
  let vol = 0.5;
  let cur = null;
  let pending = null;

  // Helper transisi volume fade-in / fade-out antar track BGM
  const fade = (a, to, ms, done) => {
    const from = a.volume;
    const t0 = performance.now();
    clearInterval(a._fade);
    a._fade = setInterval// Pengatur BGM (Background Music) VN: loop mulus + crossfade antar track
(() => {
      const k = Math.min(1, (performance.now() - t0) / ms);
      a.volume = Math.max(0, Math.min(1, from + (to - from) * k));
      if (k >= 1) {
        clearInterval(a._fade);
        if (done) {
          done();
        }
      }
    }, 40);
  };

  const kill = (c) => {
    if (!c) {
      return;
    }
    fade(c.a, 0, FADE_MS, () => {
      c.a.pause();
      c.a.removeAttribute('src');
      c.a.load();
    });
  };

  const tryPlay = (c) => {
    const p = c.a.play();
    if (p && p.catch) {
      p.catch// Pengatur BGM (Background Music) VN: loop mulus + crossfade antar track
(() => {
        pending = c;
      });
    }
  };

  // API BGM global: init manifest, atur volume dari config, play & stop track
  const BGM = {
    init(aset) {
      files = (aset && aset.bgm) || {};
    },
    volume(v) {
      vol = Math.max(0, Math.min(1, Number(v) || 0));
      if (cur) {
        clearInterval(cur.a._fade);
        cur.a.volume = vol;
      }
    },
    play(nama) {
      if (!nama || (cur && cur.nama === nama)) {
        return;
      }
      const url = files[String(nama).toLowerCase()];
      if (!url) {
        console.warn('[bgm] tidak ada file bernama "' + nama + '" (taruh di assets/audio/bgm/)');
        return BGM.stop();
      }
      kill(cur);
      pending = null;
      const a = new Audio(url);
      a.loop = true;
      a.volume = 0;
      cur = { nama, a };
      tryPlay(cur);
      fade(a, vol, FADE_MS);
    },
    stop() {
      kill(cur);
      cur = null;
      pending = null;
    },
  };

  // Autoplay unlock: putar BGM tertunda begitu player klik atau pencet tombol pertama
  const unlock = () => {
    if (pending && pending === cur) {
      const c = pending;
      pending = null;
      tryPlay(c);
    }
  };

  ['pointerdown', 'keydown'].forEach((ev) => {
    window.addEventListener(ev, unlock, { capture: true });
  });

  window.BGM = BGM;
})();
