<?php
/*
 * Publisher dashboard for Editorial Cuentos con Valores.
 * Open: http://localhost/pinterest/publisher-dashboard/  (Laragon, no login, answers this computer only)
 * Pinterest tab reads pinterest-publisher/output, Instagram tab reads instagram-publisher/output/schedule.json.
 */
declare(strict_types=1);
date_default_timezone_set('Europe/Madrid');

const DEFAULT_MEDIA_BASE = 'https://raw.githubusercontent.com/Sipolsyoid/Pinterest/main/pinterest-publisher/output/pins';

// Works from either repo: C:\laragon\www\pinterest (Sipolsyoid/Pinterest) or C:\laragon\www\cuentoconvalores.
$HERE  = realpath(__DIR__ . '/..');
$ROOTS = array_values(array_unique(array_filter([$HERE, realpath($HERE . '/../pinterest'), realpath($HERE . '/../cuentoconvalores')])));
$ROOT  = $HERE;
foreach ($ROOTS as $r) if (is_file("$r/pinterest-publisher/output/pins.csv")) { $ROOT = $r; break; }
if (!is_file("$ROOT/pinterest-publisher/generate.py")) foreach ($ROOTS as $r) if (is_file("$r/pinterest-publisher/generate.py")) { $ROOT = $r; break; }
$PIN    = $ROOT . DIRECTORY_SEPARATOR . 'pinterest-publisher';
$PINOUT = $PIN . DIRECTORY_SEPARATOR . 'output';
$IGDIR  = $HERE . DIRECTORY_SEPARATOR . 'instagram-publisher';
foreach ($ROOTS as $r) if (is_dir("$r/instagram-publisher")) { $IGDIR = $r . DIRECTORY_SEPARATOR . 'instagram-publisher'; break; }
$IGOUT  = is_dir($IGDIR . '/output') ? $IGDIR . DIRECTORY_SEPARATOR . 'output' : $IGDIR;

// The CSV files people download, with what each one is for.
$CSVS = [
    'today'     => ['pins_today.csv',     'Launch pins',   'Upload first. No date, so they go live as soon as you upload.'],
    'scheduled' => ['pins_scheduled.csv', 'Next 4 weeks',  'Upload second. Pinterest publishes each pin on its date.'],
    'enero'     => ['pins_enero.csv',     'January batch', 'Bedtime and Día de la Paz pins, 6–28 Jan. Upload in early January.'],
    'pins'      => ['pins.csv',           'Everything',    'Launch pins and the next 4 weeks in one file (no January).'],
];

if (!function_exists('array_is_list')) { function array_is_list(array $a): bool { return $a === [] || array_keys($a) === range(0, count($a) - 1); } }
function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function local_only(): void {
    if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local use only'); }
}
function read_csv(string $file): array {
    if (!is_file($file)) return [];
    $fh = fopen($file, 'r'); $head = fgetcsv($fh, 0, ',', '"', '');
    if (!$head) return [];
    $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', $head[0]);
    $rows = [];
    while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) if (count($r) === count($head)) $rows[] = array_combine($head, $r);
    fclose($fh);
    return $rows;
}
// URL of a folder on disk, as Laragon serves it (everything lives under C:\laragon\www)
function web_path(string $dir): string {
    $doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: dirname(__DIR__, 2);
    $rel = str_replace('\\', '/', ltrim(substr($dir, strlen($doc)), '\\/'));
    return '/' . implode('/', array_map('rawurlencode', explode('/', $rel)));
}
// Runs a python script from the repo folder; tries the usual Windows python names.
function run_python(string $root, array $args): array {
    // Apache doesn't see cmder's PATH, so look for Laragon's own python first.
    $laragon = glob('C:/laragon/bin/python/python-*/python.exe') ?: [];
    rsort($laragon, SORT_NATURAL);
    $venvs = array_filter([$root . '/.venv/Scripts/python.exe', dirname($root) . '/cuentoconvalores/.venv/Scripts/python.exe'], 'is_file');
    $pythons = array_values(array_unique(array_merge($laragon, $venvs, ['python', 'py'])));
    $log = ''; $code = -1;
    foreach ($pythons as $py) {
        $cmd = escapeshellarg($py) . ' ' . implode(' ', array_map('escapeshellarg', $args));
        $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, ['PYTHONIOENCODING' => 'utf-8'] + getenv());
        if (!is_resource($p)) continue;
        $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); $code = proc_close($p);
        $log .= "> $cmd\n$out$err\n";
        if ($code === 0 || !preg_match('/not recognized|No module named|cannot find|was not found|no se reconoce/i', $out . $err)) break;
    }
    $hint = '';
    if ($code !== 0 && !preg_match('/No module named/i', $log) && preg_match('/not recognized|no se reconoce|cannot find|was not found/i', $log)) $hint = 'Python was not found. Install it from python.org (tick "Add to PATH"), then restart Laragon.';
    elseif ($code !== 0 && preg_match('/No module named .?PIL/i', $log)) $hint = 'Python needs the image library. In cmder run: pip install pillow';
    if ($code !== 0 && preg_match('/is in the past/', $log)) $hint = 'Some pins are dated in the past, and Pinterest won\'t accept those. Make the pins again with today or tomorrow as the first scheduled day.';
    $problems = preg_match('/PROBLEMS:\s*(.+)$/s', $log, $m) ? array_slice(array_filter(array_map('trim', explode("\n", $m[1]))), 0, 8) : [];
    return ['ok' => $code === 0, 'code' => $code, 'log' => $log, 'hint' => $hint, 'problems' => $problems];
}

// ---------- actions ----------
$action = $_GET['action'] ?? '';

if ($action === 'csv') {                         // download, bytes untouched (keeps the UTF-8 accents)
    local_only();
    $f = $PINOUT . DIRECTORY_SEPARATOR . ($CSVS[$_GET['f'] ?? ''][0] ?? 'pins.csv');
    if (!is_file($f)) { http_response_code(404); exit('This file has not been made yet. Press "Make pins" first.'); }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . basename($f) . '"');
    readfile($f); exit;
}
if (($action === 'generate' || $action === 'check') && $_SERVER['REQUEST_METHOD'] === 'POST') {
    local_only();
    header('Content-Type: application/json; charset=utf-8');
    @set_time_limit(600);
    if ($action === 'check') {
        $args = [$PIN . DIRECTORY_SEPARATOR . 'check.py'];
        if (!empty($_POST['urls'])) $args[] = '--urls';
        if (!is_file($args[0])) { echo json_encode(['ok' => false, 'log' => 'check.py is missing in ' . $PIN, 'hint' => '']); exit; }
        echo json_encode(run_python($ROOT, $args)); exit;
    }
    $media = trim($_POST['media_base'] ?? DEFAULT_MEDIA_BASE);
    if (!preg_match('~^https://[^\s"\']+$~', $media)) { echo json_encode(['ok' => false, 'log' => '', 'hint' => 'The picture address must start with https://']); exit; }
    $start = trim($_POST['start'] ?? '');
    if ($start !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) { echo json_encode(['ok' => false, 'log' => '', 'hint' => 'Pick a start date']); exit; }
    $args = [$PIN . DIRECTORY_SEPARATOR . 'generate.py', '--media-base', $media];
    if ($start !== '') { $args[] = '--start'; $args[] = $start; }
    if (!empty($_POST['january'])) $args[] = '--january';
    echo json_encode(run_python($ROOT, $args)); exit;
}

// ---------- Pinterest data ----------
$pins = [];
$imgBase = web_path($PINOUT) . '/pins/';
$add = function (array $r, string $batch) use (&$pins, $PINOUT, $imgBase) {
    $when = null;
    if ($r['Publish date'] !== '') { $t = new DateTime($r['Publish date'], new DateTimeZone('UTC')); $t->setTimezone(new DateTimeZone('Europe/Madrid')); $when = $t->format('Y-m-d\TH:i'); }
    $file = basename(parse_url($r['Media URL'], PHP_URL_PATH) ?? '');
    $pins[] = [
        'title' => $r['Title'], 'board' => $r['Pinterest board'], 'boardTop' => trim(explode('/', $r['Pinterest board'])[0]),
        'desc' => $r['Description'], 'link' => $r['Link'], 'keys' => $r['Keywords'], 'when' => $when, 'batch' => $batch,
        'img' => is_file($PINOUT . '/pins/' . $file) ? $imgBase . rawurlencode($file) : $r['Media URL'],
    ];
};
foreach (read_csv($PINOUT . '/pins_today.csv') as $r) $add($r, 'today');
foreach (read_csv($PINOUT . '/pins_scheduled.csv') as $r) $add($r, 'scheduled');
foreach (read_csv($PINOUT . '/pins_enero.csv') as $r) $add($r, 'enero');
$boards = array_values(array_unique(array_column($pins, 'boardTop'))); sort($boards);
$genAt = is_file($PINOUT . '/pins.csv') ? filemtime($PINOUT . '/pins.csv') : 0;
$files = [];
foreach ($CSVS as $k => [$f, $label, $why]) {
    $p = $PINOUT . DIRECTORY_SEPARATOR . $f;
    $files[$k] = ['file' => $f, 'label' => $label, 'why' => $why, 'rows' => is_file($p) ? count(read_csv($p)) : 0];
}
$firstDay = ''; foreach ($pins as $p) if ($p['when'] && ($firstDay === '' || $p['when'] < $firstDay)) $firstDay = substr($p['when'], 0, 10);

// ---------- Instagram data (schedule.json from the Instagram publisher) ----------
$ig = [];
if (is_dir($IGOUT)) {
    $igWeb = web_path(realpath($IGOUT));
    $rows = [];
    if (is_file("$IGOUT/schedule.json")) $rows = json_decode((string)file_get_contents("$IGOUT/schedule.json"), true) ?: [];
    elseif (is_file("$IGOUT/schedule.csv")) $rows = read_csv("$IGOUT/schedule.csv");
    if (!array_is_list($rows)) foreach ($rows as $v) if (is_array($v) && array_is_list($v)) { $rows = $v; break; }
    $url = function (string $rel) use ($IGOUT, $igWeb): string {
        $rel = str_replace('\\', '/', $rel);
        return ($rel !== '' && is_file($IGOUT . '/' . $rel)) ? $igWeb . '/' . implode('/', array_map('rawurlencode', explode('/', $rel))) : '';
    };
    foreach ($rows as $r) {
        if (!is_array($r)) continue;
        $file = (string)($r['file'] ?? '');
        $d = (string)($r['date'] ?? '');
        $when = null; $state = 'scheduled';
        if ($d === '') $state = 'today'; elseif (strtolower($d) === 'backlog') $state = 'backlog';
        elseif (($t = strtotime($d)) !== false) $when = date('Y-m-d\TH:i', $t);
        $isVid = (bool)preg_match('/\.(mp4|mov)$/i', $file);
        $ig[] = [
            'type' => strtoupper((string)($r['type'] ?? '')), 'book' => (string)($r['book'] ?? ''), 'caption' => (string)($r['caption'] ?? ''),
            'link' => (string)($r['link'] ?? ''), 'when' => $when, 'state' => $state, 'video' => $isVid ? $url($file) : '',
            'img' => $isVid ? $url(preg_replace('/\.(mp4|mov)$/i', '.jpg', $file)) : $url($file),
        ];
    }
}
$today = date('Y-m-d');
$todayPins = count(array_filter($pins, fn($p) => $p['batch'] === 'today' || substr((string)$p['when'], 0, 10) === $today));
$todayIg = count(array_filter($ig, fn($p) => $p['state'] === 'today' || substr((string)$p['when'], 0, 10) === $today));
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Publisher · Cuentos con Valores</title>
<style>
:root{--ink:#1f2328;--muted:#5b636d;--line:#e3e6ea;--bg:#f5f6f8;--pin:#e60023;--ig:#c13584;--ok:#1a7f37;--bad:#cf222e;--acc:var(--pin)}
body.ig{--acc:var(--ig)}
*{box-sizing:border-box}body{margin:0;font:15px/1.45 system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--ink);background:var(--bg)}
header{background:#fff;border-bottom:1px solid var(--line);padding:12px 24px;display:flex;align-items:center;gap:20px;position:sticky;top:0;z-index:20;flex-wrap:wrap}
header h1{font-size:18px;margin:0}header .sub{color:var(--muted);font-size:13px}
.tabs{display:flex;gap:6px;margin-left:auto}.tabs button{border:2px solid var(--line);background:#fff;padding:8px 16px;border-radius:99px;font:inherit;font-weight:700;cursor:pointer;color:var(--muted)}
.tabs button[data-t=pinterest].on{background:var(--pin);border-color:var(--pin);color:#fff}.tabs button[data-t=instagram].on{background:var(--ig);border-color:var(--ig);color:#fff}
.tabs .n{font-weight:400;opacity:.85;font-size:12px}
main{padding:20px 24px 60px;max-width:1400px;margin:auto}.tab{display:none}.tab.on{display:block}
.intro{font-size:15px;color:var(--muted);margin:0 0 16px;max-width:900px}
.card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:16px}
h2{font-size:17px;margin:26px 0 10px}h3{margin:0 0 6px;font-size:15px}
.stats{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:6px}.stat{background:#fff;border:1px solid var(--line);border-radius:12px;padding:10px 16px;min-width:140px}
.stat b{display:block;font-size:24px}.stat span{color:var(--muted);font-size:13px}.stat.big{border-color:var(--acc)}.stat.big b{color:var(--acc)}
.steps{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px}
.step .num{display:inline-grid;place-items:center;width:26px;height:26px;border-radius:50%;background:var(--acc);color:#fff;font-weight:800;font-size:14px;margin-right:6px}
.step p{color:var(--muted);font-size:13px;margin:4px 0 12px}
.btn{font:inherit;font-weight:700;border:1px solid var(--line);background:#fff;padding:9px 14px;border-radius:10px;cursor:pointer;text-decoration:none;color:var(--ink);display:inline-flex;gap:6px;align-items:center}
.btn:hover{border-color:var(--ink)}.btn.primary{background:var(--acc);border-color:var(--acc);color:#fff}.btn:disabled{opacity:.6;cursor:wait}
.btn.small{padding:5px 10px;font-size:13px}
.dl{display:flex;align-items:center;gap:10px;padding:8px 0;border-top:1px solid var(--line)}.dl:first-of-type{border-top:0}.dl div{flex:1}.dl small{display:block;color:var(--muted);font-size:12px}
.opts{display:flex;flex-direction:column;gap:8px;font-size:13px;margin-bottom:12px}.opts input[type=text]{width:100%;font:inherit;font-size:12px;padding:5px 7px;border:1px solid var(--line);border-radius:6px}
details summary{cursor:pointer;color:var(--muted);font-size:13px}
.result{margin-top:12px;border-radius:10px;padding:10px 12px;font-size:14px;display:none}.result.ok{display:block;background:#e9f7ee;color:var(--ok)}.result.bad{display:block;background:#fdecee;color:var(--bad)}
.result.run{display:block;background:#f0f1f3;color:var(--muted)}.result pre{white-space:pre-wrap;font-size:12px;color:var(--ink);max-height:200px;overflow:auto;margin:8px 0 0}
.bar-p{height:6px;background:#e3e6ea;border-radius:9px;overflow:hidden;margin-top:8px}.bar-p i{display:block;height:100%;width:0;background:var(--acc);transition:width .5s linear}
.filters{display:flex;flex-wrap:wrap;gap:8px;align-items:center;position:sticky;top:62px;z-index:10;background:var(--bg);padding:10px 0}
.chip{border:1px solid var(--line);background:#fff;border-radius:99px;padding:6px 12px;font:inherit;font-size:13px;cursor:pointer}.chip.on{background:var(--ink);color:#fff;border-color:var(--ink)}
.filters input[type=search]{font:inherit;padding:7px 12px;border:1px solid var(--line);border-radius:99px;min-width:220px}
.filters select{font:inherit;font-size:13px;padding:6px 10px;border:1px solid var(--line);border-radius:99px;background:#fff}
.seg{display:inline-flex;border:1px solid var(--line);border-radius:99px;overflow:hidden;margin-left:auto}.seg button{border:0;background:#fff;padding:7px 14px;font:inherit;font-size:13px;cursor:pointer}.seg button.on{background:var(--ink);color:#fff}
.count{color:var(--muted);font-size:13px}
.week{margin-bottom:14px}.week h4{margin:0 0 6px;font-size:13px;color:var(--muted)}
.cal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px}
.day{background:#fff;border:1px solid var(--line);border-radius:10px;min-height:120px;padding:6px}.day.empty{background:transparent;border-style:dashed}.day.today{outline:2px solid var(--acc)}
.day .d{font-weight:700;font-size:12px;margin-bottom:4px;display:flex;justify-content:space-between}.day .d span{color:var(--muted);font-weight:400}
.thumbs{display:flex;flex-wrap:wrap;gap:4px}.thumbs .th{width:46px;cursor:pointer;position:relative}.thumbs img,.thumbs .ph{width:46px;height:69px;object-fit:cover;border-radius:5px;display:block;border:1px solid var(--line)}
.thumbs .th b{position:absolute;left:2px;bottom:2px;background:rgba(0,0,0,.65);color:#fff;font-size:10px;padding:0 3px;border-radius:3px}
.thumbs .th:hover img{outline:2px solid var(--acc)}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px}
.item{background:#fff;border:1px solid var(--line);border-radius:12px;overflow:hidden;cursor:pointer;display:flex;flex-direction:column;transition:transform .1s}.item:hover{transform:translateY(-2px);border-color:var(--acc)}
.item img,.item .ph{width:100%;aspect-ratio:2/3;object-fit:cover;background:#eee;display:block}
.item .b{padding:8px 10px;display:flex;flex-direction:column;gap:5px}.item .t{font-weight:600;font-size:13px}
.tag{display:inline-block;font-size:11px;padding:2px 8px;border-radius:99px;background:#f0f1f3;color:var(--muted);font-weight:600}.tag.live{background:#ffe8ea;color:var(--pin)}
.tag.REEL{background:#f3e8ff;color:#7a2fb5}.tag.POST{background:#e7f0ff;color:#1f5fbf}.tag.STORY{background:#fff1dc;color:#9a5b00}.tag.backlog{background:#eee;color:#666}
.when{font-size:12px;color:var(--muted)}
.ph{background:linear-gradient(135deg,#fbe3ef,#efe7ff);display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--ig);font-weight:700;font-size:12px;text-align:center}
.empty-box{background:#fff;border:1px dashed var(--line);border-radius:14px;padding:40px;text-align:center;color:var(--muted)}
#lb{position:fixed;inset:0;background:rgba(15,17,20,.82);display:none;z-index:50;align-items:center;justify-content:center;padding:20px}#lb.on{display:flex}
#lb .box{background:#fff;border-radius:16px;max-width:1000px;width:100%;max-height:92vh;display:flex;overflow:hidden}
#lb .media{background:#111;flex:0 0 auto;display:flex;align-items:center;justify-content:center}#lb .media img,#lb .media video{max-height:92vh;max-width:460px;display:block}
#lb .info{padding:20px 22px;overflow:auto;display:flex;flex-direction:column;gap:10px;flex:1}#lb .info h3{font-size:19px}
#lb .txt{white-space:pre-wrap;font-size:14px;background:#f6f7f9;border-radius:10px;padding:10px}
#lb .nav{position:fixed;top:50%;transform:translateY(-50%);background:#fff;border:0;width:44px;height:44px;border-radius:50%;font-size:22px;cursor:pointer}
#lb .prev{left:16px}#lb .next{right:16px}#lb .x{position:fixed;top:14px;right:16px;background:#fff;border:0;border-radius:99px;padding:8px 14px;font:inherit;font-weight:700;cursor:pointer}
#lb .row{display:flex;gap:8px;flex-wrap:wrap}
.kbd{font-size:12px;color:var(--muted)}
.toast{position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:var(--ink);color:#fff;padding:8px 16px;border-radius:99px;display:none;z-index:60}
</style>
</head>
<body>
<header>
  <div><h1>Publisher · Editorial Cuentos con Valores</h1><div class="sub"><?= h(date('l j F Y, H:i')) ?> Madrid time · only on this computer</div></div>
  <nav class="tabs">
    <button data-t="pinterest" class="on">Pinterest <span class="n"><?= count($pins) ?> pins</span></button>
    <button data-t="instagram">Instagram <span class="n"><?= count($ig) ?> posts</span></button>
  </nav>
</header>
<main>

<!-- ===================== PINTEREST ===================== -->
<section class="tab on" id="pinterest">
  <p class="intro">Every pin the editorial will publish on Pinterest, with its picture, text, board and date. Click any pin to see it large. When you're happy, download the files and upload them in Pinterest (Settings → Bulk create Pins).</p>

  <div class="stats">
    <div class="stat big"><b><?= $todayPins ?></b><span>go live today</span></div>
    <div class="stat"><b><?= count($pins) ?></b><span>pins in total</span></div>
    <div class="stat"><b><?= count(array_filter($pins, fn($p) => $p['batch'] === 'scheduled')) ?></b><span>scheduled, next 4 weeks</span></div>
    <div class="stat"><b><?= count(array_filter($pins, fn($p) => $p['batch'] === 'enero')) ?></b><span>January batch</span></div>
    <div class="stat"><b><?= count($boards) ?></b><span>boards</span></div>
    <div class="stat"><b><?= $genAt ? h(date('j M, H:i', $genAt)) : 'never' ?></b><span>pins last made</span></div>
  </div>

  <h2>What to do</h2>
  <div class="steps">
    <div class="card step">
      <h3><span class="num">1</span>Make the pins</h3>
      <p>Builds every pin picture and the upload files from the book catalogue. Takes about 10–30 seconds and replaces the current pins.</p>
      <form id="gen">
        <div class="opts">
          <label>First scheduled day <input type="date" name="start" value="<?= h($firstDay ?: date('Y-m-d', strtotime('+1 day'))) ?>"></label>
          <label><input type="checkbox" name="january" value="1" checked> Also make the January batch</label>
          <details><summary>Advanced: where the pictures are hosted</summary><input type="text" name="media_base" value="<?= h(DEFAULT_MEDIA_BASE) ?>"></details>
        </div>
        <button class="btn primary" type="submit">▶ Make pins</button>
      </form>
      <div class="result" id="genres"></div>
    </div>
    <div class="card step">
      <h3><span class="num">2</span>Check them</h3>
      <p>Checks the files against Pinterest's rules (titles, text length, dates). The full check also opens every picture and shop link.</p>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button class="btn primary" id="chk">✓ Quick check</button>
        <button class="btn" id="chkurls">Full check (about 1 min)</button>
      </div>
      <div class="result" id="chkres"></div>
    </div>
    <div class="card step">
      <h3><span class="num">3</span>Download and upload to Pinterest</h3>
      <p>Don't open and save these files in Excel: it breaks the accents.</p>
      <?php foreach ($files as $k => $f): ?>
      <div class="dl"><div><b><?= h($f['label']) ?></b> <span class="tag"><?= $f['rows'] ?> pins</span><small><?= h($f['why']) ?></small></div>
        <?php if ($f['rows']): ?><a class="btn small" href="?action=csv&amp;f=<?= h($k) ?>">⬇ <?= h($f['file']) ?></a><?php else: ?><span class="when">not made yet</span><?php endif; ?></div>
      <?php endforeach; ?>
    </div>
  </div>

<?php if (!$pins): ?>
  <h2>Pins</h2><div class="empty-box">No pins yet. Press <b>Make pins</b> above.</div>
<?php else: ?>
  <h2>All pins</h2>
  <div class="filters" id="pf">
    <input type="search" id="pq" placeholder="Search a book or word…">
    <button class="chip on" data-w="all">All dates</button><button class="chip" data-w="today">Today</button><button class="chip" data-w="week">Next 7 days</button><button class="chip" data-w="enero">January</button>
    <select id="pb"><option value="">All boards</option><?php foreach ($boards as $b) echo '<option>' . h($b) . '</option>'; ?></select>
    <span class="count" id="pc"></span>
    <div class="seg"><button data-v="cal" class="on">Calendar</button><button data-v="grid">Grid</button></div>
  </div>
  <div id="pview"></div>
<?php endif; ?>
</section>

<!-- ===================== INSTAGRAM ===================== -->
<section class="tab" id="instagram">
<?php if (!$ig): ?>
  <div class="empty-box">
    <h3>Instagram plan not here yet</h3>
    This tab reads <code><?= h($IGOUT) ?>\schedule.json</code>, written by the Instagram publisher.<br>Reload this page after it runs.
  </div>
<?php else: ?>
  <p class="intro">The Instagram plan: reels, posts and stories with their caption and date. Click any one to see it large (reels play). Pink boxes are pictures or videos the Instagram publisher hasn't made yet.</p>
  <div class="stats">
    <div class="stat big"><b><?= $todayIg ?></b><span>go live today</span></div>
    <?php foreach (['REEL' => 'reels', 'POST' => 'posts', 'STORY' => 'stories'] as $k => $lbl): ?>
    <div class="stat"><b><?= count(array_filter($ig, fn($r) => $r['type'] === $k)) ?></b><span><?= $lbl ?></span></div><?php endforeach; ?>
    <div class="stat"><b><?= count(array_filter($ig, fn($r) => $r['state'] === 'backlog')) ?></b><span>in reserve (no date)</span></div>
    <div class="stat"><b><?= count(array_filter($ig, fn($r) => $r['img'] || $r['video'])) ?>/<?= count($ig) ?></b><span>media ready</span></div>
  </div>
  <h2>All posts</h2>
  <div class="filters" id="if">
    <input type="search" id="iq" placeholder="Search a book or word…">
    <button class="chip on" data-k="">All</button><button class="chip" data-k="REEL">Reels</button><button class="chip" data-k="POST">Posts</button><button class="chip" data-k="STORY">Stories</button>
    <select id="iw"><option value="">All dates</option><option value="today">Today</option><option value="week">Next 7 days</option><option value="backlog">Reserve (no date)</option></select>
    <span class="count" id="ic"></span>
    <div class="seg"><button data-v="cal" class="on">Calendar</button><button data-v="grid">Grid</button></div>
  </div>
  <div id="iview"></div>
<?php endif; ?>
</section>
</main>

<div id="lb"><button class="x">✕ Close</button><button class="nav prev">‹</button><button class="nav next">›</button><div class="box"><div class="media" id="lbm"></div><div class="info" id="lbi"></div></div></div>
<div class="toast" id="toast"></div>

<script>
const PINS = <?= json_encode($pins, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
const IG = <?= json_encode($ig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
const TODAY = '<?= $today ?>';
const $ = s => document.querySelector(s), $$ = s => [...document.querySelectorAll(s)];
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const fmtDay = d => new Date(d + 'T12:00').toLocaleDateString('en-GB', {weekday: 'short', day: 'numeric', month: 'short'});
const fmtWhen = w => w ? fmtDay(w.slice(0, 10)) + ' · ' + w.slice(11, 16) : '';
const addDays = (d, n) => { const x = new Date(d + 'T12:00'); x.setDate(x.getDate() + n); return x.toISOString().slice(0, 10); };
const in7 = w => !!w && w.slice(0, 10) >= TODAY && w.slice(0, 10) < addDays(TODAY, 7);

// ---------- tabs ----------
function tab(t) {
  $$('.tabs button').forEach(b => b.classList.toggle('on', b.dataset.t === t));
  $$('.tab').forEach(s => s.classList.toggle('on', s.id === t));
  document.body.classList.toggle('ig', t === 'instagram');
  history.replaceState(null, '', '#' + t);
}
$$('.tabs button').forEach(b => b.onclick = () => tab(b.dataset.t));
if (location.hash === '#instagram') tab('instagram');

// ---------- shared calendar / grid ----------
// list: [[item, index]]; thumb(item, index) -> html
function calendar(list, thumb, undatedLabel) {
  let html = '';
  const undated = list.filter(([x]) => !x.when), dated = list.filter(([x]) => x.when);
  if (undated.length) html += `<div class="week"><h4>${undatedLabel} (${undated.length})</h4><div class="card thumbs">${undated.map(([x, i]) => thumb(x, i)).join('')}</div></div>`;
  if (!dated.length) return html;
  const days = dated.map(([x]) => x.when.slice(0, 10)).sort();
  let d = days[0]; d = addDays(d, -((new Date(d + 'T12:00').getDay() + 6) % 7));
  const last = days[days.length - 1], by = {};
  dated.forEach(([x, i]) => (by[x.when.slice(0, 10)] ??= []).push([x, i]));
  while (d <= last) {
    const monday = d; let cells = '', n = 0;
    for (let k = 0; k < 7; k++, d = addDays(d, 1)) {
      const items = (by[d] || []).sort((a, b) => a[0].when.localeCompare(b[0].when)); n += items.length;
      cells += `<div class="day ${items.length ? '' : 'empty'} ${d === TODAY ? 'today' : ''}"><div class="d">${fmtDay(d)}${items.length ? `<span>${items.length}</span>` : ''}</div><div class="thumbs">${items.map(([x, i]) => thumb(x, i)).join('')}</div></div>`;
    }
    if (n) html += `<div class="week"><h4>Week of ${fmtDay(monday)}</h4><div class="cal">${cells}</div></div>`;
  }
  return html;
}
function setupList(o) {
  const st = {w: 'all', k: '', b: '', view: 'cal'};
  const draw = () => {
    const q = $(o.q).value.toLowerCase().trim();
    const list = o.data.map((x, i) => [x, i]).filter(([x]) => o.match(x, st, q));
    $(o.count).textContent = 'Showing ' + list.length + ' of ' + o.data.length;
    o.state.order = list.map(([, i]) => i);
    if (!list.length) { $(o.view).innerHTML = '<div class="empty-box">Nothing matches these filters.</div>'; return; }
    $(o.view).innerHTML = st.view === 'grid'
      ? '<div class="grid">' + list.map(([x, i]) => o.card(x, i)).join('') + '</div>'
      : calendar(list, o.thumb, o.undatedLabel);
  };
  $(o.q).oninput = draw;
  $$(o.root + ' .chip').forEach(c => c.onclick = () => { $$(o.root + ' .chip').forEach(x => x.classList.toggle('on', x === c)); if ('w' in c.dataset) st.w = c.dataset.w; if ('k' in c.dataset) st.k = c.dataset.k; draw(); });
  $$(o.root + ' .seg button').forEach(b => b.onclick = () => { $$(o.root + ' .seg button').forEach(x => x.classList.toggle('on', x === b)); st.view = b.dataset.v; draw(); });
  (o.selects || []).forEach(([sel, key]) => $(sel).onchange = e => { st[key] = e.target.value; draw(); });
  $(o.view).onclick = e => { const el = e.target.closest('[data-i]'); if (el) openLb(o.state, +el.dataset.i); };
  draw();
}

// ---------- Pinterest ----------
const pinState = {kind: 'pin', order: []};
if (PINS.length) setupList({
  root: '#pf', q: '#pq', count: '#pc', view: '#pview', data: PINS, state: pinState, undatedLabel: 'Go live on upload (launch pins)',
  selects: [['#pb', 'b']],
  match: (p, st, q) => (!q || (p.title + ' ' + p.board + ' ' + p.keys).toLowerCase().includes(q)) && (!st.b || p.boardTop === st.b)
    && (st.w === 'all' || (st.w === 'today' && (!p.when || p.when.slice(0, 10) === TODAY)) || (st.w === 'week' && (!p.when || in7(p.when))) || (st.w === 'enero' && p.batch === 'enero')),
  thumb: (p, i) => `<div class="th" data-i="${i}" title="${esc((p.when ? p.when.slice(11) + ' · ' : '') + p.title)}"><img loading="lazy" src="${esc(p.img)}" alt="">${p.when ? `<b>${p.when.slice(11)}</b>` : ''}</div>`,
  card: (p, i) => `<div class="item" data-i="${i}"><img loading="lazy" src="${esc(p.img)}" alt=""><div class="b"><div class="t">${esc(p.title)}</div><div><span class="tag">${esc(p.boardTop)}</span></div><div class="when">${p.when ? fmtWhen(p.when) : '<span class="tag live">Goes live on upload</span>'}</div></div></div>`,
});

// ---------- Instagram ----------
const igState = {kind: 'ig', order: []};
const igMedia = (p, mini) => p.img ? `<img loading="lazy" src="${esc(p.img)}" alt="">` : `<div class="ph">${esc(p.type)}${mini ? '' : '<br><small>not made yet</small>'}</div>`;
const igWhen = p => p.state === 'today' ? 'Today' : p.state === 'backlog' ? 'Reserve' : fmtWhen(p.when);
if (IG.length) setupList({
  root: '#if', q: '#iq', count: '#ic', view: '#iview', data: IG, state: igState, undatedLabel: 'Today and reserve (no date)',
  selects: [['#iw', 'w']],
  match: (p, st, q) => (!q || (p.book + ' ' + p.caption).toLowerCase().includes(q)) && (!st.k || p.type === st.k)
    && (!st.w || st.w === 'all' || (st.w === 'today' && (p.state === 'today' || (p.when || '').slice(0, 10) === TODAY)) || (st.w === 'week' && (p.state === 'today' || in7(p.when))) || (st.w === 'backlog' && p.state === 'backlog')),
  thumb: (p, i) => `<div class="th" data-i="${i}" title="${esc(p.type + ' · ' + p.book)}">${igMedia(p, true)}<b>${esc((p.type || '?')[0])}${p.when ? ' ' + p.when.slice(11) : ''}</b></div>`,
  card: (p, i) => `<div class="item" data-i="${i}">${igMedia(p)}<div class="b"><div><span class="tag ${esc(p.type)}">${esc(p.type)}</span> <span class="tag ${p.state}">${igWhen(p)}</span></div><div class="t">${esc(p.book)}</div><div class="when">${esc(p.caption.slice(0, 120))}${p.caption.length > 120 ? '…' : ''}</div></div></div>`,
});

// ---------- big preview ----------
let cur = null;
function openLb(state, i) { cur = {state, i}; renderLb(); $('#lb').classList.add('on'); }
function renderLb() {
  const {state, i} = cur;
  if (state.kind === 'pin') {
    const p = PINS[i];
    $('#lbm').innerHTML = `<img src="${esc(p.img)}" alt="">`;
    $('#lbi').innerHTML = `<div class="row"><span class="tag">${esc(p.board)}</span>${p.when ? `<span class="tag">${fmtWhen(p.when)}</span>` : '<span class="tag live">Goes live on upload</span>'}</div>
      <h3>${esc(p.title)}</h3><div class="txt">${esc(p.desc)}</div><div class="when"><b>Search words:</b> ${esc(p.keys)}</div>
      <div class="row"><a class="btn small" href="${esc(p.link)}" target="_blank" rel="noopener">Open shop page ↗</a><button class="btn small" data-copy="title">Copy title</button><button class="btn small" data-copy="desc">Copy description</button></div>
      <div class="kbd">← → next / previous · Esc closes</div>`;
  } else {
    const p = IG[i];
    $('#lbm').innerHTML = p.video ? `<video src="${esc(p.video)}" ${p.img ? `poster="${esc(p.img)}"` : ''} controls autoplay muted playsinline></video>` : p.img ? `<img src="${esc(p.img)}" alt="">` : `<div class="ph" style="width:300px;height:450px">${esc(p.type)}<br><small>not made yet</small></div>`;
    $('#lbi').innerHTML = `<div class="row"><span class="tag ${esc(p.type)}">${esc(p.type)}</span><span class="tag">${p.state === 'backlog' ? 'Reserve (no date)' : igWhen(p)}</span></div>
      <h3>${esc(p.book)}</h3>${p.caption ? `<div class="txt">${esc(p.caption)}</div>` : '<div class="when">Stories have no caption.</div>'}
      <div class="row">${p.link ? `<a class="btn small" href="${esc(p.link)}" target="_blank" rel="noopener">Open link ↗</a>` : ''}${p.caption ? '<button class="btn small" data-copy="caption">Copy caption</button>' : ''}</div>
      <div class="kbd">← → next / previous · Esc closes</div>`;
  }
}
function stepLb(d) { const o = cur.state.order, k = o.indexOf(cur.i); if (k < 0) return; cur.i = o[(k + d + o.length) % o.length]; renderLb(); }
function closeLb() { $('#lb').classList.remove('on'); $('#lbm').innerHTML = ''; cur = null; }
$('#lb .x').onclick = closeLb; $('#lb .prev').onclick = () => stepLb(-1); $('#lb .next').onclick = () => stepLb(1);
$('#lb').onclick = e => { if (e.target.id === 'lb') closeLb(); };
$('#lbi').addEventListener('click', e => {
  const k = e.target.dataset.copy; if (!k) return;
  const item = cur.state.kind === 'pin' ? PINS[cur.i] : IG[cur.i];
  navigator.clipboard.writeText(item[k]).then(() => toast('Copied'));
});
document.addEventListener('keydown', e => { if (!cur) return; if (e.key === 'Escape') closeLb(); if (e.key === 'ArrowRight') stepLb(1); if (e.key === 'ArrowLeft') stepLb(-1); });
function toast(t) { const el = $('#toast'); el.textContent = t; el.style.display = 'block'; setTimeout(() => el.style.display = 'none', 1500); }

// ---------- buttons that run the python tools ----------
async function run(action, body, box, btn, label, secs) {
  btn.disabled = true; const old = btn.textContent; btn.textContent = label;
  box.className = 'result run'; box.innerHTML = 'Working… <div class="bar-p"><i></i></div>';
  const bar = box.querySelector('i'); let t = 0; const tick = setInterval(() => { t++; bar.style.width = Math.min(95, t / secs * 100) + '%'; }, 1000);
  try { const r = await fetch('?action=' + action, {method: 'POST', body}); return await r.json(); }
  catch (err) { return {ok: false, log: String(err), hint: 'The page could not reach Laragon. Is it running?'}; }
  finally { clearInterval(tick); btn.disabled = false; btn.textContent = old; }
}
function show(box, ok, msg, j) {
  box.className = 'result ' + (ok ? 'ok' : 'bad');
  box.innerHTML = esc(msg) + (j.problems && j.problems.length ? '<ul style="margin:6px 0">' + j.problems.map(p => '<li>' + esc(p) + '</li>').join('') + '</ul>' : '') + (j.hint ? '<b>' + esc(j.hint) + '</b>' : '') + (j.log ? `<details><summary>Details</summary><pre>${esc(j.log)}</pre></details>` : '');
}
$('#gen').onsubmit = async e => {
  e.preventDefault();
  if (!confirm('Make all pins again? This replaces the current pictures and upload files.')) return;
  const box = $('#genres'), j = await run('generate', new FormData(e.target), box, e.target.querySelector('button'), 'Making pins…', 30);
  show(box, j.ok, j.ok ? '✔ Pins made. Reloading the page…' : '✖ The pins could not be made.', j);
  if (j.ok) setTimeout(() => location.reload(), 1500);
};
const check = async (urls, btn) => {
  const fd = new FormData(); if (urls) fd.append('urls', '1');
  const box = $('#chkres'), j = await run('check', fd, box, btn, 'Checking…', urls ? 60 : 3);
  show(box, j.ok, j.ok ? '✔ Ready for Pinterest bulk upload.' : '✖ Not ready yet. Problems found:', j);
};
$('#chk').onclick = e => check(false, e.target); $('#chkurls').onclick = e => check(true, e.target);
</script>
</body>
</html>
