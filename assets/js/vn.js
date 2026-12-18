// Core Engine Visual Novel: jalankan script, typewriter dialog, choice branch, save/load, & ending
(() => {
  'use strict';

  const D = window.VN;
  if (!D) {
    return;
  }

  const S = D.story;
  const CH = S.karakter;
  const $ = (id) => document.getElementById(id);
  const wait = (ms) => new Promise((r) => setTimeout(r, ms));
  const esc = (s) => String(s).replace(
    /[&<>"']/g,
    (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])
  );
  const obj = (x) => (x && typeof x === 'object' && !Array.isArray(x) ? x : {});
  const fmt = (t) => String(t).replace(/\{nama\}/g, D.player);

  const el = {
    stage: $('stage'),
    bg: $('bg'),
    chars: $('chars'),
    text: $('text'),
    speaker: $('speaker'),
    next: $('next'),
    choices: $('choices'),
    hudBab: $('hud-bab'),
    hudAf: $('hud-afeksi'),
    floaters: $('floaters'),
    cg: $('cg'),
    chapter: $('chapter'),
    chapterTitle: $('chapter-title'),
    chapterLabel: $('chapter-label'),
    chapterArt: $('chapter-art'),
    ending: $('ending'),
    endingTitle: $('ending-title'),
    endingAf: $('ending-afeksi'),
  };

  const num = (v, d) => (Number.isFinite(Number(v)) ? Number(v) : d);
  const norm = (c) => ({
    ...c,
    kecepatan_teks: num(c.kecepatan_teks, 30),
    auto_delay: num(c.auto_delay, 2500),
    ukuran_font: num(c.ukuran_font, 20),
    volume: num(c.volume, 50),
    salju: num(c.salju, 1) ? 1 : 0,
    tema: c.tema || 'fajar',
  });

  let cfg = norm(D.cfg);
  let snow = null;

  // Terapin preset config aktif (tema, volume BGM, ukuran font, dan partikel salju)
  function applyConfig(c) {
    cfg = norm(c);
    document.body.dataset.tema = cfg.tema;
    if (window.BGM) {
      window.BGM.volume(cfg.volume / 100);
    }
    el.stage.style.setProperty('--vn-font', cfg.ukuran_font + 'px');
    if (cfg.salju) {
      if (snow) {
        snow.resume();
      } else if (window.Snow) {
        snow = window.Snow.start($('snow'), { density: 9000 });
      }
    } else if (snow) {
      snow.stop();
    }
  }

  // Efek suara UI sintetis via Web Audio API (tick teks, chime pilihan, save chime, love up)
  const Sfx = (() => {
    let ctx = null;
    let unlocked = false;

    const get = () => {
      if (!unlocked) {
        return null;
      }
      if (!ctx) {
        const A = window.AudioContext || window.webkitAudioContext;
        if (!A) {
          return null;
        }
        ctx = new A();
      }
      if (ctx.state === 'suspended') {
        ctx.resume();
      }
      return ctx;
    };

    const tone = (f, dur, gain, delay = 0, type = 'sine') => {
      const v = cfg.volume / 100;
      const c = v > 0 ? get() : null;
      if (!c) {
        return;
      }
      const t = c.currentTime + delay;
      const o = c.createOscillator();
      const g = c.createGain();
      o.type = type;
      o.frequency.value = f;
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(Math.max(0.0002, gain * v), t + 0.012);
      g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
      o.connect(g);
      g.connect(c.destination);
      o.start(t);
      o.stop(t + dur + 0.05);
    };

    return {
      unlock() {
        unlocked = true;
      },
      tick() {
        tone(1500 + Math.random() * 300, 0.05, 0.035, 0, 'triangle');
      },
      chime() {
        tone(784, 0.55, 0.12);
        tone(1175, 0.75, 0.09, 0.09);
      },
      save() {
        tone(523, 0.45, 0.1);
        tone(659, 0.45, 0.1, 0.1);
        tone(784, 0.7, 0.1, 0.2);
      },
      up() {
        tone(880, 0.25, 0.08);
        tone(1320, 0.4, 0.06, 0.08);
      },
    };
  })();

  async function api(aksi, data = {}) {
    const r = await fetch(D.api, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': D.csrf,
      },
      body: JSON.stringify({ aksi, ...data }),
    });
    let j = null;
    try {
      j = await r.json();
    } catch (_) { }
    if (!r.ok || !j || !j.ok) {
      throw new Error((j && j.error) || 'Permintaan gagal (' + r.status + ')');
    }
    return j;
  }

  const toast = (m) => {
    const t = $('toast');
    if (t && t.show) {
      t.show(m);
    }
  };

  // State runtime VN yang ikut disimpan di snapshot (scene, baris, afeksi, flags, backlog)
  const zero = () => Object.fromEntries(Object.keys(CH).map((k) => [k, 0]));
  const st = {
    scene: S.mulai,
    idx: 0,
    afeksi: { ...zero(), ...obj(D.afeksi) },
    flags: {},
    bg: null,
    cg: null,
    bgm: null,
    chars: {},
    pos: {},
    log: [],
    bab: '',
  };

  let checkpoint = null;
  let currentLine = null;
  let lastSpeaker;
  let slotId = D.init.slotId || null;

  const ui = {
    typing: false,
    full: '',
    timer: 0,
    autoTimer: 0,
    lineDone: false,
    waiting: false,
    auto: false,
    skip: false,
    ended: false,
    modal: false,
    busy: false,
  };

  const takeCheckpoint = () => ({
    scene: st.scene,
    idx: st.idx,
    snap: JSON.parse(JSON.stringify({
      afeksi: st.afeksi,
      flags: st.flags,
      bg: st.bg,
      cg: st.cg,
      bgm: st.bgm,
      chars: st.chars,
      pos: st.pos,
      log: st.log.slice(-30),
      bab: st.bab,
    })),
  });

  // Ganti background (BG) dengan crossfade halus antar lokasi
  function setBg(key, instant) {
    key = key || null;
    if (key === st.bg && el.bg.children.length) {
      return;
    }
    st.bg = key;
    const layer = document.createElement('div');
    layer.className = 'bg-layer';
    layer.innerHTML = window.CG.html(key || 'hitam', D.aset);
    el.bg.appendChild(layer);
    const old = [...el.bg.children].filter((n) => n !== layer);
    if (instant) {
      layer.classList.add('show');
      old.forEach((n) => n.remove());
      return;
    }
    requestAnimationFrame(() => requestAnimationFrame(() => layer.classList.add('show')));
    setTimeout(() => old.forEach((n) => n.remove()), 1150);
  }

  // Tampilkan atau tutup Event CG spesial di atas layer sprite karakter
  function setCg(key, instant) {
    key = key ? String(key) : null;
    if (key === st.cg && (!key || el.cg.children.length)) {
      return;
    }
    st.cg = key;
    const old = [...el.cg.children];
    if (!key) {
      old.forEach((n) => n.classList.remove('show'));
      if (instant) {
        old.forEach((n) => n.remove());
      } else {
        setTimeout(() => old.forEach((n) => n.remove()), 1050);
      }
      return;
    }
    const layer = document.createElement('div');
    layer.className = 'bg-layer';
    layer.innerHTML = window.CG.html(key, D.aset);
    el.cg.appendChild(layer);
    if (instant) {
      layer.classList.add('show');
      old.forEach((n) => n.remove());
      return;
    }
    requestAnimationFrame(() => requestAnimationFrame(() => layer.classList.add('show')));
    setTimeout(() => old.forEach((n) => n.remove()), 1150);
  }

  function setBgm(nama) {
    nama = !nama || nama === 'stop' ? null : String(nama);
    if (nama === st.bgm) {
      return;
    }
    st.bgm = nama;
    if (!window.BGM) {
      return;
    }
    if (nama) {
      window.BGM.play(nama);
    } else {
      window.BGM.stop();
    }
  }

  const VALID_POS = ['kiri', 'tengah', 'kanan'];
  function setPos(id, val) {
    if (!CH[id]) {
      console.warn('[story] karakter tidak dikenal di posisi:', id);
      return;
    }
    if (!val) {
      delete st.pos[id];
      return;
    }
    const p = String(val).toLowerCase();
    if (!VALID_POS.includes(p)) {
      console.warn('[story] posisi tidak dikenal:', p);
      return;
    }
    st.pos[id] = p;
  }

  // Update pose & ekspresi tachie karakter di stage (kiri/tengah/kanan + highlight yang lagi ngomong)
  const chEls = {};
  function renderChars(speaker) {
    for (const id of Object.keys(CH)) {
      const want = st.chars[id];
      let f = chEls[id];
      if (want) {
        const fresh = !f;
        const pos = st.pos[id] || CH[id].posisi || 'tengah';
        if (fresh) {
          f = document.createElement('figure');
          f.className = 'ch pos-' + pos;
          f.dataset.expr = '';
          el.chars.appendChild(f);
          chEls[id] = f;
        } else {
          f.classList.remove('pos-kiri', 'pos-tengah', 'pos-kanan');
          f.classList.add('pos-' + pos);
        }
        if (f.dataset.expr !== want) {
          const had = f.dataset.expr !== '';
          const lama = [...f.children];
          f.insertAdjacentHTML('beforeend', window.Sprite.html(id, CH[id], want, D.aset));
          f.dataset.expr = want;
          if (had && f.children.length > lama.length) {
            f.lastElementChild.classList.add('fade-in');
            setTimeout(() => lama.forEach((n) => n.remove()), 320);
          } else {
            lama.forEach((n) => n.remove());
          }
        }
        if (fresh) {
          requestAnimationFrame(() => requestAnimationFrame(() => f.classList.add('show')));
        } else {
          f.classList.add('show');
        }
        f.classList.toggle('speaking', id === speaker);
      } else if (f) {
        f.classList.remove('show', 'speaking');
        setTimeout(() => {
          if (!st.chars[id] && chEls[id] === f) {
            f.remove();
            delete chEls[id];
          }
        }, 560);
      }
    }
    el.chars.classList.toggle('no-speaker', !speaker);
  }

  function renderHud() {
    el.hudAf.innerHTML = Object.entries(CH).map(([id, c]) =>
      `<span class="chip" style="--c:${esc(c.warna)}"><i></i><span class="nm">${esc(c.nama)}</span> <b>${st.afeksi[id] || 0}</b></span>`
    ).join('');
  }

  function floater(id, delta) {
    const c = CH[id];
    const n = el.floaters.children.length;
    const f = document.createElement('div');
    f.className = 'floater';
    f.style.setProperty('--c', c.warna);
    f.style.top = n * 26 + 'px';
    f.textContent = (delta > 0 ? '♥ +' : '▾ ') + delta + '  ' + c.nama;
    el.floaters.appendChild(f);
    setTimeout(() => f.remove(), 2300);
  }

  let syncT = 0;
  const queueSync = () => {
    clearTimeout(syncT);
    syncT = setTimeout(() => api('afeksi', { afeksi: st.afeksi }).catch(() => { }), 500);
  };

  // Naik-turunin skor afeksi karakter + munculin notif floater love meter & auto-sync DB
  function addAfeksi(delta) {
    let changed = false;
    let up = false;
    for (const [id, d] of Object.entries(obj(delta))) {
      if (!CH[id]) {
        console.warn('[story] karakter tidak dikenal di afeksi:', id);
        continue;
      }
      const old = st.afeksi[id] || 0;
      const nv = Math.max(0, Math.min(100, old + Number(d)));
      if (nv === old) {
        continue;
      }
      st.afeksi[id] = nv;
      changed = true;
      up = up || nv > old;
      floater(id, nv - old);
    }
    if (changed) {
      renderHud();
      queueSync();
      if (up) {
        Sfx.up();
      }
    }
  }

  function finishLine() {
    clearTimeout(ui.timer);
    ui.typing = false;
    el.text.textContent = ui.full;
    ui.lineDone = true;
    el.next.classList.add('on');
    scheduleAuto();
  }

  function scheduleAuto() {
    clearTimeout(ui.autoTimer);
    if (ui.ended || ui.waiting || ui.modal || ui.busy || !ui.lineDone) {
      return;
    }
    if (ui.skip) {
      ui.autoTimer = setTimeout(advance, 70);
    } else if (ui.auto) {
      ui.autoTimer = setTimeout(advance, cfg.auto_delay);
    }
  }

  // Efek ketik (typewriter) buat dialog karakter, MC ("aku"), maupun narasi
  function showText(line) {
    const sp = line.siapa && CH[line.siapa] ? CH[line.siapa] : null;
    if (line.siapa && !CH[line.siapa]) {
      console.warn('[story] karakter tidak dikenal:', line.siapa);
    }
    const raw = fmt(line.teks);
    el.speaker.hidden = !sp;
    if (sp) {
      el.speaker.textContent = sp.nama;
      el.speaker.style.setProperty('--c', sp.warna);
    }
    el.text.classList.toggle('narasi', !sp);
    ui.full = raw;
    ui.lineDone = false;
    el.next.classList.remove('on');
    st.log.push({ s: sp ? sp.nama : '', t: raw });
    if (st.log.length > 80) {
      st.log.shift();
    }
    clearTimeout(ui.timer);
    const speed = ui.skip ? 0 : cfg.kecepatan_teks;
    if (speed <= 0) {
      return finishLine();
    }
    const chars = Array.from(raw);
    let i = 0;
    ui.typing = true;
    el.text.textContent = '';
    const tick = () => {
      i++;
      el.text.textContent = chars.slice(0, i).join('');
      const ch = chars[i - 1];
      if (/\S/.test(ch) && i % 2 === 0) {
        Sfx.tick();
      }
      if (i >= chars.length) {
        finishLine();
      } else {
        ui.timer = setTimeout(tick, speed + (/[.,!?…。、]/.test(ch) ? speed * 5 : 0));
      }
    };
    tick();
  }

  function fatal(msg) {
    ui.ended = true;
    ui.waiting = false;
    el.speaker.hidden = true;
    el.text.classList.remove('narasi');
    el.text.textContent = '⚠ Kesalahan pada cerita: ' + msg;
    console.error('[story]', msg);
  }

  // Tampilkan Chapter Card / Splash pembuka tiap bab baru
  async function chapterCard(sc) {
    const title = sc.bab;
    const info = obj(sc.bab_info);
    st.bab = title;
    el.hudBab.textContent = title;
    ui.busy = true;
    el.chapterTitle.textContent = title;
    el.chapterLabel.textContent = info.label || 'Bab';
    const splash = info.splash ? obj(D.aset.splash)[String(info.splash).toLowerCase()] : null;
    el.chapterArt.innerHTML = splash ? '<img src="' + esc(splash) + '" alt="" draggable="false">' : '';
    el.chapter.classList.toggle('has-splash', !!splash);
    el.chapter.classList.toggle('no-text', !!splash && info.teks === false);
    if (info.bgm !== undefined) {
      setBgm(info.bgm);
    }
    const dur = ui.skip ? 500 : num(info.durasi, 2500);
    el.chapter.style.setProperty('--dur', (dur + 100) + 'ms');
    el.chapter.hidden = false;
    el.chapter.style.animation = 'none';
    void el.chapter.offsetWidth;
    el.chapter.style.animation = '';
    await wait(dur);
    el.chapter.hidden = true;
    ui.busy = false;
  }

  function gotoScene(id) {
    const sc = S.adegan[id];
    if (!sc) {
      return fatal('adegan "' + id + '" tidak ditemukan di data/story.json');
    }
    st.scene = id;
    st.idx = 0;
    if (sc.bab) {
      return chapterCard(sc).then(step);
    }
    step();
  }

  // Penentu route ending otomatis berdasarkan nilai affection tertinggi
  function pickByAfeksi(map) {
    let best = null;
    let bestV = 0;
    for (const id of Object.keys(map)) {
      if (id === 'default' || !CH[id]) {
        continue;
      }
      const v = st.afeksi[id] || 0;
      if (v > bestV) {
        best = id;
        bestV = v;
      }
    }
    return best ? map[best] : map.default;
  }

  function step() {
    if (ui.ended) {
      return;
    }
    const sc = S.adegan[st.scene];
    if (!sc) {
      return fatal('adegan "' + st.scene + '" tidak ditemukan di data/story.json');
    }
    const lines = sc.baris || [];
    if (st.idx >= lines.length) {
      if (sc.lanjut) {
        return gotoScene(sc.lanjut);
      }
      return finish('Tamat');
    }
    checkpoint = takeCheckpoint();
    currentLine = lines[st.idx];
    try {
      exec(currentLine);
    } catch (e) {
      fatal(e.message);
    }
  }

  // Eksekutor satu baris script VN (BG, CG, BGM, sprite, flags, afeksi, pilihan, atau loncat scene)
  function exec(line) {
    if (line.bg !== undefined) {
      setBg(line.bg);
    }
    if (line.cg !== undefined) {
      setCg(line.cg);
    }
    if (line.bgm !== undefined) {
      setBgm(line.bgm);
    }
    if (line.tampil) {
      for (const [id, ex] of Object.entries(obj(line.tampil))) {
        if (!CH[id]) {
          console.warn('[story] karakter tidak dikenal di tampil:', id);
          continue;
        }
        if (ex) {
          st.chars[id] = ex;
        } else {
          delete st.chars[id];
          delete st.pos[id];
        }
      }
    }
    if (line.siapa && CH[line.siapa] && line.ekspresi) {
      st.chars[line.siapa] = line.ekspresi;
    }
    if (line.posisi !== undefined) {
      if (typeof line.posisi === 'string' || line.posisi === null) {
        if (line.siapa) {
          setPos(line.siapa, line.posisi);
        }
      } else {
        for (const [id, p] of Object.entries(obj(line.posisi))) {
          setPos(id, p);
        }
      }
    }
    if (line.flag) {
      Object.assign(st.flags, obj(line.flag));
    }
    if (line.afeksi) {
      addAfeksi(line.afeksi);
    }
    if (line.teks !== undefined) {
      lastSpeaker = line.siapa;
    }
    renderChars(lastSpeaker);

    if (line.pilihan) {
      return showChoices(line);
    }
    if (line.cek_afeksi) {
      return gotoScene(pickByAfeksi(obj(line.cek_afeksi)));
    }
    if (line.teks !== undefined) {
      return showText(line);
    }
    if (line.akhir !== undefined) {
      return finish(line.akhir);
    }
    if (line.ke) {
      return gotoScene(line.ke);
    }
    st.idx++;
    step();
  }

  function advance() {
    if (ui.ended || ui.modal || ui.busy || ui.waiting) {
      return;
    }
    if (ui.typing) {
      return finishLine();
    }
    if (!ui.lineDone) {
      return;
    }
    clearTimeout(ui.autoTimer);
    const line = currentLine;
    if (line.akhir !== undefined) {
      return finish(line.akhir);
    }
    if (line.ke) {
      return gotoScene(line.ke);
    }
    st.idx++;
    step();
  }

  // Render tombol Choice Branch di tengah layar dan tunggu player milih rute
  function showChoices(line) {
    ui.waiting = true;
    clearTimeout(ui.autoTimer);
    if (ui.skip) {
      setSkip(false);
    }
    el.choices.innerHTML = '';
    line.pilihan.forEach((p, i) => {
      const b = document.createElement('sakuga-button');
      b.className = 'wide';
      b.dataset.i = i;
      b.textContent = fmt(p.teks);
      el.choices.appendChild(b);
    });
    el.choices.hidden = false;
    if (line.teks !== undefined) {
      showText(line);
    }
  }

  el.choices.addEventListener('click', async (e) => {
    const b = e.target.closest('sakuga-button');
    if (!b || ui.busy || !ui.waiting) {
      return;
    }
    ui.busy = true;
    Sfx.chime();
    const p = currentLine.pilihan[Number(b.dataset.i)];
    await wait(480);
    el.choices.hidden = true;
    ui.waiting = false;
    ui.busy = false;
    st.log.push({ s: '▸', t: fmt(p.teks) });
    if (p.flag) {
      Object.assign(st.flags, obj(p.flag));
    }
    if (p.afeksi) {
      addAfeksi(p.afeksi);
    }
    if (p.ke) {
      return gotoScene(p.ke);
    }
    st.idx++;
    step();
  });

  // Layar Tamat / Ending screen + rekap skor afeksi akhir ke server
  function finish(name) {
    ui.ended = true;
    ui.waiting = false;
    setAuto(false);
    setSkip(false);
    clearTimeout(ui.autoTimer);
    el.endingTitle.textContent = name || 'Tamat';
    el.endingAf.innerHTML = '<div class="chips">' + Object.entries(CH).map(([id, c]) =>
      `<span class="chip" style="--c:${esc(c.warna)}"><i></i>${esc(c.nama)} <b>${st.afeksi[id] || 0}</b></span>`
    ).join('') + '</div>';
    el.ending.hidden = false;
    api('afeksi', { afeksi: st.afeksi }).catch(() => { });
  }

  // Kontrol mode Auto-Read & Fast Skip teks
  function setAuto(v) {
    ui.auto = v;
    $('btn-auto').classList.toggle('on', v);
    if (v) {
      setSkip(false);
      scheduleAuto();
    }
  }

  function setSkip(v) {
    ui.skip = v;
    $('btn-skip').classList.toggle('on', v);
    if (v) {
      ui.auto = false;
      $('btn-auto').classList.remove('on');
      if (ui.typing) {
        finishLine();
      } else {
        scheduleAuto();
      }
    }
  }

  // Modal in-game: Save/Load slot, Backlog riwayat dialog, & Pause Menu
  const modals = ['modal-save', 'modal-log', 'modal-menu'].map($);
  function openModal(m) {
    ui.modal = true;
    clearTimeout(ui.autoTimer);
    m.hidden = false;
  }

  function closeModals() {
    modals.forEach((m) => {
      m.hidden = true;
    });
    ui.modal = false;
    scheduleAuto();
  }

  modals.forEach((m) => m.addEventListener('click', (e) => {
    if (e.target === m || e.target.closest('[data-close]')) {
      closeModals();
    }
  }));

  function modalError(modal, msg) {
    let a = modal.querySelector('.alert-error');
    if (!a) {
      a = document.createElement('div');
      a.className = 'alert alert-error';
      modal.querySelector('.card-title').after(a);
    }
    a.textContent = msg;
  }

  async function openSave() {
    if (ui.ended) {
      return;
    }
    const m = $('modal-save');
    openModal(m);
    m.querySelector('.alert-error')?.remove();
    const list = $('save-list');
    list.innerHTML = '<li class="muted">Memuat…</li>';
    try {
      const j = await api('daftar_save');
      list.innerHTML = j.saves.length
        ? j.saves.map((s) =>
          `<li><div class="meta"><strong>${esc(s.label)}</strong><span class="muted small">${esc(s.bab_judul)} · ${esc(s.waktu)}</span></div>
           <sakuga-button class="sm" variant="secondary" data-id="${s.id}" data-label="${esc(s.label)}">Timpa</sakuga-button></li>`
        ).join('')
        : '<li class="muted">Belum ada savedata.</li>';
    } catch (e) {
      list.innerHTML = '';
      modalError(m, e.message);
    }
  }

  async function doSave(id, label) {
    if (!checkpoint) {
      return;
    }
    try {
      const j = await api('simpan', {
        id,
        label,
        adegan: checkpoint.scene,
        baris: checkpoint.idx,
        snapshot: checkpoint.snap,
      });
      slotId = j.id;
      await wait(380);
      Sfx.save();
      closeModals();
      toast('Tersimpan: ' + j.label);
    } catch (e) {
      modalError($('modal-save'), e.message);
    }
  }

  $('save-new').addEventListener('click', () => doSave(null, $('save-label').value.trim()));
  $('save-list').addEventListener('click', async (e) => {
    const b = e.target.closest('sakuga-button[data-id]');
    if (!b) {
      return;
    }
    if (await window.confirmBox('Timpa slot "' + b.dataset.label + '" dengan progres sekarang?')) {
      doSave(Number(b.dataset.id), '');
    }
  });

  function openLog() {
    const box = $('log-list');
    box.innerHTML = st.log.length
      ? st.log.map((l) =>
        `<div class="log-item">${l.s ? '<b>' + esc(l.s) + '</b>' : ''}<p>${esc(l.t)}</p></div>`
      ).join('')
      : '<p class="muted">Belum ada teks.</p>';
    openModal($('modal-log'));
    box.scrollTop = box.scrollHeight;
  }

  $('preset-select').addEventListener('change', async (e) => {
    try {
      const j = await api('preset', { id: Number(e.target.value) });
      applyConfig(j.cfg);
      toast('Preset "' + j.cfg.nama + '" aktif');
    } catch (err) {
      modalError($('modal-menu'), err.message);
    }
  });

  const bind = (id, fn) => $(id).addEventListener('click', () => {
    Sfx.unlock();
    fn();
    if (document.activeElement) {
      document.activeElement.blur();
    }
  });

  bind('btn-save', openSave);
  bind('btn-log', openLog);
  bind('btn-auto', () => setAuto(!ui.auto));
  bind('btn-skip', () => setSkip(!ui.skip));
  bind('btn-menu', () => openModal($('modal-menu')));
  bind('menu-save', () => {
    closeModals();
    openSave();
  });

  el.stage.addEventListener('click', (e) => {
    Sfx.unlock();
    if (e.target.closest('.no-advance')) {
      return;
    }
    advance();
  });

  document.addEventListener('pointerdown', () => Sfx.unlock(), { once: true });
  document.addEventListener('keydown', (e) => {
    if (e.target.closest && e.target.closest('input, select, textarea')) {
      return;
    }
    if (e.key === 'Escape') {
      if (document.querySelector('.confirm')) {
        return;
      }
      if (ui.modal) {
        closeModals();
      } else {
        openModal($('modal-menu'));
      }
      return;
    }
    if (ui.modal || (document.activeElement && document.activeElement.closest && document.activeElement.closest('sakuga-button'))) {
      return;
    }
    if (e.key === ' ' || e.key === 'Enter' || e.key === 'ArrowRight') {
      e.preventDefault();
      Sfx.unlock();
      advance();
    } else if (e.key === 'a' || e.key === 'A') {
      setAuto(!ui.auto);
    }
  });

  // Preload semua aset CG, splash, dan sprite biar transisi scene nggak nge-blink
  function preload(aset) {
    const urls = [
      ...Object.values(obj(aset && aset.cg)),
      ...Object.values(obj(aset && aset.splash)),
      ...Object.values(obj(aset && aset.sprite)).flatMap((m) => Object.values(obj(m))),
    ];
    urls.forEach((u) => {
      const i = new Image();
      i.src = u;
    });
  }

  // Entry point stage: restore snapshot kalau Load Game atau mulai fresh dari Prolog
  function start() {
    if (window.BGM) {
      window.BGM.init(D.aset);
    }
    preload(D.aset);
    applyConfig(D.cfg);
    const ini = D.init;
    const snap = ini.snapshot && typeof ini.snapshot === 'object' ? ini.snapshot : null;
    st.scene = ini.scene;
    st.idx = ini.idx;
    const sc = S.adegan[st.scene];
    if (!sc) {
      return fatal('adegan "' + st.scene + '" tidak ditemukan di data/story.json');
    }

    setBg(null, true);
    if (snap && Object.keys(snap).length) {
      st.afeksi = { ...zero(), ...obj(snap.afeksi) };
      st.flags = obj(snap.flags);
      st.chars = { ...obj(snap.chars) };
      st.pos = { ...obj(snap.pos) };
      st.log = Array.isArray(snap.log) ? snap.log : [];
      if (snap.bg) {
        st.bg = null;
        setBg(snap.bg, true);
      }
      if (snap.cg) {
        st.cg = null;
        setCg(snap.cg, true);
      }
      if (typeof snap.bgm === 'string' && snap.bgm) {
        setBgm(snap.bgm);
      }
      renderChars(undefined);
    }

    renderHud();
    st.bab = (snap && typeof snap.bab === 'string' && snap.bab) || sc.bab || '';
    el.hudBab.textContent = st.bab;
    if (st.idx === 0 && sc.bab) {
      chapterCard(sc).then(step);
    } else {
      step();
    }
  }

  start();
})();
