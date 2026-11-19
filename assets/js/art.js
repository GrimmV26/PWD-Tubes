/**
 * art.js: ilustrasi bawaan (placeholder) yang digambar dengan SVG, jadi tidak butuh file gambar.
 *   Art.bg(nama)              -> string SVG latar
 *   Art.portrait(karakter, ekspresi, basePath) -> string HTML sosok karakter
 * Mau pakai gambar sendiri? Isi 'img' pada karakter di data/story.php.
 */
(() => {
  'use strict';

  /* ---------- util ---------- */
  const rng = (seed) => () => {            // generator acak yang hasilnya selalu sama untuk seed yang sama
    seed |= 0; seed = (seed + 0x6D2B79F5) | 0;
    let t = Math.imul(seed ^ (seed >>> 15), 1 | seed);
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
  const clamp = (v) => Math.max(0, Math.min(255, v));
  const shade = (hex, amt) => {            // amt -1..1 (gelap..terang)
    const n = parseInt(hex.replace('#', ''), 16);
    const f = (c) => clamp(Math.round(amt < 0 ? c * (1 + amt) : c + (255 - c) * amt));
    return '#' + [(n >> 16) & 255, (n >> 8) & 255, n & 255].map((c) => f(c).toString(16).padStart(2, '0')).join('');
  };
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* ---------- latar ---------- */
  const W = 1600, H = 900;
  const svg = (inner) => `<svg viewBox="0 0 ${W} ${H}" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">${inner}</svg>`;
  const stars = (r, n, ymax, rmax = 1.6) => Array.from({ length: n }, () =>
    `<circle cx="${(r() * W).toFixed(0)}" cy="${(r() * ymax).toFixed(0)}" r="${(0.5 + r() * rmax).toFixed(1)}" fill="#fff" opacity="${(0.3 + r() * 0.7).toFixed(2)}"/>`).join('');
  const pines = (r, n, y, hMin, hMax, fill) => Array.from({ length: n }, () => {
    const x = r() * W, h = hMin + r() * (hMax - hMin), w = h * 0.42;
    return `<path d="M${x - w / 2} ${y} L${x} ${y - h} L${x + w / 2} ${y} Z" fill="${fill}"/><path d="M${x - w * 0.35} ${y - h * 0.35} L${x} ${y - h * 0.95} L${x + w * 0.35} ${y - h * 0.35} Z" fill="${fill}"/>`;
  }).join('');

  const BG = {
    'sekolah-salju': () => {
      const r = rng(11);
      let win = '';
      for (let row = 0; row < 3; row++) for (let col = 0; col < 14; col++) {
        const lit = r() > 0.45;
        win += `<rect x="${300 + col * 70}" y="${450 + row * 70}" width="38" height="44" rx="3" fill="${lit ? '#ffe2a6' : '#3b4a7e'}" opacity="${lit ? 0.9 : 0.8}"/>`;
      }
      return svg(`<defs>
        <linearGradient id="s1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#18264f"/><stop offset=".55" stop-color="#6c6aa6"/><stop offset="1" stop-color="#f3b9b0"/></linearGradient>
        <radialGradient id="s2" cx=".74" cy=".62" r=".35"><stop offset="0" stop-color="#ffd9b8" stop-opacity=".85"/><stop offset="1" stop-color="#ffd9b8" stop-opacity="0"/></radialGradient>
        <linearGradient id="s3" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f4f8ff"/><stop offset="1" stop-color="#b9c9ea"/></linearGradient></defs>
        <rect width="${W}" height="${H}" fill="url(#s1)"/><rect width="${W}" height="${H}" fill="url(#s2)"/>
        ${stars(r, 60, 300)}
        <path d="M0 640 L180 520 L330 600 L520 470 L760 610 L980 500 L1220 620 L1420 520 L1600 610 V760 H0Z" fill="#3a4a82" opacity=".75"/>
        <rect x="270" y="430" width="1060" height="290" fill="#252f61"/><rect x="270" y="410" width="1060" height="26" fill="#1c2550"/>
        <rect x="720" y="300" width="160" height="130" fill="#252f61"/><path d="M700 300 L800 230 L900 300Z" fill="#1c2550"/>
        <circle cx="800" cy="350" r="30" fill="#ffe9c0"/><path d="M800 350 V330 M800 350 L815 358" stroke="#252f61" stroke-width="4" stroke-linecap="round"/>
        ${win}
        <rect x="750" y="610" width="100" height="110" rx="4" fill="#ffd98f"/>
        ${pines(r, 14, 735, 120, 260, '#1b2650')}
        <path d="M0 700 C300 680 500 730 800 715 C1100 700 1300 735 1600 700 V900 H0Z" fill="url(#s3)"/>
        <path d="M0 790 C400 760 800 810 1200 780 C1400 768 1500 780 1600 775 V900 H0Z" fill="#fff" opacity=".85"/>`);
    },

    'ruang-musik': () => {
      const r = rng(23);
      return svg(`<defs>
        <linearGradient id="m1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2b2142"/><stop offset="1" stop-color="#4a3252"/></linearGradient>
        <linearGradient id="m2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0d1738"/><stop offset="1" stop-color="#2a3f7c"/></linearGradient>
        <radialGradient id="m3" cx=".22" cy=".12" r=".6"><stop offset="0" stop-color="#ffd59b" stop-opacity=".7"/><stop offset="1" stop-color="#ffd59b" stop-opacity="0"/></radialGradient>
        <linearGradient id="m4" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#bcd2ff" stop-opacity=".28"/><stop offset="1" stop-color="#bcd2ff" stop-opacity="0"/></linearGradient>
        <linearGradient id="m5" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#4a2f22"/><stop offset="1" stop-color="#2a1a14"/></linearGradient></defs>
        <rect width="${W}" height="${H}" fill="url(#m1)"/>
        <rect x="900" y="110" width="520" height="480" rx="10" fill="#1b1430"/>
        <rect x="920" y="130" width="480" height="440" fill="url(#m2)"/>${stars(r, 36, 1)
          .replace(/cx="(\d+)" cy="(\d+)"/g, (_, x, y) => `cx="${920 + (x % 480)}" cy="${130 + (y * 7 % 440)}"`)}
        ${Array.from({ length: 70 }, () => `<circle cx="${(920 + r() * 480).toFixed(0)}" cy="${(130 + r() * 440).toFixed(0)}" r="${(1 + r() * 2.4).toFixed(1)}" fill="#fff" opacity="${(0.3 + r() * 0.6).toFixed(2)}"/>`).join('')}
        <path d="M1160 130 V570 M920 350 H1400" stroke="#1b1430" stroke-width="10"/>
        <path d="M870 90 C910 200 900 380 860 640 H930 V90Z" fill="#6b2f4a" opacity=".85"/><path d="M1450 90 C1410 200 1420 380 1460 640 H1390 V90Z" fill="#6b2f4a" opacity=".85"/>
        <polygon points="920,570 1400,570 1180,900 560,900" fill="url(#m4)"/>
        <rect y="660" width="${W}" height="240" fill="url(#m5)"/>
        ${Array.from({ length: 10 }, (_, i) => `<path d="M${i * 180 - 40} 660 L${i * 220 - 260} 900" stroke="#1d110c" stroke-width="2" opacity=".5"/>`).join('')}
        <path d="M120 640 C120 560 200 520 330 520 C470 520 520 560 560 590 L620 600 V700 H590 V640 H500 V700 H470 V650 H260 V740 H230 V650 H150 V700 H120Z" fill="#0d0a14"/>
        <path d="M110 640 H620 V664 H110Z" fill="#17101f"/>
        <rect x="190" y="700" width="260" height="14" rx="4" fill="#f1ecf5"/>
        ${Array.from({ length: 13 }, (_, i) => `<rect x="${196 + i * 20}" y="700" width="2" height="14" fill="#8a8095"/>`).join('')}
        <rect width="${W}" height="${H}" fill="url(#m3)"/>
        <circle cx="260" cy="70" r="150" fill="#ffd59b" opacity=".08"/>`);
    },

    'jalan-malam': () => {
      const r = rng(37);
      const lamp = (x, s) => `<g transform="translate(${x} 0) scale(${s})" transform-origin="${x} 760">
        <circle cx="0" cy="330" r="150" fill="url(#j3)"/><rect x="-5" y="340" width="10" height="440" fill="#141a33"/>
        <path d="M-5 345 H-60 Q-70 345 -70 335" stroke="#141a33" stroke-width="8" fill="none"/><ellipse cx="-62" cy="338" rx="22" ry="9" fill="#ffe3a8"/></g>`;
      const bld = (x, w, h, c) => `<rect x="${x}" y="${760 - h}" width="${w}" height="${h}" fill="${c}"/>` +
        Array.from({ length: Math.floor(h / 70) }, (_, i) => Array.from({ length: Math.floor(w / 55) }, (_, j) =>
          r() > 0.5 ? `<rect x="${x + 16 + j * 55}" y="${760 - h + 24 + i * 70}" width="24" height="34" fill="#ffd98f" opacity=".85"/>` : '').join('')).join('');
      return svg(`<defs>
        <linearGradient id="j1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0a1230"/><stop offset="1" stop-color="#2a3a70"/></linearGradient>
        <linearGradient id="j2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#dfe8fb"/><stop offset="1" stop-color="#7f93c9"/></linearGradient>
        <radialGradient id="j3"><stop offset="0" stop-color="#ffdca0" stop-opacity=".75"/><stop offset="1" stop-color="#ffdca0" stop-opacity="0"/></radialGradient></defs>
        <rect width="${W}" height="${H}" fill="url(#j1)"/>${stars(r, 70, 380)}
        ${bld(0, 260, 380, '#141c42')}${bld(270, 200, 520, '#1a2350')}${bld(1130, 230, 460, '#161e46')}${bld(1370, 260, 560, '#1b2552')}
        <rect y="760" width="${W}" height="140" fill="url(#j2)"/>
        <path d="M0 760 H1600 M780 760 L360 900 M820 760 L1240 900" stroke="#9fb2de" stroke-width="3" opacity=".5"/>
        ${lamp(560, 1)}${lamp(1040, 1)}${lamp(1500, 1)}
        ${Array.from({ length: 22 }, () => `<circle cx="${(r() * W).toFixed(0)}" cy="${(380 + r() * 360).toFixed(0)}" r="${(6 + r() * 18).toFixed(0)}" fill="#ffdca0" opacity="${(0.05 + r() * 0.1).toFixed(2)}"/>`).join('')}`);
    },

    'atap-salju': () => {
      const r = rng(53);
      return svg(`<defs>
        <linearGradient id="a1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#060a22"/><stop offset=".6" stop-color="#27427c"/><stop offset="1" stop-color="#8ea6dc"/></linearGradient>
        <radialGradient id="a2"><stop offset="0" stop-color="#fffbe6" stop-opacity=".9"/><stop offset=".25" stop-color="#e7eeff" stop-opacity=".25"/><stop offset="1" stop-color="#e7eeff" stop-opacity="0"/></radialGradient>
        <linearGradient id="a3" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f1f5ff"/><stop offset="1" stop-color="#a8badf"/></linearGradient></defs>
        <rect width="${W}" height="${H}" fill="url(#a1)"/>${stars(r, 160, 520, 1.8)}
        <circle cx="1180" cy="230" r="320" fill="url(#a2)"/><circle cx="1180" cy="230" r="70" fill="#fffbe9"/>
        <circle cx="1202" cy="214" r="62" fill="#f3efd6" opacity=".35"/>
        ${Array.from({ length: 150 }, () => { const x = r() * W, h = 20 + r() * 110, w = 20 + r() * 40;
          return `<rect x="${x.toFixed(0)}" y="${(640 - h).toFixed(0)}" width="${w.toFixed(0)}" height="${h.toFixed(0)}" fill="#111a42" opacity=".95"/>`
            + (r() > 0.5 ? `<rect x="${(x + 4).toFixed(0)}" y="${(640 - h + 6).toFixed(0)}" width="6" height="8" fill="#ffd98f"/>` : ''); }).join('')}
        <rect y="636" width="${W}" height="20" fill="#0d1436"/>
        <path d="M0 700 C400 670 800 720 1200 690 C1400 678 1500 690 1600 685 V900 H0Z" fill="url(#a3)"/>
        <g stroke="#2b3566" stroke-width="5" opacity=".9"><path d="M0 590 H1600"/>${Array.from({ length: 27 }, (_, i) => `<path d="M${i * 62} 590 V720"/>`).join('')}</g>
        <path d="M0 735 C500 715 900 760 1600 725 V900 H0Z" fill="#fff" opacity=".8"/>`);
    },

    hitam: () => svg(`<defs><radialGradient id="h1" cx=".5" cy=".4" r=".8"><stop offset="0" stop-color="#121a38"/><stop offset="1" stop-color="#03040a"/></radialGradient></defs><rect width="${W}" height="${H}" fill="url(#h1)"/>`),
  };

  /* ---------- karakter ---------- */
  const SKIN = '#ffe2d0', SKIN_SHADE = '#f1c3ac', INK = '#2a1f2e';

  function hairBack(gaya, c) {
    const hl = shade(c, 0.22);
    if (gaya === 'panjang') return `<path d="M96 262 C82 130 136 68 180 68 C228 68 280 130 266 262 C278 340 290 410 262 470 L98 470 C70 410 84 340 96 262Z" fill="${c}"/>
        <path d="M120 120 C150 90 210 90 240 130" stroke="${hl}" stroke-width="7" fill="none" opacity=".35" stroke-linecap="round"/>`;
    if (gaya === 'ekor') return `<path d="M100 255 C94 130 138 78 180 78 C226 78 268 130 260 255 C262 290 252 312 240 320 L120 320 C108 312 98 290 100 255Z" fill="${c}"/>
        <path d="M252 150 C336 150 352 270 320 372 C306 318 290 276 256 250Z" fill="${c}"/><path d="M252 150 C300 160 316 230 306 300" stroke="${hl}" stroke-width="6" fill="none" opacity=".35"/>
        <rect x="244" y="140" width="22" height="30" rx="8" fill="#e8607a"/>`;
    return `<path d="M100 255 C94 130 138 78 180 78 C226 78 268 130 260 255 C262 290 252 312 240 320 L120 320 C108 312 98 290 100 255Z" fill="${c}"/>
        <path d="M122 118 C150 92 210 92 240 126" stroke="${hl}" stroke-width="7" fill="none" opacity=".35" stroke-linecap="round"/>`;
  }
  function fringe(gaya, c) {
    const d = shade(c, -0.18);
    return `<path d="M106 240 C100 148 146 108 180 108 C216 108 262 148 254 240 C244 196 220 166 180 170 C142 166 116 196 106 240Z" fill="${c}"/>
        <path d="M152 114 C150 132 146 146 140 156 C160 150 172 138 178 118Z" fill="${d}" opacity=".5"/>
        <path d="M104 236 C100 280 104 306 114 326 C112 290 114 262 124 238Z" fill="${c}"/><path d="M256 236 C260 280 256 306 246 326 C248 290 246 262 236 238Z" fill="${c}"/>`;
  }
  function face(ex, eyeColor, hairColor) {
    const brow = shade(hairColor, -0.25);
    const eye = (cx, flip) => {
      const iris = `<ellipse cx="${cx}" cy="262" rx="13" ry="17" fill="${eyeColor}"/><ellipse cx="${cx}" cy="264" rx="6" ry="10" fill="#1b1424"/>
        <circle cx="${cx + 4}" cy="256" r="4.5" fill="#fff"/><circle cx="${cx - 4}" cy="272" r="2" fill="#fff" opacity=".8"/>
        <path d="M${cx - 17} 258 Q${cx} 240 ${cx + 17} 258" stroke="${INK}" stroke-width="5" fill="none" stroke-linecap="round"/>`;
      if (ex === 'senang') return `<path d="M${cx - 15} 266 Q${cx} 244 ${cx + 15} 266" stroke="${INK}" stroke-width="5.5" fill="none" stroke-linecap="round"/>`;
      if (ex === 'kaget') return `<ellipse cx="${cx}" cy="262" rx="15" ry="20" fill="#fff"/><ellipse cx="${cx}" cy="262" rx="7" ry="10" fill="${eyeColor}"/><circle cx="${cx}" cy="262" r="3.5" fill="#1b1424"/><path d="M${cx - 17} 250 Q${cx} 236 ${cx + 17} 250" stroke="${INK}" stroke-width="4" fill="none" stroke-linecap="round"/>`;
      if (ex === 'malu') return `<clipPath id="cl${cx}"><rect x="${cx - 20}" y="240" width="40" height="30"/></clipPath><g clip-path="url(#cl${cx})">${iris}</g><path d="M${cx - 17} 270 Q${cx} 262 ${cx + 17} 270" stroke="${INK}" stroke-width="3" fill="none" opacity=".5"/>`;
      if (ex === 'sedih') return iris.replace(`cy="262" rx="13" ry="17"`, `cy="266" rx="13" ry="15"`);
      return iris;
    };
    const browY = ex === 'kaget' ? -10 : 0;
    const brows = ex === 'sedih'
      ? `<path d="M130 244 L162 232" stroke="${brow}" stroke-width="4.5" stroke-linecap="round"/><path d="M198 232 L230 244" stroke="${brow}" stroke-width="4.5" stroke-linecap="round"/>`
      : `<path d="M132 ${236 + browY} Q148 ${228 + browY} 164 ${236 + browY}" stroke="${brow}" stroke-width="4.5" fill="none" stroke-linecap="round"/><path d="M196 ${236 + browY} Q212 ${228 + browY} 228 ${236 + browY}" stroke="${brow}" stroke-width="4.5" fill="none" stroke-linecap="round"/>`;
    const mouth = {
      biasa: `<path d="M168 310 Q180 317 192 310" stroke="#8a4650" stroke-width="3.5" fill="none" stroke-linecap="round"/>`,
      senang: `<path d="M160 302 Q180 332 200 302Z" fill="#b24f5e"/><path d="M168 314 Q180 322 192 314" fill="#f08a96"/>`,
      sedih: `<path d="M168 318 Q180 306 192 318" stroke="#8a4650" stroke-width="3.5" fill="none" stroke-linecap="round"/>`,
      kaget: `<ellipse cx="180" cy="316" rx="8" ry="11" fill="#b24f5e"/>`,
      malu: `<path d="M169 312 Q174.5 317 180 312 Q185.5 307 191 312" stroke="#8a4650" stroke-width="3.5" fill="none" stroke-linecap="round"/>`,
    }[ex] || '';
    const blush = ex === 'malu' ? `<ellipse cx="128" cy="292" rx="20" ry="11" fill="#ff7f9a" opacity=".5"/><ellipse cx="232" cy="292" rx="20" ry="11" fill="#ff7f9a" opacity=".5"/>`
      : `<ellipse cx="128" cy="292" rx="16" ry="8" fill="#ff9fae" opacity=".28"/><ellipse cx="232" cy="292" rx="16" ry="8" fill="#ff9fae" opacity=".28"/>`;
    const tear = ex === 'sedih' ? `<path d="M214 284 q-5 12 0 18 q6 -6 0 -18z" fill="#9fd0ff" opacity=".8"/>` : '';
    return `${blush}${brows}${eye(148)}${eye(212)}<path d="M180 286 q-3 6 1 8" stroke="${SKIN_SHADE}" stroke-width="3" fill="none" stroke-linecap="round"/>${mouth}${tear}`;
  }

  function portrait(c, ex, base) {
    ex = ['biasa', 'senang', 'sedih', 'kaget', 'malu'].includes(ex) ? ex : 'biasa';
    if (c.img) {
      const src = /^(https?:)?\/\//.test(c.img) ? c.img : (base || '') + '/' + c.img.replace(/^\//, '');
      return `<img class="ch-img" src="${esc(src)}" alt="${esc(c.nama)}" draggable="false">`;
    }
    const coat = shade(c.warna, -0.55), coat2 = shade(c.warna, -0.7);
    return `<svg viewBox="0 0 360 560" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="${esc(c.nama)}">
      <path d="M40 560 C40 450 96 398 180 388 C264 398 320 450 320 560Z" fill="${coat}"/>
      <path d="M180 388 L150 560 H210Z" fill="${coat2}" opacity=".55"/>
      <path d="M110 560 L150 440 M250 560 L210 440" stroke="${coat2}" stroke-width="4" opacity=".6"/>
      ${hairBack(c.gaya, c.rambut)}
      <rect x="158" y="318" width="44" height="86" rx="16" fill="${SKIN}"/><path d="M158 350 Q180 372 202 350 V380 H158Z" fill="${SKIN_SHADE}" opacity=".7"/>
      <path d="M104 404 C146 440 214 440 256 404 L266 450 C220 486 140 486 94 450Z" fill="${c.warna}"/>
      <path d="M104 404 C146 440 214 440 256 404" stroke="${shade(c.warna, 0.3)}" stroke-width="4" fill="none" opacity=".6"/>
      <ellipse cx="180" cy="250" rx="74" ry="88" fill="${SKIN}"/>
      <ellipse cx="108" cy="262" rx="9" ry="16" fill="${SKIN}"/><ellipse cx="252" cy="262" rx="9" ry="16" fill="${SKIN}"/>
      ${face(ex, c.mata, c.rambut)}
      ${fringe(c.gaya, c.rambut)}
    </svg>`;
  }

  window.Art = {
    bg: (key) => (BG[key] || BG.hitam)(),
    bgKeys: Object.keys(BG),
    portrait,
  };
})();
