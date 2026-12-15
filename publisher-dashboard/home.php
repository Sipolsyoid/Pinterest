<?php
/*
 * The simple home screen: one answer ("ready" or "fix the dates") and three big buttons.
 * Shown by index.php before its own page, unless the address has ?all (the full dashboard with every tool).
 * Uses the data index.php has already read ($pins, $ig, $reels, $pastPins, $pastIg, $pastReels ...) and its actions.
 */
$stale = $pastPins + $pastIg + $pastReels;
$weekEnd = date('Y-m-d\TH:i', strtotime('+7 days'));
$inWeek = fn($w) => $w && $w >= $nowM && $w < $weekEnd;
$weekN = count(array_filter($pins, fn($p) => $inWeek($p['when']))) + count(array_filter($ig, fn($p) => $inWeek($p['when'])))
       + count(array_filter($reels, fn($r) => $inWeek(str_replace(' ', 'T', (string)($r['date'] ?? ''))) && !isset($rfPosted[$r['id']])));
$lastChecks = array_filter([$last ?? null, $lastIg ?? null]);
$problems = (bool)array_filter($lastChecks, fn($c) => !$c['ok']);
$state = $stale ? 'fix' : ($problems ? 'bad' : ($weekN === 0 ? 'empty' : 'ok'));
$fixSteps = array_values(array_filter([
    $pastPins ? ['pin', '📌', 'Pinterest', 'Pinterest'] : null,
    ($pastIg && $igHasTool) ? ['ig', '📸', 'Instagram', 'Instagram'] : null,
    $pastReels ? ['reels', '🎬', 'Reels', 'Reels'] : null,
]));
$days = ['Monday' => 'lunes', 'Tuesday' => 'martes', 'Wednesday' => 'miércoles', 'Thursday' => 'jueves', 'Friday' => 'viernes', 'Saturday' => 'sábado', 'Sunday' => 'domingo'];
$months = ['January' => 'enero', 'February' => 'febrero', 'March' => 'marzo', 'April' => 'abril', 'May' => 'mayo', 'June' => 'junio', 'July' => 'julio', 'August' => 'agosto', 'September' => 'septiembre', 'October' => 'octubre', 'November' => 'noviembre', 'December' => 'diciembre'];
$dateEn = date('l j F');
$dateEs = strtr(date('l j \d\e F'), $days + $months);
$dateEs = mb_strtoupper(mb_substr($dateEs, 0, 1)) . mb_substr($dateEs, 1);
// Activity lines are saved in English; on the Spanish home they are shown in Spanish
function es_act(string $w): string {
    $mon = ['Jan' => 'ene', 'Feb' => 'feb', 'Mar' => 'mar', 'Apr' => 'abr', 'May' => 'may', 'Jun' => 'jun', 'Jul' => 'jul', 'Aug' => 'ago', 'Sep' => 'sep', 'Oct' => 'oct', 'Nov' => 'nov', 'Dec' => 'dic'];
    $w = preg_replace('/^Self-test( \(online\))?: (\d+) passed, (\d+) to look at, (\d+) failed$/', 'Revisión$1: $2 correctas, $3 para mirar, $4 fallos', $w);
    $w = strtr($w, [
        'Moved the pins to start' => 'Movió los pines para empezar', 'Moved the Instagram plan to start' => 'Movió el plan de Instagram para empezar',
        'Moved the factory reels to start' => 'Movió los reels para empezar', 'Made the pins' => 'Creó los pines',
        'Started making the Instagram posts' => 'Empezó a crear las publicaciones de Instagram', 'Opened the weekly plan' => 'Abrió el plan semanal',
        'Exported everything (zip)' => 'Exportó todo (zip)', 'Downloaded ' => 'Descargó ', 'Edited the reel words: ' => 'Editó los textos del reel: ',
        'Started the reel videos' => 'Empezó los vídeos de los reels', 'Made the reels (pictures)' => 'Creó los reels (imágenes)',
        ' full check' => ': revisión completa', ' quick check' => ': revisión rápida', ', with the January batch' => ', con el lote de enero',
        ' on ' => ' el ', ' from ' => ' desde el ', '(online)' => '(en línea)']);
    return preg_replace_callback('/\b(\d{1,2}) (Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\b/', fn($m) => $m[1] . ' ' . $mon[$m[2]], $w);
}
function t2(string $en, string $es): string { return '<span class="en">' . $en . '</span><span class="es">' . $es . '</span>'; }
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>(d=>{const l=localStorage.getItem('publisher-lang')==='es'?'es':'en';d.lang=l;d.classList.add(l);const t=localStorage.getItem('publisher-theme');if(t)d.dataset.theme=t})(document.documentElement)</script>
<title>Publisher · Cuentos con Valores</title>
<style>
:root{--ink:#1f2328;--muted:#5b636d;--bg:#f5f6f8;--card:#fff;--line:#e3e6ea;--ok:#1a7f37;--okbg:#e6f6ea;--warn:#9a5b00;--warnbg:#fff4d6;--bad:#cf222e;--badbg:#fdecee;--pin:#e60023;--ig:#c13584}
:root[data-theme=dark]{--ink:#e6e9ed;--muted:#9aa3ad;--bg:#14171b;--card:#1c2128;--line:#30363d;--okbg:#16301f;--warnbg:#33290f;--badbg:#3a1d20;--ok:#4cc26a;--bad:#ff7b72;--warn:#e0a32e;color-scheme:dark}
@media (prefers-color-scheme:dark){:root:not([data-theme=light]){--ink:#e6e9ed;--muted:#9aa3ad;--bg:#14171b;--card:#1c2128;--line:#30363d;--okbg:#16301f;--warnbg:#33290f;--badbg:#3a1d20;--ok:#4cc26a;--bad:#ff7b72;--warn:#e0a32e;color-scheme:dark}}
html.en .es,html.es .en{display:none}
*{box-sizing:border-box}
body{margin:0;font:20px/1.4 "Segoe UI",system-ui,-apple-system,Roboto,sans-serif;background:var(--bg);color:var(--ink)}
main{max-width:900px;margin:0 auto;padding:28px 20px 40px}
.top{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:22px}
.top h1{font-size:30px;margin:0;flex:1}.top .date{color:var(--muted);font-size:18px;width:100%;order:3}
.small{font:inherit;font-size:16px;font-weight:700;border:2px solid var(--line);background:var(--card);color:var(--ink);border-radius:99px;padding:8px 16px;cursor:pointer;text-decoration:none}
.status{border-radius:24px;padding:28px 30px;display:flex;align-items:center;gap:24px;margin-bottom:26px}
.status .face{font-size:84px;line-height:1}
.status b{display:block;font-size:34px;line-height:1.15}.status span.sub{display:block;font-size:20px;margin-top:6px}
.status.ok{background:var(--okbg);color:var(--ok)}.status.fix{background:var(--warnbg);color:var(--warn)}.status.bad{background:var(--badbg);color:var(--bad)}.status.empty{background:var(--warnbg);color:var(--warn)}
.status .sub{color:var(--ink)}
.big{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:18px}
.big button,.big a{font:inherit;font-size:26px;font-weight:800;border:0;border-radius:24px;padding:30px 20px;min-height:190px;cursor:pointer;text-decoration:none;
  display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;text-align:center;color:#fff;box-shadow:0 4px 0 rgba(0,0,0,.18);transition:transform .08s}
.big button:active,.big a:active{transform:translateY(3px);box-shadow:0 1px 0 rgba(0,0,0,.18)}
.big .i{font-size:64px;line-height:1}.big small{font-size:17px;font-weight:600;opacity:.92}
.b-fix{background:#d97706}.b-check{background:#1a7f37}.b-week{background:#1f5fbf}
.big button:disabled{opacity:.6;cursor:wait}
:focus-visible{outline:4px solid var(--ink);outline-offset:3px}
.result{display:none;margin-top:24px;border-radius:24px;padding:24px 28px;font-size:22px}
.result.on{display:block}.result.ok{background:var(--okbg)}.result.bad{background:var(--badbg)}.result.run{background:var(--card);border:2px solid var(--line)}
.result.yay{text-align:center;padding:30px 24px}.result .yayi{font-size:96px;line-height:1;margin-bottom:8px}
.result h2{margin:0 0 8px;font-size:30px}.result ul{margin:8px 0 0;padding-left:24px;font-size:19px}.result li{margin:6px 0}
.steps{display:flex;gap:14px;flex-wrap:wrap;margin-top:12px}.steps div{background:var(--card);border:2px solid var(--line);border-radius:16px;padding:10px 16px;font-weight:700}
.steps .done{border-color:var(--ok);color:var(--ok)}.steps .now{border-color:#d97706}.steps .err{border-color:var(--bad);color:var(--bad)}
.all{display:block;text-align:center;margin-top:34px}
.all a{display:inline-flex;align-items:center;gap:10px;font-size:21px;font-weight:800;color:var(--ink);text-decoration:none;background:var(--card);border:2px solid var(--line);border-radius:18px;padding:14px 26px}
.all a:hover{border-color:var(--muted)}.all small{font-size:15px;font-weight:600;color:var(--muted)}
.name{display:flex;gap:10px;align-items:center;flex-wrap:wrap;background:var(--card);border:2px solid var(--line);border-radius:18px;padding:14px 18px;margin-bottom:22px;font-size:19px}
.name input{font:inherit;padding:8px 12px;border:2px solid var(--line);border-radius:12px;background:var(--bg);color:var(--ink);min-width:0;flex:1}
.name button{font:inherit;font-weight:800;border:0;border-radius:12px;padding:9px 18px;background:#1a7f37;color:#fff;cursor:pointer}
[hidden]{display:none!important}
.nc{position:relative}.nc.star::before{content:'★';position:absolute;top:4px;left:8px;font-size:30px;color:#f5b301;text-shadow:0 1px 3px rgba(0,0,0,.5);z-index:1}
.checked{margin:-8px 4px 20px;font-size:17px;color:var(--muted)}.checked.none{color:var(--warn);font-weight:700}.checked.no{color:var(--bad);font-weight:700}.checked.look{color:var(--warn)}
.name .why{display:block;font-size:15px;color:var(--muted);font-weight:400}#me{cursor:pointer}
.help{margin-top:30px}.help h2{font-size:22px;margin:0 0 10px}
.help details{background:var(--card);border:2px solid var(--line);border-radius:16px;margin:8px 0;padding:12px 18px;font-size:18px}
.help summary{cursor:pointer;font-weight:700}.howto{font-size:18px;margin:12px 4px}.howto a{color:var(--ink);font-weight:700}.help p{margin:10px 0 2px;color:var(--muted)}
.status span.todo{display:block;font-size:20px;font-weight:700;margin-top:10px}
.nc{cursor:pointer}.nc:hover{border-color:var(--muted)}
:focus-visible{outline:4px solid #f59e0b!important;outline-offset:3px}
.ov{position:fixed;inset:0;background:rgba(0,0,0,.75);display:flex;align-items:center;justify-content:center;z-index:9;padding:16px}
.ov figure{margin:0;background:var(--card);border-radius:20px;padding:16px;max-width:min(520px,94vw);max-height:94vh;overflow:auto;text-align:center}
.ov img{max-width:100%;max-height:48vh;border-radius:12px;display:block;margin:0 auto}
.ov figcaption{font-size:19px;font-weight:700;margin:12px 0}
.ov pre{white-space:pre-wrap;text-align:left;font:inherit;font-size:15px;max-height:18vh;overflow:auto;background:var(--bg);border-radius:12px;padding:10px 12px;margin:0 0 12px}
.ov .copy{font:inherit;font-size:22px;font-weight:800;border:0;border-radius:16px;padding:14px 24px;background:#1a7f37;color:#fff;cursor:pointer;display:block;width:100%;margin-bottom:10px}
.today{margin-top:30px;background:var(--card);border:2px solid var(--line);border-radius:18px;padding:14px 20px;font-size:18px}
.today .seeall{float:right;font-size:16px;font-weight:700;color:var(--ink);display:inline-block;padding:12px 4px;margin:-12px 0}
#lang{min-height:44px}
.today ul{list-style:none;margin:8px 0 0;padding:0}.today li{margin:4px 0;color:var(--muted)}.today li b{color:var(--ink)}.today .tm{font-variant-numeric:tabular-nums;margin-right:6px}
.nxh{font-size:24px;margin:34px 0 12px}
.next{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
.nc{background:var(--card);border:2px solid var(--line);border-radius:18px;padding:10px;text-align:center}
.nc img,.nc .ph{width:100%;aspect-ratio:2/3;object-fit:cover;border-radius:12px;display:block;background:var(--bg)}
.nc .ph{display:flex;align-items:center;justify-content:center;font-size:48px}
.nc b{display:block;margin-top:8px;font-size:18px}
.ch{display:inline-block;margin-top:4px;padding:2px 12px;border-radius:99px;color:#fff;font-size:15px;font-weight:700}
.ch-pinterest{background:var(--pin)}.ch-instagram,.ch-reel{background:var(--ig)}
@media (max-width:600px){.next{grid-template-columns:repeat(2,1fr)}.name input{flex-basis:100%}.name button{flex:1}}
@media (max-width:600px){body{font-size:18px}.status{flex-direction:column;text-align:center;padding:22px}.status .face{font-size:64px}.status b{font-size:28px}.big button,.big a{min-height:150px;font-size:23px}}
</style>
</head>
<body>
<main>
  <div class="top">
    <h1><?= t2('Hello 👋', 'Hola 👋') ?></h1>
    <button class="small" id="lang" data-noi18n><?= t2('Español', 'English') ?></button>
    <div class="date"><?= t2(h($dateEn), h($dateEs)) ?><span id="me"></span></div>
  </div>

  <form class="name" id="namebar" hidden>
    <span>👤 <?= t2('What is your name?', '¿Cómo te llamas?') ?> <small class="why"><?= t2('So the team can see who did what.', 'Así el equipo ve quién hizo qué.') ?></small></span>
    <input id="nameinput" maxlength="40" autocomplete="given-name" aria-label="Name">
    <button type="submit"><?= t2('OK', 'Vale') ?></button>
  </form>

  <div class="status <?= $state ?>" id="status" role="status">
    <?php if ($state === 'ok'): ?>
      <div class="face">✅</div>
      <div><b><?= t2('Everything is ready', 'Todo está listo') ?></b>
        <span class="sub"><?= t2("$weekN posts planned for the next 7 days.", "$weekN publicaciones planificadas para los próximos 7 días.") ?></span>
        <span class="todo">👉 <?= t2('Nothing to do now. Open this page again tomorrow morning.', 'Ahora no hay nada que hacer. Vuelve a abrir esta página mañana por la mañana.') ?></span></div>
    <?php elseif ($state === 'empty'): ?>
      <div class="face">📭</div>
      <div><b><?= t2('Nothing planned for the next 7 days', 'No hay nada planificado para los próximos 7 días') ?></b>
        <span class="todo">👉 <?= t2('Open 🧰 All tools and press “Make the pins”, or ask the team.', 'Abre 🧰 Todas las herramientas y pulsa «Crear los pines», o pregunta al equipo.') ?></span></div>
    <?php elseif ($state === 'fix'): ?>
      <div class="face">⏰</div>
      <?php
        $pe = array_filter([$pastPins ? "$pastPins " . ($pastPins === 1 ? 'pin' : 'pins') : '', ($pastIg && $igHasTool) ? "$pastIg Instagram " . ($pastIg === 1 ? 'post' : 'posts') : '', $pastReels ? "$pastReels " . ($pastReels === 1 ? 'reel' : 'reels') : '']);
        $ps = array_filter([$pastPins ? "$pastPins " . ($pastPins === 1 ? 'pin' : 'pines') : '', ($pastIg && $igHasTool) ? "$pastIg " . ($pastIg === 1 ? 'publicación' : 'publicaciones') . ' de Instagram' : '', $pastReels ? "$pastReels " . ($pastReels === 1 ? 'reel' : 'reels') : '']);
        $join = fn(array $a, string $and) => count($a) > 1 ? implode(', ', array_slice($a, 0, -1)) . " $and " . end($a) : (string)reset($a);
      ?>
      <div><b><?= t2('Some dates have passed', 'Algunas fechas ya pasaron') ?></b>
        <?php if ($pe): ?><span class="sub"><?= t2(h($join($pe, 'and')) . ' with a date in the past.', h($join($ps, 'y')) . ' con fecha pasada.') ?></span><?php endif; ?>
        <span class="todo">👉 <?= t2('Press the orange button. It takes about 1 minute.', 'Pulsa el botón naranja. Tarda más o menos 1 minuto.') ?></span></div>
    <?php else: ?>
      <div class="face">⚠️</div>
      <div><b><?= t2('Something needs a look', 'Hay algo que revisar') ?></b>
        <span class="todo">👉 <?= t2('Press “Check everything” to see what.', 'Pulsa «Revisar todo» para ver qué.') ?></span></div>
    <?php endif; ?>
  </div>
  <?php
  // When was "Check everything" last pressed today, and by whom (from the Activity log)
  $lastTest = array_values(array_filter(read_act(300), fn($a) => strpos((string)$a['what'], 'Self-test') === 0 && date('Y-m-d', (int)$a['at']) === date('Y-m-d')))[0] ?? null;
  ?>
  <p class="checked <?= $lastTest ? ($lastTest['ok'] === false ? 'no' : (strpos((string)$lastTest['what'], ' 0 to look at') !== false ? 'yes' : 'look')) : 'none' ?>">
    <?php if ($lastTest): $who = $lastTest['who'] === '(no name)' ? null : $lastTest['who']; ?>
      🔍 <?= t2('Checked today at ' . date('H:i', (int)$lastTest['at']), 'Revisado hoy a las ' . date('H:i', (int)$lastTest['at'])) ?><?= $who ? ' · 👤 <span data-noi18n>' . h($who) . '</span>' : '' ?>
      · <?= t2(h($lastTest['what']), h(es_act($lastTest['what']))) ?>
    <?php else: ?>
      🔍 <?= t2('Nobody has pressed “Check everything” today yet. It takes 5 seconds.', 'Hoy nadie ha pulsado «Revisar todo» todavía. Tarda 5 segundos.') ?>
    <?php endif; ?>
  </p>

  <div class="big">
    <?php if ($stale): ?>
    <button class="b-fix" id="fix" data-tip-en="Moves every planned post so the plan starts tomorrow. Same posts, same order, same pictures. Nothing is published." data-tip-es="Mueve todas las publicaciones para que el plan empiece mañana. Mismas publicaciones, mismo orden, mismas imágenes. No se publica nada."><span class="i">⏰</span><?= t2('Fix the dates', 'Arreglar las fechas') ?><small><?= t2('Same posts, starting tomorrow', 'Lo mismo, empezando mañana') ?></small></button>
    <?php endif; ?>
    <button class="b-check" id="check" data-tip-en="Looks at every file, picture and plan and tells you if something is wrong and what to do. Nothing is changed." data-tip-es="Revisa todos los archivos, imágenes y planes y te dice si algo falla y qué hacer. No cambia nada."><span class="i">🔍</span><?= t2('Check everything', 'Revisar todo') ?><small><?= t2('5 seconds', '5 segundos') ?></small></button>
    <a class="b-week" href="?view=week" data-tip-en="Opens one page with the next 7 days of posts, to read on screen or print." data-tip-es="Abre una página con las publicaciones de los próximos 7 días, para leer o imprimir."><span class="i">📅</span><?= t2('See this week', 'Ver esta semana') ?><small><?= t2('To read or print', 'Para leer o imprimir') ?></small></a>
  </div>

  <div class="result" id="result" aria-live="polite"></div>
  <div class="ov" id="ov" hidden><figure><img id="ovimg" alt=""><figcaption id="ovt"></figcaption><pre id="ovx2"></pre><button class="copy" id="ovcopy">📋 <?= t2('Copy text', 'Copiar texto') ?></button><button class="small" id="ovx">✕ <?= t2('Close', 'Cerrar') ?></button></figure></div>

  <?php
  // Coming next: the next 4 planned posts, with their pictures
  $nx = [];
  foreach ($pins as $p) if ($p['when'] && $p['when'] >= $nowM) $nx[] = ['w' => $p['when'], 'ch' => 'Pinterest', 'img' => $p['img'], 't' => $p['title'], 'x' => trim($p['title'] . "\n\n" . $p['desc'])];
  foreach ($ig as $p) if ($p['when'] && $p['when'] >= $nowM) $nx[] = ['w' => $p['when'], 'ch' => 'Instagram', 'img' => $p['img'], 't' => $p['book'], 'x' => $p['caption']];
  foreach ($reels as $r) { $w = str_replace(' ', 'T', substr((string)($r['date'] ?? ''), 0, 16));
    if ($w && $w >= $nowM && !isset($rfPosted[$r['id']])) $nx[] = ['w' => $w, 'ch' => 'Reel', 'img' => $rfWeb0 . '/' . $r['cover'], 't' => $r['title'], 'x' => (string)($r['caption'] ?? '')]; }
  usort($nx, fn($a, $b) => strcmp($a['w'], $b['w']));
  // ★ on posts about the 4 lead books, like the weekly plan
  $hStars = array_map(fn($r) => mb_strtolower($r['title']), array_filter($bookRows ?? [], fn($r) => $r['star'] !== null));
  $hIsStar = fn(string $t) => (bool)array_filter($hStars, fn($b) => $b !== '' && strpos(mb_strtolower($t), $b) !== false);
  $nx = array_slice($nx, 0, 4);
  $dEn = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat']; $dEs = ['dom','lun','mar','mié','jue','vie','sáb'];
  if ($nx): ?>
  <h2 class="nxh"><?= t2('Coming next', 'Lo próximo') ?></h2>
  <div class="next">
    <?php foreach ($nx as $n): $ts = strtotime(str_replace('T', ' ', $n['w'])); $dw = (int)date('w', $ts);
      $when = date('Y-m-d', $ts) === date('Y-m-d', strtotime('+1 day')) ? t2('Tomorrow', 'Mañana') : t2($dEn[$dw] . ' ' . date('j', $ts), $dEs[$dw] . ' ' . date('j', $ts)); ?>
    <div class="nc<?= $hIsStar($n['t']) ? ' star' : '' ?>" role="button" tabindex="0" data-big="<?= h($n['img']) ?>" data-t="<?= h($n['t']) ?>" data-x="<?= h($n['x'] ?? '') ?>"><?= $n['img'] ? '<img src="' . h($n['img']) . '" alt="' . h($n['t']) . '">' : '<div class="ph">🖼️</div>' ?>
      <b><?= $when ?> · <?= date('H:i', $ts) ?></b><span class="ch ch-<?= strtolower($n['ch']) ?>"><?= h($n['ch']) ?></span></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php
  // Today at this computer: the last few things people did, so nobody does them twice
  $todayAct = array_slice(array_values(array_filter(read_act(300), fn($a) => date('Y-m-d', (int)$a['at']) === date('Y-m-d'))), 0, 3);
  if ($todayAct): ?>
  <div class="today">
    <b>👥 <?= t2('Today at this computer', 'Hoy en este ordenador') ?></b> <a class="seeall" href="?all#activity"><?= t2('See everything', 'Ver todo') ?> →</a>
    <ul><?php foreach ($todayAct as $a): ?>
      <li><span class="tm"><?= date('H:i', (int)$a['at']) ?></span> <b data-noi18n><?= $a['who'] === '(no name)' ? t2('someone', 'alguien') : h($a['who']) ?></b> <?= t2(h($a['what']), h(es_act($a['what']))) ?><?= $a['ok'] === false ? ' ✖' : '' ?></li>
    <?php endforeach; ?></ul>
  </div>
  <?php endif; ?>

  <div class="help">
    <h2>❓ <?= t2('Need help?', '¿Necesitas ayuda?') ?></h2>
    <details><summary><?= t2('Is anything posted when I press a button?', '¿Se publica algo al pulsar un botón?') ?></summary><p><?= t2('No. Nothing on this page publishes anything. Posts go out only when someone uploads them to Pinterest or loads them in Metricool.', 'No. Nada en esta página publica nada. Solo se publica cuando alguien lo sube a Pinterest o lo carga en Metricool.') ?></p></details>
    <details><summary><?= t2('The page says dates have passed. Did I break something?', 'La página dice que hay fechas pasadas. ¿He roto algo?') ?></summary><p><?= t2('No. While the Pinterest account is not ready, the first dates pass every day. Press the orange button and it is fixed in about 1 minute.', 'No. Mientras la cuenta de Pinterest no esté lista, las primeras fechas pasan cada día. Pulsa el botón naranja y se arregla en 1 minuto.') ?></p></details>
    <details><summary><?= t2('Something is red or the page does not open.', 'Algo sale en rojo o la página no abre.') ?></summary><p><?= t2('Check that Laragon is running (Start All), then press 🔍 Check everything. It says what to do. Still stuck? Send a photo of the screen to the team.', 'Mira que Laragon esté encendido (Start All) y pulsa 🔍 Revisar todo. Te dice qué hacer. ¿Sigue igual? Manda una foto de la pantalla al equipo.') ?></p></details>
    <p class="howto"><a href="howto.html" target="_blank">🖨 <?= t2('Print a one-page how-to sheet for next to the computer', 'Imprimir una hoja de instrucciones para poner junto al ordenador') ?></a></p>
  </div>

  <p class="all"><a href="?all" data-tip-en="Every tab and download: Pinterest, Instagram, Reels, Activity. Use it when someone asks for a file." data-tip-es="Todas las pestañas y descargas: Pinterest, Instagram, Reels, Actividad. Úsalo cuando alguien pida un archivo.">🧰 <?= t2('All tools', 'Todas las herramientas') ?> <small><?= t2('for files and details', 'archivos y detalles') ?></small></a></p>
</main>

<script>
const $ = s => document.querySelector(s);
const ES = document.documentElement.lang === 'es';
const T = (en, es) => ES ? es : en;
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]));
const TOMORROW = <?= json_encode($tomorrow) ?>;
const FIX = <?= json_encode(array_map(fn($s) => ['k' => $s[0], 'icon' => $s[1], 'name' => $s[2]], $fixSteps)) ?>;
const PIN_MEDIA = <?= json_encode(DEFAULT_MEDIA_BASE) ?>, IG_MEDIA = <?= json_encode($igMedia) ?>;

// language: the same setting as the full dashboard
document.querySelectorAll('[data-tip-en]').forEach(b => b.title = ES ? b.dataset.tipEs : b.dataset.tipEn);
$('#lang').onclick = () => { localStorage.setItem('publisher-lang', ES ? 'en' : 'es'); location.reload(); };

// Coming next: click a picture to see it large
let ovFrom = null;
const ovClose = () => { if ($('#ov').hidden) return; $('#ov').hidden = true; if (ovFrom) ovFrom.focus(); };
document.querySelectorAll('.nc[data-big]').forEach(c => { const open = () => { if (!c.dataset.big) return; ovFrom = c; $('#ovimg').src = c.dataset.big; $('#ovimg').alt = c.dataset.t; $('#ovt').textContent = c.dataset.t; $('#ovx2').textContent = c.dataset.x; $('#ovx2').hidden = $('#ovcopy').hidden = !c.dataset.x; $('#ov').hidden = false; $('#ovx').focus(); };
  c.onclick = open; c.onkeydown = e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); } }; });
$('#ovx').onclick = ovClose;
$('#ovcopy').onclick = async () => { const b = $('#ovcopy'), was = b.innerHTML;
  const txt = $('#ovx2').textContent;
  const old = () => { const ta = document.createElement('textarea'); ta.value = txt; document.body.appendChild(ta); ta.select(); const ok = document.execCommand('copy'); ta.remove(); if (!ok) throw 0; };
  try { try { await navigator.clipboard.writeText(txt); } catch (e) { old(); } b.textContent = '✔ ' + T('Copied! Now paste it.', '¡Copiado! Ahora pégalo.'); }
  catch (e) { b.textContent = T('Could not copy: select the text above.', 'No se pudo copiar: selecciona el texto de arriba.'); }
  setTimeout(() => b.innerHTML = was, 2000); }; $('#ov').onclick = e => { if (e.target.id === 'ov') ovClose(); };
document.addEventListener('keydown', e => { if (e.key === 'Escape') ovClose(); });

// name: asked once, so the Activity log says who did what
const setName = n => { n = (n || '').trim().slice(0, 40); if (!n) return;
  localStorage.setItem('publisher-name', n); document.cookie = 'pubname=' + encodeURIComponent(n) + ';path=/;max-age=31536000;SameSite=Lax';
  $('#me').textContent = ' · 👤 ' + n; $('#me').title = T('Not you? Click to change the name', '¿No eres tú? Pulsa para cambiar el nombre'); $('#namebar').hidden = true; };
$('#me').onclick = () => { $('#namebar').hidden = false; $('#nameinput').value = localStorage.getItem('publisher-name') || ''; $('#nameinput').focus(); };
const known = localStorage.getItem('publisher-name');
if (known) setName(known); else $('#namebar').hidden = false;
$('#namebar').onsubmit = e => { e.preventDefault(); setName($('#nameinput').value); };

const show = (cls, html) => { const r = $('#result'); r.className = 'result on ' + cls; r.innerHTML = html; r.scrollIntoView({behavior: 'smooth', block: 'nearest'}); };
const post = (action, data = {}) => { const fd = new FormData(); for (const k in data) fd.append(k, data[k]);
  return fetch('?action=' + action, {method: 'POST', body: fd}).then(r => r.json()).catch(() => ({ok: false, hint: T('The page could not reach Laragon. Is it running?', 'La página no llega a Laragon. ¿Está encendido?')})); };
const sleep = ms => new Promise(r => setTimeout(r, ms));
const busy = on => document.querySelectorAll('.big button').forEach(b => b.disabled = on);

// ⏰ Fix the dates: pins, Instagram and reels, one after the other, nothing else changes
if ($('#fix')) $('#fix').onclick = async () => {
  busy(true);
  const steps = FIX.map(s => ({...s, st: ''}));
  const draw = title => show('run', `<h2>${title}</h2><div class="steps">${steps.map(s => `<div class="${s.st}">${s.icon} ${esc(s.name)} ${s.st === 'done' ? '✔' : s.st === 'err' ? '✖' : s.st === 'now' ? '…' : ''}</div>`).join('')}</div>`);
  let bad = null;
  for (const s of steps) {
    s.st = 'now'; draw(T('Fixing the dates…', 'Arreglando las fechas…'));
    let j;
    if (s.k === 'pin') j = await post('generate', {start: TOMORROW, january: '1', media_base: PIN_MEDIA, roll: '1'});
    if (s.k === 'reels') j = await post('reelsmove');
    if (s.k === 'ig') {
      j = await post('ig_make', {start: TOMORROW, novideo: '1', media_base: IG_MEDIA, roll: '1'});
      if (j.ok) for (let n = 0; n < 120; n++) { await sleep(2000); const st = await fetch('?action=ig_status').then(r => r.json()).catch(() => null); if (st && st.done) { j = st; break; } }
    }
    s.st = j && j.ok ? 'done' : 'err';
    if (!(j && j.ok)) { bad = j; break; }
  }
  draw(bad ? T('Something went wrong', 'Algo salió mal') : T('Done! Reloading…', '¡Hecho! Recargando…'));
  if (!bad) { sessionStorage.setItem('home-fixed', '1'); setTimeout(() => location.reload(), 1200); return; }
  $('#result').className = 'result on bad';
  $('#result').insertAdjacentHTML('beforeend', `<p>${esc((bad && bad.hint) || T('Press “All tools” and try there, or ask for help.', 'Pulsa «Todas las herramientas» e inténtalo allí, o pide ayuda.'))}</p>`);
  busy(false);
};

// after Fix the dates reloads the page: say so, big
if (sessionStorage.getItem('home-fixed')) { sessionStorage.removeItem('home-fixed');
  show('ok yay', `<div class="yayi">🎉</div><h2>${T('Dates fixed!', '¡Fechas arregladas!')}</h2><p>${T('Everything now starts tomorrow. Nothing was published.', 'Todo empieza mañana. No se ha publicado nada.')}</p>`); }

// 🔍 Check everything: the self-test, shown as one answer
$('#check').onclick = async () => {
  busy(true); show('run', `<h2>${T('Checking…', 'Revisando…')}</h2>`);
  const j = await post('selftest');
  busy(false);
  if (!j.lines) { show('bad', `<h2>⚠️ ${T('The check could not run', 'No se pudo revisar')}</h2><p>${esc(j.hint || '')}</p>`); return; }
  const [pass, warn, fail] = j.sum || [0, 0, 0];
  if (!warn && !fail) { show('ok yay', `<div class="yayi">🎉</div><h2>${T('All good!', '¡Todo bien!')}</h2><p>${T(`${pass} checks passed. Nothing to do.`, `${pass} comprobaciones correctas. No hay nada que hacer.`)}</p>`); return; }
  // only the lines that need someone, each with what to do
  const items = []; let cur = null;
  for (const l of j.lines) {
    if (/^(WARN|FAIL)/.test(l)) { cur = {what: l.replace(/^(WARN|FAIL)\s+\S+\s+/, ''), fix: ''}; items.push(cur); }
    else if (/^\s+->/.test(l) && cur) cur.fix = l.replace(/^\s+->\s*/, '');
    else cur = null;
  }
  show(fail ? 'bad' : 'ok', `<h2>${fail ? '⚠️ ' + T('Something needs fixing', 'Hay que arreglar algo') : '👀 ' + T('Almost: one thing to look at', 'Casi: hay algo que mirar')}</h2>
    <ul>${items.map(i => `<li><b>${esc(i.what)}</b>${i.fix ? '<br>👉 ' + esc(i.fix) : ''}</li>`).join('')}</ul>`);
};
</script>
</body>
</html>
