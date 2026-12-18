<?php
// Stage utama permainan VN (muat save slot / New Game, render panggung, textbox, & modal in-game)
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
$uid  = (int)$user['id'];
$story = story();

$init = ['scene' => $story['mulai'], 'idx' => 0, 'snapshot' => null, 'slotId' => null, 'label' => null];

// Tentukan titik start: load dari slot tertentu, Continue save terbaru, atau New Game (reset afeksi)
$row = null;
if (isset($_GET['slot'])) {
    $row = one('SELECT * FROM savedata WHERE id = ? AND user_id = ?', [(int)$_GET['slot'], $uid]);
    if (!$row) {
        flash('error', 'Savedata tidak ditemukan.');
        redirect('crud/savedata.php');
    }
} elseif (isset($_GET['lanjut'])) {
    $row = one('SELECT * FROM savedata WHERE user_id = ? ORDER BY updated_at DESC, id DESC LIMIT 1', [$uid]);
    if (!$row) {
        flash('error', 'Belum ada savedata. Mulai cerita baru dulu.');
        redirect('index.php');
    }
} elseif (isset($_GET['baru'])) {
    afeksi_reset($uid);
} else {
    redirect('index.php');
}

if ($row) {
    if (!isset($story['adegan'][$row['adegan']])) {
        flash('error', 'Savedata itu merujuk adegan "' . $row['adegan'] . '" yang tidak ada lagi di data/story.json.');
        redirect('crud/savedata.php');
    }
    $snap = json_decode((string)$row['snapshot'], true);
    $snap = is_array($snap) ? $snap : [];
    if (isset($snap['afeksi']) && is_array($snap['afeksi'])) {
        afeksi_simpan_map($uid, $snap['afeksi']);
    }
    $init = [
        'scene'    => $row['adegan'],
        'idx'      => (int)$row['baris'],
        'snapshot' => $snap,
        'slotId'   => (int)$row['id'],
        'label'    => $row['label'],
    ];
}

// Paket data awal (script cerita, afeksi, config, & manifest aset) buat dilempar ke vn.js
$cfg     = config_aktif($uid);
$presets = all('SELECT id, nama FROM konfigurasi WHERE user_id = ? ORDER BY id', [$uid]);

$vn = [
    'api'      => url('api/game.php'),
    'csrf'     => csrf_token(),
    'base'     => BASE_URL,
    'urls'     => [
        'beranda'  => url('index.php'),
        'savedata' => url('crud/savedata.php'),
        'baru'     => url('vn/play.php?baru=1'),
    ],
    'player'   => $user['nama_tampilan'],
    'story'    => ['mulai' => $story['mulai'], 'karakter' => $story['karakter'], 'adegan' => $story['adegan']],
    'afeksi'   => afeksi_map($uid),
    'cfg'      => $cfg,
    'aset'     => aset_manifest(),
    'presets'  => $presets,
    'temaList' => TEMA_LIST,
    'init'     => $init,
];

$judul   = 'Bermain';
$layout  = 'game';
$head_js = ['assets/js/cg.js', 'assets/js/sprite.js', 'assets/js/bgm.js', 'assets/js/vn.js'];
require __DIR__ . '/../includes/header.php';
?>
<!-- Panggung visual novel: background, salju, sprite tachie, CG layer, HUD, dan dialogue box -->
<div id="stage" class="stage">
    <div id="bg" class="bg"></div>
    <canvas id="snow" aria-hidden="true"></canvas>
    <div id="vignette" aria-hidden="true"></div>
    <div id="chars" class="chars"></div>
    <div id="cg" class="cg-layer" aria-hidden="true"></div>

    <div id="hud" class="hud no-advance" aria-live="polite">
        <div id="hud-bab" class="hud-bab"></div>
        <div id="hud-afeksi" class="hud-afeksi"></div>
        <div id="floaters" class="floaters" aria-hidden="true"></div>
    </div>

    <div id="toolbar" class="toolbar no-advance">
        <sakuga-button class="sm" variant="secondary" id="btn-save">Simpan</sakuga-button>
        <sakuga-button class="sm" variant="secondary" id="btn-log">Log</sakuga-button>
        <sakuga-button class="sm" variant="secondary" id="btn-auto">Auto</sakuga-button>
        <sakuga-button class="sm" variant="secondary" id="btn-skip">Skip</sakuga-button>
        <sakuga-button class="sm" variant="secondary" id="btn-menu">Menu</sakuga-button>
    </div>

    <div id="textbox" class="textbox" role="region" aria-label="Teks cerita">
        <div id="speaker" class="speaker" hidden></div>
        <p id="text" class="vn-text"></p>
        <span id="next" class="next" aria-hidden="true">▼</span>
    </div>

    <div id="choices" class="choices no-advance" hidden></div>

    <div id="chapter" class="chapter" hidden>
        <div id="chapter-art" class="chapter-art" aria-hidden="true"></div>
        <div class="chapter-text"><span id="chapter-label">Bab</span><strong id="chapter-title"></strong></div>
    </div>

    <div id="ending" class="ending no-advance" hidden>
        <div class="ending-card glass">
            <p class="eyebrow">Tamat</p>
            <h2 id="ending-title" class="title small"></h2>
            <div id="ending-afeksi"></div>
            <div class="form-actions center">
                <sakuga-button data-href="<?= e(url('vn/play.php?baru=1')) ?>">Main Lagi</sakuga-button>
                <sakuga-button variant="secondary" data-href="<?= e(url('index.php')) ?>">Ke Beranda</sakuga-button>
            </div>
        </div>
    </div>
</div>

<!-- Modal in-game: Save Slot, Backlog/History teks, dan Pause Menu -->
<div id="modal-save" class="modal no-advance" hidden>
    <div class="modal-card glass">
        <h2 class="card-title">Simpan permainan</h2>
        <label class="field">
            <span>Label slot baru</span>
            <input type="text" id="save-label" maxlength="60" placeholder="mis. Sebelum memilih di ruang musik">
        </label>
        <div class="form-actions"><sakuga-button id="save-new">Simpan ke slot baru</sakuga-button></div>
        <h3 class="sub-title">Atau timpa slot yang ada</h3>
        <ul id="save-list" class="slot-list"></ul>
        <div class="form-actions"><sakuga-button variant="secondary" data-close>Tutup</sakuga-button></div>
    </div>
</div>

<div id="modal-log" class="modal no-advance" hidden>
    <div class="modal-card glass">
        <h2 class="card-title">Riwayat teks</h2>
        <div id="log-list" class="log-list"></div>
        <div class="form-actions"><sakuga-button variant="secondary" data-close>Tutup</sakuga-button></div>
    </div>
</div>

<div id="modal-menu" class="modal no-advance" hidden>
    <div class="modal-card glass">
        <h2 class="card-title">Menu</h2>
        <label class="field">
            <span>Preset konfigurasi</span>
            <select id="preset-select">
                <?php foreach ($presets as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" <?= (int)$p['id'] === (int)$cfg['id'] ? 'selected' : '' ?>><?= e($p['nama']) ?></option>
                <?php endforeach; ?>
            </select>
            <small>Preset dibuat dan diubah di halaman Konfigurasi.</small>
        </label>
        <div class="menu-stack">
            <sakuga-button data-close>Lanjutkan</sakuga-button>
            <sakuga-button variant="secondary" id="menu-save">Simpan</sakuga-button>
            <sakuga-button variant="secondary" data-href="<?= e(url('crud/savedata.php')) ?>" data-confirm="Keluar ke halaman Savedata? Progres yang belum disimpan akan hilang.">Savedata</sakuga-button>
            <sakuga-button variant="secondary" data-href="<?= e(url('index.php')) ?>" data-confirm="Kembali ke beranda? Progres yang belum disimpan akan hilang.">Ke Beranda</sakuga-button>
        </div>
    </div>
</div>

<script>window.VN = <?= json_encode($vn, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
