<?php
/*
 * Publisher dashboard for Editorial Cuentos con Valores.
 * Open: http://localhost/pinterest/publisher-dashboard/  (Laragon, no login, answers this computer only)
 * Pinterest tab reads pinterest-publisher/output, Instagram tab reads instagram-publisher/output/schedule.json.
 */
declare(strict_types=1);
date_default_timezone_set('Europe/Madrid');

define('LASTCHECK', sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cuentos-publisher-lastcheck.json');
define('LASTCHECK_IG', sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cuentos-publisher-lastcheck-ig.json');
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
// ---------- activity log: who did what on this page (each person types their name once per browser) ----------
define('ACTDIR', __DIR__ . DIRECTORY_SEPARATOR . 'data');
define('ACTLOG', ACTDIR . DIRECTORY_SEPARATOR . 'activity.jsonl');
function who(): string {
    $n = trim((string)preg_replace('/[\x00-\x1f<>]/u', '', rawurldecode((string)($_COOKIE['pubname'] ?? ''))));
    return $n !== '' ? mb_substr($n, 0, 40) : '(no name)';
}
function act(string $what, ?bool $ok = null): void {
    $what = str_replace('to start from ', 'to start on ', $what);
    if (!is_dir(ACTDIR)) @mkdir(ACTDIR, 0777, true);
    @file_put_contents(ACTLOG, json_encode(['at' => time(), 'who' => who(), 'what' => $what, 'ok' => $ok], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
}
function read_act(int $max = 1000): array {
    if (!is_file(ACTLOG)) return [];
    $lines = array_slice(file(ACTLOG, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [], -$max);
    return array_reverse(array_values(array_filter(array_map(fn($l) => json_decode($l, true), $lines), 'is_array')));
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
// Apache doesn't see cmder's PATH, so look for Laragon's own python first.
function pythons(string $root): array {
    $laragon = glob('C:/laragon/bin/python/python-*/python.exe') ?: [];
    rsort($laragon, SORT_NATURAL);
    $venvs = array_filter([$root . '/.venv/Scripts/python.exe', dirname($root) . '/cuentoconvalores/.venv/Scripts/python.exe'], 'is_file');
    return array_values(array_unique(array_merge($laragon, $venvs, ['python', 'python3', 'py'])));
}
function run_python(string $root, array $args): array {
    $pythons = pythons($root);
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
    header('Content-Type: ' . (str_ends_with($f, '.json') ? 'application/json' : 'text/csv') . '; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . (str_ends_with($f, '.json') ? 'reels-metricool.json' : basename($f)) . '"');
    act('Downloaded ' . basename($f));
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
        $res = run_python($ROOT, $args);
        $links = preg_match('/(\d+) links opened/', $res['log'], $m) ? (int)$m[1] : 0;
        @file_put_contents(LASTCHECK, json_encode(['ok' => $res['ok'], 'at' => time(), 'full' => !empty($_POST['urls']), 'links' => $links, 'problems' => $res['problems']]));
        act('Pinterest ' . (!empty($_POST['urls']) ? 'full' : 'quick') . ' check', $res['ok']);
        echo json_encode($res); exit;
    }
    $media = trim($_POST['media_base'] ?? DEFAULT_MEDIA_BASE);
    if (!preg_match('~^https://[^\s"\']+$~', $media)) { echo json_encode(['ok' => false, 'log' => '', 'hint' => 'The picture address must start with https://']); exit; }
    $start = trim($_POST['start'] ?? '');
    if ($start !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) { echo json_encode(['ok' => false, 'log' => '', 'hint' => 'Pick a start date']); exit; }
    $args = [$PIN . DIRECTORY_SEPARATOR . 'generate.py', '--media-base', $media];
    if ($start !== '') { $args[] = '--start'; $args[] = $start; }
    if (!empty($_POST['january'])) $args[] = '--january';
    $res = run_python($ROOT, $args);
    act((!empty($_POST['roll']) ? 'Moved the pins to start' : 'Made the pins') . ($start !== '' ? ' from ' . date('j M', strtotime($start)) : '') . (!empty($_POST['january']) ? ', with the January batch' : ''), $res['ok']);
    echo json_encode($res); exit;
}

// ---------- Reels factory (reels-factory/: examples -> harness -> templates -> factory) ----------
$RF = $HERE . DIRECTORY_SEPARATOR . 'reels-factory';
$RFOUT = $RF . DIRECTORY_SEPARATOR . 'output';
$reels = read_csv($RFOUT . DIRECTORY_SEPARATOR . 'reels.csv');
$rfPostedFile = $RFOUT . DIRECTORY_SEPARATOR . 'posted.json';   // ✔ Posted marks: who and when; factory.py keeps these dates
$rfPosted = is_file($rfPostedFile) ? (json_decode((string)file_get_contents($rfPostedFile), true) ?: []) : [];
$rfWeb0 = web_path($RFOUT);
$rfTemplates = glob($RF . '/templates/*.json') ?: [];
$rfExamples = glob($RF . '/examples/*/*.json') ?: [];
if ($action === 'reelscsv' || $action === 'reelslines' || $action === 'reelsmc' || $action === 'reelslists') {
    local_only();
    $f = ['reelscsv' => $RFOUT . DIRECTORY_SEPARATOR . 'reels.csv', 'reelsmc' => $RFOUT . DIRECTORY_SEPARATOR . 'metricool.json', 'reelslines' => $RF . DIRECTORY_SEPARATOR . 'book_lines.csv', 'reelslists' => $RFOUT . DIRECTORY_SEPARATOR . 'lists.csv'][$action];
    if (!is_file($f)) { http_response_code(404); exit('Not made yet. Press "Make the reels" first.'); }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . basename($f) . '"');
    act('Downloaded ' . basename($f));
    readfile($f); exit;
}
$rfLinesFile = $RF . DIRECTORY_SEPARATOR . 'book_lines.csv';
$rfLines = read_csv($rfLinesFile);
if ($action === 'reelssave' && $_SERVER['REQUEST_METHOD'] === 'POST') {   // the words on screen for one book, signed with the name
    local_only();
    header('Content-Type: application/json; charset=utf-8');
    $book = (string)($_POST['book'] ?? '');
    $k = array_search($book, array_column($rfLines, 'book'), true);
    if ($k === false) { echo json_encode(['ok' => false, 'log' => '', 'hint' => 'Pick a book from the list']); exit; }
    $clean = fn($v) => trim((string)preg_replace('/\s+/u', ' ', (string)$v));
    $new = ['pitch' => $clean($_POST['pitch'] ?? ''), 'story' => $clean($_POST['story'] ?? ''), 'format' => $clean($_POST['format'] ?? ''), 'when' => $clean($_POST['when'] ?? '')];
    foreach ($new as $f => $v) if ($v === '') { echo json_encode(['ok' => false, 'log' => '', 'hint' => "The \"$f\" line is empty"]); exit; }
    if (mb_strlen($new['pitch']) > 150) { echo json_encode(['ok' => false, 'log' => '', 'hint' => 'The pitch is ' . mb_strlen($new['pitch']) . ' characters: keep it to 150 (one line, like pequenolector)']); exit; }
    if (who() === '(no name)') { echo json_encode(['ok' => false, 'log' => '', 'hint' => 'Type your name at the top first: it goes in "checked"']); exit; }
    $rfLines[$k] = array_merge($rfLines[$k], $new, ['checked' => who()]);
    $fh = fopen($rfLinesFile . '.tmp', 'w'); fwrite($fh, "\xEF\xBB\xBF");
    fputcsv($fh, array_keys($rfLines[0]), ',', '"', '');
    foreach ($rfLines as $r) fputcsv($fh, array_values($r), ',', '"', '');
    fclose($fh);
    if (!@rename($rfLinesFile . '.tmp', $rfLinesFile)) { @copy($rfLinesFile . '.tmp', $rfLinesFile); @unlink($rfLinesFile . '.tmp'); }
    // remake this book's pictures so the change shows straight away (videos: the cmder line)
    $res = run_python($HERE, [$RF . DIRECTORY_SEPARATOR . 'factory.py', '--stills', '--book-row', (string)($k + 1)]);
    act('Edited the reel words: ' . $book, $res['ok']);
    echo json_encode($res); exit;
}
if ($action === 'reelposted' && $_SERVER['REQUEST_METHOD'] === 'POST') {   // tick a reel off once it is on Instagram (or untick it)
    local_only();
    header('Content-Type: application/json; charset=utf-8');
    $id = (string)($_POST['id'] ?? '');
    $row = array_values(array_filter($reels, fn($r) => $r['id'] === $id))[0] ?? null;
    if (!$row) { echo json_encode(['ok' => false, 'hint' => 'That reel is not in reels.csv any more: reload the page']); exit; }
    if (who() === '(no name)') { echo json_encode(['ok' => false, 'hint' => 'Type your name at the top first']); exit; }
    $on = !isset($rfPosted[$id]);
    if ($on) $rfPosted[$id] = ['who' => who(), 'at' => date('Y-m-d H:i')]; else unset($rfPosted[$id]);
    if (!is_dir($RFOUT)) @mkdir($RFOUT, 0777, true);
    $okw = @file_put_contents($rfPostedFile, json_encode($rfPosted, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
    act(($on ? 'Marked as posted: ' : 'Unmarked as posted: ') . $row['title'] . ' (' . $row['template'] . ')', $okw);
    echo json_encode(['ok' => $okw, 'on' => $on, 'who' => who(), 'hint' => $okw ? '' : 'Could not save reels-factory/output/posted.json']); exit;
}
if ($action === 'reelsmove' && $_SERVER['REQUEST_METHOD'] === 'POST') {   // same reels, new dates from tomorrow (nothing is drawn)
    local_only();
    header('Content-Type: application/json; charset=utf-8');
    $start = date('Y-m-d', strtotime('+1 day'));
    $res = run_python($HERE, [$RF . DIRECTORY_SEPARATOR . 'factory.py', '--redate', '--start', $start]);
    act('Moved the factory reels to start from ' . date('j M', strtotime($start)), $res['ok']);
    echo json_encode($res); exit;
}
// the videos take about 7 minutes: run in the background like the Instagram posts, the page polls rf_vstatus
$RFJOB = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cuentos-reels-job';
if ($action === 'rf_vstatus') { local_only(); header('Content-Type: application/json; charset=utf-8'); echo json_encode(ig_job($RFJOB)); exit; }
if ($action === 'rf_vmake' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    local_only();
    header('Content-Type: application/json; charset=utf-8');
    if (!is_file($RF . '/factory.py')) { echo json_encode(['ok' => false, 'hint' => 'reels-factory is missing in ' . $HERE]); exit; }
    if (ig_job($RFJOB)['running']) { echo json_encode(['ok' => false, 'hint' => 'The reel videos are already being made. Wait for it to finish.']); exit; }
    $py = null; $tried = '';
    foreach (pythons($HERE) as $cand) {
        $out = []; $rc = 1;
        @exec(escapeshellarg($cand) . ' -c ' . escapeshellarg('import PIL, imageio_ffmpeg') . ' 2>&1', $out, $rc);
        if ($rc === 0) { $py = $cand; break; }
        $tried .= "$cand: " . implode(' ', array_slice($out, -1)) . "\n";
    }
    if (!$py) { echo json_encode(['ok' => false, 'log' => $tried, 'hint' => 'Python needs the video tools. In cmder run: python -m pip install pillow imageio-ffmpeg']); exit; }
    $args = [$RF . DIRECTORY_SEPARATOR . 'factory.py'];
    $t = $_POST['template'] ?? '';
    if (in_array($t, ['ficha', 'resena', 'lista'], true)) { $args[] = '--template'; $args[] = $t; }
    foreach (['log', 'done'] as $x) @unlink("$RFJOB.$x");
    file_put_contents("$RFJOB.lock", (string)time());
    putenv('PYTHONIOENCODING=utf-8');
    $cmd = escapeshellarg($py) . ' -u ' . implode(' ', array_map('escapeshellarg', $args)) . ' > ' . escapeshellarg("$RFJOB.log") . ' 2>&1';
    if (PHP_OS_FAMILY === 'Windows') {
        $inner = 'cd /d ' . escapeshellarg($HERE) . ' && ' . $cmd . ' && (echo 0) > ' . escapeshellarg("$RFJOB.done") . ' || (echo 1) > ' . escapeshellarg("$RFJOB.done");
        pclose(popen('start "" /B cmd /S /C "' . $inner . '"', 'r'));
    } else {
        exec('cd ' . escapeshellarg($HERE) . ' && (' . $cmd . ' && echo 0 > ' . escapeshellarg("$RFJOB.done") . ' || echo 1 > ' . escapeshellarg("$RFJOB.done") . ') > /dev/null 2>&1 &');
    }
    act('Started the reel videos' . ($t !== '' ? ': ' . $t : ''));
    echo json_encode(['ok' => true]); exit;
}
if ($action === 'reelsmake' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    local_only();
    header('Content-Type: application/json; charset=utf-8');
    @set_time_limit(300);
    if (!is_file($RF . '/harness.py')) { echo json_encode(['ok' => false, 'log' => 'reels-factory is missing in ' . $HERE, 'hint' => 'Copy the reels-factory folder into the repo']); exit; }
    $res = run_python($HERE, [$RF . DIRECTORY_SEPARATOR . 'harness.py']);
    if ($res['ok']) {
        $args = [$RF . DIRECTORY_SEPARATOR . 'factory.py', '--stills'];
        $t = $_POST['template'] ?? '';
        if (in_array($t, ['ficha', 'resena', 'lista'], true)) { $args[] = '--template'; $args[] = $t; }
        $res2 = run_python($HERE, $args);
        $res2['log'] = $res['log'] . "\n" . $res2['log'];
        $res = $res2;
    }
    act('Made the reels (pictures)' . (!empty($_POST['template']) ? ': ' . $_POST['template'] : ''), $res['ok']);
    echo json_encode($res); exit;
}

// ---------- Instagram actions: make (in the background, it can take 5 minutes), status, check ----------
$IGJOB = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cuentos-ig-job';
$IGROOT = dirname($IGDIR);
function ig_job(string $job): array {
    $running = is_file("$job.lock") && !is_file("$job.done") && time() - filemtime("$job.lock") < 1800;
    $log = is_file("$job.log") ? (string)file_get_contents("$job.log") : '';
    $code = is_file("$job.done") ? (int)trim((string)file_get_contents("$job.done")) : null;
    $prog = preg_match_all('~\[(\d+)/(\d+)\]~', $log, $m) ? [(int)end($m[1]), (int)end($m[2])] : null;
    return ['running' => $running, 'done' => $code !== null, 'ok' => $code === 0, 'code' => $code, 'progress' => $prog,
            'started' => is_file("$job.lock") ? filemtime("$job.lock") : 0, 'log' => mb_substr($log, -3000)];
}
if ($action === 'ig_status') { local_only(); header('Content-Type: application/json; charset=utf-8'); echo json_encode(ig_job($IGJOB)); exit; }
if ($action === 'ig_make' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    local_only();
    header('Content-Type: application/json; charset=utf-8');
    $script = $IGDIR . DIRECTORY_SEPARATOR . 'generate.py';
    if (!is_file($script)) { echo json_encode(['ok' => false, 'hint' => 'The Instagram publisher (generate.py) is not on this computer: ' . $script]); exit; }
    if (ig_job($IGJOB)['running']) { echo json_encode(['ok' => false, 'hint' => 'The Instagram posts are already being made. Wait for it to finish.']); exit; }
    $video = empty($_POST['novideo']);
    $start = trim($_POST['start'] ?? '');
    if ($start !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) { echo json_encode(['ok' => false, 'hint' => 'Pick a start date']); exit; }
    $media = trim($_POST['media_base'] ?? '');
    if ($media !== '' && !preg_match('~^https://[^\s"\']+$~', $media)) { echo json_encode(['ok' => false, 'hint' => 'The media address must start with https://']); exit; }
    // pick a python that has what the publisher needs
    $need = $video ? 'import PIL, imageio_ffmpeg' : 'import PIL';
    $py = null; $tried = '';
    foreach (pythons($IGROOT) as $cand) {
        $out = []; $rc = 1;
        @exec(escapeshellarg($cand) . ' -c ' . escapeshellarg($need) . ' 2>&1', $out, $rc);
        if ($rc === 0) { $py = $cand; break; }
        $tried .= "$cand: " . implode(' ', array_slice($out, -1)) . "\n";
    }
    if (!$py) { echo json_encode(['ok' => false, 'log' => $tried, 'hint' => $video ? 'Python needs the video tools. In cmder run: pip install pillow imageio-ffmpeg  (or tick "Keep the reels already made" to skip videos).' : 'Python needs the image library. In cmder run: pip install pillow']); exit; }
    $args = [$script];
    if ($start !== '') { $args[] = '--start'; $args[] = $start; }
    if ($media !== '') { $args[] = '--media-base'; $args[] = $media; }
    if (!$video) $args[] = '--no-video';
    foreach (['log', 'done'] as $x) @unlink("$IGJOB.$x");
    file_put_contents("$IGJOB.lock", (string)time());
    putenv('PYTHONIOENCODING=utf-8');
    $cmd = escapeshellarg($py) . ' -u ' . implode(' ', array_map('escapeshellarg', $args)) . ' > ' . escapeshellarg("$IGJOB.log") . ' 2>&1';
    if (PHP_OS_FAMILY === 'Windows') {
        $inner = 'cd /d ' . escapeshellarg($IGROOT) . ' && ' . $cmd . ' && (echo 0) > ' . escapeshellarg("$IGJOB.done") . ' || (echo 1) > ' . escapeshellarg("$IGJOB.done");
        pclose(popen('start "" /B cmd /S /C "' . $inner . '"', 'r'));
    } else {
        exec('cd ' . escapeshellarg($IGROOT) . ' && (' . $cmd . ' && echo 0 > ' . escapeshellarg("$IGJOB.done") . ' || echo 1 > ' . escapeshellarg("$IGJOB.done") . ') > /dev/null 2>&1 &');
    }
    act((!empty($_POST['roll']) ? 'Moved the Instagram plan to start' : 'Started making the Instagram posts') . ($start !== '' ? ' from ' . date('j M', strtotime($start)) : '') . ($video ? ', with videos' : ''));
    echo json_encode(['ok' => true, 'started' => true, 'video' => $video]); exit;
}
if ($action === 'ig_check' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    local_only();
    header('Content-Type: application/json; charset=utf-8');
    @set_time_limit(300);
    $f = "$IGOUT/schedule.json";
    if (!is_file($f)) { echo json_encode(['ok' => false, 'problems' => ['schedule.json is missing. Make the posts first.']]); exit; }
    $rows = json_decode((string)file_get_contents($f), true);
    if (!is_array($rows)) { echo json_encode(['ok' => false, 'problems' => ['schedule.json could not be read.']]); exit; }
    $probs = []; $seen = []; $now = time(); $urls = [];
    foreach ($rows as $n => $r) {
        $id = '#' . ($r['id'] ?? $n + 1) . ' ' . ($r['book'] ?? '');
        $type = strtoupper((string)($r['type'] ?? ''));
        $file = (string)($r['file'] ?? '');
        if (!in_array($type, ['REEL', 'POST', 'STORY'], true)) $probs[] = "$id: unknown type \"$type\"";
        if ($file === '' || !is_file("$IGOUT/$file")) $probs[] = "$id: media file missing ($file)";
        if ($type === 'REEL' && $file !== '' && !is_file("$IGOUT/" . preg_replace('/\.mp4$/i', '.jpg', $file))) $probs[] = "$id: reel cover picture missing";
        $cap = (string)($r['caption'] ?? '');
        if (mb_strlen($cap) > 2200) $probs[] = "$id: caption longer than 2,200 characters";
        if (preg_match_all('/#[\p{L}\p{N}_]+/u', $cap) > 5) $probs[] = "$id: more than 5 hashtags";
        if ($type !== 'STORY' && trim($cap) === '') $probs[] = "$id: no caption";
        $d = (string)($r['date'] ?? '');
        if ($d !== '' && strtolower($d) !== 'backlog') {
            $t = strtotime($d);
            if ($t === false) $probs[] = "$id: date \"$d\" can't be read";
            elseif ($t < $now) $probs[] = "$id: date " . date('j M H:i', $t) . ' is in the past';
            if (isset($seen["$type $d"])) $probs[] = "$id: same type and time as " . $seen["$type $d"];
            $seen["$type $d"] = $id;
        }
        if (!empty($_POST['urls'])) {
            foreach (['media_url', 'cover_url', 'link'] as $k) if (!empty($r[$k])) $urls[$r[$k]] = "$id ($k)";
        }
    }
    $opened = 0;
    if ($urls && function_exists('curl_multi_init')) {
        foreach (array_chunk(array_keys($urls), 16) as $chunk) {
            $mh = curl_multi_init(); $hs = [];
            foreach ($chunk as $u) {
                $c = curl_init($u);
                curl_setopt_array($c, [CURLOPT_NOBODY => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 20, CURLOPT_RETURNTRANSFER => true, CURLOPT_USERAGENT => 'publisher-dashboard-check']);
                curl_multi_add_handle($mh, $c); $hs[$u] = $c;
            }
            do { curl_multi_exec($mh, $act); curl_multi_select($mh, 1); } while ($act);
            foreach ($hs as $u => $c) {
                $code = curl_getinfo($c, CURLINFO_HTTP_CODE); $opened++;
                if ($code < 200 || $code >= 400) $probs[] = $urls[$u] . ': ' . ($code ? "HTTP $code" : 'no answer') . " for $u";
                curl_multi_remove_handle($mh, $c); curl_close($c);
            }
            curl_multi_close($mh);
        }
    } elseif ($urls) {
        $probs[] = 'Links were not opened: the PHP curl extension is off in Laragon.';
    }
    $total = count($probs);
    // group repeated problems so the list stays readable
    $short = array_slice($probs, 0, 10);
    if ($total > 10) $short[] = '… and ' . ($total - 10) . ' more';
    act('Instagram ' . (!empty($_POST['urls']) ? 'full' : 'quick') . ' check', $total === 0);
    @file_put_contents(LASTCHECK_IG, json_encode(['ok' => $total === 0, 'at' => time(), 'full' => !empty($_POST['urls']), 'links' => $opened, 'problems' => $short]));
    echo json_encode(['ok' => $total === 0, 'problems' => $short, 'rows' => count($rows), 'opened' => $opened,
        'hint' => $total && preg_grep('/HTTP 404|no answer/', $probs) ? 'Some media addresses don\'t open. The Instagram files are not online yet: they need to be uploaded to the address shown, or made again with the right address under "Advanced".' : '']);
    exit;
}

// ---------- export everything: one zip with the Pinterest files and the Instagram plan ----------
// Small zip writer (files stored, not compressed), so the export works even when PHP's zip extension is off.
class SimpleZip {
    private string $data = ''; private string $dir = ''; private int $n = 0;
    public function addFromString(string $name, string $body): void {
        $crc = crc32($body); $len = strlen($body); $off = strlen($this->data);
        $t = getdate(); $dtime = ($t['hours'] << 11) | ($t['minutes'] << 5) | intdiv($t['seconds'], 2);
        $ddate = (($t['year'] - 1980) << 9) | ($t['mon'] << 5) | $t['mday'];
        $this->data .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, $dtime, $ddate, $crc, $len, $len, strlen($name), 0) . $name . $body;
        $this->dir .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, $dtime, $ddate, $crc, $len, $len, strlen($name), 0, 0, 0, 0, 0, $off) . $name;
        $this->n++;
    }
    public function addFile(string $path, string $name): void { $this->addFromString($name, (string)file_get_contents($path)); }
    public function bytes(): string {
        return $this->data . $this->dir . pack('VvvvvVVv', 0x06054b50, 0, 0, $this->n, $this->n, strlen($this->dir), strlen($this->data), 0);
    }
}
if ($action === 'selftest' && $_SERVER['REQUEST_METHOD'] === 'POST') {   // selftest.py: checks everything, only reads
    local_only();
    header('Content-Type: application/json; charset=utf-8');
    @set_time_limit(300);
    $st = $HERE . DIRECTORY_SEPARATOR . 'selftest.py';
    if (!is_file($st)) { echo json_encode(['ok' => false, 'hint' => 'selftest.py is missing in ' . $HERE]); exit; }
    $args = [$st]; if (!empty($_POST['online'])) $args[] = '--online';
    $res = run_python($HERE, $args);
    $lines = array_values(array_filter(array_map('rtrim', explode("\n", str_replace("\r", '', $res['log']))), fn($l) => preg_match('/^(PASS|WARN|FAIL) |^\s+-> |passed, /', $l)));
    $sum = preg_match('/(\d+) passed, (\d+) to look at, (\d+) failed/', $res['log'], $m) ? [(int)$m[1], (int)$m[2], (int)$m[3]] : null;
    act('Self-test' . (!empty($_POST['online']) ? ' (online)' : '') . ($sum ? ": $sum[0] passed, $sum[1] to look at, $sum[2] failed" : ''), $sum ? $sum[2] === 0 : false);
    echo json_encode(['ok' => $sum !== null && $sum[2] === 0, 'lines' => $lines, 'sum' => $sum, 'log' => $sum ? '' : $res['log'], 'hint' => $sum ? '' : $res['hint']]); exit;
}
if ($action === 'activity_csv') {
    local_only();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="activity-log-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Date', 'Time', 'Who', 'What', 'Result'], ',', '"', '');
    foreach (read_act(100000) as $a) fputcsv($out, [date('Y-m-d', (int)$a['at']), date('H:i', (int)$a['at']), $a['who'], $a['what'], $a['ok'] === null ? '' : ($a['ok'] ? 'OK' : 'Problems')], ',', '"', '');
    exit;
}
if ($action === 'export') {
    local_only();
    $stamp = date('Y-m-d_Hi');
    $zip = new SimpleZip();
    $list = [];
    foreach ($CSVS as [$f, $label, $why]) if (is_file("$PINOUT/$f")) { $zip->addFile("$PINOUT/$f", "pinterest/$f"); $list[] = "pinterest/$f  ($label: $why)"; }
    foreach (['schedule.csv' => 'Instagram plan as a spreadsheet', 'metricool.json' => 'Instagram plan for Metricool', 'schedule.json' => 'Instagram plan as data'] as $f => $label)
        if (is_file("$IGOUT/$f")) { $zip->addFile("$IGOUT/$f", "instagram/$f"); $list[] = "instagram/$f  ($label)"; }
    foreach (['reels.csv' => 'factory reels: dates, captions and links (videos stay in reels-factory/output)', 'metricool.json' => 'dated factory reels for Metricool', 'lists.csv' => 'book lists calendar: date, list, books'] as $f => $label)
        if (is_file("$RFOUT/$f")) { $zip->addFile("$RFOUT/$f", "reels/$f"); $list[] = "reels/$f  ($label)"; }
    $zip->addFromString('README.txt', "Editorial Cuentos con Valores: export of $stamp (Madrid time)\r\n\r\n" . implode("\r\n", $list)
        . "\r\n\r\nPinterest: Settings > Import content > upload the .csv files (launch pins first, then the next 4 weeks).\r\n"
        . "Don't open and save the .csv files in Excel before uploading: it breaks the accents.\r\n");
    $out = $zip->bytes();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="cuentos-con-valores-export-' . $stamp . '.zip"');
    act('Exported everything (zip)');
    header('Content-Length: ' . strlen($out));
    echo $out; exit;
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
        'file' => $file, 'noImg' => $file === '' || !is_file($PINOUT . '/pins/' . $file), 'noLink' => trim($r['Link']) === '',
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
            'link' => (string)($r['link'] ?? ''), 'when' => $when, 'state' => $state, 'video' => $isVid ? $url($file) : '', 'file' => $file,
            'img' => $isVid ? $url(preg_replace('/\.(mp4|mov)$/i', '.jpg', $file)) : $url($file),
        ];
    }
}
$igMedia = '';
if (is_file("$IGOUT/schedule.json")) {
    $first = (json_decode((string)file_get_contents("$IGOUT/schedule.json"), true) ?: [[]])[0] ?? [];
    if (!empty($first['media_url']) && !empty($first['file']) && str_ends_with($first['media_url'], $first['file'])) $igMedia = substr($first['media_url'], 0, -strlen($first['file']) - 1);
}
$igMadeAt = is_file("$IGOUT/schedule.json") ? filemtime("$IGOUT/schedule.json") : 0;
$igHasTool = is_file("$IGDIR/generate.py");
$today = date('Y-m-d');
$last = is_file(LASTCHECK) ? json_decode((string)file_get_contents(LASTCHECK), true) : null;
$stale = $last && $genAt && $genAt > $last['at'];      // pins were made again after the last check
$lastIg = is_file(LASTCHECK_IG) ? json_decode((string)file_get_contents(LASTCHECK_IG), true) : null;
$staleIg = $lastIg && $igMadeAt && $igMadeAt > $lastIg['at'];
$nowM = date('Y-m-d\TH:i'); $tomorrow = date('Y-m-d', strtotime('+1 day'));
// ---------- books: what's planned for each one (★ books first), like "Influencers per book" in the Influencer monitor ----------
$bookRows = [];
$cfgBooks = is_file("$PIN/pins_config.json") ? (json_decode((string)file_get_contents("$PIN/pins_config.json"), true)['books'] ?? []) : [];
foreach ($cfgBooks as $bt => $bc) {
    $low = mb_strtolower($bt);
    $bp = array_values(array_filter($pins, fn($p) => str_contains(mb_strtolower($p['title']), $low)));
    $bi = array_values(array_filter($ig, fn($p) => mb_strtolower($p['book']) === $low));
    $next = function (array $list) use ($nowM) { $d = array_filter(array_map(fn($p) => $p['when'], $list), fn($w) => $w && $w >= $nowM); sort($d); return $d[0] ?? null; };
    $br = array_values(array_filter($reels, fn($r) => in_array($bt, explode(' | ', $r['books']), true)));
    $nextR = array_filter(array_map(fn($r) => str_replace(' ', 'T', $r['date'] ?? ''), $br), fn($w) => $w && $w >= $nowM); sort($nextR);
    $bookRows[] = ['title' => $bt, 'star' => $bc['star'] ?? null, 'pins' => count($bp), 'launch' => count(array_filter($bp, fn($p) => !$p['when'])),
        'reels' => count($br), 'nextReel' => $nextR[0] ?? null,
        'nextPin' => $next($bp), 'ig' => count($bi), 'reserve' => count(array_filter($bi, fn($p) => $p['state'] === 'backlog')), 'nextIg' => $next($bi)];
}
usort($bookRows, fn($a, $b) => [$a['star'] === null, $a['star'] ?? 0, $a['title']] <=> [$b['star'] === null, $b['star'] ?? 0, $b['title']]);
$pastPins = count(array_filter($pins, fn($p) => $p['when'] && $p['when'] < $nowM));
$pastIg = count(array_filter($ig, fn($p) => $p['when'] && $p['state'] === 'scheduled' && $p['when'] < $nowM));
$pastReels = count(array_filter($reels, fn($r) => ($r['date'] ?? '') !== '' && !isset($rfPosted[$r['id']]) && str_replace(' ', 'T', $r['date']) < $nowM));
$todayPins = count(array_filter($pins, fn($p) => $p['batch'] === 'today' || substr((string)$p['when'], 0, 10) === $today));
$todayIg = count(array_filter($ig, fn($p) => $p['state'] === 'today' || substr((string)$p['when'], 0, 10) === $today));
// ---------- weekly plan for the team: a printable one-page summary ----------
if (($_GET['view'] ?? '') === 'week') {
    act('Opened the weekly plan');
    $from = $today; $to = date('Y-m-d', strtotime("$today +6 days"));
    $days = []; for ($i = 0; $i < 7; $i++) $days[date('Y-m-d', strtotime("$today +$i days"))] = [];
    $launch = [];
    foreach ($pins as $p) {
        if (!$p['when']) { $launch[] = $p; continue; }
        $d = substr($p['when'], 0, 10);
        if (isset($days[$d])) $days[$d][] = ['t' => substr($p['when'], 11), 'ch' => 'Pinterest', 'kind' => $p['boardTop'], 'title' => $p['title'], 'img' => $p['img']];
    }
    $igNames = ['REEL' => 'Reel (video)', 'POST' => 'Post', 'STORY' => 'Story'];
    foreach ($ig as $p) {
        if ($p['state'] === 'backlog') continue;
        $d = $p['when'] ? substr($p['when'], 0, 10) : $today;
        if (isset($days[$d])) $days[$d][] = ['t' => $p['when'] ? substr($p['when'], 11) : 'today', 'ch' => 'Instagram', 'kind' => $igNames[$p['type']] ?? $p['type'], 'title' => $p['book'], 'img' => $p['img']];
    }
    $rfNames = ['ficha' => 'Book card', 'resena' => 'Our review', 'lista' => 'Book list'];
    foreach ($reels as $r) {
        if (($r['date'] ?? '') === '') continue;
        $d = substr($r['date'], 0, 10);
        if (isset($days[$d])) $days[$d][] = ['t' => substr($r['date'], 11, 5), 'ch' => 'Instagram', 'kind' => 'Factory reel: ' . ($rfNames[$r['template']] ?? $r['template']), 'title' => $r['title'], 'img' => $rfWeb0 . '/' . $r['cover'], 'star' => ($r['star'] ?? '') !== '', 'done' => $rfPosted[$r['id']]['who'] ?? ''];
    }
    foreach ($days as &$list) usort($list, fn($a, $b) => strcmp($a['t'], $b['t'])); unset($list);
    $all = array_merge(...array_values($days));
    $nPin = count(array_filter($all, fn($r) => $r['ch'] === 'Pinterest'));
    $nIg = count($all) - $nPin;
    $igKinds = array_count_values(array_map(fn($r) => str_starts_with($r['kind'], 'Factory reel') ? 'Factory reel' : $r['kind'], array_filter($all, fn($r) => $r['ch'] === 'Instagram')));
    $fmt = fn($d, $f) => date($f, strtotime($d));
    // ★ books and gift pins stand out, so anyone can see at a glance what matters this week
    $stars = array_map(fn($r) => mb_strtolower($r['title']), array_filter($bookRows, fn($r) => $r['star'] !== null));
    $isStar = fn(string $t) => (bool)array_filter($stars, fn($b) => str_contains(mb_strtolower($t), $b));
    $gift = fn(string $t) => preg_match('/^Regalos? de Reyes/u', $t) ? 'Reyes' : (preg_match('/^Regalos? de Navidad/u', $t) ? 'Navidad' : '');
    $nStar = count(array_filter($all, fn($r) => (!empty($r['star']) || $isStar($r['title']))));
    $by = who();
    ?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Weekly plan · Cuentos con Valores · <?= h($fmt($from, 'j M')) ?>–<?= h($fmt($to, 'j M Y')) ?></title>
<style>
@page{size:A4;margin:12mm}
*{box-sizing:border-box}body{font:12px/1.35 system-ui,-apple-system,"Segoe UI",sans-serif;color:#1f2328;margin:0;padding:24px;background:#f5f6f8}
.page{max-width:800px;margin:auto;background:#fff;padding:22px 26px;border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,.08)}
h1{font-size:20px;margin:0}.sub{color:#5b636d;margin:2px 0 12px}
.sum{display:flex;gap:10px;margin-bottom:12px}.sum div{flex:1;border:1px solid #e3e6ea;border-radius:10px;padding:8px 10px}.sum b{font-size:20px;display:block}
.p{color:#e60023}.i{color:#c13584}
.launch{border:1px dashed #e3e6ea;border-radius:10px;padding:8px 10px;margin-bottom:12px}.launch .th{display:flex;gap:3px;flex-wrap:wrap;margin-top:5px}.launch img{width:20px;height:30px;object-fit:cover;border-radius:3px}
.days{columns:2;column-gap:14px}
.day{break-inside:avoid;border:1px solid #e3e6ea;border-radius:10px;padding:6px 8px;margin:0 0 10px}
.day h3{font-size:13px;margin:0 0 4px;display:flex;justify-content:space-between}.day h3 span{color:#5b636d;font-weight:400}
.row{display:flex;gap:7px;align-items:center;padding:3px 0;border-top:1px solid #f0f1f3}.row:first-of-type{border-top:0}
.row img,.row .ph{width:22px;height:33px;object-fit:cover;border-radius:3px;flex:0 0 auto;background:#eee}
.row .t{width:46px;font-weight:700;flex:0 0 auto}.row .x{min-width:0}.row .x b{display:block;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:280px}
.ch{font-size:10px;font-weight:700}.k{font-size:10px;color:#5b636d}
.foot{color:#5b636d;font-size:11px;margin-top:6px}
.star{color:#b36f00}.gift{font-size:10px;font-weight:700;color:#1a7f37;border:1px solid #bfe3c9;border-radius:99px;padding:0 5px;margin-left:3px}
.bar{max-width:800px;margin:0 auto 12px;display:flex;gap:8px}.bar button,.bar a{font:inherit;font-size:14px;font-weight:700;padding:9px 16px;border-radius:10px;border:1px solid #e3e6ea;background:#fff;color:#1f2328;text-decoration:none;cursor:pointer}
.bar button{background:#1f2328;color:#fff;border-color:#1f2328}
@media print{body{background:#fff;padding:0;font-size:10.5px}.page{box-shadow:none;padding:0;max-width:none}.bar{display:none}
  .row{padding:1px 0}.row img,.row .ph{width:16px;height:24px}.row .t{width:38px}.day{margin-bottom:6px;padding:4px 7px}.day h3{font-size:12px;margin-bottom:2px}
  h1{font-size:17px}.sum{margin-bottom:8px}.sum div{padding:5px 8px}.sum b{font-size:16px}.launch{margin-bottom:8px;padding:5px 8px}.launch img{width:14px;height:21px}.row .x b{max-width:250px}.row img,.launch img{print-color-adjust:exact;-webkit-print-color-adjust:exact}}
/* 17 Dec: the same calm look as the dashboard (green accent, Segoe UI); channel colours stay */
body{font-family:"Segoe UI",system-ui,-apple-system,Roboto,sans-serif;color:#1f2a24;background:#f5f6f3}
.page{border-radius:14px;border-top:5px solid #2f6b4f;box-shadow:0 1px 2px rgba(20,30,25,.05),0 4px 14px rgba(20,30,25,.06)}
h1{font-weight:600;letter-spacing:-.01em}.sub,.day h3 span,.k,.foot{color:#5f6b64}
.sum div,.day{border-color:#e3e6e1}.sum b{font-weight:600}.launch{border-color:#d5dbd4}
.day h3{font-weight:600}.row{border-top-color:#eef1ed}
.bar button,.bar a{font-weight:600;border-radius:8px;border-color:#e3e6e1}
.bar button{background:#2f6b4f;border-color:#2f6b4f}
@media print{.page{border-top:0;box-shadow:none}}
</style></head><body>
<div class="bar"><button onclick="print()" title="In the print window, choose 'Save as PDF' to get a file">🖨 Print or save as PDF</button><a href="./">← Back to the dashboard</a></div>
<div class="page">
  <h1>Social media plan for the week</h1>
  <div class="sub">Editorial Cuentos con Valores · <?= h($fmt($from, 'l j F')) ?> to <?= h($fmt($to, 'l j F Y')) ?> · times are Spanish time</div>
  <div class="sum">
    <div><b><?= count($all) ?></b>posts this week</div>
    <div><b class="p"><?= $nPin ?></b>on Pinterest</div>
    <div><b class="star">★ <?= $nStar ?></b>about the 4 lead books</div>
    <div><b class="i"><?= $nIg ?></b>on Instagram<?= $igKinds ? ' (' . h(implode(', ', array_map(fn($k, $v) => "$v " . (['Reel (video)' => ['reel', 'reels'], 'Factory reel' => ['factory reel', 'factory reels'], 'Post' => ['post', 'posts'], 'Story' => ['story', 'stories']][$k][$v > 1 ? 1 : 0] ?? $k), array_keys($igKinds), $igKinds))) . ')' : '' ?></div>
  </div>
  <?php if ($launch): ?>
  <div class="launch"><b class="p"><?= count($launch) ?> Pinterest launch pins</b> go live as soon as the Pinterest files are uploaded: the 4 lead books, their Christmas gift pins and gift ideas by age.
    <div class="th"><?php foreach ($launch as $p) echo '<img src="' . h($p['img']) . '" alt="" title="' . h($p['title']) . '">'; ?></div></div>
  <?php endif; ?>
  <div class="days">
  <?php foreach ($days as $d => $list): ?>
    <div class="day"><h3><?= h($fmt($d, 'l j M')) ?><?= $d === $today ? ' · today' : '' ?> <span><?= count($list) ?> <?= count($list) === 1 ? 'post' : 'posts' ?></span></h3>
    <?php if (!$list): ?><div class="k">Nothing planned.</div><?php endif; ?>
    <?php foreach ($list as $r): ?>
      <div class="row"><div class="t"><?= h($r['t']) ?></div><?= $r['img'] ? '<img src="' . h($r['img']) . '" alt="' . h($r['title']) . '">' : '<div class="ph"></div>' ?>
        <div class="x"><b><?= (!empty($r['star']) || $isStar($r['title'])) ? '<span class="star">★</span> ' : '' ?><?= h($r['title']) ?></b><span class="ch <?= $r['ch'] === 'Pinterest' ? 'p' : 'i' ?>"><?= h($r['ch']) ?></span> <span class="k">· <?= h($r['kind']) ?></span><?= ($g = $gift($r['title'])) ? ' <span class="gift">🎁 ' . $g . '</span>' : '' ?><?= !empty($r['done']) ? ' <span class="gift done">✔ posted by ' . h($r['done']) . '</span>' : '' ?></div></div>
    <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  </div>
  <div class="foot">★ = one of the 4 lead books · 🎁 = Christmas or Reyes gift pin. Prepared <?= h(date('j F Y, H:i')) ?><?= $by !== '(no name)' ? ' by ' . h($by) : '' ?>. Pictures and texts can still be changed before they go out. Nothing goes out until the Pinterest files are uploaded and Instagram is connected in Metricool.</div>
</div>
<script>
// Spanish: the same language switch as the dashboard (Español button); the page itself is written in English
if (localStorage.getItem('publisher-lang') === 'es') {
  document.documentElement.lang = 'es';
  const D = {Monday: 'Lunes', Tuesday: 'Martes', Wednesday: 'Miércoles', Thursday: 'Jueves', Friday: 'Viernes', Saturday: 'Sábado', Sunday: 'Domingo',
    January: 'enero', February: 'febrero', March: 'marzo', April: 'abril', May: 'mayo', June: 'junio', July: 'julio', August: 'agosto', September: 'septiembre', October: 'octubre', November: 'noviembre', December: 'diciembre',
    Jan: 'ene', Dec: 'dic', Feb: 'feb'};
  const P = [
    [/🖨 Print or save as PDF/, '🖨 Imprimir o guardar como PDF'], [/← Back to the dashboard/, '← Volver al panel'],
    [/Social media plan for the week/, 'Plan de redes sociales de la semana'],
    [/^Editorial Cuentos con Valores · (\w+) (\d+) (\w+) to (\w+) (\d+) (\w+) (\d+) · times are Spanish time$/, (m, a, b, c, d, e, f, g) => `Editorial Cuentos con Valores · ${D[a]} ${b} de ${D[c]} al ${D[d]} ${e} de ${D[f]} de ${g} · horas de España`],
    [/^posts this week$/, 'publicaciones esta semana'], [/^on Pinterest$/, 'en Pinterest'], [/^about the 4 lead books$/, 'sobre los 4 libros principales'],
    [/^on Instagram/, 'en Instagram'], [/(\d+) factory reels?/g, (m, n) => `${n} ${n === '1' ? 'reel' : 'reels'} de la fábrica`], [/(\d+) reels?\b/g, (m, n) => `${n} ${n === '1' ? 'reel' : 'reels'}`],
    [/(\d+) stor(y|ies)/g, (m, n) => `${n} ${n === '1' ? 'historia' : 'historias'}`], [/(\d+) posts?\b/g, (m, n) => `${n} ${n === '1' ? 'publicación' : 'publicaciones'}`],
    [/^(\d+) Pinterest launch pins$/, '$1 pines de lanzamiento de Pinterest'],
    [/^go live as soon as the Pinterest files are uploaded: the 4 lead books, their Christmas gift pins and gift ideas by age\.$/, 'salen en cuanto se suben los archivos de Pinterest: los 4 libros principales, sus pines de regalo de Navidad e ideas de regalo por edad.'],
    [/^(Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Sunday) (\d+) (\w+)( · today)?$/, (m, a, b, c, t) => `${D[a]} ${b} ${D[c] || c}${t ? ' · hoy' : ''}`],
    [/^today$/, 'hoy'], [/^Nothing planned\.$/, 'Nada planificado.'],
    [/^· Factory reel: Book list$/, '· Reel de la fábrica: lista de libros'], [/^· Factory reel: Book card$/, '· Reel de la fábrica: ficha del libro'], [/^· Factory reel: Our review$/, '· Reel de la fábrica: nuestra reseña'],
    [/^· Reel \(video\)$/, '· Reel (vídeo)'], [/^· Story$/, '· Historia'], [/^· Post$/, '· Publicación'],
    [/^★ = one of the 4 lead books · 🎁 = Christmas or Reyes gift pin\. Prepared (\d+) (\w+) (\d+), ([\d:]+)( by (.+?))?\. Pictures and texts can still be changed before they go out\. Nothing goes out until the Pinterest files are uploaded and Instagram is connected in Metricool\.$/,
      (m, d, mo, y, t, _, by) => `★ = uno de los 4 libros principales · 🎁 = pin de regalo de Navidad o Reyes. Preparado el ${d} de ${D[mo]} de ${y}, ${t}${by ? ' por ' + by : ''}. Las imágenes y los textos aún se pueden cambiar antes de salir. No sale nada hasta que se suben los archivos de Pinterest y se conecta Instagram en Metricool.`],
  ];
  const w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT); const nodes = []; let n; while ((n = w.nextNode())) nodes.push(n);
  for (const t of nodes) { let s = t.textContent; const lead = s.match(/^\s*/)[0], tail = s.match(/\s*$/)[0]; let x = s.trim(); if (!x) continue;
    for (const [r, v] of P) x = x.replace(r, v); if (x !== s.trim()) t.textContent = lead + x + tail; }
  const pb = document.querySelector('.bar button'); if (pb) pb.title = 'En la ventana de impresión, elige «Guardar como PDF» para tener un archivo';
  document.title = document.title.replace('Weekly plan', 'Plan semanal');
}
</script>
</body></html><?php
    exit;
}
// The simple home screen comes first; the full dashboard with every tool is at ?all
if (!isset($_GET['all']) && is_file(__DIR__ . '/home.php')) { require __DIR__ . '/home.php'; exit; }
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>(t=>{if(t)document.documentElement.dataset.theme=t})(localStorage.getItem("publisher-theme"))</script>
<title>Publisher · Cuentos con Valores</title>
<style>
[hidden]{display:none!important}
:focus-visible{outline:3px solid var(--acc);outline-offset:2px;border-radius:6px}
.sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}
:root{--reel:#7a4bd1;--card:#fff;--soft:#f0f1f3;--okbg:#e9f7ee;--badbg:#fdecee;--warnbg:#fff8e6;--ink:#1f2328;--muted:#5b636d;--line:#e3e6ea;--bg:#f5f6f8;--pin:#e60023;--ig:#c13584;--ok:#1a7f37;--bad:#cf222e;--acc:var(--pin)}
body.ig{--acc:var(--ig)}
*{box-sizing:border-box}body{margin:0;font:15px/1.45 system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--ink);background:var(--bg)}
header{background:var(--card);border-bottom:1px solid var(--line);padding:12px 24px;display:flex;align-items:center;gap:20px;position:sticky;top:0;z-index:20;flex-wrap:wrap}
header h1{font-size:18px;margin:0}header .sub{color:var(--muted);font-size:13px}
.tabs{display:flex;gap:6px;margin-left:auto}.tabs button{border:2px solid var(--line);background:var(--card);padding:8px 16px;border-radius:99px;font:inherit;font-weight:700;cursor:pointer;color:var(--muted)}
.stline{font-family:Consolas,monospace;font-size:13px;white-space:pre-wrap;margin:1px 0}.stline.PASS{color:var(--ok)}.stline.WARN{color:#a86b00}.stline.FAIL{color:var(--bad);font-weight:700}.stline.fix{color:var(--ink)}
.books{margin-top:18px}.books summary{cursor:pointer;display:flex;gap:10px;flex-wrap:wrap;align-items:baseline}.books table{margin-top:8px}.bookrow{cursor:pointer}.bookrow:hover td{background:var(--soft)}.bookrow.none td{color:var(--bad)}
.stale{border-left:4px solid #d08a00;background:var(--warnbg);margin-bottom:16px}
.tabs button[data-t=activity].on{background:var(--ink);border-color:var(--ink);color:var(--card)}
.namebar{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px;margin-bottom:16px;border-left:4px solid var(--ink)}.namebar form{display:flex;gap:6px;margin-left:auto}.namebar input{padding:6px 10px;border:2px solid var(--line);border-radius:8px;font:inherit}
.acttable{width:100%;border-collapse:collapse;background:var(--card);border-radius:12px;overflow:hidden;font-size:14px}.acttable th,.acttable td{text-align:left;padding:8px 12px;border-bottom:1px solid var(--line)}.acttable th{background:var(--soft);font-size:13px;color:var(--muted)}
.tabs button[data-t=overview].on{background:var(--ink);border-color:var(--ink);color:var(--card)}.tabs button[data-t=pinterest].on{background:var(--pin);border-color:var(--pin);color:#fff}.tabs button[data-t=instagram].on{background:var(--ig);border-color:var(--ig);color:#fff}
.tabs .n{font-weight:400;opacity:.85;font-size:12px}
main{padding:20px 24px 60px;max-width:1400px;margin:auto}.tab{display:none}.tab.on{display:block}
.intro{font-size:15px;color:var(--muted);margin:0 0 16px;max-width:900px}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:16px}
h2{font-size:17px;margin:26px 0 10px}h3{margin:0 0 6px;font-size:15px}
.stats{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:6px}.stat{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:10px 16px;min-width:140px}
.stat b{display:block;font-size:24px}.stat span{color:var(--muted);font-size:13px}.stat.big{border-color:var(--acc)}.stat.big b{color:var(--acc)}
.steps{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px}
.step .num{display:inline-grid;place-items:center;width:26px;height:26px;border-radius:50%;background:var(--acc);color:#fff;font-weight:800;font-size:14px;margin-right:6px}
.step p{color:var(--muted);font-size:13px;margin:4px 0 12px}
.btn{font:inherit;font-weight:700;border:1px solid var(--line);background:var(--card);padding:9px 14px;border-radius:10px;cursor:pointer;text-decoration:none;color:var(--ink);display:inline-flex;gap:6px;align-items:center}
.btn:hover{border-color:var(--ink)}.btn.primary{background:var(--acc);border-color:var(--acc);color:#fff}.btn:disabled{opacity:.6;cursor:wait}
.btn.small{padding:5px 10px;font-size:13px}
.dl{display:flex;align-items:center;gap:10px;padding:8px 0;border-top:1px solid var(--line)}.dl:first-of-type{border-top:0}.dl div{flex:1}.dl small{display:block;color:var(--muted);font-size:12px}
.opts{display:flex;flex-direction:column;gap:8px;font-size:13px;margin-bottom:12px}.opts input[type=text]{width:100%;font:inherit;font-size:12px;padding:5px 7px;border:1px solid var(--line);border-radius:6px}
details summary{cursor:pointer;color:var(--muted);font-size:13px}
.result{margin-top:12px;border-radius:10px;padding:10px 12px;font-size:14px;display:none}.result.ok{display:block;background:var(--okbg);color:var(--ok)}.result.bad{display:block;background:var(--badbg);color:var(--bad)}
.result.run{display:block;background:var(--soft);color:var(--muted)}.result pre{white-space:pre-wrap;font-size:12px;color:var(--ink);max-height:200px;overflow:auto;margin:8px 0 0}
.bar-p{height:6px;background:var(--line);border-radius:9px;overflow:hidden;margin-top:8px}.bar-p i{display:block;height:100%;width:0;background:var(--acc);transition:width .5s linear}
.filters{display:flex;flex-wrap:wrap;gap:8px;align-items:center;position:sticky;top:62px;z-index:10;background:var(--bg);padding:10px 0}
.chip{border:1px solid var(--line);background:var(--card);border-radius:99px;padding:6px 12px;font:inherit;font-size:13px;cursor:pointer}.chip.on{background:var(--ink);color:var(--card);border-color:var(--ink)}
.filters input[type=search]{font:inherit;padding:7px 12px;border:1px solid var(--line);border-radius:99px;min-width:220px}
.filters select{font:inherit;font-size:13px;padding:6px 10px;border:1px solid var(--line);border-radius:99px;background:var(--card)}
.seg{display:inline-flex;border:1px solid var(--line);border-radius:99px;overflow:hidden;margin-left:auto}.seg button{border:0;background:var(--card);padding:7px 14px;font:inherit;font-size:13px;cursor:pointer}.seg button.on{background:var(--ink);color:var(--card)}
.count{color:var(--muted);font-size:13px}
.week{margin-bottom:14px}.week h4{margin:0 0 6px;font-size:13px;color:var(--muted)}
.cal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px}
.day{background:var(--card);border:1px solid var(--line);border-radius:10px;min-height:120px;padding:6px}.day.empty{background:transparent;border-style:dashed}.day.today{outline:2px solid var(--acc)}
.day .d{font-weight:700;font-size:12px;margin-bottom:4px;display:flex;justify-content:space-between}.day .d span{color:var(--muted);font-weight:400}
.thumbs{display:flex;flex-wrap:wrap;gap:4px}.thumbs .th{width:46px;cursor:pointer;position:relative}.thumbs img,.thumbs .ph{width:46px;height:69px;object-fit:cover;border-radius:5px;display:block;border:1px solid var(--line)}
.thumbs .th b{position:absolute;left:2px;bottom:2px;background:rgba(0,0,0,.65);color:#fff;font-size:10px;padding:0 3px;border-radius:3px}
.thumbs .th:hover img{outline:2px solid var(--acc)}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px}
.item{background:var(--card);border:1px solid var(--line);border-radius:12px;overflow:hidden;cursor:pointer;display:flex;flex-direction:column;transition:transform .1s}.item:hover{transform:translateY(-2px);border-color:var(--acc)}
.item img,.item .ph{width:100%;aspect-ratio:2/3;object-fit:cover;background:var(--soft);display:block}
.item .b{padding:8px 10px;display:flex;flex-direction:column;gap:5px}.item .t{font-weight:600;font-size:13px}
.tag{display:inline-block;font-size:11px;padding:2px 8px;border-radius:99px;background:var(--soft);color:var(--muted);font-weight:600}.tag.live{background:#ffe8ea;color:var(--pin)}
.tag.REEL{background:#f3e8ff;color:#7a2fb5}.tag.POST{background:#e7f0ff;color:#1f5fbf}.tag.STORY{background:#fff1dc;color:#9a5b00}.tag.backlog{background:var(--soft);color:#666}
.when{font-size:12px;color:var(--muted)}
.grp{display:inline-flex;gap:6px;flex-wrap:wrap;align-items:center}.grp+.grp{padding-left:8px;border-left:1px solid var(--line)}
.tag.miss{background:var(--badbg);color:var(--bad)}.tag.posted{background:var(--okbg);color:var(--ok)}.ph.miss{background:repeating-linear-gradient(135deg,#fdecee 0 12px,#fff5f6 12px 24px);color:var(--bad)}
.th.REEL img,.th.REEL .ph{border:2px solid #7a2fb5}.th.POST img,.th.POST .ph{border:2px solid #1f5fbf}.th.STORY img,.th.STORY .ph{border:2px solid #d98a00}
.th.REEL b{background:#7a2fb5}.th.POST b{background:#1f5fbf}.th.STORY b{background:#b36f00}
.legend{display:flex;gap:10px;flex-wrap:wrap;font-size:12px;color:var(--muted);margin:-4px 0 8px}
.item .acts{display:flex;gap:6px;flex-wrap:wrap}.item .acts .btn{padding:3px 8px;font-size:12px}
.hashes{display:flex;flex-wrap:wrap;gap:4px}.hashes span{font-size:12px;background:#f3e8ff;color:#7a2fb5;border-radius:99px;padding:1px 8px}
.bdot{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:4px;vertical-align:-1px}
.legend button{border:0;background:none;font:inherit;font-size:12px;color:var(--muted);cursor:pointer;padding:2px 4px;border-radius:6px}.legend button:hover,.legend button.on{background:var(--card);color:var(--ink)}
.ovday{margin:18px 0 8px;font-size:15px;display:flex;gap:8px;align-items:baseline}.ovday small{color:var(--muted);font-weight:400}
.ovrow{display:flex;gap:12px;align-items:center;background:var(--card);border:1px solid var(--line);border-radius:12px;padding:8px 12px;margin-bottom:6px;cursor:pointer}.ovrow:hover{border-color:var(--ink)}
.ovrow .tm{width:64px;font-weight:700;font-size:14px;flex:0 0 auto}.ovrow .tm small{display:block;font-weight:400;color:var(--muted);font-size:11px}
.ovrow img,.ovrow .ph{width:40px;height:60px;object-fit:cover;border-radius:6px;flex:0 0 auto;font-size:10px}
.ovrow .tx{flex:1;min-width:0}.ovrow .tx b{display:block;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ch{display:inline-block;font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px;color:#fff}.ch.pin{background:var(--pin)}.ch.ig{background:var(--ig)}.ch.reel{background:var(--reel)}
.help{position:relative;margin-bottom:16px;border-color:var(--ink)}.help ol{margin:6px 0 8px;padding-left:20px}.help li{margin:4px 0}
.help .x{position:absolute;top:10px;right:10px;border:0;background:var(--soft);border-radius:99px;width:28px;height:28px;cursor:pointer}
#helpbtn{margin-left:4px}#exportbtn{margin-left:4px}
.empty-box .btn{margin-top:10px}
.stat.click{cursor:pointer}.stat.click:hover{border-color:var(--acc)}
.ph{background:linear-gradient(135deg,#fbe3ef,#efe7ff);display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--ig);font-weight:700;font-size:12px;text-align:center}
.empty-box{background:var(--card);border:1px dashed var(--line);border-radius:14px;padding:40px;text-align:center;color:var(--muted)}
#lb{position:fixed;inset:0;background:rgba(15,17,20,.82);display:none;z-index:50;align-items:center;justify-content:center;padding:20px}#lb.on{display:flex}
#lb .box{background:var(--card);border-radius:16px;max-width:1000px;width:100%;max-height:92vh;display:flex;overflow:hidden}
#lb .media{background:#111;flex:0 0 auto;display:flex;align-items:center;justify-content:center}#lb .media img,#lb .media video{max-height:92vh;max-width:460px;display:block}
#lb .info{padding:20px 22px;overflow:auto;display:flex;flex-direction:column;gap:10px;flex:1}#lb .info h3{font-size:19px}
#lb .txt{white-space:pre-wrap;font-size:14px;background:var(--soft);border-radius:10px;padding:10px}
#lb .nav{position:fixed;top:50%;transform:translateY(-50%);background:var(--card);border:0;width:44px;height:44px;border-radius:50%;font-size:22px;cursor:pointer}
#lb .prev{left:16px}#lb .next{right:16px}#lb .x{position:fixed;top:14px;right:16px;background:var(--card);border:0;border-radius:99px;padding:8px 14px;font:inherit;font-weight:700;cursor:pointer}
#lb .row{display:flex;gap:8px;flex-wrap:wrap}
.kbd{font-size:12px;color:var(--muted)}
.toast{position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:var(--ink);color:var(--card);padding:8px 16px;border-radius:99px;display:none;z-index:60}
@media (max-width:720px){
  header{padding:10px 14px;gap:8px;position:static}header .sub{display:none}header h1{font-size:16px}.tabs{margin-left:0;width:100%}.tabs button{flex:1;padding:8px 10px}
  main{padding:14px 12px 50px}.intro{font-size:14px}
  .stat{min-width:0;flex:1 1 40%;padding:8px 12px}.stat b{font-size:20px}
  .steps{grid-template-columns:1fr}
  .filters{position:static}.filters input[type=search]{min-width:0;width:100%}.seg{margin-left:0}
  .cal{grid-template-columns:1fr}.day.empty{display:none}.day{min-height:0}
  .grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
  #lb{padding:0}#lb .box{flex-direction:column;max-height:100vh;height:100%;border-radius:0}
  #lb .media img,#lb .media video{max-height:48vh;max-width:100%}#lb .info{padding:14px}
  #lb .nav{top:auto;bottom:14px;transform:none}#lb .x{top:8px;right:8px}
  .dl{flex-wrap:wrap}
}

/* dark mode: follows the computer's setting; the ◐ button at the top overrides it on this browser */
:root[data-theme=dark]{--ink:#e6e9ed;--muted:#9aa3ad;--line:#30363d;--bg:#14171b;--card:#1c2128;--soft:#262c34;--okbg:#16301f;--badbg:#3a1d20;--warnbg:#33290f;--ok:#4cc26a;--bad:#ff7b72;color-scheme:dark}
@media (prefers-color-scheme:dark){:root:not([data-theme=light]){--ink:#e6e9ed;--muted:#9aa3ad;--line:#30363d;--bg:#14171b;--card:#1c2128;--soft:#262c34;--okbg:#16301f;--badbg:#3a1d20;--warnbg:#33290f;--ok:#4cc26a;--bad:#ff7b72;color-scheme:dark}}
:root[data-theme=dark] img,:root[data-theme=dark] video{filter:brightness(.92)}
/* 17 Dec: calmer, more professional look, the same palette as the home screen (green accent, Segoe UI, soft shadows) */
:root{--green:#2f6b4f;--greenbg:#e8f1ec;--ink:#1f2a24;--muted:#5f6b64;--bg:#f5f6f3;--line:#e3e6e1;--soft:#eef1ed;--ok:#2f6b4f;--okbg:#e8f1ec;--bad:#b42318;--badbg:#fdeceb;--shadow:0 1px 2px rgba(20,30,25,.05),0 2px 8px rgba(20,30,25,.05)}
:root[data-theme=dark]{--green:#5fb38a;--greenbg:#1c2e25;--ink:#e4e9e6;--muted:#9aa69f;--bg:#121614;--card:#1a201d;--line:#2a322e;--soft:#222a26;--ok:#5fb38a;--okbg:#1c2e25;--bad:#f2766b;--badbg:#36201e;--shadow:0 1px 2px rgba(0,0,0,.3)}
@media (prefers-color-scheme:dark){:root:not([data-theme=light]){--green:#5fb38a;--greenbg:#1c2e25;--ink:#e4e9e6;--muted:#9aa69f;--bg:#121614;--card:#1a201d;--line:#2a322e;--soft:#222a26;--ok:#5fb38a;--okbg:#1c2e25;--bad:#f2766b;--badbg:#36201e;--shadow:0 1px 2px rgba(0,0,0,.3)}}
:root,body,body.ig{--acc:var(--green)}
body{font-family:"Segoe UI",system-ui,-apple-system,Roboto,sans-serif;-webkit-font-smoothing:antialiased}
header{padding:14px 28px;gap:16px;box-shadow:var(--shadow)}
header h1{font-size:18px;font-weight:600;letter-spacing:-.01em}
.tabs{gap:4px}
.tabs button{border:1px solid transparent;background:transparent;font-weight:600;border-radius:8px;padding:8px 14px;color:var(--muted)}
.tabs button:hover{background:var(--soft);color:var(--ink)}
.tabs button[data-t].on{background:var(--greenbg);border-color:transparent;color:var(--green)}
.btn{font-weight:600;border-radius:8px}
.btn:hover{border-color:var(--muted)}
.btn.primary{background:var(--green);border-color:var(--green);color:#fff}
.btn.primary:hover{filter:brightness(1.07)}
.card,.stat,.ovrow,.item,.day,.empty-box,.acttable{box-shadow:var(--shadow)}
.card{border-radius:12px;padding:18px 20px}
.namebar{border-left:4px solid var(--green)}
.stat{border-radius:12px;padding:12px 18px}
.stat b{font-weight:600;font-size:26px;letter-spacing:-.01em}
.stat.big{border-color:var(--line);border-left:4px solid var(--green)}
h2{font-weight:600;font-size:18px}
.ovday{font-weight:600}
.ovrow{border-radius:10px;padding:10px 14px}
.ovrow:hover,.stat.click:hover{border-color:var(--green)}
.chip,.seg button,.filters select{font-weight:600}
.chip.on,.seg button.on{background:var(--green);border-color:var(--green);color:#fff}
.step .num{font-weight:700}
.result{border-radius:10px}
.tag{font-weight:600}
:root[data-theme=dark] .btn.primary,:root[data-theme=dark] .chip.on,:root[data-theme=dark] .seg button.on{color:#10140f}
@media (prefers-color-scheme:dark){:root:not([data-theme=light]) .btn.primary,:root:not([data-theme=light]) .chip.on,:root:not([data-theme=light]) .seg button.on{color:#10140f}}
/* dark mode: softer tag colours (the light pastel ones glowed on the dark page) */
:root[data-theme=dark] .tag.live{background:#3a1a1f;color:#ff8a98}:root[data-theme=dark] .tag.REEL,:root[data-theme=dark] .hashes span{background:#2c2140;color:#c9a6f2}:root[data-theme=dark] .tag.POST{background:#1c2a40;color:#8fb6ec}:root[data-theme=dark] .tag.STORY{background:#33290f;color:#e0a32e}:root[data-theme=dark] .tag.backlog{color:var(--muted)}
@media (prefers-color-scheme:dark){:root:not([data-theme=light]) .tag.live{background:#3a1a1f;color:#ff8a98}:root:not([data-theme=light]) .tag.REEL,:root:not([data-theme=light]) .hashes span{background:#2c2140;color:#c9a6f2}:root:not([data-theme=light]) .tag.POST{background:#1c2a40;color:#8fb6ec}:root:not([data-theme=light]) .tag.STORY{background:#33290f;color:#e0a32e}:root:not([data-theme=light]) .tag.backlog{color:var(--muted)}}
/* dark mode: placeholder pictures (not made yet / missing) in dark tones */
:root[data-theme=dark] .ph{background:linear-gradient(135deg,#2c2130,#241f33);color:#e08ab8}:root[data-theme=dark] .ph.miss{background:repeating-linear-gradient(135deg,#36201e 0 12px,#2a1a19 12px 24px);color:var(--bad)}
@media (prefers-color-scheme:dark){:root:not([data-theme=light]) .ph{background:linear-gradient(135deg,#2c2130,#241f33);color:#e08ab8}:root:not([data-theme=light]) .ph.miss{background:repeating-linear-gradient(135deg,#36201e 0 12px,#2a1a19 12px 24px);color:var(--bad)}}
@media (max-width:720px){header{padding:10px 14px}.tabs{flex-wrap:wrap}.tabs button{flex:1 1 30%;padding:8px 6px}}
</style>
</head>
<body>
<header>
  <div><h1>Publisher · Editorial Cuentos con Valores</h1><div class="sub"><?= h(date('l j F Y, H:i')) ?> Madrid time · only on this computer</div></div>
  <nav class="tabs">
    <button data-t="overview" class="on" title="Today and the next 7 days on both channels">Overview</button>
    <button data-t="pinterest" title="All pins, the calendar, and the files to upload">Pinterest <span class="n"><?= count($pins) ?> pins</span></button>
    <button data-t="instagram" title="All reels, posts and stories with their captions">Instagram <span class="n"><?= count($ig) ?> posts</span></button>
    <button data-t="reels" title="Reels made from the pequenolector.es examples">Reels <span class="n"><?= count($reels) ?></span></button>
    <button data-t="activity" title="Who did what on this page, and when">Activity</button>
  </nav>
  <button class="btn small" id="whoami" title="Change your name" data-noi18n hidden></button>
  <a class="btn small" href="./" title="The simple screen with the big buttons">🏠 Home</a>
  <a class="btn small" href="?action=export" id="exportbtn" title="One zip with all Pinterest upload files, the Instagram plan and the factory reels plan (CSV, Metricool, data), plus a note explaining each file">⬇ Export everything</a>
  <button class="btn small" id="themebtn" title="Light or dark page (this browser only)" aria-label="Light or dark page" data-noi18n>◐</button>
  <button class="btn small" id="helpbtn" title="Show how to use this page">? Help</button>
</header>
<main>
<div class="card namebar" id="namebar" hidden>
  <b>Your name</b> <span class="when">so the Activity tab shows who made, checked or downloaded what. It stays in this browser.</span>
  <form id="nameform"><input type="text" id="nameinput" maxlength="40" placeholder="e.g. Ana" autocomplete="given-name"><button class="btn small primary" type="submit">Save</button><button class="btn small" type="button" id="namelater">Not now</button></form>
</div>
<div class="card help" id="help" hidden>
  <button class="x" id="helpx" aria-label="Hide help" title="Hide this help. Open it again with ? Help at the top.">✕</button>
  <h3>How to use this page</h3>
  <ol>
    <li><b>Overview</b> shows what goes out today and over the next 7 days, on Pinterest and Instagram. Click any line to see the post large.</li>
    <li><b>Pinterest</b> shows every pin. Switch between <b>Calendar</b> and <b>Grid</b>, filter by date or board, or search a book. The 3 steps at the top make the pins, check them, and download the files for Pinterest.</li>
    <li><b>Instagram</b> shows every reel 🎬, post 🖼 and story ⏱. Use <b>Copy caption</b> to paste the text, hashtags included, into Instagram or Metricool.</li>
    <li>In the large view, use the ← → keys to move to the next post and Esc to close.</li>
    <li><b>Activity</b> shows who made, checked or downloaded what, and when. <b>🩺 Self-test</b> on the Overview checks everything in a few seconds.</li>
  </ol>
  <p class="when">Nothing here publishes anything. Posts only go out once the files are uploaded to Pinterest or the plan is loaded in Metricool.</p>
</div>

<!-- ===================== PINTEREST ===================== -->
<section class="tab on" id="overview">
<?php if ($pastPins || $pastIg || $pastReels): ?>
  <div class="card stale">
    <b>⚠ Some dates have already passed.</b> <?= $pastPins ? $pastPins . ' ' . ($pastPins === 1 ? 'pin is' : 'pins are') . ' dated before now, and Pinterest refuses those. ' : '' ?><?= $pastIg ? $pastIg . ' Instagram ' . ($pastIg === 1 ? 'post is' : 'posts are') . ' dated before now. ' : '' ?><?= $pastReels ? $pastReels . ' factory ' . ($pastReels === 1 ? 'reel is' : 'reels are') . ' dated before now. ' : '' ?>Nothing is live yet, so move the plan to start tomorrow: same pins and posts, same order, new dates.
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
      <?php if ($pastPins): ?><button class="btn small primary" data-roll="pin">▶ Move the pins to start tomorrow</button><?php endif; ?>
      <?php if ($pastIg && $igHasTool): ?><button class="btn small primary" data-roll="ig">▶ Move the Instagram plan to start tomorrow</button><?php endif; ?>
      <?php if ($pastReels): ?><button class="btn small primary" id="reelsmove">▶ Move the factory reels to start tomorrow</button><?php endif; ?>
      <div class="result" id="reelsmoveres"></div>
    </div>
  </div>
<?php endif; ?>
  <p class="intro">What goes out today and over the next 7 days, on both channels. Click any line to see the post large. Times are Madrid time.</p>
  <div class="stats">
    <div class="stat big" title="The launch pins and today's posts, ready to upload"><b id="ov-today">0</b><span>ready for today</span></div>
    <div class="stat click" data-go="pinterest"><b style="color:var(--pin)" id="ov-pin">0</b><span>Pinterest pins this week</span></div>
    <div class="stat click" data-go="instagram"><b style="color:var(--ig)" id="ov-ig">0</b><span>Instagram posts this week</span></div>
    <div class="stat click" data-go="reels"><b style="color:var(--reel)" id="ov-reel">0</b><span>factory reels this week</span></div>
    <?php // the last Pinterest/Instagram check boxes were removed for a calmer page: 🔍 Check everything on Home does it ?>
  </div>
  <?php if ($last && !$last['ok'] && !empty($last['problems'])): ?>
  <div class="result bad" style="display:block">Problems found in the last check:<ul style="margin:6px 0"><?php foreach ($last['problems'] as $pr) echo '<li>' . h($pr) . '</li>'; ?></ul></div>
  <?php endif; ?>
  <div class="filters" style="position:static">
    <button class="btn small" id="stbtn" style="order:8;margin-left:auto" title="Checks pins, Instagram, the catalogue and this page in about 5 seconds. Only reads.">🩺 Self-test</button>
    <a class="btn small" href="?view=week" target="_blank" rel="noopener" title="A clean one-page summary of the next 7 days, ready to print or save as PDF" style="order:9">🖨 Weekly plan</a>
    <span class="grp"><button class="chip on" data-ov="">Both channels</button><button class="chip" data-ov="pin">Pinterest only</button><button class="chip" data-ov="ig">Instagram only</button><button class="chip" data-ov="reel">Reels only</button></span>
  </div>
  <div class="result" id="stres"></div>
  <div id="ovlist"></div>
<?php if ($bookRows): $starRows = array_filter($bookRows, fn($r) => $r['star'] !== null); $empty = array_filter($bookRows, fn($r) => !$r['pins'] && !$r['ig']); ?>
  <details class="card books" id="books">
    <summary><b>Books: what's planned for each one</b> <span class="when"><?= count($bookRows) ?> books · ★ books: <?= array_sum(array_column($starRows, 'pins')) ?> pins, <?= array_sum(array_column($starRows, 'ig')) ?> Instagram posts<?= $empty ? ' · ' . count($empty) . ' with nothing planned' : '' ?></span></summary>
    <p class="when">Click a book to see its pins. "Launch" pins go live as soon as the file is uploaded; Instagram "reserve" posts have no date yet.</p>
    <table class="acttable"><thead><tr><th>Book</th><th>Pinterest pins</th><th>Next pin</th><th>Instagram</th><th>Next post</th><th>Factory reels</th><th>Next reel</th></tr></thead><tbody>
    <?php foreach ($bookRows as $r): $nd = fn($w) => $w ? date('D j M, H:i', strtotime($w)) : '–'; ?>
      <tr class="bookrow<?= !$r['pins'] && !$r['ig'] ? ' none' : '' ?>" data-book="<?= h($r['title']) ?>" title="Show this book's pins">
        <td data-noi18n><?= $r['star'] !== null ? '★ ' : '' ?><b><?= h($r['title']) ?></b></td>
        <td><?= $r['pins'] ?><?= $r['launch'] ? ' <span class="when">(' . $r['launch'] . ' launch)</span>' : '' ?></td><td><?= h($nd($r['nextPin'])) ?></td>
        <td><?= $r['ig'] ?><?= $r['reserve'] ? ' <span class="when">(' . $r['reserve'] . ' reserve)</span>' : '' ?></td><td><?= h($nd($r['nextIg'])) ?></td><td><?= (int)$r['reels'] ?></td><td><?= h($nd($r['nextReel'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
  </details>
<?php endif; ?>
</section>

<section class="tab" id="pinterest">
  <p class="intro">Every pin the editorial will publish on Pinterest, with its picture, text, board and date. Click any pin to see it large. When you're happy, download the files and upload them in Pinterest (Settings → Bulk create Pins).</p>

  <div class="stats">
    <div class="stat big"><b><?= $todayPins ?></b><span>go live today</span></div>
    <div class="stat"><b><?= count($pins) ?></b><span>pins in total</span></div>
    <div class="stat"><b><?= count(array_filter($pins, fn($p) => $p['batch'] === 'scheduled')) ?></b><span>scheduled, next 4 weeks</span></div>
    <div class="stat"><b><?= count(array_filter($pins, fn($p) => $p['batch'] === 'enero')) ?></b><span>January batch</span></div>
    <div class="stat"><b><?= count($boards) ?></b><span>boards</span></div>
    <div class="stat"><b><?= $genAt ? h(date('j M, H:i', $genAt)) : 'never' ?></b><span>pins last made</span></div>
    <?php $pprob = count(array_filter($pins, fn($p) => $p['noImg'] || $p['noLink'])); ?>
    <div class="stat <?= $pprob ? 'click' : '' ?>" <?= $pprob ? 'id="pprobstat" title="Show only these"' : '' ?>><b style="<?= $pprob ? 'color:var(--bad)' : 'color:var(--ok)' ?>"><?= $pprob ?: '✔' ?></b><span><?= $pprob ? 'pins missing a picture or link (click)' : 'every pin has a picture and link' ?></span></div>
  </div>

  <h2>What to do</h2>
  <div class="steps">
    <div class="card step">
      <h3><span class="num">1</span>Make the pins</h3>
      <p>Builds every pin picture and the upload files from the book catalogue. Takes about 10–30 seconds and replaces the current pins.</p>
      <form id="gen">
        <div class="opts">
          <label>First scheduled day <input type="date" name="start" value="<?= h($firstDay > date('Y-m-d') ? $firstDay : date('Y-m-d', strtotime('+1 day'))) ?>"></label>
          <label><input type="checkbox" name="january" value="1" checked> Also make the January batch</label>
          <details><summary title="Only change this if the pictures move to another website">Advanced: where the pictures are hosted</summary><input type="text" name="media_base" value="<?= h(DEFAULT_MEDIA_BASE) ?>"></details>
        </div>
        <button class="btn primary" type="submit" title="Rebuilds all pin pictures and upload files from the book catalogue. Replaces the current ones.">▶ Make pins</button>
      </form>
      <div class="result" id="genres"></div>
    </div>
    <div class="card step">
      <h3><span class="num">2</span>Check them</h3>
      <p>Checks the files against Pinterest's rules (titles, text length, dates). The full check also opens every picture and shop link.</p>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button class="btn primary" id="chk" title="Checks titles, text length and dates. Takes a few seconds.">✓ Quick check</button>
        <button class="btn" id="chkurls" title="Also opens every picture on GitHub and every shop page. Run it before uploading to Pinterest.">Full check (1–2 min)</button>
      </div>
      <div class="result" id="chkres"></div>
    </div>
    <div class="card step">
      <h3><span class="num">3</span>Download and upload to Pinterest</h3>
      <p>Don't open and save these files in Excel: it breaks the accents.</p>
      <?php foreach ($files as $k => $f): ?>
      <div class="dl"><div><b><?= h($f['label']) ?></b> <span class="tag"><?= $f['rows'] ?> pins</span><small><?= h($f['why']) ?></small></div>
        <?php if ($f['rows']): ?><a class="btn small" href="?action=csv&amp;f=<?= h($k) ?>" title="Download this file for Pinterest bulk upload">⬇ <?= h($f['file']) ?></a><?php else: ?><span class="when">not made yet</span><?php endif; ?></div>
      <?php endforeach; ?>
    </div>
  </div>

<?php if (!$pins): ?>
  <h2>Pins</h2><div class="empty-box"><b>No pins yet.</b><br>Press <b>▶ Make pins</b> in step 1 above. It takes about 30 seconds.</div>
<?php else: ?>
  <h2>All pins</h2>
  <div class="filters" id="pf">
    <input type="search" id="pq" placeholder="Search a book or word…">
    <span class="grp"><button class="chip on" data-w="all">All dates</button><button class="chip" data-w="today">Today</button><button class="chip" data-w="week">This week</button><button class="chip" data-w="enero">January</button><button class="chip" data-w="problems">Missing picture or link</button></span>
    <select id="pb"><option value="">All boards</option><?php foreach ($boards as $b) echo '<option>' . h($b) . '</option>'; ?></select>
    <span class="count" id="pc"></span>
    <div class="seg"><button data-v="cal" class="on" title="Posts by day, small pictures">Calendar</button><button data-v="grid" title="Bigger cards with text and copy buttons">Grid</button></div>
  </div>
  <div class="legend" id="plegend"></div>
  <div id="pview"></div>
<?php endif; ?>
</section>

<!-- ===================== INSTAGRAM ===================== -->
<section class="tab" id="instagram">
<?php if ($igHasTool): ?>
  <h2 style="margin-top:0">What to do</h2>
  <div class="steps">
    <div class="card step">
      <h3><span class="num">1</span>Make the posts</h3>
      <p>Builds the reels, posts, stories and captions from the book catalogue, and the 4-week plan. With videos it takes about 5 minutes; you can keep using the page meanwhile. It replaces the current posts.</p>
      <form id="igmake">
        <div class="opts">
          <label>First day of the plan <input type="date" name="start" value="<?= h(date('Y-m-d', strtotime('+1 day'))) ?>"></label>
          <label title="Only makes pictures and captions (a few seconds). The reel videos already made stay as they are."><input type="checkbox" name="novideo" value="1" checked> Keep the reels already made (fast)</label>
          <details><summary title="Only change this when the Instagram files move to another website">Advanced: where the files will be online</summary><input type="text" name="media_base" value="<?= h($igMedia) ?>" placeholder="https://…"></details>
        </div>
        <button class="btn primary" type="submit" title="Makes the Instagram posts again. Nothing is published.">▶ Make posts</button>
      </form>
      <div class="result" id="igmakeres"></div>
      <p class="when" style="margin-top:8px">Last made: <?= $igMadeAt ? h(date('j M, H:i', $igMadeAt)) : 'never' ?></p>
    </div>
    <div class="card step">
      <h3><span class="num">2</span>Check them</h3>
      <p>Checks every post: its picture or video is there, captions have at most 5 hashtags and fit Instagram's limit, and no date has passed. The full check also opens every file address and shop link online.</p>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button class="btn primary" id="igchk" title="Checks files, captions and dates. Takes a few seconds.">✓ Quick check</button>
        <button class="btn" id="igchkurls" title="Also opens every media address and shop link online. About 1 minute.">Full check (about 1 min)</button>
      </div>
      <div class="result" id="igchkres"></div>
    </div>
    <div class="card step">
      <h3><span class="num">3</span>Download the plan</h3>
      <p>For loading into Metricool or checking by hand. Nothing here publishes anything.</p>
      <?php foreach ([['schedule.csv', 'Plan as a spreadsheet', 'One line per post: date, type, book, file, caption, link. Opens in Excel (view only, don\'t save).'],
                      ['metricool.json', 'Plan for Metricool', 'The same posts in Metricool\'s format, for scheduling.'],
                      ['schedule.json', 'Plan as data', 'What this page reads. For the tools, not for people.']] as [$fn, $lbl, $why]):
            $ok = is_file("$IGOUT/$fn"); ?>
      <div class="dl"><div><b><?= h($lbl) ?></b><small><?= h($why) ?></small></div>
        <?php if ($ok): ?><a class="btn small" href="<?= h(web_path(realpath($IGOUT)) . '/' . $fn) ?>" download title="Download <?= h($fn) ?>">⬇ <?= h($fn) ?></a><?php else: ?><span class="when">not made yet</span><?php endif; ?></div>
      <?php endforeach; ?>
      <?php if (is_file("$IGOUT/preview.html")): ?><div class="dl"><div><b>Preview page</b><small>The Instagram publisher's own day-by-day preview.</small></div><a class="btn small" href="<?= h(web_path(realpath($IGOUT)) . '/preview.html') ?>" target="_blank" rel="noopener" title="Opens in a new tab">Open ↗</a></div><?php endif; ?>
    </div>
  </div>
<?php endif; ?>
<?php if (!$ig): ?>
  <div class="empty-box">
    <h3>Instagram plan not here yet</h3>
    This tab reads <code><?= h($IGOUT) ?>\schedule.json</code>, written by the Instagram publisher.<br>Reload this page after it runs.
  </div>
<?php else: ?>
  <h2>The plan</h2>
  <p class="intro">Reels, posts and stories with their caption and date. Click any one to see it large (reels play). Red striped boxes are pictures or videos that haven't been made yet.</p>
  <div class="stats">
    <div class="stat big"><b><?= $todayIg ?></b><span>go live today</span></div>
    <?php foreach (['REEL' => 'reels', 'POST' => 'posts', 'STORY' => 'stories'] as $k => $lbl): ?>
    <div class="stat"><b><?= count(array_filter($ig, fn($r) => $r['type'] === $k)) ?></b><span><?= $lbl ?></span></div><?php endforeach; ?>
    <div class="stat"><b><?= count(array_filter($ig, fn($r) => $r['state'] === 'backlog')) ?></b><span>in reserve (no date)</span></div>
    <?php $miss = count(array_filter($ig, fn($r) => !$r['img'] && !$r['video'])); ?>
    <div class="stat <?= $miss ? 'click' : '' ?>" <?= $miss ? 'id="missstat" title="Show only these"' : '' ?>><b style="<?= $miss ? 'color:var(--bad)' : 'color:var(--ok)' ?>"><?= $miss ?: '✔' ?></b><span><?= $miss ? 'media missing (click to see)' : 'all media ready' ?></span></div>
  </div>
  <h2>All posts</h2>
  <div class="filters" id="if">
    <input type="search" id="iq" placeholder="Search a book or word…">
    <span class="grp"><button class="chip on" data-k="">All types</button><button class="chip" data-k="REEL">🎬 Reels</button><button class="chip" data-k="POST">🖼 Posts</button><button class="chip" data-k="STORY">⏱ Stories</button></span>
    <span class="grp"><button class="chip on" data-w="all">All dates</button><button class="chip" data-w="today">Today</button><button class="chip" data-w="week">This week</button><button class="chip" data-w="backlog">Reserve</button><button class="chip" data-w="missing">Media missing</button></span>
    <span class="count" id="ic"></span>
    <div class="seg"><button data-v="cal" class="on" title="Posts by day, small pictures">Calendar</button><button data-v="grid" title="Bigger cards with text and copy buttons">Grid</button></div>
  </div>
  <div class="legend"><span>🎬 <b style="color:#7a2fb5">Reel</b> = short video</span><span>🖼 <b style="color:#1f5fbf">Post</b> = picture in the feed</span><span>⏱ <b style="color:#b36f00">Story</b> = vertical picture, gone after 24 h</span><span>Times are Madrid time</span></div>
  <div id="iview"></div>
<?php endif; ?>
</section>
<?php /* </main> moved below the Reels and Activity tabs so they get the same margins */ ?>

<?php $rfWeb = web_path($RFOUT); $rfKinds = ['lista' => 'Book list', 'ficha' => 'Book card', 'resena' => 'Our review'];  // lists first: the boss's main reel since 14 Dec ?>
<section class="tab" id="reels">
  <p class="intro">Reels in the style of <b>pequenolector.es</b>: 4 of its pages were saved once as examples, the harness turns them into 3 templates, and the factory fills them with our books. Nothing here browses the site or publishes anything.</p>
  <div class="stats">
    <div class="stat big"><b><?= count($reels) ?></b><span>reels</span></div>
    <div class="stat"><b><?= count($rfExamples) ?></b><span>example pages</span></div>
    <div class="stat"><b><?= count($rfTemplates) ?></b><span>templates</span></div>
    <div class="stat"><b><?= count(array_filter($reels, fn($r) => $r['star'] !== '')) ?></b><span>with a ★ book</span></div>
    <div class="stat"><b id="rfposted"><?= count(array_intersect_key($rfPosted, array_flip(array_column($reels, 'id')))) ?></b><span>posted on Instagram</span></div>
  </div>
  <div class="steps">
    <div class="card step">
      <h3><span class="num">1</span>Check the words</h3>
      <p>The words on screen are in <b>book_lines.csv</b>, one row per book. Rewrite what sounds wrong in Excel, put your name in <i>checked</i>, and save it back in <code>reels-factory\</code>.</p>
      <a class="btn" href="?action=reelslines">⬇ book_lines.csv</a>
    </div>
    <div class="card step">
      <h3><span class="num">2</span>Make the reels</h3>
      <p><b>Pictures</b> remakes the templates from the examples and one picture per reel (about 20 seconds), to check the words. <b>Videos</b> makes the real reels (about 7 minutes); you can keep using the page meanwhile.</p>
      <form id="rfmake"><select name="template"><option value="">All 3 kinds</option><?php foreach ($rfKinds as $k => $v): ?><option value="<?= $k ?>"><?= h($v) ?></option><?php endforeach ?></select> <button class="btn primary" type="submit">Make the reels</button> <button class="btn" type="button" id="rfvideo">🎬 Make the videos</button></form>
      <div class="result" id="rfres"></div>
    </div>
    <div class="card step">
      <h3><span class="num">3</span>Download the reel files</h3>
      <p><b>reels.csv</b>: one row per reel with a suggested date (one a day at 17:30 Madrid, ★ books and Christmas first; the rest in reserve), its file, caption (5 hashtags) and shop link with tracking.</p>
      <a class="btn" href="?action=reelscsv">⬇ reels.csv</a> <a class="btn" href="?action=reelslists" title="One row per day: date, list name, how many books, the books. For Excel or the boss.">⬇ Lists calendar</a> <a class="btn" href="?action=reelsmc" title="The 28 dated reels in Metricool's format. Metricool fetches the videos from GitHub, so push the reels\ folder first (factory.py --copy-online).">⬇ Metricool</a>
    </div>
  </div>
<?php if ($rfLines): ?>
  <details class="card" id="rfwords" style="margin-top:14px">
    <summary><b>✎ Words on screen</b> <span class="when"><?= count(array_filter($rfLines, fn($r) => trim($r['checked']) !== '')) ?> of <?= count($rfLines) ?> books checked by the team. Pick a book, rewrite, save: your name goes in "checked".</span></summary>
    <form id="rfwform" style="display:grid;gap:8px;margin-top:10px">
      <select name="book" id="rfwbook" data-noi18n><?php foreach ($rfLines as $r): ?><option value="<?= h($r['book']) ?>"><?= trim($r['checked']) !== '' ? '✓ ' : '' ?><?= h($r['book']) ?></option><?php endforeach ?></select>
      <?php foreach (['pitch' => 'Pitch: one line, who wants what (book card + first beat of the review), max 150', 'story' => 'Story: what happens, ending with a question', 'format' => 'Format and feeling', 'when' => 'When to read it + something to ask or do after'] as $f => $label): ?>
      <label><span class="when"><?= h($label) ?> · <span class="rfwn" data-f="<?= $f ?>" style="font-weight:700"></span></span><textarea name="<?= $f ?>" rows="<?= $f === 'pitch' ? 2 : 3 ?>" style="width:100%;font:inherit" data-noi18n></textarea></label>
      <?php endforeach ?>
      <div><button class="btn primary" type="submit">Save and remake its pictures</button> <span class="when" id="rfwchk"></span></div>
    </form>
    <div class="result" id="rfwres"></div>
  </details>
<?php endif ?>
<?php if (!$reels): ?>
  <div class="card empty-box">No reels yet. Press <b>Make the reels</b>.</div>
<?php else: ?>
  <div style="margin:14px 0"><?php foreach (['' => 'All'] + $rfKinds as $k => $v): ?><button class="btn small rfk<?= $k === '' ? ' primary' : '' ?>" data-k="<?= $k ?>"><?= h($v) ?> <span class="n"><?= $k === '' ? count($reels) : count(array_filter($reels, fn($r) => $r['template'] === $k)) ?></span></button> <?php endforeach ?>
    <span style="display:inline-block;width:14px"></span><?php $rfDone = count(array_filter($reels, fn($r) => isset($rfPosted[$r['id']]))); foreach (['' => ['Any', count($reels)], 'todo' => ['Still to post', count($reels) - $rfDone], 'done' => ['Posted', $rfDone]] as $k => [$v, $n]): ?><button class="btn small rfp<?= $k === '' ? ' primary' : '' ?>" data-p="<?= $k ?>"><?= h($v) ?> <span class="n"><?= $n ?></span></button> <?php endforeach ?></div>
  <div class="grid" id="rfgrid">
  <?php foreach ($reels as $r): ?>
    <div class="card item" data-k="<?= h($r['template']) ?>" data-done="<?= isset($rfPosted[$r['id']]) ? 'done' : 'todo' ?>">
      <?php if ($r['video'] !== '' && is_file($RFOUT . '/' . $r['video'])): ?>
        <video src="<?= h($rfWeb . '/' . $r['video']) ?>" poster="<?= h($rfWeb . '/' . $r['cover']) ?>" controls preload="none" style="width:100%;border-radius:8px"></video>
      <?php else: ?>
        <img src="<?= h($rfWeb . '/' . $r['cover']) ?>" alt="<?= h($r['title']) ?>" loading="lazy" style="width:100%;border-radius:8px">
      <?php endif ?>
      <div data-noi18n><b><?= h($r['star']) ?> <?= h($r['title']) ?></b></div>
      <?php if (substr($r['date'] ?? '', 0, 10) === date('Y-m-d')): ?><div><span class="tag posted">Today</span></div><?php endif ?>
      <div class="when"><?= ($r['date'] ?? '') !== '' ? h(date('D j M', strtotime($r['date']))) . ' · ' . h(substr($r['date'], 11, 5)) . ' · ' : 'Reserve · ' ?><?= h($rfKinds[$r['template']] ?? $r['template']) ?> · <?= h($r['seconds']) ?> s<?= $r['lines_checked'] !== '' ? ' · ✓ ' . h($r['lines_checked']) : '' ?></div>
      <div class="acts"><button class="btn rfcopy" data-c="<?= h($r['caption']) ?>">Copy caption</button><a class="btn" href="<?= h($r['link']) ?>" target="_blank" rel="noopener">Shop page</a><?php $pz = $rfPosted[$r['id']] ?? null; ?><button class="btn rfpost<?= $pz ? ' primary' : '' ?>" data-id="<?= h($r['id']) ?>" title="Tick it once the reel is on Instagram; Move then leaves its date alone"><?= $pz ? '✔ Posted' : 'Mark as posted' ?></button></div>
      <?php if ($pz): ?><div class="when rfpz">✔ <span data-noi18n><?= h($pz['who']) ?></span> · <?= h(date('j M H:i', strtotime($pz['at']))) ?></div><?php endif ?>
    </div>
  <?php endforeach ?>
  </div>
<?php endif ?>
</section>

<?php $acts = read_act(); $actToday = array_filter($acts, fn($a) => date('Y-m-d', (int)$a['at']) === $today); $actPeople = array_values(array_unique(array_map(fn($a) => $a['who'], $acts))); sort($actPeople); ?>
<section class="tab" id="activity">
  <p class="intro">Everything done on this page: who made, checked, downloaded or exported what, and when. Newest first. Times are Madrid time. Copying text isn't logged.</p>
  <div class="stats">
    <div class="stat big"><b><?= count($actToday) ?></b><span>things done today</span></div>
    <div class="stat"><b><?= count(array_unique(array_map(fn($a) => $a['who'], $actToday))) ?></b><span>people today</span></div>
    <div class="stat"><b><?= count($acts) ?></b><span>in the log</span></div>
  </div>
  <div class="filters" style="position:static">
    <select id="actwho"><option value="">Everyone</option><?php foreach ($actPeople as $pp) echo '<option>' . h($pp) . '</option>'; ?></select>
    <span class="grp"><button class="chip on" data-aw="all">All dates</button><button class="chip" data-aw="today">Today</button></span>
    <a class="btn small" href="?action=activity_csv" style="margin-left:auto" title="The whole log as a spreadsheet">⬇ Download the log (CSV)</a>
  </div>
<?php if (!$acts): ?>
  <div class="empty-box"><b>Nothing logged yet.</b><br>Making, checking, downloading and exporting show up here, with the name of whoever did it.</div>
<?php else: ?>
  <table class="acttable"><thead><tr><th>When</th><th>Who</th><th>What</th><th>Result</th></tr></thead><tbody>
  <?php foreach ($acts as $a): $d = date('Y-m-d', (int)$a['at']); ?>
    <tr data-who="<?= h($a['who']) ?>" data-day="<?= $d ?>"><td><?= h(($d === $today ? 'Today' : date('D j M', (int)$a['at'])) . ', ' . date('H:i', (int)$a['at'])) ?></td><td data-noi18n><?= h($a['who']) ?></td><td><?= h($a['what']) ?></td><td><?= $a['ok'] === null ? '' : ($a['ok'] ? '<span style="color:var(--ok)">✔ OK</span>' : '<span style="color:var(--bad)">✖ Problems</span>') ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <p class="when" id="actempty" hidden>Nothing matches these filters.</p>
<?php endif; ?>
</section>
</main>

<div id="lb" role="dialog" aria-modal="true" aria-label="Large view"><button class="x">✕ Close</button><button class="nav prev" aria-label="Previous">‹</button><button class="nav next" aria-label="Next">›</button><div class="box"><div class="media" id="lbm"></div><div class="info" id="lbi"></div></div></div>
<div class="toast" id="toast"></div>

<script>
const PINS = <?= json_encode($pins, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
const REELS = <?= json_encode(array_values(array_map(fn($r) => ['title' => $r['title'], 'kind' => $r['template'], 'when' => $r['date'],
  'video' => $r['video'] !== '' && is_file($RFOUT . '/' . $r['video']) ? $rfWeb0 . '/' . $r['video'] : '', 'img' => $rfWeb0 . '/' . $r['cover'],
  'caption' => $r['caption'], 'link' => $r['link'], 'star' => $r['star'],
  'posted' => isset($rfPosted[$r['id']]) ? $rfPosted[$r['id']]['who'] : ''], array_filter($reels, fn($r) => ($r['date'] ?? '') !== ''))), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
const LINES = <?= json_encode(array_column($rfLines, null, 'book'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
const RKIND = {ficha: 'Book card', resena: 'Our review', lista: 'Book list'};
const IG = <?= json_encode($ig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
const TODAY = '<?= $today ?>';
const $ = s => document.querySelector(s), $$ = s => [...document.querySelectorAll(s)];
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const fmtDay = d => new Date(d + 'T12:00').toLocaleDateString('en-GB', {weekday: 'short', day: 'numeric', month: 'short'});
const fmtWhen = w => w ? fmtDay(w.slice(0, 10)) + ' · ' + w.slice(11, 16) : '';
const addDays = (d, n) => { const x = new Date(d + 'T12:00'); x.setDate(x.getDate() + n); return x.toISOString().slice(0, 10); };
const in7 = w => !!w && w.slice(0, 10) >= TODAY && w.slice(0, 10) < addDays(TODAY, 7);

// ---------- help panel: shown on the first visit, then only when asked ----------
const HELPKEY = 'publisher-help-hidden';
const help = $('#help');
help.hidden = localStorage.getItem(HELPKEY) !== '0'; // closed unless someone opened it with ? Help
$('#helpx').onclick = () => { help.hidden = true; localStorage.setItem(HELPKEY, '1'); };
$('#helpbtn').onclick = () => { help.hidden = !help.hidden; localStorage.setItem(HELPKEY, help.hidden ? '1' : '0'); if (!help.hidden) scrollTo(0, 0); };

// ---------- tabs ----------
function tab(t) {
  $$('.tabs button').forEach(b => b.classList.toggle('on', b.dataset.t === t));
  $$('.tab').forEach(s => s.classList.toggle('on', s.id === t));
  document.body.classList.toggle('ig', t === 'instagram');
  history.replaceState(null, '', '#' + t);
}
$$('.tabs button').forEach(b => b.onclick = () => tab(b.dataset.t));
if (['#pinterest', '#instagram', '#reels', '#activity'].includes(location.hash)) tab(location.hash.slice(1));

// ---------- reels ----------
const rfFilter = () => {
  const k = ($('.rfk.primary') || {dataset: {k: ''}}).dataset.k, p = ($('.rfp.primary') || {dataset: {p: ''}}).dataset.p;
  $$('#rfgrid .item').forEach(i => i.hidden = (k !== '' && i.dataset.k !== k) || (p !== '' && i.dataset.done !== p));
};
$$('.rfk').forEach(b => b.onclick = () => { $$('.rfk').forEach(x => x.classList.toggle('primary', x === b)); rfFilter(); });
$$('.rfp').forEach(b => b.onclick = () => { $$('.rfp').forEach(x => x.classList.toggle('primary', x === b)); rfFilter(); });
$$('.rfpost').forEach(b => b.onclick = async () => {
  const fd = new FormData(); fd.append('id', b.dataset.id); b.disabled = true;
  let j; try { j = await (await fetch('?action=reelposted', {method: 'POST', body: fd})).json(); } catch (e) { j = {ok: false, hint: FRIENDLY}; }
  b.disabled = false;
  if (!j.ok) { toast(j.hint || FRIENDLY); return; }
  b.classList.toggle('primary', j.on); b.textContent = j.on ? '✔ Posted' : 'Mark as posted';
  const n = $('#rfposted'); if (n) n.textContent = +n.textContent + (j.on ? 1 : -1);
  const it = b.closest('.item'); if (it) it.dataset.done = j.on ? 'done' : 'todo';
  const cd = $('.rfp[data-p="done"] .n'), ct = $('.rfp[data-p="todo"] .n');
  if (cd && ct) { cd.textContent = +cd.textContent + (j.on ? 1 : -1); ct.textContent = +ct.textContent + (j.on ? -1 : 1); }
});
$$('.rfcopy').forEach(b => b.onclick = async () => { try { await navigator.clipboard.writeText(b.dataset.c); b.textContent = 'Copied ✓'; } catch (e) { b.textContent = 'Copy failed'; } setTimeout(() => b.textContent = 'Copy caption', 1500); });
if ($('#rfwform')) {
  const f = $('#rfwform');
  const count = () => $$('.rfwn').forEach(b => { const n = f.elements[b.dataset.f].value.length; b.textContent = n + ' characters'; b.style.color = b.dataset.f === 'pitch' && n > 150 ? 'var(--bad)' : ''; });
  const load = () => { const r = LINES[f.book.value] || {}; ['pitch', 'story', 'format', 'when'].forEach(k => f.elements[k].value = r[k] || ''); $('#rfwchk').textContent = r.checked ? 'Checked by ' + r.checked : 'Draft: nobody has checked it yet'; count(); };
  f.book.onchange = load; f.oninput = count; load();
  f.onsubmit = async e => {
    e.preventDefault();
    const box = $('#rfwres'), j = await run('reelssave', new FormData(f), box, f.querySelector('button'), 'Saving…', 8);
    show(box, j.ok, j.ok ? '✔ Saved, with your name. Its pictures are remade; make the videos with the cmder line. Reloading…' : '✖ Not saved.', j);
    if (j.ok) setTimeout(() => { location.hash = 'reels'; location.reload(); }, 1500);
  };
}
async function rfPoll() {
  const box = $('#rfres'), btn = $('#rfvideo'); if (!btn) return;
  const j = await fetch('?action=rf_vstatus').then(r => r.json()).catch(() => null);
  if (!j) return;
  if (j.running) {
    sessionStorage.setItem('rfwatch', '1'); btn.disabled = true; btn.textContent = 'Making videos…';
    const pct = j.progress ? Math.round(j.progress[0] / j.progress[1] * 100) : 3;
    const mins = Math.max(0, Math.round((Date.now() / 1000 - j.started) / 60));
    box.className = 'result run';
    box.innerHTML = `Working… ${j.progress ? `reel ${j.progress[0]} of ${j.progress[1]}` : 'starting'} · ${mins} min so far. You can keep using the page.<div class="bar-p"><i style="width:${pct}%"></i></div>`;
    setTimeout(rfPoll, 3000);
  } else if (j.done && sessionStorage.getItem('rfwatch')) {
    sessionStorage.removeItem('rfwatch'); btn.disabled = false; btn.textContent = '🎬 Make the videos';
    show(box, j.ok, j.ok ? '✔ Videos made. Reloading…' : '✖ The videos could not be made.', {log: j.log, hint: /No module named/.test(j.log) ? 'Python is missing a tool. In cmder run: python -m pip install pillow imageio-ffmpeg' : ''});
    if (j.ok) setTimeout(() => { location.hash = 'reels'; location.reload(); }, 2000);
  }
}
if ($('#rfvideo')) {
  $('#rfvideo').onclick = async () => {
    const f = $('#rfmake');
    if (!confirm('Make the reel videos now? It takes about 7 minutes and replaces the reels already made. Nothing is published.')) return;
    const j = await fetch('?action=rf_vmake', {method: 'POST', body: new FormData(f)}).then(r => r.json()).catch(err => ({ok: false, hint: 'The page could not reach Laragon. Is it running?', log: String(err)}));
    if (!j.ok) { show($('#rfres'), false, '✖ Could not start.', j); return; }
    sessionStorage.setItem('rfwatch', '1'); rfPoll();
  };
  rfPoll();
}
if ($('#rfmake')) $('#rfmake').onsubmit = async e => {
  e.preventDefault();
  const box = $('#rfres'), j = await run('reelsmake', new FormData(e.target), box, e.target.querySelector('button'), 'Making…', 25);
  show(box, j.ok, j.ok ? '✔ Reels made. Reloading…' : '✖ The reels could not be made.', j);
  if (j.ok) setTimeout(() => location.reload(), 1200);
};

// ---------- move a stale plan forward: same pins/posts, starting tomorrow ----------
const TOMORROW = '<?= $tomorrow ?>';
$$('[data-roll]').forEach(b => b.onclick = () => {
  const ig = b.dataset.roll === 'ig', f = $(ig ? '#igmake' : '#gen'); if (!f) return;
  tab(ig ? 'instagram' : 'pinterest'); f.querySelector('[name=start]').value = TOMORROW;
  const nv = f.querySelector('[name=novideo]'); if (nv) nv.checked = true;
  let r = f.querySelector('[name=roll]'); if (!r) { r = document.createElement('input'); r.type = 'hidden'; r.name = 'roll'; f.appendChild(r); } r.value = '1';
  f.scrollIntoView({block: "center"}); f.requestSubmit(); r.remove();
});

if ($('#reelsmove')) $('#reelsmove').onclick = async e => {
  const box = $('#reelsmoveres'), j = await run('reelsmove', new FormData(), box, e.target, 'Moving…', 2);
  show(box, j.ok, j.ok ? '✔ The factory reels now start tomorrow (same reels, same order). Reloading…' : '✖ The reels could not be moved.', j);
  if (j.ok) setTimeout(() => location.reload(), 1500);
};

// ---------- self-test ----------
$('#stbtn').onclick = async e => {
  const box = $('#stres'), j = await run('selftest', new FormData(), box, e.target, 'Testing…', 6);
  if (!j.lines) { show(box, false, '✖ The self-test could not run.', j); return; }
  box.className = 'result ' + (j.ok ? 'ok' : 'bad');
  box.innerHTML = j.lines.map(l => `<div data-noi18n class="stline ${/^\s+->/.test(l) ? 'fix' : l.slice(0, 4)}">${esc(l)}</div>`).join('');
};

// ---------- books table: click a book to see its pins ----------
$$('.bookrow').forEach(r => r.onclick = () => {
  const q = $('#pq'); if (!q) return;
  tab('pinterest'); q.value = r.dataset.book; q.dispatchEvent(new Event('input'));
  q.scrollIntoView({block: 'start'});
});
const booksEl = $('#books'); if (booksEl) { booksEl.open = localStorage.getItem('publisher-books-open') === '1'; booksEl.ontoggle = () => localStorage.setItem('publisher-books-open', booksEl.open ? '1' : '0'); }

// ---------- light / dark: the computer's setting, unless chosen here ----------
$('#themebtn').onclick = () => {
  const dark = document.documentElement.dataset.theme ? document.documentElement.dataset.theme === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
  const t = dark ? 'light' : 'dark'; document.documentElement.dataset.theme = t; localStorage.setItem('publisher-theme', t);
};

// ---------- keyboard and screen readers: every clickable card works with Tab + Enter, every picture says what it is ----------
const CLICKABLE = '[data-i], .ovrow, .stat.click, .bookrow, .legend [data-b], #pprobstat, #missstat';
function a11y(root) {
  (root.querySelectorAll ? root : document).querySelectorAll(CLICKABLE).forEach(el => {
    if (!el.hasAttribute('tabindex')) { el.tabIndex = 0; el.setAttribute('role', 'button'); }
  });
  (root.querySelectorAll ? root : document).querySelectorAll('img[alt=""]').forEach(img => {
    const host = img.closest('[title], .item, .ovrow, .row');
    const t = host && (host.getAttribute('title') || (host.querySelector('.t, .tx b, h3') || {}).textContent);
    if (t) img.alt = t.trim().slice(0, 140);
  });
}
a11y(document);
new MutationObserver(ms => ms.forEach(m => m.addedNodes.forEach(n => n.nodeType === 1 && a11y(n.parentElement || n))))
  .observe(document.body, {childList: true, subtree: true});
document.addEventListener('keydown', e => {
  if ((e.key === 'Enter' || e.key === ' ') && e.target.matches && e.target.matches(CLICKABLE)) { e.preventDefault(); e.target.click(); }
  if (e.key === 'Tab' && cur) {  // keep Tab inside the large view while it is open
    const f = [...$('#lb').querySelectorAll('button, a[href], video')].filter(x => x.offsetParent);
    if (f.length && e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
    else if (f.length && !e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
  }
});

// ---------- your name (for the Activity tab) ----------
const NAMEKEY = 'publisher-name';
function setName(n) {
  n = (n || '').trim().slice(0, 40);
  if (n) { localStorage.setItem(NAMEKEY, n); document.cookie = 'pubname=' + encodeURIComponent(n) + ';path=/;max-age=31536000;SameSite=Lax'; }
  const w = $('#whoami'); w.hidden = !n; w.textContent = '👤 ' + n;
  $('#namebar').hidden = !!n || sessionStorage.getItem('publisher-name-later') === '1';
}
setName(localStorage.getItem(NAMEKEY));
$('#nameform').onsubmit = e => { e.preventDefault(); setName($('#nameinput').value); };
$('#namelater').onclick = () => { sessionStorage.setItem('publisher-name-later', '1'); $('#namebar').hidden = true; };
$('#whoami').onclick = () => { $('#nameinput').value = localStorage.getItem(NAMEKEY) || ''; sessionStorage.removeItem('publisher-name-later'); $('#namebar').hidden = false; $('#nameinput').focus(); };

// ---------- activity filters ----------
if ($('#actwho')) {
  let aw = 'all';
  const af = () => { let n = 0; const who = $('#actwho').value;
    $$('.acttable tbody tr').forEach(r => { const show = (!who || r.dataset.who === who) && (aw === 'all' || r.dataset.day === TODAY); r.hidden = !show; n += show; });
    if ($('#actempty')) $('#actempty').hidden = n > 0; };
  $('#actwho').onchange = af;
  $$('[data-aw]').forEach(b => b.onclick = () => { aw = b.dataset.aw; $$('[data-aw]').forEach(x => x.classList.toggle('on', x === b)); af(); });
}
$$('[data-go]').forEach(el => el.onclick = () => { tab(el.dataset.go); scrollTo(0, 0); });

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
    if (!list.length) { $(o.view).innerHTML = '<div class="empty-box">Nothing matches these filters.<br><button class="btn" data-reset>Show everything</button></div>'; return; }
    $(o.view).innerHTML = st.view === 'grid'
      ? '<div class="grid">' + list.map(([x, i]) => o.card(x, i)).join('') + '</div>'
      : calendar(list, o.thumb, o.undatedLabel);
  };
  $(o.q).oninput = draw;
  $$(o.root + ' .chip').forEach(c => c.onclick = () => { c.parentElement.querySelectorAll('.chip').forEach(x => x.classList.toggle('on', x === c)); if ('w' in c.dataset) st.w = c.dataset.w; if ('k' in c.dataset) st.k = c.dataset.k; draw(); });
  $$(o.root + ' .seg button').forEach(b => b.onclick = () => { $$(o.root + ' .seg button').forEach(x => x.classList.toggle('on', x === b)); st.view = b.dataset.v; draw(); });
  (o.selects || []).forEach(([sel, key]) => $(sel).onchange = e => { st[key] = e.target.value; draw(); });
  $(o.view).addEventListener('click', e => {
    if (!e.target.closest('[data-reset]')) return;
    $(o.q).value = ''; st.w = 'all'; st.k = ''; st.b = '';
    $$(o.root + ' .grp').forEach(g => g.querySelectorAll('.chip').forEach((c, n) => c.classList.toggle('on', n === 0)));
    (o.selects || []).forEach(([sel]) => { $(sel).value = ''; });
    $$('#plegend button').forEach(x => x.classList.remove('on'));
    draw();
  });
  $(o.view).onclick = e => {
    const cp = e.target.closest('[data-cp]');
    if (cp) { e.stopPropagation(); copy(o.data[+cp.closest('[data-i]').dataset.i], cp.dataset.cp); return; }
    const el = e.target.closest('[data-i]'); if (el) openLb(o.state, +el.dataset.i);
  };
  draw();
}

// ---------- Pinterest ----------
const pinState = {kind: 'pin', order: []};
const BCOL = ['#e60023', '#1f5fbf', '#1a7f37', '#b36f00', '#7a2fb5', '#0a7d8c', '#9c4a1a', '#5b636d'];
const BOARDS = [...new Set(PINS.map(p => p.boardTop))].sort();
const bcol = b => BCOL[BOARDS.indexOf(b) % BCOL.length];
const boardTag = p => `<span class="tag" style="background:${bcol(p.boardTop)}1a;color:${bcol(p.boardTop)}">${esc(p.boardTop)}</span>`;
const pinProblem = p => p.noImg || p.noLink;
const probTags = p => (p.noImg ? ' <span class="tag miss">No picture</span>' : '') + (p.noLink ? ' <span class="tag miss">No link</span>' : '');
if ($('#plegend')) $('#plegend').innerHTML = BOARDS.map(b => `<button data-board="${esc(b)}" title="Show only this board"><span class="bdot" style="background:${bcol(b)}"></span>${esc(b)}</button>`).join('');
if (PINS.length) setupList({
  root: '#pf', q: '#pq', count: '#pc', view: '#pview', data: PINS, state: pinState, undatedLabel: 'Launch pins: no date, they go live as soon as the file is uploaded',
  selects: [['#pb', 'b']],
  match: (p, st, q) => (!q || (p.title + ' ' + p.board + ' ' + p.keys).toLowerCase().includes(q)) && (!st.b || p.boardTop === st.b)
    && (st.w === 'all' || (st.w === 'today' && (!p.when || p.when.slice(0, 10) === TODAY)) || (st.w === 'week' && (!p.when || in7(p.when))) || (st.w === 'enero' && p.batch === 'enero') || (st.w === 'problems' && pinProblem(p))),
  thumb: (p, i) => `<div class="th" data-i="${i}" title="${esc((p.when ? p.when.slice(11) + ' · ' : '') + p.title + ' · ' + p.boardTop + (pinProblem(p) ? ' · MISSING ' + (p.noImg ? 'picture ' : '') + (p.noLink ? 'link' : '') : ''))}">${p.noImg ? '<div class="ph miss">!</div>' : `<img loading="lazy" src="${esc(p.img)}" alt="" style="border:2px solid ${bcol(p.boardTop)}">`}${p.when ? `<b style="background:${bcol(p.boardTop)}">${p.when.slice(11)}</b>` : ''}</div>`,
  card: (p, i) => `<div class="item" data-i="${i}">${p.noImg ? `<div class="ph miss">⚠ Picture missing<br><small>${esc(p.file || 'no file')}</small></div>` : `<img loading="lazy" src="${esc(p.img)}" alt="">`}<div class="b"><div class="t">${esc(p.title)}</div><div>${boardTag(p)}${probTags(p)}</div><div class="when">${p.when ? fmtWhen(p.when) : '<span class="tag live">Goes live on upload</span>'}</div>
    <div class="acts"><button class="btn" data-cp="title">Copy title</button><button class="btn" data-cp="desc">Copy description</button>${p.link ? '<button class="btn" data-cp="link">Copy link</button>' : ''}</div></div></div>`,
});

// ---------- Instagram ----------
if ($('#plegend')) $('#plegend').onclick = e => { const b = e.target.closest('[data-board]'); if (!b) return; const sel = $('#pb'); sel.value = sel.value === b.dataset.board ? '' : b.dataset.board; sel.dispatchEvent(new Event('change')); $$('#plegend button').forEach(x => x.classList.toggle('on', x.dataset.board === sel.value)); };
if ($('#pb')) $('#pb').addEventListener('change', () => $$('#plegend button').forEach(x => x.classList.toggle('on', x.dataset.board === $('#pb').value)));
if ($('#pprobstat')) $('#pprobstat').onclick = () => { $('#pf [data-w=problems]').click(); $('#pview').scrollIntoView({behavior: 'smooth'}); };
const igState = {kind: 'ig', order: []};
if ($('#missstat')) $('#missstat').onclick = () => { $('#if [data-w=missing]').click(); $('#iview').scrollIntoView({behavior: 'smooth'}); };
const TYPES = {REEL: '🎬 Reel', POST: '🖼 Post', STORY: '⏱ Story'};
const typeTag = p => `<span class="tag ${esc(p.type)}">${TYPES[p.type] || esc(p.type)}</span>`;
const missing = p => !p.img && !p.video;
const igMedia = (p, mini) => p.img ? `<img loading="lazy" src="${esc(p.img)}" alt="">`
  : `<div class="ph miss">${mini ? '!' : `⚠ Media missing<br><small>${esc(p.file.split('/').pop() || 'no file in the plan')}</small>`}</div>`;
const igWhen = p => p.state === 'today' ? 'Today' : p.state === 'backlog' ? 'Reserve' : fmtWhen(p.when);
const hashtags = t => (String(t || '').match(/#[\p{L}\p{N}_]+/gu) || []);
IG.forEach(p => { p.hashtags = hashtags(p.caption).join(' '); });
function copy(item, key) {
  const txt = item[key] || ''; if (!txt) { toast('Nothing to copy'); return; }
  navigator.clipboard.writeText(txt).then(() => toast({caption: 'Caption copied (with hashtags)', hashtags: 'Hashtags copied', link: 'Link copied', title: 'Title copied', desc: 'Description copied'}[key] || 'Copied'));
}
if (IG.length) setupList({
  root: '#if', q: '#iq', count: '#ic', view: '#iview', data: IG, state: igState, undatedLabel: 'No date: posts for today (any time) and reserve posts',
  match: (p, st, q) => (!q || (p.book + ' ' + p.caption).toLowerCase().includes(q)) && (!st.k || p.type === st.k)
    && (st.w === 'all' || (st.w === 'today' && (p.state === 'today' || (p.when || '').slice(0, 10) === TODAY)) || (st.w === 'week' && (p.state === 'today' || in7(p.when))) || (st.w === 'backlog' && p.state === 'backlog') || (st.w === 'missing' && missing(p))),
  thumb: (p, i) => `<div class="th ${esc(p.type)}" data-i="${i}" title="${esc((TYPES[p.type] || p.type) + ' · ' + p.book + (missing(p) ? ' · media missing' : ''))}">${igMedia(p, true)}<b>${esc((TYPES[p.type] || '?').split(' ')[0])}${p.when ? ' ' + p.when.slice(11) : ''}</b></div>`,
  card: (p, i) => `<div class="item" data-i="${i}">${igMedia(p)}<div class="b"><div>${typeTag(p)} <span class="tag ${p.state}">${igWhen(p)}</span>${missing(p) ? ' <span class="tag miss">Media missing</span>' : ''}</div><div class="t">${esc(p.book)}</div><div class="when">${esc(p.caption.slice(0, 110))}${p.caption.length > 110 ? '…' : ''}</div>
    <div class="acts">${p.caption ? '<button class="btn" data-cp="caption">Copy caption</button>' : '<span class="when">Stories have no caption</span>'}${p.link ? '<button class="btn" data-cp="link">Copy link</button>' : ''}</div></div></div>`,
});

// ---------- overview ----------
(function () {
  const end = addDays(TODAY, 7);
  const rows = [];
  PINS.forEach((p, i) => { const d = p.when ? p.when.slice(0, 10) : TODAY; if (d >= TODAY && d < end) rows.push({kind: 'pin', i, d, t: p.when ? p.when.slice(11) : '', note: p.when ? '' : 'launch pin', p}); });
  IG.forEach((p, i) => { if (p.state === 'backlog') return; const d = p.when ? p.when.slice(0, 10) : TODAY; if (d >= TODAY && d < end) rows.push({kind: 'ig', i, d, t: p.when ? p.when.slice(11) : '', note: p.when ? '' : 'any time today', p}); });
  REELS.forEach((p, i) => { const d = p.when.slice(0, 10); if (d >= TODAY && d < end) rows.push({kind: 'reel', i, d, t: p.when.slice(11, 16), note: 'reels factory', p}); });
  rows.sort((a, b) => (a.d + (a.t || '00:00')).localeCompare(b.d + (b.t || '00:00')));
  const wk = rows.filter(r => r.kind === 'reel'), left = wk.filter(r => !r.p.posted).length;
  $('#ov-reel').textContent = wk.length;
  if (wk.length && left < wk.length) $('#ov-reel').nextElementSibling.textContent = `factory reels this week, ${left} still to post`;
  $('#ov-today').textContent = rows.filter(r => r.d === TODAY).length;
  $('#ov-pin').textContent = rows.filter(r => r.kind === 'pin').length;
  $('#ov-ig').textContent = rows.filter(r => r.kind === 'ig').length;
  const ovPin = {kind: 'pin', order: rows.filter(r => r.kind === 'pin').map(r => r.i)};
  const ovIg = {kind: 'ig', order: rows.filter(r => r.kind === 'ig').map(r => r.i)};
  const ovReel = {kind: 'reel', order: rows.filter(r => r.kind === 'reel').map(r => r.i)};
  let only = '';
  const draw = () => {
    const list = rows.filter(r => !only || r.kind === only);
    if (!list.length) { $('#ovlist').innerHTML = `<div class="empty-box">${rows.length ? 'Nothing on this channel in the next 7 days.' : 'Nothing is planned for the next 7 days.<br>Make the pins on the Pinterest tab, or run the Instagram publisher.'}</div>`; return; }
    let html = '', day = '';
    list.forEach((r, k) => {
      if (r.d !== day) {
        day = r.d; const n = list.filter(x => x.d === day).length;
        html += `<h3 class="ovday">${day === TODAY ? 'Today' : day === addDays(TODAY, 1) ? 'Tomorrow' : ''} ${fmtDay(day)} <small>${n} ${n === 1 ? 'post' : 'posts'}</small></h3>`;
      }
      const p = r.p, pin = r.kind === 'pin', reel = r.kind === 'reel';
      const media = reel ? `<img loading="lazy" src="${esc(p.img)}" alt="">` : pin ? (p.noImg ? '<div class="ph miss">!</div>' : `<img loading="lazy" src="${esc(p.img)}" alt="">`) : igMedia(p, true);
      const what = reel ? `<span class="ch reel">Reel</span> <span class="tag">${esc(RKIND[p.kind] || p.kind)}</span>${p.posted ? ` <span class="tag posted">${localStorage.getItem('publisher-lang') === 'es' ? '✔ Publicado' : '✔ Posted'}</span>` : ''}` : pin ? `<span class="ch pin">Pinterest</span> ${boardTag(p)}` : `<span class="ch ig">Instagram</span> ${typeTag(p)}`;
      html += `<div class="ovrow" data-k="${r.kind}" data-i="${r.i}"><div class="tm">${r.t || '–'}<small>${r.note}</small></div>${media}<div class="tx"><b>${esc(reel ? (p.star ? '★ ' : '') + p.title : pin ? p.title : p.book)}</b>${what}</div></div>`;
    });
    $('#ovlist').innerHTML = html;
  };
  $$('#overview [data-ov]').forEach(c => c.onclick = () => { $$('#overview [data-ov]').forEach(x => x.classList.toggle('on', x === c)); only = c.dataset.ov; draw(); });
  $('#ovlist').onclick = e => { const r = e.target.closest('.ovrow'); if (r) openLb({pin: ovPin, ig: ovIg, reel: ovReel}[r.dataset.k], +r.dataset.i); };
  draw();
})();

// ---------- big preview ----------
let cur = null;
let lbFrom = null;
function openLb(state, i) { if (!cur) lbFrom = document.activeElement; cur = {state, i}; renderLb(); $('#lb').classList.add('on'); $('#lb .x').focus(); }
function renderLb() {
  const {state, i} = cur;
  if (state.kind === 'pin') {
    const p = PINS[i];
    $('#lbm').innerHTML = p.noImg ? `<div class="ph miss" style="width:300px;height:450px">⚠ Picture missing<br><small>${esc(p.file || 'no file')}</small></div>` : `<img src="${esc(p.img)}" alt="">`;
    $('#lbi').innerHTML = `<div class="row">${boardTag(p)}${p.board.includes('/') ? `<span class="tag">Section: ${esc(p.board.split('/').slice(1).join('/'))}</span>` : ''}${p.when ? `<span class="tag">${fmtWhen(p.when)}</span>` : '<span class="tag live">Goes live on upload</span>'}${probTags(p)}</div>
      <h3>${esc(p.title)}</h3><div class="txt">${esc(p.desc)}</div><div class="when"><b>Search words:</b> ${esc(p.keys)}</div>
      <div class="row"><button class="btn small primary" data-copy="title">Copy title</button><button class="btn small" data-copy="desc">Copy description</button>${p.link ? `<button class="btn small" data-copy="link">Copy link</button><a class="btn small" href="${esc(p.link)}" target="_blank" rel="noopener">Open shop page ↗</a>` : '<span class="tag miss">No shop link</span>'}</div>
      <div class="kbd">← → next / previous · Esc closes</div>`;
  } else if (state.kind === 'reel') {
    const p = REELS[i];
    $('#lbm').innerHTML = p.video ? `<video src="${esc(p.video)}" poster="${esc(p.img)}" controls autoplay muted playsinline></video>` : `<img src="${esc(p.img)}" alt="">`;
    $('#lbi').innerHTML = `<div class="row"><span class="ch reel">Reel</span><span class="tag">${esc(RKIND[p.kind] || p.kind)}</span><span class="tag">${fmtWhen(p.when.slice(0, 16).replace(' ', 'T'))}</span></div>
      <h3>${esc((p.star ? '★ ' : '') + p.title)}</h3><div class="txt">${esc(p.caption)}</div>
      <div class="row"><button class="btn small primary" data-copy="caption">Copy caption (with hashtags)</button><button class="btn small" data-copy="link">Copy link</button><a class="btn small" href="${esc(p.link)}" target="_blank" rel="noopener">Open link ↗</a></div>
      <div class="kbd">← → next / previous · Esc closes</div>`;
  } else {
    const p = IG[i];
    $('#lbm').innerHTML = p.video ? `<video src="${esc(p.video)}" ${p.img ? `poster="${esc(p.img)}"` : ''} controls autoplay muted playsinline></video>` : p.img ? `<img src="${esc(p.img)}" alt="">` : `<div class="ph miss" style="width:300px;height:450px">⚠ Media missing<br><small>${esc(p.file || 'no file in the plan')}</small></div>`;
    $('#lbi').innerHTML = `<div class="row">${typeTag(p)}<span class="tag">${p.state === 'backlog' ? 'Reserve (no date)' : igWhen(p)}</span>${missing(p) ? '<span class="tag miss">Media missing</span>' : ''}</div>
      <h3>${esc(p.book)}</h3>${p.caption ? `<div class="txt">${esc(p.caption)}</div>` : '<div class="when">Stories have no caption. ' + (p.link ? 'The link goes on the story as a link sticker.' : '') + '</div>'}
      ${p.hashtags ? `<div class="hashes">${p.hashtags.split(' ').map(h => `<span>${esc(h)}</span>`).join('')}</div>` : ''}
      <div class="row">${p.caption ? '<button class="btn small primary" data-copy="caption">Copy caption (with hashtags)</button>' : ''}${p.hashtags ? '<button class="btn small" data-copy="hashtags">Copy hashtags only</button>' : ''}${p.link ? '<button class="btn small" data-copy="link">Copy link</button>' : ''}${p.link ? `<a class="btn small" href="${esc(p.link)}" target="_blank" rel="noopener">Open link ↗</a>` : ''}</div>
      <div class="kbd">← → next / previous · Esc closes</div>`;
  }
}
function stepLb(d) { const o = cur.state.order, k = o.indexOf(cur.i); if (k < 0) return; cur.i = o[(k + d + o.length) % o.length]; renderLb(); }
function closeLb() { $('#lb').classList.remove('on'); $('#lbm').innerHTML = ''; cur = null; if (lbFrom && lbFrom.focus) lbFrom.focus(); lbFrom = null; }
$('#lb .x').onclick = closeLb; $('#lb .prev').onclick = () => stepLb(-1); $('#lb .next').onclick = () => stepLb(1);
$('#lb').onclick = e => { if (e.target.id === 'lb') closeLb(); };
$('#lbi').addEventListener('click', e => {
  const k = e.target.dataset.copy; if (!k) return;
  const item = cur.state.kind === 'pin' ? PINS[cur.i] : cur.state.kind === 'reel' ? REELS[cur.i] : IG[cur.i];
  copy(item, k);
});
document.addEventListener('keydown', e => { if (!cur) return; if (e.key === 'Escape') closeLb(); if (e.key === 'ArrowRight') stepLb(1); if (e.key === 'ArrowLeft') stepLb(-1); });
let toastT; function toast(t) { const el = $('#toast'); el.textContent = t; el.style.display = 'block'; clearTimeout(toastT); toastT = setTimeout(() => el.style.display = 'none', 1600); }

// ---------- buttons that run the python tools ----------
const FRIENDLY = 'Something went wrong on this computer. Reload the page and try once more. If it happens again, open Details and send that text to whoever looks after this page.';
async function run(action, body, box, btn, label, secs) {
  btn.disabled = true; const old = btn.textContent; btn.textContent = label;
  box.className = 'result run'; box.innerHTML = 'Working… <div class="bar-p"><i></i></div>';
  const bar = box.querySelector('i'); let t = 0; const tick = setInterval(() => { t++; bar.style.width = Math.min(95, t / secs * 100) + '%'; }, 1000);
  let r;
  try { r = await fetch('?action=' + action, {method: 'POST', body}); }
  catch (err) { return {ok: false, log: String(err), hint: 'The page could not reach Laragon. Is it running?'}; }
  const raw = await r.text();
  try { return JSON.parse(raw); }
  catch (err) { return {ok: false, log: 'HTTP ' + r.status + '\n' + raw.replace(/<[^>]+>/g, '').trim().slice(0, 2000), hint: FRIENDLY}; }
  finally { clearInterval(tick); btn.disabled = false; btn.textContent = old; }
}
function show(box, ok, msg, j) {
  if (!ok && !j.hint && !(j.problems && j.problems.length)) j = Object.assign({}, j, {hint: FRIENDLY});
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

// ---------- Instagram: make (background job with progress), check ----------
async function igPoll() {
  const box = $('#igmakeres'), btn = $('#igmake button');
  const j = await fetch('?action=ig_status').then(r => r.json()).catch(() => null);
  if (!j) return;
  if (j.running) {
    sessionStorage.setItem('igwatch', '1'); btn.disabled = true; btn.textContent = 'Making posts…';
    const pct = j.progress ? Math.round(j.progress[0] / j.progress[1] * 100) : 5;
    const mins = Math.max(0, Math.round((Date.now() / 1000 - j.started) / 60));
    box.className = 'result run';
    box.innerHTML = `Working… ${j.progress ? `item ${j.progress[0]} of ${j.progress[1]}` : 'starting'} · ${mins} min so far. You can keep using the page.<div class="bar-p"><i style="width:${pct}%"></i></div>`;
    setTimeout(igPoll, 3000);
  } else if (j.done && sessionStorage.getItem('igwatch')) {
    sessionStorage.removeItem('igwatch'); btn.disabled = false; btn.textContent = '▶ Make posts';
    const last = (j.log.trim().split('\n').pop() || '');
    show(box, j.ok, j.ok ? '✔ Posts made. ' + last.replace(/Open .*$/, '') + ' Reloading the page…' : '✖ The posts could not be made.', {log: j.log, hint: /No module named/.test(j.log) ? 'Python is missing a tool. In cmder run: pip install pillow imageio-ffmpeg' : ''});
    if (j.ok) setTimeout(() => location.reload(), 2500);
  }
}
if ($('#igmake')) {
  $('#igmake').onsubmit = async e => {
    e.preventDefault();
    const video = !e.target.novideo.checked;
    if (!confirm('Make all Instagram posts again?' + (video ? ' This renders every reel video and takes about 5 minutes.' : '') + ' It replaces the current posts and plan. Nothing is published.')) return;
    const box = $('#igmakeres');
    const j = await fetch('?action=ig_make', {method: 'POST', body: new FormData(e.target)}).then(r => r.json()).catch(err => ({ok: false, hint: 'The page could not reach Laragon. Is it running?', log: String(err)}));
    if (!j.ok) { show(box, false, '✖ Could not start.', j); return; }
    sessionStorage.setItem('igwatch', '1'); igPoll();
  };
  igPoll();
  const igcheck = async (urls, btn) => {
    const fd = new FormData(); if (urls) fd.append('urls', '1');
    const box = $('#igchkres'), j = await run('ig_check', fd, box, btn, 'Checking…', urls ? 45 : 2);
    show(box, j.ok, j.ok ? `✔ All ${j.rows} posts look ready${urls ? `, ${j.opened} links opened` : ''}.` : '✖ Not ready yet. Problems found:', j);
  };
  $('#igchk').onclick = e => igcheck(false, e.target); $('#igchkurls').onclick = e => igcheck(true, e.target);
}
</script>
<script>
// ---------- ES / EN switch: translates the page's own labels, never the pins' or posts' text ----------
(() => {
const ES = {
  // header, tabs, help
  'Publisher · Editorial Cuentos con Valores': 'Publicador · Editorial Cuentos con Valores',
  'Madrid time · only on this computer': 'hora de Madrid · solo en este ordenador',
  'Overview': 'Resumen', '⬇ Export everything': '⬇ Exportar todo', '? Help': '? Ayuda',
  'How to use this page': 'Cómo usar esta página',
  'shows what goes out today and over the next 7 days, on Pinterest and Instagram. Click any line to see the post large.': 'muestra lo que sale hoy y en los próximos 7 días, en Pinterest e Instagram. Haz clic en una línea para verla en grande.',
  'shows every pin. Switch between': 'muestra todos los pines. Cambia entre',
  ', filter by date or board, or search a book. The 3 steps at the top make the pins, check them, and download the files for Pinterest.': ', filtra por fecha o tablero, o busca un libro. Los 3 pasos de arriba crean los pines, los revisan y descargan los archivos para Pinterest.',
  'shows every reel 🎬, post 🖼 and story ⏱. Use': 'muestra cada reel 🎬, publicación 🖼 e historia ⏱. Usa',
  'to paste the text, hashtags included, into Instagram or Metricool.': 'para pegar el texto, con hashtags, en Instagram o Metricool.',
  'In the large view, use the ← → keys to move to the next post and Esc to close.': 'En la vista grande, usa las teclas ← → para pasar a la siguiente y Esc para cerrar.',
  'Nothing here publishes anything. Posts only go out once the files are uploaded to Pinterest or the plan is loaded in Metricool.': 'Nada de aquí publica nada. Solo se publica cuando los archivos se suben a Pinterest o el plan se carga en Metricool.',
  // overview
  'What goes out today and over the next 7 days, on both channels. Click any line to see the post large. Times are Madrid time.': 'Lo que sale hoy y en los próximos 7 días, en los dos canales. Haz clic en una línea para verla en grande. Horas de Madrid.',
  'go out today': 'salen hoy', 'ready for today': 'listas para hoy', 'The launch pins and today\'s posts, ready to upload': 'Los pines de lanzamiento y las publicaciones de hoy, listos para subir', 'go live today': 'salen hoy', 'Pinterest pins this week': 'pines de Pinterest esta semana', 'Instagram posts this week': 'publicaciones de Instagram esta semana',
  '✔ Ready': '✔ Listo', 'Check again': 'Revisar otra vez', '✖ Problems': '✖ Problemas', 'not checked yet': 'aún sin revisar',
  'last full check': 'última revisión completa', 'last quick check': 'última revisión rápida', 'links opened': 'enlaces abiertos',
  'pins changed since': 'los pines cambiaron después', 'posts changed since': 'las publicaciones cambiaron después',
  'Problems found in the last check:': 'Problemas en la última revisión:',
  '🖨 Weekly plan': '🖨 Plan semanal', 'Both channels': 'Los dos canales', 'Pinterest only': 'Solo Pinterest', 'Instagram only': 'Solo Instagram',
  'Today': 'Hoy', 'Tomorrow': 'Mañana', 'Week of': 'Semana del', 'Times are Madrid time': 'Horas de Madrid',
  // pinterest tab
  'Every pin the editorial will publish on Pinterest, with its picture, text, board and date. Click any pin to see it large. When you\'re happy, download the files and upload them in Pinterest (Settings → Bulk create Pins).': 'Todos los pines que la editorial publicará en Pinterest, con imagen, texto, tablero y fecha. Haz clic en un pin para verlo en grande. Cuando esté bien, descarga los archivos y súbelos en Pinterest (Configuración → Crear pines en bloque).',
  'pins in total': 'pines en total', 'scheduled, next 4 weeks': 'programados, próximas 4 semanas', 'January batch': 'lote de enero', 'boards': 'tableros',
  'pins last made': 'pines creados por última vez', 'never': 'nunca', 'every pin has a picture and link': 'todos los pines tienen imagen y enlace',
  'pins missing a picture or link (click)': 'pines sin imagen o enlace (clic)',
  'What to do': 'Qué hacer', 'Make the pins': 'Crear los pines', 'Check them': 'Revisarlos', 'Download and upload to Pinterest': 'Descargar y subir a Pinterest',
  'Builds every pin picture and the upload files from the book catalogue. Takes about 10–30 seconds and replaces the current pins.': 'Crea las imágenes de los pines y los archivos de subida a partir del catálogo. Tarda unos 10–30 segundos y sustituye los pines actuales.',
  'First scheduled day': 'Primer día programado', 'Also make the January batch': 'Crear también el lote de enero',
  'Advanced: where the pictures are hosted': 'Avanzado: dónde están alojadas las imágenes',
  '▶ Make pins': '▶ Crear pines', 'Making pins…': 'Creando pines…',
  'Checks the files against Pinterest\'s rules (titles, text length, dates). The full check also opens every picture and shop link.': 'Revisa los archivos con las reglas de Pinterest (títulos, longitud, fechas). La revisión completa también abre cada imagen y enlace de la tienda.',
  '✓ Quick check': '✓ Revisión rápida', 'Full check (1–2 min)': 'Revisión completa (1–2 min)', 'Full check (about 1 min)': 'Revisión completa (aprox. 1 min)', 'Checking…': 'Revisando…', 'Working…': 'Trabajando…',
  'Don\'t open and save these files in Excel: it breaks the accents.': 'No abras ni guardes estos archivos en Excel: rompe los acentos.',
  'not made yet': 'aún no creado', 'All pins': 'Todos los pines', 'Pins': 'Pines', 'No pins yet.': 'Aún no hay pines.',
  'Search a book or word…': 'Busca un libro o palabra…', 'All dates': 'Todas las fechas', 'This week': 'Esta semana', 'January': 'Enero',
  'Missing picture or link': 'Sin imagen o enlace', 'All boards': 'Todos los tableros', 'Calendar': 'Calendario', 'Grid': 'Cuadrícula',
  'Launch pins': 'Pines de lanzamiento', 'Next 4 weeks': 'Próximas 4 semanas', 'Everything': 'Todo',
  'Goes live on upload': 'Sale al subirlo', 'No picture': 'Sin imagen', 'No link': 'Sin enlace', 'No shop link': 'Sin enlace a la tienda',
  'Search words': 'Palabras de búsqueda', 'Section': 'Sección', 'Board': 'Tablero',
  'Upload first. No date, so they go live as soon as you upload.': 'Súbelo primero. Sin fecha, así que salen en cuanto lo subes.',
  'Upload second. Pinterest publishes each pin on its date.': 'Súbelo después. Pinterest publica cada pin en su fecha.',
  'Bedtime and Día de la Paz pins, 6–28 Jan. Upload in early January.': 'Pines de la hora de dormir y del Día de la Paz, 6–28 ene. Súbelo a principios de enero.',
  'Launch pins and the next 4 weeks in one file (no January).': 'Pines de lanzamiento y las próximas 4 semanas en un archivo (sin enero).',
  'One line per post: date, type, book, file, caption, link. Opens in Excel (view only, don\'t save).': 'Una línea por publicación: fecha, tipo, libro, archivo, texto, enlace. Se abre en Excel (solo para ver, no guardar).',
  'The same posts in Metricool\'s format, for scheduling.': 'Las mismas publicaciones en el formato de Metricool, para programarlas.',
  'What this page reads. For the tools, not for people.': 'Lo que lee esta página. Para las herramientas, no para personas.',
  'The Instagram publisher\'s own day-by-day preview.': 'La vista previa día a día del publicador de Instagram.',
  'Open ↗': 'Abrir ↗', '= short video': '= vídeo corto', '= picture in the feed': '= imagen en el feed', '= vertical picture, gone after 24 h': '= imagen vertical, desaparece a las 24 h',
  'Download this file for Pinterest bulk upload': 'Descarga este archivo para la subida en bloque a Pinterest',
  'Builds the reels, posts, stories and captions from the book catalogue, and the 4-week plan. With videos it takes about 5 minutes; you can keep using the page meanwhile. It replaces the current posts.': 'Crea los reels, publicaciones, historias y textos a partir del catálogo, y el plan de 4 semanas. Con vídeos tarda unos 5 minutos; puedes seguir usando la página mientras tanto. Sustituye las publicaciones actuales.',
  'Checks every post: its picture or video is there, captions have at most 5 hashtags and fit Instagram\'s limit, and no date has passed. The full check also opens every file address and shop link online.': 'Revisa cada publicación: que tenga su imagen o vídeo, que el texto tenga como máximo 5 hashtags y quepa en el límite de Instagram, y que ninguna fecha haya pasado. La revisión completa también abre cada archivo y enlace de la tienda en línea.',
  'Reels, posts and stories with their caption and date. Click any one to see it large (reels play). Red striped boxes are pictures or videos that haven\'t been made yet.': 'Reels, publicaciones e historias con su texto y fecha. Haz clic en una para verla en grande (los reels se reproducen). Los recuadros rayados en rojo son imágenes o vídeos que aún no se han creado.',
  'Launch pins: no date, they go live as soon as the file is uploaded': 'Pines de lanzamiento: sin fecha, salen en cuanto se sube el archivo',
  'No date: posts for today (any time) and reserve posts': 'Sin fecha: publicaciones para hoy (a cualquier hora) y de reserva',
  'Activity': 'Actividad', 'Everyone': 'Todos', 'things done today': 'acciones hoy', 'people today': 'personas hoy', 'in the log': 'en el registro',
  '⬇ Download the log (CSV)': '⬇ Descargar el registro (CSV)', 'Nothing logged yet.': 'Aún no hay nada registrado.', 'When': 'Cuándo', 'Who': 'Quién', 'What': 'Qué', 'Result': 'Resultado',
  '✔ OK': '✔ OK', 'Your name': 'Tu nombre', 'Save': 'Guardar', 'Not now': 'Ahora no', 'e.g. Ana': 'p. ej. Ana', 'Change your name': 'Cambiar tu nombre',
  'so the Activity tab shows who made, checked or downloaded what. It stays in this browser.': 'para que la pestaña Actividad muestre quién creó, revisó o descargó qué. Se guarda en este navegador.',
  'Everything done on this page: who made, checked, downloaded or exported what, and when. Newest first. Times are Madrid time. Copying text isn\'t logged.': 'Todo lo hecho en esta página: quién creó, revisó, descargó o exportó qué, y cuándo. Lo más reciente primero. Horas de Madrid. Copiar texto no se registra.',
  'Making, checking, downloading and exporting show up here, with the name of whoever did it.': 'Aquí aparecen las creaciones, revisiones, descargas y exportaciones, con el nombre de quien lo hizo.',
  'Made the pins': 'Pines creados', 'from': 'desde', ', with the January batch': ', con el lote de enero', 'Started making the Instagram posts': 'Empezó a crear las publicaciones de Instagram', ', with videos': ', con vídeos',
  'Pinterest quick check': 'Revisión rápida de Pinterest', 'Pinterest full check': 'Revisión completa de Pinterest', 'Instagram quick check': 'Revisión rápida de Instagram', 'Instagram full check': 'Revisión completa de Instagram',
  'Downloaded': 'Descargó', 'Exported everything (zip)': 'Exportó todo (zip)', 'Opened the weekly plan': 'Abrió el plan semanal', 'The whole log as a spreadsheet': 'Todo el registro como hoja de cálculo',
  'Who did what on this page, and when': 'Quién hizo qué en esta página, y cuándo',
  '⚠ Some dates have already passed.': '⚠ Algunas fechas ya han pasado.', 'Nothing is live yet, so move the plan to start tomorrow: same pins and posts, same order, new dates.': 'Aún no hay nada publicado, así que mueve el plan para empezar mañana: mismos pines y publicaciones, mismo orden, fechas nuevas.',
  '▶ Move the pins to start tomorrow': '▶ Mover los pines para empezar mañana', '▶ Move the Instagram plan to start tomorrow': '▶ Mover el plan de Instagram para empezar mañana',
  'pins are dated before now, and Pinterest refuses those.': 'pines tienen fecha pasada, y Pinterest los rechaza.', 'pin is dated before now, and Pinterest refuses those.': 'pin tiene fecha pasada, y Pinterest lo rechaza.',
  'Instagram posts are dated before now.': 'publicaciones de Instagram tienen fecha pasada.', 'factory reels are dated before now.': 'reels de la fábrica tienen fecha pasada.', 'factory reel is dated before now.': 'reel de la fábrica tiene fecha pasada.', '▶ Move the factory reels to start tomorrow': '▶ Mover los reels de la fábrica para empezar mañana', 'Moving…': 'Moviendo…', '✔ The factory reels now start tomorrow (same reels, same order). Reloading…': '✔ Los reels de la fábrica empiezan mañana (los mismos, en el mismo orden). Recargando…', '✖ The reels could not be moved.': '✖ No se pudieron mover los reels.', 'Moved the factory reels to start on': 'Movió los reels de la fábrica para empezar el', 'Mark as posted': 'Marcar como publicado', '⬇ Lists calendar': '⬇ Calendario de listas', 'Still to post': 'Por publicar', 'Posted': 'Publicados', 'Any': 'Todos', '✔ Posted': '✔ Publicado', 'posted on Instagram': 'publicados en Instagram', 'Tick it once the reel is on Instagram; Move then leaves its date alone': 'Márcalo cuando el reel esté en Instagram; Mover ya no cambia su fecha', 'Marked as posted:': 'Marcado como publicado:', 'Unmarked as posted:': 'Desmarcado como publicado:', 'Type your name at the top first': 'Escribe primero tu nombre arriba', 'Instagram post is dated before now.': 'publicación de Instagram tiene fecha pasada.',
  '🩺 Self-test': '🩺 Autoprueba', 'Testing…': 'Probando…', '✖ The self-test could not run.': '✖ No se pudo hacer la autoprueba.',
  'Checks pins, Instagram, the catalogue and this page in about 5 seconds. Only reads.': 'Revisa pines, Instagram, el catálogo y esta página en unos 5 segundos. Solo lee.',
  'shows who made, checked or downloaded what, and when.': 'muestra quién creó, revisó o descargó qué, y cuándo.', 'on the Overview checks everything in a few seconds.': 'en el Resumen lo revisa todo en unos segundos.',
  'Books: what\'s planned for each one': 'Libros: lo planificado para cada uno', 'Book': 'Libro', 'Pinterest pins': 'Pines de Pinterest', 'Next pin': 'Próximo pin', 'Next post': 'Próxima publicación',
  'Click a book to see its pins. "Launch" pins go live as soon as the file is uploaded; Instagram "reserve" posts have no date yet.': 'Haz clic en un libro para ver sus pines. Los pines de "lanzamiento" salen en cuanto se sube el archivo; las publicaciones de "reserva" de Instagram aún no tienen fecha.',
  'books': 'libros', '★ books:': 'libros ★:', 'Instagram posts': 'publicaciones de Instagram', 'with nothing planned': 'sin nada planificado', 'launch': 'lanzamiento', 'reserve': 'reserva', "Show this book's pins": 'Ver los pines de este libro',
  'Light or dark page (this browser only)': 'Página clara u oscura (solo este navegador)',
  'Large view': 'Vista grande', 'Previous': 'Anterior', 'Next': 'Siguiente', 'Hide help': 'Ocultar ayuda', 'Light or dark page': 'Página clara u oscura',
  'Moved the pins to start': 'Movió los pines para empezar', 'Moved the Instagram plan to start': 'Movió el plan de Instagram para empezar',
  'Moved the factory reels to start': 'Movió los reels de la fábrica para empezar', 'launch pin': 'pin de lanzamiento',
  'Moved the pins to start on': 'Movió los pines para empezar el', 'Moved the Instagram plan to start on': 'Movió el plan de Instagram para empezar el',
  '🏠 Home': '🏠 Inicio', 'The simple screen with the big buttons': 'La pantalla sencilla con los botones grandes',
  // instagram tab
  'Make the posts': 'Crear las publicaciones', 'First day of the plan': 'Primer día del plan', 'Keep the reels already made (fast)': 'Mantener los reels ya creados (rápido)',
  'Advanced: where the files will be online': 'Avanzado: dónde estarán los archivos en línea', '▶ Make posts': '▶ Crear publicaciones', 'Last made:': 'Creado por última vez:',
  'Download the plan': 'Descargar el plan', 'For loading into Metricool or checking by hand. Nothing here publishes anything.': 'Para cargar en Metricool o revisar a mano. Nada de aquí publica nada.',
  'Plan as a spreadsheet': 'Plan en hoja de cálculo', 'Plan for Metricool': 'Plan para Metricool', 'Plan as data': 'Plan como datos', 'Preview page': 'Página de vista previa',
  'The plan': 'El plan', 'All posts': 'Todas las publicaciones', 'reels': 'reels', 'posts': 'publicaciones', 'stories': 'historias', 'pins': 'pines',
  'in reserve (no date)': 'en reserva (sin fecha)', 'media missing (click to see)': 'faltan archivos (clic para ver)', 'all media ready': 'todos los archivos listos',
  'All types': 'Todos los tipos', '🎬 Reels': '🎬 Reels', '🖼 Posts': '🖼 Publicaciones', '⏱ Stories': '⏱ Historias', 'Reserve': 'Reserva', 'Reserve (no date)': 'Reserva (sin fecha)', 'No date': 'Sin fecha', 'Media missing': 'Faltan archivos',
  'Post': 'Publicación', 'Story': 'Historia', 'post': 'publicación',
  // lightbox, copy, empty states
  '✕ Close': '✕ Cerrar', 'Copy title': 'Copiar título', 'Copy description': 'Copiar descripción', 'Copy link': 'Copiar enlace', 'Copy caption': 'Copiar texto',
  'Copy caption (with hashtags)': 'Copiar texto (con hashtags)', 'Copy hashtags only': 'Copiar solo hashtags', 'Open link': 'Abrir enlace', 'Open shop page': 'Abrir página de la tienda',
  'Title copied': 'Título copiado', 'Description copied': 'Descripción copiada', 'Link copied': 'Enlace copiado', 'Caption copied (with hashtags)': 'Texto copiado (con hashtags)',
  'Hashtags copied': 'Hashtags copiados', 'Copied': 'Copiado', 'Nothing to copy': 'Nada que copiar',
  'Nothing matches these filters.': 'Nada coincide con estos filtros.', 'Show everything': 'Mostrar todo', 'Showing': 'Mostrando', 'of': 'de', '⚠ Picture missing': '⚠ Falta la imagen', 'no file': 'sin archivo', 'Python was not found.': 'No se encuentra Python.',
  'Stories have no caption.': 'Las historias no llevan texto.', 'The link goes on the story as a link sticker.': 'El enlace va en la historia como sticker de enlace.',
  // results and errors
  '✔ Pins made. Reloading the page…': '✔ Pines creados. Recargando la página…', '✖ The pins could not be made.': '✖ No se pudieron crear los pines.',
  '✔ Ready for Pinterest bulk upload.': '✔ Listo para la subida en bloque a Pinterest.', '✖ Not ready yet. Problems found:': '✖ Aún no está listo. Problemas encontrados:',
  '✖ The posts could not be made.': '✖ No se pudieron crear las publicaciones.', '✖ Could not start.': '✖ No se pudo empezar.', 'Details': 'Detalles',
  'The page could not reach Laragon. Is it running?': 'La página no llega a Laragon. ¿Está encendido?',
  'Something went wrong on this computer. Reload the page and try once more. If it happens again, open Details and send that text to whoever looks after this page.': 'Algo falló en este ordenador. Recarga la página e inténtalo otra vez. Si se repite, abre Detalles y envía ese texto a quien mantiene esta página.',
  'Make all pins again? This replaces the current pictures and upload files.': '¿Crear todos los pines otra vez? Sustituye las imágenes y archivos de subida actuales.',
  // reels factory (Reels tab, words on screen, overview)
  'Reels in the style of': 'Reels al estilo de',
  ': 4 of its pages were saved once as examples, the harness turns them into 3 templates, and the factory fills them with our books. Nothing here browses the site or publishes anything.': ': 4 de sus páginas se guardaron una vez como ejemplos, el harness las convierte en 3 plantillas y la fábrica las rellena con nuestros libros. Nada de aquí navega por esa web ni publica nada.',
  'example pages': 'páginas de ejemplo', 'templates': 'plantillas', 'with a ★ book': 'con un libro ★',
  'Check the words': 'Revisa las palabras', 'The words on screen are in': 'Las palabras en pantalla están en',
  ', one row per book. Rewrite what sounds wrong in Excel, put your name in': ', una fila por libro. Reescribe lo que no suene bien en Excel, pon tu nombre en',
  ', and save it back in': ' y guárdalo de nuevo en',
  'Make the reels': 'Crear los reels',
  'Pictures': 'Imágenes', 'Videos': 'Vídeos',
  'remakes the templates from the examples and one picture per reel (about 20 seconds), to check the words.': 'rehace las plantillas a partir de los ejemplos y una imagen por reel (unos 20 segundos), para revisar las palabras.',
  'makes the real reels (about 7 minutes); you can keep using the page meanwhile.': 'crea los reels de verdad (unos 7 minutos); puedes seguir usando la página mientras tanto.',
  '🎬 Make the videos': '🎬 Crear los vídeos', 'Making videos…': 'Creando vídeos…', '✔ Videos made. Reloading…': '✔ Vídeos creados. Recargando…',
  '✖ The videos could not be made.': '✖ No se pudieron crear los vídeos.',
  'Make the reel videos now? It takes about 7 minutes and replaces the reels already made. Nothing is published.': '¿Crear ahora los vídeos de los reels? Tarda unos 7 minutos y sustituye los reels ya hechos. No se publica nada.',
  'The reel videos are already being made. Wait for it to finish.': 'Ya se están creando los vídeos. Espera a que termine.',
  'All 3 kinds': 'Los 3 tipos', 'Book card': 'Ficha del libro', 'Our review': 'Nuestra reseña', 'Book list': 'Lista de libros', 'Factory reels': 'Reels de la fábrica', 'Next reel': 'Próximo reel', 'Factory reel': 'Reel de la fábrica',
  'Download the reel files': 'Descarga los archivos de los reels',
  ': one row per reel with a suggested date (one a day at 17:30 Madrid, ★ books and Christmas first; the rest in reserve), its file, caption (5 hashtags) and shop link with tracking.': ': una fila por reel con fecha sugerida (uno al día a las 17:30 de Madrid, primero los libros ★ y Navidad; el resto en reserva), su archivo, texto (5 hashtags) y enlace a la tienda con seguimiento.',
  "The 28 dated reels in Metricool's format. Metricool fetches the videos from GitHub, so push the reels\\ folder first (factory.py --copy-online).": 'Los 28 reels con fecha en el formato de Metricool. Metricool descarga los vídeos de GitHub: sube antes la carpeta reels\\ (factory.py --copy-online).',
  'All': 'Todos', 'Shop page': 'Página de la tienda', 'Reserve': 'Reserva', 'No reels yet. Press': 'Aún no hay reels. Pulsa',
  '✎ Words on screen': '✎ Palabras en pantalla',
  'Pitch: one line, who wants what (book card + first beat of the review), max 150': 'Gancho: una línea, quién quiere qué (ficha + primer bloque de la reseña), máx. 150',
  'Story: what happens, ending with a question': 'Historia: qué pasa, terminando con una pregunta',
  'Format and feeling': 'Formato y sensación', 'When to read it + something to ask or do after': 'Cuándo leerlo + algo que preguntar o hacer después',
  'Save and remake its pictures': 'Guardar y rehacer sus imágenes', 'Draft: nobody has checked it yet': 'Borrador: nadie lo ha revisado aún',
  '✔ Reels made. Reloading…': '✔ Reels creados. Recargando…', '✖ The reels could not be made.': '✖ No se pudieron crear los reels.',
  '✔ Saved, with your name. Its pictures are remade; make the videos with the cmder line. Reloading…': '✔ Guardado, con tu nombre. Sus imágenes ya están rehechas; crea los vídeos con la línea de cmder. Recargando…',
  '✖ Not saved.': '✖ No se ha guardado.', 'Making…': 'Creando…', 'Saving…': 'Guardando…',
  'Pick a book from the list': 'Elige un libro de la lista', 'Type your name at the top first: it goes in "checked"': 'Escribe primero tu nombre arriba: va en «checked»',
  'factory reels this week': 'reels de la fábrica esta semana', 'Reels only': 'Solo reels', 'reels factory': 'fábrica de reels', 'Reel': 'Reel',
  'Reels made from the pequenolector.es examples': 'Reels hechos a partir de los ejemplos de pequenolector.es',
  'Open link ↗': 'Abrir enlace ↗',
  // weekdays and months (dates written by the page)
  'Monday': 'lunes', 'Tuesday': 'martes', 'Wednesday': 'miércoles', 'Thursday': 'jueves', 'Friday': 'viernes', 'Saturday': 'sábado', 'Sunday': 'domingo',
  'Mon': 'lun', 'Tue': 'mar', 'Wed': 'mié', 'Thu': 'jue', 'Fri': 'vie', 'Sat': 'sáb', 'Sun': 'dom',
  'December': 'diciembre', 'Dec': 'dic', 'Jan': 'ene', 'Feb': 'feb', 'today': 'hoy',
};
const keys = Object.keys(ES).sort((a, b) => b.length - a.length);
const rx = new RegExp(keys.map(k => (/^\w/.test(k) ? '\\b' : '') + k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + (/\w$/.test(k) ? '\\b' : '')).join('|'), 'g');
const PAT = [[/✔ All (\d+) posts look ready/g, '✔ Las $1 publicaciones están listas'], [/, (\d+) links opened/g, ', $1 enlaces abiertos'],
  [/✔ Posts made\./g, '✔ Publicaciones creadas.'], [/reel (\d+) of (\d+) · (\d+) min so far\. You can keep using the page\./g, 'reel $1 de $2 · $3 min hasta ahora. Puedes seguir usando la página.'], [/Reloading the page…/g, 'Recargando la página…'],
  [/(\d+) of (\d+) books checked by the team\. Pick a book, rewrite, save: your name goes in "checked"\./g, '$1 de $2 libros revisados por el equipo. Elige un libro, reescribe y guarda: tu nombre va en «checked».'],
  [/factory reels this week, (\d+) still to post/g, 'reels de la fábrica esta semana, $1 por publicar'], [/(\d+) characters/g, '$1 caracteres'], [/Checked by /g, 'Revisado por '],
  [/The pitch is (\d+) characters: keep it to 150 \(one line, like pequenolector\)/g, 'El gancho tiene $1 caracteres: déjalo en 150 (una línea, como pequenolector)'],
  [/The "(\w+)" line is empty/g, 'La línea «$1» está vacía']];
const tr = s => { if (s.trim() === 'and') return s.replace('and', 'y'); for (const [r, t] of PAT) s = s.replace(r, t); return s.replace(rx, m => ES[m] ?? m); };
const SKIP = 'script,style,pre,code,textarea,.txt,.t,.tx,.hashes,.when b,#lbi h3,[data-noi18n]';
const isEs = () => localStorage.getItem('publisher-lang') === 'es';
function walk(root) {
  if (root.nodeType === 3) { const p = root.parentElement; if (p && !p.closest(SKIP)) { const t = tr(root.nodeValue); if (t !== root.nodeValue) root.nodeValue = t; } return; }
  if (root.nodeType !== 1 || root.closest(SKIP)) return;
  for (const a of ['title', 'placeholder', 'aria-label']) if (root.hasAttribute(a)) { const t = tr(root.getAttribute(a)); if (t !== root.getAttribute(a)) root.setAttribute(a, t); }
  for (const c of [...root.childNodes]) walk(c);
}
const btn = document.createElement('button');
btn.className = 'btn small'; btn.id = 'langbtn'; btn.setAttribute('data-noi18n', '');
btn.textContent = isEs() ? 'EN' : 'ES'; btn.title = isEs() ? 'Show this page in English' : 'Ver esta página en español';
btn.onclick = () => { localStorage.setItem('publisher-lang', isEs() ? 'en' : 'es'); location.reload(); };
document.querySelector('header').insertBefore(btn, document.getElementById('helpbtn'));
if (!isEs()) return;
document.documentElement.lang = 'es';
const _confirm = window.confirm.bind(window); window.confirm = m => _confirm(tr(String(m)));
walk(document.body);
new MutationObserver(ms => { for (const m of ms) { if (m.type === 'characterData') walk(m.target); else m.addedNodes.forEach(walk); } })
  .observe(document.body, {childList: true, subtree: true, characterData: true});
})();
</script>
</body>
</html>
