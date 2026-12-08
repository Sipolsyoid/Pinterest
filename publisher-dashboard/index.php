<?php
/*
 * Publisher dashboard for Editorial Cuentos con Valores.
 * Served by Laragon: http://localhost/cuentoconvalores/publisher-dashboard/
 * Pinterest tab reads ../pinterest-publisher/output, Instagram tab reads ../instagram-publisher/output.
 * No login, no extra server: plain PHP, only answers requests from this computer.
 */
declare(strict_types=1);
date_default_timezone_set('Europe/Madrid');

const DEFAULT_MEDIA_BASE = 'https://raw.githubusercontent.com/Sipolsyoid/Pinterest/main/pinterest-publisher/output/pins';
// Works from either repo: C:\laragon\www\pinterest (Sipolsyoid/Pinterest) or C:\laragon\www\cuentoconvalores.
$HERE   = realpath(__DIR__ . '/..');
$ROOTS  = array_values(array_unique(array_filter([$HERE, realpath($HERE . '/../pinterest'), realpath($HERE . '/../cuentoconvalores')])));
$ROOT = $HERE;                                             // where generate.py runs: first repo with the tool and pins
foreach ($ROOTS as $r) if (is_file("$r/pinterest-publisher/output/pins.csv")) { $ROOT = $r; break; }
if (!is_file("$ROOT/pinterest-publisher/generate.py")) foreach ($ROOTS as $r) if (is_file("$r/pinterest-publisher/generate.py")) { $ROOT = $r; break; }
$PIN    = $ROOT . DIRECTORY_SEPARATOR . 'pinterest-publisher';
$PINOUT = $PIN . DIRECTORY_SEPARATOR . 'output';
$IGDIR  = $HERE . DIRECTORY_SEPARATOR . 'instagram-publisher';
foreach ($ROOTS as $r) if (is_dir("$r/instagram-publisher")) { $IGDIR = $r . DIRECTORY_SEPARATOR . 'instagram-publisher'; break; }
$IGOUT  = is_dir($IGDIR . '/output') ? $IGDIR . DIRECTORY_SEPARATOR . 'output' : $IGDIR;
// URL of a folder on disk, as Laragon serves it (everything lives under C:\laragon\www)
function web_path(string $dir): string {
    $doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: dirname(__DIR__, 2);
    $rel = str_replace('\\', '/', ltrim(substr($dir, strlen($doc)), '\\/'));
    return '/' . implode('/', array_map('rawurlencode', explode('/', $rel)));
}
$CSVS   = ['pins' => 'pins.csv', 'today' => 'pins_today.csv', 'scheduled' => 'pins_scheduled.csv'];

function local_only(): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local use only'); }
}
if (!function_exists('array_is_list')) { function array_is_list(array $a): bool { return $a === [] || array_keys($a) === range(0, count($a) - 1); } }
function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function read_csv(string $file): array {
    if (!is_file($file)) return [];
    $fh = fopen($file, 'r'); $head = fgetcsv($fh, 0, ',', '"', '');
    if (!$head) return [];
    $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', $head[0]);
    $rows = [];
    while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) {
        if (count($r) === count($head)) $rows[] = array_combine($head, $r);
    }
    fclose($fh);
    return $rows;
}

// ---------- actions ----------
$action = $_GET['action'] ?? '';

if ($action === 'csv') {                 // CSV download, bytes untouched (keeps UTF-8 accents)
    local_only();
    $k = $_GET['f'] ?? 'pins';
    $f = $PINOUT . DIRECTORY_SEPARATOR . ($CSVS[$k] ?? 'pins.csv');
    if (!is_file($f)) { http_response_code(404); exit('Not generated yet'); }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . basename($f) . '"');
    readfile($f); exit;
}

if ($action === 'generate' && $_SERVER['REQUEST_METHOD'] === 'POST') {   // reruns generate.py
    local_only();
    header('Content-Type: application/json; charset=utf-8');
    @set_time_limit(600);
    $media = trim($_POST['media_base'] ?? DEFAULT_MEDIA_BASE);
    if (!preg_match('~^https://[^\s"\']+$~', $media)) { echo json_encode(['ok' => false, 'log' => 'Media URL must start with https://']); exit; }
    $start = trim($_POST['start'] ?? '');
    if ($start !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) { echo json_encode(['ok' => false, 'log' => 'Start date must be YYYY-MM-DD']); exit; }

    $venv = $ROOT . '\\.venv\\Scripts\\python.exe';
    $pythons = is_file($venv) ? [$venv, 'python', 'py'] : ['python', 'py'];
    $script = $PIN . DIRECTORY_SEPARATOR . 'generate.py';
    $log = ''; $code = -1;
    foreach ($pythons as $py) {
        $cmd = escapeshellarg($py) . ' ' . escapeshellarg($script) . ' --media-base ' . escapeshellarg($media)
             . ($start !== '' ? ' --start ' . escapeshellarg($start) : '');
        $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $ROOT, ['PYTHONIOENCODING' => 'utf-8'] + getenv());
        if (!is_resource($p)) continue;
        $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); $code = proc_close($p);
        $log .= "> $cmd\n$out$err\n";
        // try the next python only when this one is missing or lacks Pillow
        if ($code === 0 || !preg_match('/not recognized|No module named|cannot find|not found/i', $out . $err)) break;
    }
    echo json_encode(['ok' => $code === 0, 'code' => $code, 'log' => $log]); exit;
}

// ---------- Pinterest data ----------
$pins = [];
foreach (read_csv($PINOUT . '/pins_today.csv') as $r)     { $r['_when'] = null; $pins[] = $r; }
foreach (read_csv($PINOUT . '/pins_scheduled.csv') as $r) {
    $t = $r['Publish date'] ? new DateTime($r['Publish date'], new DateTimeZone('UTC')) : null;
    if ($t) $t->setTimezone(new DateTimeZone('Europe/Madrid'));
    $r['_when'] = $t; $pins[] = $r;
}
foreach ($pins as &$p) {
    $file = basename(parse_url($p['Media URL'], PHP_URL_PATH) ?? '');
    $p['_img'] = is_file($PINOUT . '/pins/' . $file) ? web_path($PINOUT) . '/pins/' . rawurlencode($file) : $p['Media URL'];
}
unset($p);
$boards = array_values(array_unique(array_map(fn($p) => explode('/', $p['Pinterest board'])[0], $pins)));
sort($boards);
$byDay = [];
foreach ($pins as $i => $p) if ($p['_when']) $byDay[$p['_when']->format('Y-m-d')][] = $i;
$days = array_keys($byDay); sort($days);
$genAt = is_file($PINOUT . '/pins.csv') ? date('d M Y H:i', filemtime($PINOUT . '/pins.csv')) : 'never';
$mediaNow = $pins ? dirname($pins[0]['Media URL']) : DEFAULT_MEDIA_BASE;

// ---------- Instagram data (whatever the publisher writes) ----------
$ig = ['found' => is_dir($IGOUT), 'files' => [], 'items' => [], 'media' => []];
$relIg = $ig['found'] ? web_path(realpath($IGOUT)) : '';
function pick(array $r, string $re): string {
    foreach ($r as $k => $v) if (is_scalar($v) && preg_match($re, (string)$k) && trim((string)$v) !== '') return (string)$v;
    return '';
}
if ($ig['found']) {
    $hasSchedule = is_file($IGOUT . '/schedule.json');
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($IGOUT, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($IGOUT) + 1));
        $ext = strtolower($f->getExtension());
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'mp4', 'mov'], true)) $ig['media'][$rel] = $ext;
        if (($ext === 'csv' || $ext === 'json') && !$hasSchedule || $rel === 'schedule.json') {
            $ig['files'][] = $rel;
            $rows = $ext === 'csv' ? read_csv($f->getPathname()) : json_decode((string)file_get_contents($f->getPathname()), true);
            if (is_array($rows) && !array_is_list($rows)) {           // {"posts":[...]} style
                foreach ($rows as $v) if (is_array($v) && array_is_list($v)) { $rows = $v; break; }
            }
            if (!is_array($rows) || !array_is_list($rows)) continue;
            foreach ($rows as $r) if (is_array($r)) $ig['items'][] = $r + ['_src' => $rel];
        }
    }
    ksort($ig['media']);
}
$igUrl = function (string $v) use ($ig, $relIg): string {
    if (preg_match('~^https?://~', $v)) return $v;
    $v = str_replace('\\', '/', $v);
    foreach (array_keys($ig['media']) as $rel) if ($rel === $v || basename($rel) === basename($v)) return $relIg . '/' . implode('/', array_map('rawurlencode', explode('/', $rel)));
    return '';
};
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Publicador · Cuentos con Valores</title>
<style>
:root{--ink:#1f2328;--muted:#656d76;--line:#e3e6ea;--bg:#f6f7f9;--card:#fff;--accent:#e60023;--ig:#c13584;--ok:#1a7f37}
*{box-sizing:border-box}body{margin:0;font:14px/1.45 system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--ink);background:var(--bg)}
header{background:#fff;border-bottom:1px solid var(--line);padding:14px 24px;display:flex;align-items:center;gap:24px;position:sticky;top:0;z-index:5}
header h1{font-size:17px;margin:0}header small{color:var(--muted)}
.tabs{display:flex;gap:4px;margin-left:auto}.tabs button{border:0;background:none;padding:8px 14px;border-radius:8px;font:inherit;font-weight:600;cursor:pointer;color:var(--muted)}
.tabs button.on{background:var(--ink);color:#fff}
main{padding:20px 24px;max-width:1400px;margin:auto}.tab{display:none}.tab.on{display:block}
.bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px 14px;margin-bottom:16px}
.bar input,.bar select{font:inherit;padding:6px 8px;border:1px solid var(--line);border-radius:6px}.bar input[name=media_base]{width:420px}
.btn{font:inherit;font-weight:600;border:1px solid var(--line);background:#fff;padding:7px 12px;border-radius:8px;cursor:pointer;text-decoration:none;color:var(--ink)}
.btn.primary{background:var(--accent);border-color:var(--accent);color:#fff}.btn:disabled{opacity:.6;cursor:wait}
.stats{display:flex;gap:12px;margin-bottom:16px;flex-wrap:wrap}.stat{background:#fff;border:1px solid var(--line);border-radius:12px;padding:10px 16px;min-width:130px}
.stat b{display:block;font-size:22px}.stat span{color:var(--muted);font-size:12px}
h2{font-size:15px;margin:22px 0 10px}
.cal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px}.cal .dow{font-size:11px;color:var(--muted);text-align:center;font-weight:600}
.day{background:#fff;border:1px solid var(--line);border-radius:8px;min-height:92px;padding:5px;font-size:11px}.day.off{background:transparent;border-style:dashed}
.day .d{font-weight:700;margin-bottom:3px}.day .ev{display:flex;gap:4px;align-items:center;margin-bottom:3px;cursor:pointer}
.day .ev img{width:18px;height:27px;object-fit:cover;border-radius:2px}.day .ev span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.day.today{outline:2px solid var(--accent)}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px}
.pin{background:#fff;border:1px solid var(--line);border-radius:12px;overflow:hidden;display:flex;flex-direction:column}
.pin img,.pin video{width:100%;aspect-ratio:2/3;object-fit:cover;background:#eee;display:block}
.pin .b{padding:8px 10px;display:flex;flex-direction:column;gap:4px}.pin .t{font-weight:600;font-size:13px}
.tag{display:inline-block;font-size:11px;padding:1px 7px;border-radius:99px;background:#f0f1f3;color:var(--muted)}
.tag.now{background:#ffe8ea;color:var(--accent)}.when{font-size:12px;color:var(--muted)}
pre#log{background:#0d1117;color:#e6edf3;padding:10px;border-radius:8px;max-height:260px;overflow:auto;font-size:12px;white-space:pre-wrap;display:none}
.empty{background:#fff;border:1px dashed var(--line);border-radius:12px;padding:40px;text-align:center;color:var(--muted)}
dialog{border:0;border-radius:14px;max-width:760px;padding:0}dialog .in{display:flex;gap:16px;padding:16px}dialog img{width:280px;border-radius:8px}
dialog p{white-space:pre-wrap}
.ph{aspect-ratio:2/3;background:linear-gradient(135deg,#fbe3ef,#efe7ff);display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--ig);font-weight:700}.ph small{font-weight:400;color:var(--muted)}
.hl{outline:3px solid var(--accent)}
</style>
</head>
<body>
<header>
  <h1>Publicador · Editorial Cuentos con Valores</h1><small>local · <?= h(date('d M Y H:i')) ?> Madrid</small>
  <nav class="tabs"><button data-t="pinterest" class="on">Pinterest</button><button data-t="instagram">Instagram</button></nav>
</header>
<main>

<!-- ===================== PINTEREST ===================== -->
<section class="tab on" id="pinterest">
  <form class="bar" id="gen">
    <button class="btn primary" type="submit">Generate pins</button>
    <label>Media URL <input name="media_base" value="<?= h(DEFAULT_MEDIA_BASE) ?>" title="Now in CSVs: <?= h($mediaNow) ?>"></label>
    <label>Start <input name="start" type="date" value="<?= h($days[0] ?? '') ?>"></label>
    <span style="margin-left:auto"></span>
    <a class="btn" href="?action=csv&f=today">⬇ pins_today.csv</a>
    <a class="btn" href="?action=csv&f=scheduled">⬇ pins_scheduled.csv</a>
    <a class="btn" href="?action=csv&f=pins">⬇ pins.csv (all)</a>
  </form>
  <div class="when" style="margin:-8px 0 12px">Using <?= h($PIN) ?></div>
  <pre id="log"></pre>

<?php if (!$pins): ?>
  <div class="empty">No pins yet. Press <b>Generate pins</b> to create them.</div>
<?php else: ?>
  <div class="stats">
    <div class="stat"><b><?= count($pins) ?></b><span>pins in total</span></div>
    <div class="stat"><b><?= count($pins) - array_sum(array_map('count', $byDay)) ?></b><span>launch pins (publish now)</span></div>
    <div class="stat"><b><?= array_sum(array_map('count', $byDay)) ?></b><span>scheduled</span></div>
    <div class="stat"><b><?= h($days ? date('d M', strtotime($days[0])) . ' – ' . date('d M', strtotime(end($days))) : '–') ?></b><span>schedule</span></div>
    <div class="stat"><b><?= count($boards) ?></b><span>boards</span></div>
    <div class="stat"><b><?= h($genAt) ?></b><span>last generated</span></div>
  </div>

  <h2>Calendar (Madrid time)</h2>
  <div class="cal">
    <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d) echo "<div class='dow'>$d</div>"; ?>
    <?php
    if ($days) {
        $d0 = new DateTime($days[0]); $d0->modify('monday this week');
        $d1 = new DateTime(end($days)); $d1->modify('sunday this week');
        for ($d = clone $d0; $d <= $d1; $d->modify('+1 day')) {
            $k = $d->format('Y-m-d'); $has = $byDay[$k] ?? [];
            echo '<div class="day' . ($has ? '' : ' off') . ($k === date('Y-m-d') ? ' today' : '') . '"><div class="d">' . h($d->format('j M')) . '</div>';
            foreach ($has as $i) {
                $p = $pins[$i];
                echo '<div class="ev" data-i="' . $i . '"><img loading="lazy" src="' . h($p['_img']) . '" alt=""><span>' . h($p['_when']->format('H:i') . ' ' . $p['Title']) . '</span></div>';
            }
            echo '</div>';
        }
    }
    ?>
  </div>

  <h2>Pins</h2>
  <div class="bar">
    <select id="fboard"><option value="">All boards</option><?php foreach ($boards as $b) echo '<option>' . h($b) . '</option>'; ?></select>
    <input id="fq" placeholder="Search title…">
  </div>
  <div class="grid" id="pins">
  <?php foreach ($pins as $i => $p): ?>
    <div class="pin" id="pin<?= $i ?>" data-i="<?= $i ?>" data-board="<?= h(explode('/', $p['Pinterest board'])[0]) ?>" data-t="<?= h(mb_strtolower($p['Title'])) ?>">
      <img loading="lazy" src="<?= h($p['_img']) ?>" alt="<?= h($p['Title']) ?>">
      <div class="b">
        <div class="t"><?= h($p['Title']) ?></div>
        <div><span class="tag"><?= h($p['Pinterest board']) ?></span></div>
        <div class="when"><?= $p['_when'] ? h($p['_when']->format('D d M · H:i')) : '<span class="tag now">Publish now</span>' ?></div>
      </div>
    </div>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
</section>

<!-- ===================== INSTAGRAM ===================== -->
<section class="tab" id="instagram">
<?php if (!$ig['found']): ?>
  <div class="empty">
    <h2 style="margin-top:0">Instagram publisher: coming next</h2>
    This tab reads <code><?= h($IGDIR) ?>\output\schedule.json</code>.<br>
    As soon as the Instagram publisher writes its reels, stories and captions there, they show up here (reload the page).
  </div>
<?php else: ?>
  <div class="stats">
    <div class="stat"><b><?= count($ig['items']) ?></b><span>posts in plan</span></div>
    <?php foreach (['REEL' => 'reels', 'POST' => 'posts', 'STORY' => 'stories'] as $k => $lbl): $n = count(array_filter($ig['items'], fn($r) => strtoupper(pick($r, '/^(type|format|kind)$/i')) === $k)); if ($n): ?>
    <div class="stat"><b><?= $n ?></b><span><?= $lbl ?></span></div><?php endif; endforeach; ?>
    <div class="stat"><b><?= count($ig['media']) ?></b><span>media files</span></div>
  </div>
  <?php if ($ig['files']): ?><div class="bar">Files: <?php foreach ($ig['files'] as $f) echo '<span class="tag">' . h($f) . '</span> '; ?></div><?php endif; ?>

  <?php if ($ig['items']):
      $rank = fn($r) => ($w = pick($r, '/date|publish|schedul|time|when/i')) === '' ? '0' : (strtolower($w) === 'backlog' ? '9' : '1' . $w);
      usort($ig['items'], fn($a, $b) => strcmp($rank($a), $rank($b))); ?>
  <h2>Posts</h2>
  <div class="bar">
    <select id="igt"><option value="">All types</option><option>REEL</option><option>POST</option><option>STORY</option></select>
    <select id="igw"><option value="">All dates</option><option value="today">Publish today</option><option value="scheduled">Scheduled</option><option value="backlog">Backlog</option></select>
  </div>
  <div class="grid" id="igposts">
  <?php foreach ($ig['items'] as $r):
      $m = $igUrl(pick($r, '/image|video|media|file|cover|thumb|path|url/i'));
      $cap = pick($r, '/caption|text|copy|description|title|hook/i');
      $when = pick($r, '/date|publish|schedul|time|when/i');
      $type = pick($r, '/^(type|format|kind)$/i');
      $book = pick($r, '/^(book|title|name)$/i');
      $poster = $m && preg_match('/\.(mp4|mov)$/i', $m) ? $igUrl(preg_replace('/\.(mp4|mov)$/i', '.jpg', pick($r, '/^file$/i'))) : '';
      $whenTxt = $when === '' ? 'Publish today' : (strtolower($when) === 'backlog' ? 'Backlog (unscheduled)' : (($t = strtotime($when)) ? date('D d M · H:i', $t) : $when)); ?>
    <div class="pin ig" data-type="<?= h(strtoupper($type)) ?>" data-when="<?= h($when === '' ? 'today' : (strtolower($when) === 'backlog' ? 'backlog' : 'scheduled')) ?>">
      <?php if ($m && preg_match('/\.(mp4|mov)$/i', $m)): ?><video src="<?= h($m) ?>" <?= $poster ? 'poster="' . h($poster) . '"' : '' ?> muted controls preload="none"></video>
      <?php elseif ($m): ?><img loading="lazy" src="<?= h($m) ?>" alt="">
      <?php else: ?><div class="ph"><?= h($type ?: 'media') ?><br><small>file not generated yet</small></div>
      <?php endif; ?>
      <div class="b">
        <div><?php if ($type): ?><span class="tag"><?= h($type) ?></span><?php endif; ?> <span class="when"><?= h($whenTxt) ?></span></div>
        <?php if ($book): ?><div class="t"><?= h($book) ?></div><?php endif; ?>
        <div class="when" title="<?= h($cap) ?>"><?= h(mb_strimwidth($cap, 0, 140, '…')) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
  </div>
  <?php elseif ($ig['media']): ?>
  <h2>Media</h2>
  <div class="grid">
  <?php foreach ($ig['media'] as $rel => $ext): $u = $igUrl($rel); ?>
    <div class="pin">
      <?php if (in_array($ext, ['mp4', 'mov'], true)): ?><video src="<?= h($u) ?>" muted controls preload="metadata"></video>
      <?php else: ?><img loading="lazy" src="<?= h($u) ?>" alt=""><?php endif; ?>
      <div class="b"><div class="t"><?= h($rel) ?></div></div>
    </div>
  <?php endforeach; ?>
  </div>
  <?php else: ?>
  <div class="empty">The Instagram publisher folder exists but has no output yet.</div>
  <?php endif; ?>
<?php endif; ?>
</section>
</main>

<dialog id="dlg"><div class="in"><img id="dimg" alt=""><div><h3 id="dt"></h3><div id="dmeta" class="when"></div><p id="dd"></p><div id="dk" class="when"></div><p><a id="dl" target="_blank" rel="noopener">Open shop link</a></p><button class="btn" onclick="dlg.close()">Close</button></div></div></dialog>

<script>
const PINS = <?= json_encode(array_map(fn($p) => ['t' => $p['Title'], 'b' => $p['Pinterest board'], 'd' => $p['Description'], 'k' => $p['Keywords'], 'l' => $p['Link'], 'img' => $p['_img'], 'w' => $p['_when'] ? $p['_when']->format('D d M Y · H:i') : 'Publish now'], $pins), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
document.querySelectorAll('.tabs button').forEach(b => b.onclick = () => {
  document.querySelectorAll('.tabs button,.tab').forEach(x => x.classList.remove('on'));
  b.classList.add('on'); document.getElementById(b.dataset.t).classList.add('on'); location.hash = b.dataset.t;
});
if (location.hash === '#instagram') document.querySelector('[data-t=instagram]').click();

const dlg = document.getElementById('dlg');
function show(i){ const p = PINS[i]; dimg.src = p.img; dt.textContent = p.t; dmeta.textContent = p.b + ' · ' + p.w; dd.textContent = p.d; dk.textContent = p.k; dl.href = p.l; dlg.showModal(); }
document.querySelectorAll('.pin[data-i],.ev').forEach(e => e.onclick = () => show(+e.dataset.i));

const fb = document.getElementById('fboard'), fq = document.getElementById('fq');
function filt(){ const b = fb.value, q = fq.value.toLowerCase();
  document.querySelectorAll('#pins .pin').forEach(p => p.style.display = (!b || p.dataset.board === b) && (!q || p.dataset.t.includes(q)) ? '' : 'none'); }
if (fb) { fb.onchange = filt; fq.oninput = filt; }

const igt = document.getElementById('igt'), igw = document.getElementById('igw');
function igf(){ document.querySelectorAll('#igposts .ig').forEach(p => p.style.display = (!igt.value || p.dataset.type === igt.value) && (!igw.value || p.dataset.when === igw.value) ? '' : 'none'); }
if (igt) { igt.onchange = igf; igw.onchange = igf; }

document.getElementById('gen').onsubmit = async e => {
  e.preventDefault(); const btn = e.target.querySelector('button'), log = document.getElementById('log');
  btn.disabled = true; btn.textContent = 'Generating… (about a minute)'; log.style.display = 'block'; log.textContent = 'Running generate.py…';
  try {
    const r = await fetch('?action=generate', {method: 'POST', body: new FormData(e.target)}); const j = await r.json();
    log.textContent = (j.ok ? '✔ Done. Reloading…\n\n' : '✖ Failed (exit ' + j.code + ')\n\n') + j.log;
    if (j.ok) setTimeout(() => location.reload(), 1200);
  } catch (err) { log.textContent = '✖ ' + err; }
  btn.disabled = false; btn.textContent = 'Generate pins';
};
</script>
</body>
</html>
