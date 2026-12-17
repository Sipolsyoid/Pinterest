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
$ICONS = [
    'check' => '<path d="M20 6 9 17l-5-5"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'alert' => '<path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4M12 17.5v.01"/>',
    'inbox' => '<path d="M3 13h5l1.5 3h5L16 13h5"/><path d="M5 5h14l2 8v6H3v-6z"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
    'cal' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    'tools' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M3 13h18"/>',
    'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.4M12 17v.01"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
];
function ico(string $n): string { global $ICONS; return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">' . ($ICONS[$n] ?? '') . '</svg>'; }
function t2(string $en, string $es): string { return '<span class="en">' . $en . '</span><span class="es">' . $es . '</span>'; }
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>(d=>{const l=localStorage.getItem('publisher-lang')==='es'?'es':'en';d.lang=l;d.classList.add(l);const t=localStorage.getItem('publisher-theme');if(t)d.dataset.theme=t})(document.documentElement)</script>
<title>Publisher · Cuentos con Valores</title>
<style>
:root{--ink:#1f2a24;--muted:#5f6b64;--bg:#f5f6f3;--card:#fff;--line:#e3e6e1;--accent:#2f6b4f;--accentbg:#e8f1ec;--warm:#c8692a;--warmbg:#fbefe6;--bad:#b42318;--badbg:#fdeceb;--slate:#3b5b7a;--slatebg:#e9eef4;--shadow:0 1px 2px rgba(20,30,25,.06),0 4px 14px rgba(20,30,25,.06)}
:root[data-theme=dark]{--ink:#e4e9e6;--muted:#9aa69f;--bg:#121614;--card:#1a201d;--line:#2a322e;--accent:#5fb38a;--accentbg:#1c2e25;--warm:#e08a4f;--warmbg:#332417;--bad:#f2766b;--badbg:#36201e;--slate:#8fb0d0;--slatebg:#1d2732;--shadow:0 1px 2px rgba(0,0,0,.3);color-scheme:dark}
@media (prefers-color-scheme:dark){:root:not([data-theme=light]){--ink:#e4e9e6;--muted:#9aa69f;--bg:#121614;--card:#1a201d;--line:#2a322e;--accent:#5fb38a;--accentbg:#1c2e25;--warm:#e08a4f;--warmbg:#332417;--bad:#f2766b;--badbg:#36201e;--slate:#8fb0d0;--slatebg:#1d2732;--shadow:0 1px 2px rgba(0,0,0,.3);color-scheme:dark}}
html.en .es,html.es .en{display:none}
*{box-sizing:border-box}
body{margin:0;font:18px/1.5 "Segoe UI",system-ui,-apple-system,Roboto,sans-serif;background:var(--bg);color:var(--ink);-webkit-font-smoothing:antialiased}
main{max-width:880px;margin:0 auto;padding:32px 24px 48px}
svg.ic{width:1em;height:1em;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}
.brand{font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--accent);margin-bottom:6px}
.top{display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-bottom:24px;padding-bottom:20px;border-bottom:1px solid var(--line)}
.top .hd{flex:1;min-width:0}
.top h1{font-size:30px;font-weight:600;letter-spacing:-.01em;margin:0;line-height:1.2}
.top .date{color:var(--muted);font-size:16px;margin-top:4px}
#me{cursor:pointer}#me:hover{color:var(--ink)}
.small{font:inherit;font-size:14px;font-weight:600;border:1px solid var(--line);background:var(--card);color:var(--ink);border-radius:8px;padding:7px 14px;cursor:pointer;text-decoration:none}
.small:hover{border-color:var(--muted)}
.name{display:flex;align-items:center;gap:10px;flex-wrap:wrap;background:var(--card);border:1px solid var(--line);border-radius:12px;padding:12px 16px;margin-bottom:20px;font-size:16px;box-shadow:var(--shadow)}
.name[hidden]{display:none}
.name span{display:flex;align-items:center;gap:8px;font-weight:600}
.name input{font:inherit;font-size:16px;flex:1;min-width:160px;padding:9px 12px;border:1px solid var(--line);border-radius:8px;background:var(--bg);color:var(--ink)}
.name button{font:inherit;font-size:15px;font-weight:600;border:0;border-radius:8px;padding:9px 20px;background:var(--accent);color:#fff;cursor:pointer}
.status{position:relative;background:var(--card);border:1px solid var(--line);border-radius:16px;padding:26px 28px 26px 32px;display:flex;align-items:flex-start;gap:20px;margin-bottom:24px;box-shadow:var(--shadow);overflow:hidden}
.status::before{content:"";position:absolute;left:0;top:0;bottom:0;width:6px;background:var(--c)}
.status.ok{--c:var(--accent);--cbg:var(--accentbg)}.status.fix{--c:var(--warm);--cbg:var(--warmbg)}.status.bad{--c:var(--bad);--cbg:var(--badbg)}.status.empty{--c:var(--slate);--cbg:var(--slatebg)}
.status .face{width:56px;height:56px;border-radius:50%;background:var(--cbg);color:var(--c);display:grid;place-items:center;font-size:28px;flex:none}
.status b{display:block;font-size:24px;font-weight:600;line-height:1.25;margin-bottom:4px}
.status>div:last-child{flex:1;min-width:0}
.status .sub{display:block;color:var(--muted)}
.status .todo{display:block;margin-top:12px;padding-top:12px;border-top:1px solid var(--line);font-weight:600}
.status .lbl{font-style:normal;display:inline-block;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--c);background:var(--cbg);border-radius:6px;padding:2px 8px;margin-right:10px;vertical-align:2px}
.big{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:20px}
.big button,.big a{font:inherit;text-align:left;display:flex;flex-direction:column;align-items:flex-start;gap:4px;min-height:150px;padding:22px;border-radius:16px;font-size:21px;font-weight:600;line-height:1.25;cursor:pointer;text-decoration:none;border:1px solid transparent;color:#fff;box-shadow:var(--shadow);transition:transform .12s,box-shadow .12s,filter .12s}
.big button:hover,.big a:hover{transform:translateY(-2px);filter:brightness(1.05)}
.big button:focus-visible,.big a:focus-visible,.small:focus-visible,.all a:focus-visible,#me:focus-visible,.name button:focus-visible{outline:3px solid var(--accent);outline-offset:3px;border-radius:8px}
.name input:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--accentbg)}
.big button:disabled{opacity:.55;cursor:wait;transform:none}
.big .i{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;font-size:22px;background:rgba(255,255,255,.18);margin-bottom:14px}
.big small{font-size:15px;font-weight:400;opacity:.88}
.b-fix{background:var(--warm)}
.b-check{background:var(--accent)}
.big .b-week{background:var(--card);color:var(--ink);border-color:var(--line)}
.big .b-week .i{background:var(--slatebg);color:var(--slate)}.big .b-week small{color:var(--muted);opacity:1}
:root[data-theme=dark] .b-fix,:root[data-theme=dark] .b-check{color:#10140f}
@media (prefers-color-scheme:dark){:root:not([data-theme=light]) .b-fix,:root:not([data-theme=light]) .b-check{color:#10140f}}
.result{display:none;background:var(--card);border:1px solid var(--line);border-radius:16px;padding:22px 26px;margin-bottom:20px;box-shadow:var(--shadow)}
.result.on{display:block}
.result.ok{border-top:4px solid var(--accent)}.result.bad{border-top:4px solid var(--bad)}.result.run{border-top:4px solid var(--slate)}
.result h2{font-size:21px;font-weight:600;margin:0 0 8px}
.result p{margin:6px 0 0;color:var(--muted)}
.result ul{margin:10px 0 0;padding-left:20px}.result li{margin:8px 0}
.result.yay{text-align:center;padding:30px 24px}
.result .yayi{width:72px;height:72px;margin:0 auto 12px;border-radius:50%;background:var(--accentbg);color:var(--accent);display:grid;place-items:center;font-size:36px}
.steps{display:flex;flex-direction:column;gap:6px;margin-top:8px;font-size:17px}
.steps div{color:var(--muted)}.steps .now{color:var(--ink);font-weight:600}.steps .done{color:var(--accent)}.steps .err{color:var(--bad);font-weight:600}
.all{display:flex;gap:24px;justify-content:center;margin:28px 0 0;font-size:15px}
.all a{display:flex;align-items:center;gap:6px;color:var(--muted);text-decoration:none;font-weight:600;padding:6px 4px}
.all a:hover{color:var(--accent)}
@media (max-width:600px){.name span{width:100%}.name input{min-width:0}main{padding:22px 16px 36px}.top h1{font-size:26px}.status{padding:22px 20px 22px 26px;gap:14px}.status .face{width:46px;height:46px;font-size:22px}.status b{font-size:21px}.big button,.big a{min-height:120px;font-size:20px}}
@media (prefers-reduced-motion:reduce){.big button,.big a{transition:none}.big button:hover,.big a:hover{transform:none}}
</style>
</head>
<body>
<main>
  <div class="top">
    <div class="hd">
      <div class="brand">Cuentos con Valores · Publisher</div>
      <h1><?= t2('Hello', 'Hola') ?></h1>
      <div class="date"><?= t2(h($dateEn), h($dateEs)) ?><span id="me" role="button" tabindex="-1"></span></div>
    </div>
    <button class="small" id="lang" data-noi18n><?= t2('Español', 'English') ?></button>
  </div>

  <form class="name" id="namebar" hidden>
    <span><?= ico('user') ?> <?= t2('Your name', 'Tu nombre') ?></span>
    <input id="nameinput" maxlength="40" autocomplete="given-name" aria-label="Name">
    <button type="submit"><?= t2('OK', 'Vale') ?></button>
  </form>

  <?php
  // When was "Check everything" last pressed today, and by whom (from the Activity log)
  $lastTest = array_values(array_filter(read_act(300), fn($a) => strpos((string)$a['what'], 'Self-test') === 0 && date('Y-m-d', (int)$a['at']) === date('Y-m-d')))[0] ?? null;
  ?>
  <div class="status <?= $state ?>" id="status" role="status">
    <?php if ($state === 'ok'): ?>
      <div class="face"><?= ico('check') ?></div>
      <div><b><?= t2('Everything is ready', 'Todo está listo') ?></b>
        <span class="sub"><?= t2("$weekN posts planned for the next 7 days.", "$weekN publicaciones planificadas para los próximos 7 días.") ?></span>
        <span class="todo"><i class="lbl"><?= t2('Next step', 'Siguiente') ?></i><?= $lastTest ? t2('Nothing to do now. Come back tomorrow morning.', 'Ahora no hay nada que hacer. Vuelve mañana por la mañana.') : t2('Press “Check everything” once today.', 'Pulsa «Revisar todo» una vez hoy.') ?></span></div>
    <?php elseif ($state === 'empty'): ?>
      <div class="face"><?= ico('inbox') ?></div>
      <div><b><?= t2('Nothing planned for the next 7 days', 'No hay nada planificado para los próximos 7 días') ?></b>
        <span class="todo"><i class="lbl"><?= t2('Next step', 'Siguiente') ?></i><?= t2('Open “All tools” and press “Make the pins”, or ask the team.', 'Abre «Todas las herramientas» y pulsa «Crear los pines», o pregunta al equipo.') ?></span></div>
    <?php elseif ($state === 'fix'): ?>
      <div class="face"><?= ico('clock') ?></div>
      <?php
        $pe = array_filter([$pastPins ? "$pastPins " . ($pastPins === 1 ? 'pin' : 'pins') : '', ($pastIg && $igHasTool) ? "$pastIg Instagram " . ($pastIg === 1 ? 'post' : 'posts') : '', $pastReels ? "$pastReels " . ($pastReels === 1 ? 'reel' : 'reels') : '']);
        $ps = array_filter([$pastPins ? "$pastPins " . ($pastPins === 1 ? 'pin' : 'pines') : '', ($pastIg && $igHasTool) ? "$pastIg " . ($pastIg === 1 ? 'publicación' : 'publicaciones') . ' de Instagram' : '', $pastReels ? "$pastReels " . ($pastReels === 1 ? 'reel' : 'reels') : '']);
        $join = fn(array $a, string $and) => count($a) > 1 ? implode(', ', array_slice($a, 0, -1)) . " $and " . end($a) : (string)reset($a);
      ?>
      <div><b><?= t2('Some dates have passed', 'Algunas fechas ya pasaron') ?></b>
        <?php if ($pe): ?><span class="sub"><?= t2(h($join($pe, 'and')) . ' with a date in the past.', h($join($ps, 'y')) . ' con fecha pasada.') ?></span><?php endif; ?>
        <span class="todo"><i class="lbl"><?= t2('Next step', 'Siguiente') ?></i><?= t2('Press the orange button. It takes about 1 minute.', 'Pulsa el botón naranja. Tarda más o menos 1 minuto.') ?></span></div>
    <?php else: ?>
      <div class="face"><?= ico('alert') ?></div>
      <div><b><?= t2('Something needs a look', 'Hay algo que revisar') ?></b>
        <span class="todo"><i class="lbl"><?= t2('Next step', 'Siguiente') ?></i><?= t2('Press “Check everything” to see what.', 'Pulsa «Revisar todo» para ver qué.') ?></span></div>
    <?php endif; ?>
  </div>
  <div class="big">
    <?php if ($stale): ?>
    <button class="b-fix" id="fix" data-tip-en="Moves every planned post so the plan starts tomorrow. Same posts, same order, same pictures. Nothing is published." data-tip-es="Mueve todas las publicaciones para que el plan empiece mañana. Mismas publicaciones, mismo orden, mismas imágenes. No se publica nada."><span class="i"><?= ico('clock') ?></span><?= t2('Fix the dates', 'Arreglar las fechas') ?><small><?= t2('Same posts, starting tomorrow', 'Lo mismo, empezando mañana') ?></small></button>
    <?php endif; ?>
    <button class="b-check" id="check" data-tip-en="Looks at every file, picture and plan and tells you if something is wrong and what to do. Nothing is changed." data-tip-es="Revisa todos los archivos, imágenes y planes y te dice si algo falla y qué hacer. No cambia nada."><span class="i"><?= ico('search') ?></span><?= t2('Check everything', 'Revisar todo') ?><small><?= t2('5 seconds', '5 segundos') ?></small></button>
    <a class="b-week" href="?view=week" data-tip-en="Opens one page with the next 7 days of posts, to read on screen or print." data-tip-es="Abre una página con las publicaciones de los próximos 7 días, para leer o imprimir."><span class="i"><?= ico('cal') ?></span><?= t2('See this week', 'Ver esta semana') ?><small><?= t2('To read or print', 'Para leer o imprimir') ?></small></a>
  </div>

  <div class="result" id="result" aria-live="polite"></div>
  <p class="all"><a href="?all"><?= ico('tools') ?> <?= t2('All tools', 'Todas las herramientas') ?></a><a href="howto.html" target="_blank"><?= ico('help') ?> <?= t2('Help', 'Ayuda') ?></a></p>
</main>

<script>
const $ = s => document.querySelector(s);
const ES = document.documentElement.lang === 'es';
const T = (en, es) => ES ? es : en;
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]));
const OKI = <?= json_encode(ico('check')) ?>;
const TOMORROW = <?= json_encode($tomorrow) ?>;
const FIX = <?= json_encode(array_map(fn($s) => ['k' => $s[0], 'icon' => $s[1], 'name' => $s[2]], $fixSteps)) ?>;
const PIN_MEDIA = <?= json_encode(DEFAULT_MEDIA_BASE) ?>, IG_MEDIA = <?= json_encode($igMedia) ?>;

// language: the same setting as the full dashboard
document.querySelectorAll('[data-tip-en]').forEach(b => b.title = ES ? b.dataset.tipEs : b.dataset.tipEn);
$('#lang').onclick = () => { localStorage.setItem('publisher-lang', ES ? 'en' : 'es'); location.reload(); };

// name: asked once, so the Activity log says who did what
const setName = n => { n = (n || '').trim().slice(0, 40); if (!n) return;
  localStorage.setItem('publisher-name', n); document.cookie = 'pubname=' + encodeURIComponent(n) + ';path=/;max-age=31536000;SameSite=Lax';
  $('#me').textContent = ' · ' + n; $('#me').tabIndex = 0; $('#me').title = T('Not you? Click to change the name', '¿No eres tú? Pulsa para cambiar el nombre'); $('#namebar').hidden = true; };
$('#me').onkeydown = e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $('#me').click(); } };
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
  const draw = title => show('run', `<h2>${title}</h2><div class="steps">${steps.map(s => `<div class="${s.st}">${esc(s.name)} ${s.st === 'done' ? '✔' : s.st === 'err' ? '✖' : s.st === 'now' ? '…' : ''}</div>`).join('')}</div>`);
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
  show('ok yay', `<div class="yayi">${OKI}</div><h2>${T('Dates fixed!', '¡Fechas arregladas!')}</h2><p>${T('Everything now starts tomorrow. Nothing was published.', 'Todo empieza mañana. No se ha publicado nada.')}</p>`); }

// 🔍 Check everything: the self-test, shown as one answer
$('#check').onclick = async () => {
  busy(true); show('run', `<h2>${T('Checking…', 'Revisando…')}</h2>`);
  const j = await post('selftest');
  busy(false);
  if (!j.lines) { show('bad', `<h2>${T('The check could not run', 'No se pudo revisar')}</h2><p>${esc(j.hint || '')}</p>`); return; }
  const [pass, warn, fail] = j.sum || [0, 0, 0];
  if (!warn && !fail) { show('ok yay', `<div class="yayi">${OKI}</div><h2>${T('All good!', '¡Todo bien!')}</h2><p>${T(`${pass} checks passed. Nothing to do.`, `${pass} comprobaciones correctas. No hay nada que hacer.`)}</p>`); return; }
  // only the lines that need someone, each with what to do
  const items = []; let cur = null;
  for (const l of j.lines) {
    if (/^(WARN|FAIL)/.test(l)) { cur = {what: l.replace(/^(WARN|FAIL)\s+\S+\s+/, ''), fix: ''}; items.push(cur); }
    else if (/^\s+->/.test(l) && cur) cur.fix = l.replace(/^\s+->\s*/, '');
    else cur = null;
  }
  show(fail ? 'bad' : 'ok', `<h2>${fail ? T('Something needs fixing', 'Hay que arreglar algo') : T('Almost: one thing to look at', 'Casi: hay algo que mirar')}</h2>
    <ul>${items.map(i => `<li><b>${esc(i.what)}</b>${i.fix ? '<br>' + esc(i.fix) : ''}</li>`).join('')}</ul>`);
};
</script>
</body>
</html>
