<?php
date_default_timezone_set("America/Mexico_City");
session_start();
if (!isset($_SESSION['Id'])) {
    header("Location: start.php");
    exit();
}
ini_set('display_errors', 0);
error_reporting(0);

$db_ok = false;
$conn  = null;
if (file_exists('config/dbsec.php')) {
    include 'config/dbsec.php';
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if (!$conn->connect_error) {
        $conn->set_charset("utf8mb4");
        $db_ok = true;
    }
}

if ($db_ok && !isset($_SESSION['Id'])) {
    header("Location: start.php");
    exit();
}

// ══════════════════════════════════════════
//  ENDPOINT AJAX — últimos 30 eventos
// ══════════════════════════════════════════
if (isset($_GET['ajax']) && $db_ok) {
    header('Content-Type: application/json');
    $since = isset($_GET['since']) ? (int)$_GET['since'] : 0;

    if ($since > 0) {
        $stmt = $conn->prepare(
            "SELECT id, usuario_id, nombre, direccion, lector, residencial,
                    fecha, nombre_visita, hora_llegada, tipo_evento
             FROM historial WHERE id > ?
             ORDER BY id DESC LIMIT 30"
        );
        $stmt->bind_param("i", $since);
    } else {
        $stmt = $conn->prepare(
            "SELECT id, usuario_id, nombre, direccion, lector, residencial,
                    fecha, nombre_visita, hora_llegada, tipo_evento
             FROM historial
             ORDER BY id DESC LIMIT 30"
        );
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $rows   = [];
    while ($r = $result->fetch_assoc()) $rows[] = $r;
    echo json_encode(["eventos" => $rows, "ts" => time()]);
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Monitor Live – Logisterra</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="img/escsinfon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
:root {
    --bg:        #070d14;
    --panel:     #0c1520;
    --panel2:    #101e2e;
    --border:    rgba(0,210,255,0.10);
    --cyan:      #00d2ff;
    --cyan-dim:  rgba(0,210,255,0.15);
    --cyan-glow: rgba(0,210,255,0.30);
    --green:     #00ff88;
    --green-dim: rgba(0,255,136,0.12);
    --red:       #ff4466;
    --red-dim:   rgba(255,68,102,0.12);
    --amber:     #ffb347;
    --amber-dim: rgba(255,179,71,0.12);
    --t1:        #e8f4ff;
    --t2:        #7a9bbf;
    --tm:        #3d5a75;
    --sw:        64px;
    --so:        230px;
    --th:        58px;
    --r:         12px;
}
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box }
html { scroll-behavior:smooth }
body {
    font-family:'Sora', sans-serif;
    background:var(--bg); color:var(--t1);
    min-height:100vh; overflow-x:hidden;
}
body::before {
    content:''; position:fixed; inset:0;
    background-image:
        linear-gradient(rgba(0,210,255,0.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(0,210,255,0.03) 1px, transparent 1px);
    background-size:40px 40px; pointer-events:none; z-index:0;
}

/* ── Sidebar ── */
.sidebar {
    position:fixed; top:0; left:0; width:var(--sw); height:100vh;
    background:var(--panel); border-right:1px solid var(--border);
    display:flex; flex-direction:column; align-items:center;
    padding:16px 0 20px; z-index:200;
    transition:width 0.35s cubic-bezier(0.4,0,0.2,1); overflow:hidden;
}
.sidebar.expanded { width:var(--so) }
.sb-toggle {
    width:34px; height:34px; background:var(--cyan-dim);
    border:1px solid rgba(0,210,255,0.25); border-radius:8px;
    display:flex; align-items:center; justify-content:center;
    cursor:pointer; color:var(--cyan); font-size:12px;
    margin-bottom:16px; flex-shrink:0; transition:all 0.2s;
}
.sb-toggle:hover { background:var(--cyan-glow) }
.sb-toggle i { transition:transform 0.35s }
.sidebar.expanded .sb-toggle i { transform:rotate(180deg) }
.sb-logo {
    display:flex; align-items:center; gap:10px;
    padding:0 14px; margin-bottom:20px; overflow:hidden; width:100%;
}
.sb-logo img { width:34px; height:34px; object-fit:contain; flex-shrink:0; border-radius:8px }
.sb-logo-txt {
    font-size:13px; font-weight:700; white-space:nowrap;
    opacity:0; transition:opacity 0.2s;
    background:linear-gradient(90deg, var(--cyan), var(--green));
    -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;
}
.sidebar.expanded .sb-logo-txt { opacity:1 }
.nav-links { width:100%; flex:1 }
.nav-link {
    display:flex; align-items:center; gap:14px; padding:11px 14px;
    color:var(--t2); text-decoration:none; font-size:13px; font-weight:500;
    white-space:nowrap; border-left:3px solid transparent; transition:all 0.2s;
}
.nav-link i { width:22px; text-align:center; font-size:13px; color:var(--cyan); flex-shrink:0 }
.nav-link span { opacity:0; transition:opacity 0.2s; pointer-events:none }
.sidebar.expanded .nav-link span { opacity:1 }
.nav-link:hover  { color:var(--cyan); background:var(--cyan-dim); border-left-color:var(--cyan) }
.nav-link.active { color:var(--cyan); background:var(--cyan-dim); border-left-color:var(--cyan); font-weight:600 }
.nav-link.danger i { color:var(--red) }
.nav-link.danger:hover { color:var(--red); background:var(--red-dim); border-left-color:var(--red) }

/* ── Topbar ── */
.topbar {
    position:fixed; top:0; left:var(--sw); right:0; height:var(--th);
    background:rgba(7,13,20,0.92); backdrop-filter:blur(20px);
    border-bottom:1px solid var(--border);
    display:flex; align-items:center; padding:0 28px; gap:14px;
    z-index:100; transition:left 0.35s cubic-bezier(0.4,0,0.2,1);
}
.topbar.shifted { left:var(--so) }
.tb-brand { display:flex; align-items:center; gap:10px }
.tb-brand img { height:30px; object-fit:contain }
.tb-div { width:1px; height:18px; background:var(--border) }
.tb-page { font-size:12px; color:var(--tm); letter-spacing:1px; text-transform:uppercase }
.live-badge {
    display:flex; align-items:center; gap:7px;
    background:rgba(0,255,136,0.08); border:1px solid rgba(0,255,136,0.25);
    border-radius:50px; padding:5px 14px; font-size:11px; font-weight:700;
    color:var(--green); letter-spacing:1.5px; text-transform:uppercase;
}
.live-dot {
    width:7px; height:7px; background:var(--green); border-radius:50%;
    animation:pulse-green 1.4s ease-in-out infinite;
}
@keyframes pulse-green {
    0%,100% { box-shadow:0 0 0 0 rgba(0,255,136,0.6) }
    50%      { box-shadow:0 0 0 6px rgba(0,255,136,0) }
}
.tb-right { margin-left:auto; display:flex; align-items:center; gap:12px }
.tb-avatar {
    width:32px; height:32px; border-radius:50%;
    background:linear-gradient(135deg, var(--cyan), var(--green));
    display:flex; align-items:center; justify-content:center;
    font-size:12px; color:#000; font-weight:700;
}
.btn-logout {
    display:inline-flex; align-items:center; gap:7px;
    background:var(--red-dim); color:var(--red);
    border:1px solid rgba(255,68,102,0.25); border-radius:8px;
    padding:6px 14px; font-size:12px; font-weight:600;
    text-decoration:none; transition:all 0.2s;
}
.btn-logout:hover { background:rgba(255,68,102,0.22); color:var(--red) }
.refresh-info {
    font-family:'Space Mono', monospace; font-size:11px; color:var(--tm);
    display:flex; align-items:center; gap:6px;
}
.refresh-info span { color:var(--cyan); font-weight:700 }

/* ── Main ── */
.main { margin-left:var(--sw); padding-top:var(--th); position:relative; z-index:1; min-height:100vh }
.page-content { padding:28px 32px }
.section-head { display:flex; align-items:flex-end; justify-content:space-between; margin-bottom:22px; flex-wrap:wrap; gap:12px }
.page-label { font-size:10px; font-weight:700; letter-spacing:2.5px; text-transform:uppercase; color:var(--cyan); margin-bottom:4px }
.page-title {
    font-size:22px; font-weight:700;
    background:linear-gradient(90deg, var(--t1) 60%, var(--cyan));
    -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;
}

/* Stats */
.stats-bar { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:22px }
.stat-chip {
    display:flex; align-items:center; gap:8px;
    background:var(--panel); border:1px solid var(--border);
    border-radius:8px; padding:10px 16px; font-size:12px; color:var(--t2);
}
.stat-chip i { font-size:13px }
.stat-chip strong { font-family:'Space Mono',monospace; font-size:15px; color:var(--t1); margin-left:2px }
.sc-green { border-color:rgba(0,255,136,0.20) }  .sc-green i { color:var(--green) }
.sc-red   { border-color:rgba(255,68,102,0.20) }  .sc-red   i { color:var(--red)   }
.sc-cyan  { border-color:rgba(0,210,255,0.20)  }  .sc-cyan  i { color:var(--cyan)  }
.sc-amber { border-color:rgba(255,179,71,0.20) }  .sc-amber i { color:var(--amber) }

/* Feed */
.feed-wrap { background:var(--panel); border:1px solid var(--border); border-radius:var(--r); overflow:hidden }
.feed-head {
    padding:14px 20px; border-bottom:1px solid var(--border);
    display:flex; align-items:center; justify-content:space-between; background:var(--panel2);
}
.feed-head h3 { font-size:13px; font-weight:600; color:var(--t2); display:flex; align-items:center; gap:9px }
.feed-head h3 i { color:var(--cyan); font-size:14px }
.feed-count { font-family:'Space Mono',monospace; font-size:11px; color:var(--tm) }
.feed-count span { color:var(--cyan) }

#feed-list { max-height:calc(100vh - 300px); overflow-y:auto; padding:0 }

/* Tarjeta de evento */
.ev-item {
    display:grid; grid-template-columns:64px 1fr auto;
    align-items:center; gap:16px; padding:14px 20px;
    border-bottom:1px solid rgba(0,210,255,0.05);
    animation:slide-in 0.4s cubic-bezier(0.16,1,0.3,1); transition:background 0.2s;
}
.ev-item:hover { background:rgba(0,210,255,0.04) }
.ev-item:last-child { border-bottom:none }
@keyframes slide-in {
    from { opacity:0; transform:translateY(-12px) }
    to   { opacity:1; transform:translateY(0) }
}
.ev-item.is-new { animation:slide-in 0.4s cubic-bezier(0.16,1,0.3,1), flash-new 1.5s ease-out }
@keyframes flash-new {
    0%   { background:rgba(0,210,255,0.12) }
    100% { background:transparent }
}

.ev-left { display:flex; flex-direction:column; align-items:center; gap:4px }
.ev-time { font-family:'Space Mono',monospace; font-size:11px; color:var(--cyan); font-weight:700; letter-spacing:0.5px }
/* ✅ Fecha más clara */
.ev-date { font-size:10px; color:#7fcfff; white-space:nowrap }

.ev-icon-wrap { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0 }
.ic-in    { background:var(--green-dim); color:var(--green); border:1px solid rgba(0,255,136,0.2)  }
.ic-out   { background:var(--red-dim);   color:var(--red);   border:1px solid rgba(255,68,102,0.2) }
.ic-visit { background:var(--cyan-dim);  color:var(--cyan);  border:1px solid rgba(0,210,255,0.2)  }
.ic-def   { background:rgba(255,255,255,0.04); color:var(--tm); border:1px solid var(--border)     }

.ev-center { min-width:0 }
.ev-nombre { font-size:14px; font-weight:600; color:var(--t1); white-space:nowrap; overflow:hidden; text-overflow:ellipsis }
.ev-sub { font-size:11.5px; color:var(--t2); margin-top:2px; display:flex; align-items:center; gap:10px; flex-wrap:wrap }
.ev-sub i { font-size:10px; color:var(--tm) }
.ev-visita { font-size:11px; color:var(--amber); margin-top:3px; display:flex; align-items:center; gap:5px }
.ev-visita i { font-size:10px }

.ev-right { display:flex; flex-direction:column; align-items:flex-end; gap:6px }
.ev-badge { display:inline-block; padding:3px 10px; border-radius:50px; font-size:10px; font-weight:700; letter-spacing:0.8px; text-transform:uppercase; white-space:nowrap }
.bg-in    { background:var(--green-dim); color:var(--green);  border:1px solid rgba(0,255,136,0.20)  }
.bg-out   { background:var(--red-dim);   color:var(--red);    border:1px solid rgba(255,68,102,0.20) }
.bg-visit { background:var(--cyan-dim);  color:var(--cyan);   border:1px solid rgba(0,210,255,0.20)  }
.bg-def   { background:rgba(255,255,255,0.05); color:var(--tm); border:1px solid var(--border)       }
/* ✅ Zona de acceso más clara */
.ev-lector { font-family:'Space Mono',monospace; font-size:10px; color:#7fcfff; text-align:right }

.empty-feed { padding:80px 20px; text-align:center; color:var(--tm) }
.empty-feed i { font-size:42px; margin-bottom:14px; display:block; opacity:0.3; color:var(--cyan) }
.empty-feed p { font-size:13px }

.paused-bar {
    display:none; align-items:center; justify-content:center; gap:10px;
    background:var(--amber-dim); border-top:1px solid rgba(255,179,71,0.25);
    padding:8px; font-size:12px; color:var(--amber); font-weight:600; cursor:pointer;
}
.paused-bar.show { display:flex }
.paused-bar:hover { background:rgba(255,179,71,0.18) }

#feed-list::-webkit-scrollbar { width:4px }
#feed-list::-webkit-scrollbar-track { background:transparent }
#feed-list::-webkit-scrollbar-thumb { background:var(--border); border-radius:10px }

@media(max-width:768px) {
    .sidebar { display:none } .topbar { left:0 }
    .main { margin-left:0 } .page-content { padding:16px }
    .ev-item { grid-template-columns:54px 1fr }
    .ev-right { display:none }
}
</style>
</head>
<body>

<aside class="sidebar" id="sidebar">
    <button class="sb-toggle" id="sbToggle"><i class="fas fa-chevron-right"></i></button>
    <div class="sb-logo">
        <img src="img/escsinfon.png" alt="Logo">
        <span class="sb-logo-txt">Logisterra</span>
    </div>
    <nav class="nav-links">
        <a href="dashboard.php"     class="nav-link"><i class="fas fa-house"></i><span>Inicio</span></a>
        <a href="add.php"           class="nav-link"><i class="fas fa-user-plus"></i><span>Agregar</span></a>
        <a href="payment.php"       class="nav-link"><i class="fas fa-credit-card"></i><span>Pagos</span></a>
        <a href="registroadmin.php" class="nav-link"><i class="fas fa-user-plus"></i><span>Registro</span></a>
        <a href="trash.php"         class="nav-link"><i class="fas fa-truck"></i><span>Servicios</span></a>
        <a href="history.php"       class="nav-link"><i class="fas fa-clock-rotate-left"></i><span>Historial</span></a>
        <a href="monitor.php"       class="nav-link active"><i class="fas fa-satellite-dish"></i><span>Monitor Live</span></a>
        <a href="message.php"       class="nav-link"><i class="fas fa-comment-dots"></i><span>Enviar Msg</span></a>
    </nav>
</aside>

<header class="topbar" id="topbar">
    <div class="tb-brand"><img src="img/LT1.png" alt="Logo"></div>
    <div class="tb-div"></div>
    <span class="tb-page">Monitor de eventos</span>
    <div class="live-badge"><div class="live-dot"></div> Live</div>
    <div class="tb-right">
        <div class="refresh-info">Próx. actualización: <span id="countdown">5</span>s</div>
        <div class="tb-avatar">
            <?php echo isset($_SESSION['nombre']) ? strtoupper(substr($_SESSION['nombre'],0,1)) : 'U'; ?>
        </div>
        <a href="logout.php" class="btn-logout"><i class="fas fa-arrow-right-from-bracket"></i> Salir</a>
    </div>
</header>

<main class="main" id="main">
<div class="page-content">

    <div class="section-head">
        <div>
            <div class="page-label">Tiempo real</div>
            <div class="page-title">Monitor de accesos</div>
        </div>
    </div>

    <div class="stats-bar">
        <div class="stat-chip sc-green"><i class="fas fa-arrow-right-to-bracket"></i>  Entradas: <strong id="cnt-in">—</strong></div>
        <div class="stat-chip sc-red">  <i class="fas fa-arrow-right-from-bracket"></i> Salidas:  <strong id="cnt-out">—</strong></div>
        <div class="stat-chip sc-cyan"> <i class="fas fa-people-arrows"></i>            Visitas:  <strong id="cnt-vis">—</strong></div>
        <div class="stat-chip sc-amber"><i class="fas fa-list"></i>                     Total:    <strong id="cnt-total">—</strong></div>
    </div>

    <div class="feed-wrap">
        <div class="feed-head">
            <h3><i class="fas fa-satellite-dish"></i> Feed de eventos</h3>
            <div class="feed-count">Últimos <span>30</span> eventos</div>
        </div>
        <div id="feed-list">
            <div class="empty-feed">
                <i class="fas fa-satellite-dish"></i>
                <p>Conectando con la base de datos…</p>
            </div>
        </div>
        <div class="paused-bar" id="pausedBar" onclick="resumeFeed()">
            <i class="fas fa-pause"></i> Actualización pausada — clic para reanudar
        </div>
    </div>

</div>
</main>

<script>
const INTERVAL   = 5;
const MAX_EVENTS = 30;

let lastId    = 0;
let allEvents = [];
let paused    = false;
let countdown = INTERVAL;
let timer     = null;

const feedList  = document.getElementById('feed-list');
const pausedBar = document.getElementById('pausedBar');

feedList.addEventListener('scroll', () => {
    const atBottom = feedList.scrollHeight - feedList.scrollTop - feedList.clientHeight < 40;
    paused = !atBottom;
    pausedBar.classList.toggle('show', paused);
});

function resumeFeed() {
    paused = false;
    pausedBar.classList.remove('show');
    feedList.scrollTo({ top:0, behavior:'smooth' });
}

// ════════════════════════════════════════════
//  CLASIFICAR — basado en "lector" y "nombre_visita"
// ════════════════════════════════════════════
function classify(ev) {
    const lector = (ev.lector || '').toLowerCase().trim();
    const visita = (ev.nombre_visita || '').trim();

    // 1. Tiene visita → prioridad máxima
    if (visita !== '')
        return { cls:'visit', icon:'fa-people-arrows',              badge:'bg-visit', ic:'ic-visit', label:'Visita' };

    // 2. Salida vehicular
    if (lector.includes('residentes salida') || lector.includes('salida'))
        return { cls:'out',   icon:'fa-car-side',                   badge:'bg-out',   ic:'ic-out',   label: ev.lector };

    // 3. Entrada vehicular
    if (lector.includes('residentes entrada') || lector.includes('residentes'))
        return { cls:'in',    icon:'fa-car-side',                   badge:'bg-in',    ic:'ic-in',    label: ev.lector };

    // 4. Puertas peatonales (sin distinción entrada/salida)
    if (lector.includes('puerta'))
        return { cls:'in',    icon:'fa-person-walking-arrow-right', badge:'bg-in',    ic:'ic-in',    label: ev.lector };

    // 5. Sin clasificar
    return        { cls:'def',  icon:'fa-circle-dot',               badge:'bg-def',   ic:'ic-def',   label: ev.lector || '—' };
}

function buildCard(ev, isNew) {
    const { ic, icon, badge, label } = classify(ev);

    const fechaStr = ev.hora_llegada ? ev.hora_llegada : (ev.fecha || '');
    const dateStr  = ev.fecha || '';

    const visitaHtml = ev.nombre_visita
        ? `<div class="ev-visita"><i class="fas fa-person-walking-arrow-right"></i> Visita: <strong>${esc(ev.nombre_visita)}</strong></div>`
        : '';

    return `
    <div class="ev-item${isNew ? ' is-new' : ''}">
        <div class="ev-left">
            <div class="ev-time">${esc(fechaStr)}</div>
            <div class="ev-date">${esc(dateStr)}</div>
        </div>
        <div style="display:flex;align-items:center;gap:12px;min-width:0">
            <div class="ev-icon-wrap ${ic}"><i class="fas ${icon}"></i></div>
            <div class="ev-center">
                <div class="ev-nombre">${esc(ev.nombre || '(sin nombre)')}</div>
                <div class="ev-sub">
                    <span><i class="fas fa-map-marker-alt"></i> ${esc(ev.direccion || '—')}</span>
                    <span><i class="fas fa-building"></i> ${esc(ev.residencial || '—')}</span>
                </div>
                ${visitaHtml}
            </div>
        </div>
        <div class="ev-right">
            <span class="ev-badge ${badge}">${esc(label)}</span>
            <div class="ev-lector"><i class="fas fa-door-open" style="margin-right:4px;opacity:.5"></i>${esc(ev.lector || '—')}</div>
        </div>
    </div>`;
}

function esc(str) {
    return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function updateStats() {
    let inn=0, out=0, vis=0;
    allEvents.forEach(ev => {
        const c = classify(ev).cls;
        if      (c === 'in')    inn++;
        else if (c === 'out')   out++;
        else if (c === 'visit') vis++;
    });
    document.getElementById('cnt-in').textContent    = inn;
    document.getElementById('cnt-out').textContent   = out;
    document.getElementById('cnt-vis').textContent   = vis;
    document.getElementById('cnt-total').textContent = allEvents.length;
}

function renderFeed(newIds) {
    if (allEvents.length === 0) {
        feedList.innerHTML = `<div class="empty-feed"><i class="fas fa-satellite-dish"></i><p>Sin eventos recientes.</p></div>`;
        return;
    }
    feedList.innerHTML = allEvents.map(ev => buildCard(ev, newIds.has(String(ev.id)))).join('');
}

async function fetchEvents() {
    try {
        const res  = await fetch(`monitor.php?ajax=1&since=${lastId}&_=${Date.now()}`);
        const data = await res.json();
        const incoming = data.eventos || [];
        if (incoming.length === 0) return;

        const newIds = new Set(incoming.map(e => String(e.id)));
        allEvents = [...incoming, ...allEvents];

        const seen = new Set();
        allEvents = allEvents.filter(ev => {
            if (seen.has(ev.id)) return false;
            seen.add(ev.id); return true;
        });

        if (allEvents.length > MAX_EVENTS) allEvents = allEvents.slice(0, MAX_EVENTS);
        lastId = Math.max(...allEvents.map(e => Number(e.id)));

        if (!paused) renderFeed(newIds);
        updateStats();

    } catch(e) {
        console.warn('Monitor: error de red', e);
    }
}

function startLoop() {
    countdown = INTERVAL;
    document.getElementById('countdown').textContent = countdown;
    clearInterval(timer);
    timer = setInterval(() => {
        countdown--;
        document.getElementById('countdown').textContent = countdown;
        if (countdown <= 0) { fetchEvents(); countdown = INTERVAL; }
    }, 1000);
}

fetchEvents();
startLoop();

const sidebar = document.getElementById('sidebar');
const topbar  = document.getElementById('topbar');
const mainEl  = document.getElementById('main');
document.getElementById('sbToggle').addEventListener('click', () => {
    const exp = sidebar.classList.toggle('expanded');
    topbar.classList.toggle('shifted', exp);
    mainEl.style.marginLeft = exp ? 'var(--so)' : 'var(--sw)';
});
</script>
</body>
</html>
