<?php
session_start();
date_default_timezone_set("America/Mexico_City");
require_once '/var/www/html/subdominios_a_url.php';
ini_set('display_errors', 0);
error_reporting(0);

// ✅ Headers de seguridad
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');

// ✅ Verificar sesión primero
if (!isset($_SESSION['Id'])) {
    header("Location: start.php");
    exit();
}

// ✅ Verificar estado de cuenta Stripe del admin
include 'config/dbsec.php';
$stripe_account_id  = null;
$stripe_conectado   = false;

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn->connect_error) {
    $stmt = $conn->prepare("SELECT stripe_account_id, nombre FROM administrador WHERE Id = ?");
    $stmt->bind_param("i", $_SESSION['Id']);
    $stmt->execute();
    $row_admin = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $conn->close();

    $stripe_account_id = $row_admin['stripe_account_id'] ?? null;
    $stripe_conectado  = !empty($stripe_account_id);
    $_SESSION['nombre'] = $_SESSION['nombre'] ?? ($row_admin['nombre'] ?? 'U');
}

// ✅ Sanitizar nombre de sesión para mostrar en HTML
$nombre_display = htmlspecialchars($_SESSION['nombre'] ?? 'U', ENT_QUOTES, 'UTF-8');
$nombre_inicial = strtoupper(substr($nombre_display, 0, 1));

// ── Leer mensajes flash ──
$flash_msg  = "";
$flash_type = "info";
if (isset($_SESSION['flash_msg'])) {
    $flash_msg  = addslashes($_SESSION['flash_msg']);
    $flash_type = $_SESSION['flash_type'] ?? 'info';
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Logisterra – Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="img/escsinfon.png" rel="icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        :root {
            --bg-base:        #f2f4f8;
            --bg-card:        rgba(255,255,255,0.85);
            --bg-card-hover:  rgba(255,255,255,0.97);
            --border:         rgba(0,0,0,0.08);
            --border-hover:   rgba(25,135,194,0.45);
            --blue:           #1987C2;
            --blue-light:     #1572a8;
            --blue-glow:      rgba(25,135,194,0.18);
            --green:          #18b814;
            --green-glow:     rgba(24,184,20,0.15);
            --text-primary:   #0d1117;
            --text-secondary: #4a5568;
            --text-muted:     #9aa3b0;
            --danger:         #e53e3e;
            --amber:          #d97706;
            --stripe:         #635BFF;
            --stripe-glow:    rgba(99,91,255,0.18);
            --radius:         20px;
            --sidebar-w:      72px;
            --sidebar-open:   230px;
            --topbar-h:       62px;
            --transition:     0.38s cubic-bezier(0.4,0,0.2,1);
        }

        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        html { scroll-behavior: smooth; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg-base);
            color: var(--text-primary);
            min-height: 100vh;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: -200px; left: -200px;
            width: 700px; height: 700px;
            background: radial-gradient(circle, rgba(25,135,194,0.10) 0%, transparent 65%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            animation: blobDrift 20s ease-in-out infinite alternate;
        }
        body::after {
            content: '';
            position: fixed;
            bottom: -150px; right: -150px;
            width: 500px; height: 500px;
            background: radial-gradient(circle, rgba(24,184,20,0.07) 0%, transparent 65%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            animation: blobDrift2 25s ease-in-out infinite alternate;
        }
        @keyframes blobDrift  { from{transform:translate(0,0)} to{transform:translate(40px,30px)} }
        @keyframes blobDrift2 { from{transform:translate(0,0)} to{transform:translate(-30px,-20px)} }

        /* ─── Sidebar ─── */
        .sidebar {
            position: fixed; top: 0; left: 0;
            width: var(--sidebar-w); height: 100vh;
            background: rgba(255,255,255,0.90);
            backdrop-filter: blur(24px);
            border-right: 1px solid var(--border);
            box-shadow: 2px 0 24px rgba(0,0,0,0.07);
            display: flex; flex-direction: column; align-items: center;
            padding: 18px 0 24px; z-index: 200;
            transition: width var(--transition); overflow: hidden;
        }
        .sidebar.expanded { width: var(--sidebar-open); }
        .sidebar-toggle {
            width: 36px; height: 36px;
            background: rgba(25,135,194,0.10);
            border: 1px solid rgba(25,135,194,0.20);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; margin-bottom: 20px; flex-shrink: 0;
            transition: all 0.2s; color: var(--blue); font-size: 13px;
        }
        .sidebar-toggle:hover { background: rgba(25,135,194,0.18); }
        .sidebar-toggle i { transition: transform 0.4s cubic-bezier(0.4,0,0.2,1); }
        .sidebar.expanded .sidebar-toggle i { transform: rotate(180deg); }
        .sidebar-logo {
            display: flex; align-items: center; gap: 10px;
            padding: 0 14px; margin-bottom: 24px;
            flex-shrink: 0; overflow: hidden; width: 100%;
        }
        .sidebar-logo img { width: 38px; height: 38px; object-fit: contain; flex-shrink: 0; border-radius: 8px; }
        .sidebar-logo-text {
            font-family: 'Sora', sans-serif; font-size: 13px; font-weight: 700;
            white-space: nowrap; opacity: 0; transition: opacity 0.25s 0.1s;
            background: linear-gradient(90deg, var(--blue), var(--green));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
        }
        .sidebar.expanded .sidebar-logo-text { opacity: 1; }
        .nav-links { width: 100%; flex: 1; }
        .nav-link {
            display: flex; align-items: center; gap: 14px;
            padding: 12px 14px; color: var(--text-secondary);
            text-decoration: none; font-size: 13.5px; font-weight: 500;
            white-space: nowrap; border-left: 3px solid transparent;
            transition: all 0.2s; margin: 1px 0;
        }
        .nav-link i { width: 22px; text-align: center; font-size: 15px; color: var(--blue); flex-shrink: 0; }
        .nav-link span { opacity: 0; transition: opacity 0.2s; pointer-events: none; }
        .sidebar.expanded .nav-link span { opacity: 1; }
        .nav-link:hover { color: var(--blue); background: rgba(25,135,194,0.07); border-left-color: var(--blue); }
        .nav-link.danger i { color: var(--danger); }
        .nav-link.danger:hover { color: var(--danger); background: rgba(229,62,62,0.06); border-left-color: var(--danger); }
        .sidebar-bottom { margin-top: auto; width: 100%; }

        /* ─── Topbar ─── */
        .topbar {
            position: fixed; top: 0; left: var(--sidebar-w); right: 0;
            height: var(--topbar-h);
            background: rgba(255,255,255,0.82); backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border); box-shadow: 0 1px 16px rgba(0,0,0,0.06);
            display: flex; align-items: center; padding: 0 32px; gap: 12px;
            z-index: 100; transition: left var(--transition);
        }
        .topbar.shifted { left: var(--sidebar-open); }
        .topbar-brand { display: flex; align-items: center; gap: 10px; }
        .topbar-brand img { height: 32px; width: auto; object-fit: contain; }
        .topbar-divider { width: 1px; height: 20px; background: var(--border); }
        .topbar-page { font-size: 13px; color: var(--text-muted); font-weight: 400; }
        .topbar-right { margin-left: auto; display: flex; align-items: center; gap: 12px; }
        .topbar-avatar {
            width: 34px; height: 34px;
            background: linear-gradient(135deg, var(--blue), var(--green));
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 13px; color: #fff; font-weight: 600;
        }
        .btn-logout {
            display: inline-flex; align-items: center; gap: 7px;
            background: rgba(229,62,62,0.08); color: var(--danger);
            border: 1px solid rgba(229,62,62,0.2); border-radius: 10px;
            padding: 7px 16px; font-size: 12.5px; font-weight: 600;
            text-decoration: none; transition: all 0.2s;
        }
        .btn-logout:hover { background: rgba(229,62,62,0.15); color: var(--danger); transform: translateY(-1px); }

        /* ─── Main ─── */
        .main {
            margin-left: var(--sidebar-w); padding-top: var(--topbar-h);
            position: relative; z-index: 1; min-height: 100vh;
            display: flex; flex-direction: column;
        }

        /* ─── Carrusel ─── */
        .carousel-wrap { position: relative; width: 100%; overflow: hidden; }
        .hero-carousel { width: 100%; }
        .carousel-slide { position: relative; height: 520px; overflow: hidden; width: 100%; }
        .carousel-slide .bg {
            position: absolute; inset: 0;
            background-size: cover; background-position: center;
            transform: scale(1.06); transition: transform 8s ease; filter: brightness(0.72);
        }
        .carousel-slide.active .bg { transform: scale(1.0); }
        .carousel-slide::after {
            content: ''; position: absolute; inset: 0;
            background: linear-gradient(to bottom, rgba(242,244,248,0.10) 0%, rgba(242,244,248,0.55) 100%);
            pointer-events: none;
        }
        .slide-caption { position: absolute; bottom: 52px; left: 52px; z-index: 10; animation: captionIn 0.7s 0.2s both; }
        @keyframes captionIn { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
        .slide-caption .pill {
            display: inline-flex; align-items: center; gap: 7px;
            background: rgba(255,255,255,0.22); backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.35); border-radius: 50px;
            padding: 5px 14px; font-size: 11px; font-weight: 600;
            color: #fff; letter-spacing: 0.5px; margin-bottom: 14px;
        }
        .slide-caption h2 {
            font-family: 'Sora', sans-serif; font-size: clamp(24px, 3.5vw, 42px);
            font-weight: 700; color: #fff;
            text-shadow: 0 2px 20px rgba(0,0,0,0.3); line-height: 1.15;
        }
        .carousel-btn {
            position: absolute; top: 50%; transform: translateY(-50%);
            width: 44px; height: 44px; background: rgba(255,255,255,0.22);
            backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.35);
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 15px; text-decoration: none; z-index: 20; transition: all 0.2s;
        }
        .carousel-btn:hover { background: rgba(255,255,255,0.40); color: #fff; transform: translateY(-50%) scale(1.08); }
        .carousel-btn.prev { left: 20px; }
        .carousel-btn.next { right: 20px; }
        .carousel-indicators-custom {
            position: absolute; bottom: 20px; left: 50%;
            transform: translateX(-50%); display: flex; gap: 8px; z-index: 20;
        }
        .carousel-indicators-custom button {
            width: 8px; height: 8px; border-radius: 50%;
            background: rgba(255,255,255,0.45); border: none; cursor: pointer;
            transition: all 0.3s; padding: 0;
        }
        .carousel-indicators-custom button.active { width: 24px; border-radius: 4px; background: #fff; }
        .hero-carousel .carousel-inner { position: relative; width: 100%; overflow: hidden; }
        .hero-carousel .carousel-item {
            position: relative; display: none; float: left; width: 100%;
            margin-right: -100%; backface-visibility: hidden; transition: transform 0.6s ease-in-out;
        }
        .hero-carousel .carousel-item.active,
        .hero-carousel .carousel-item-next,
        .hero-carousel .carousel-item-prev { display: block; }
        .hero-carousel .carousel-slide { position: relative; height: 520px; overflow: hidden; width: 100%; }

        /* ─── Stripe Banner ─── */
        .stripe-banner {
            margin: 28px 40px 0;
            background: linear-gradient(135deg, rgba(99,91,255,0.08), rgba(99,91,255,0.04));
            border: 1px solid rgba(99,91,255,0.25); border-radius: 16px;
            padding: 20px 24px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap;
        }
        .stripe-banner-icon {
            width: 46px; height: 46px; background: rgba(99,91,255,0.12);
            border-radius: 12px; display: flex; align-items: center; justify-content: center;
            font-size: 20px; color: var(--stripe); flex-shrink: 0;
        }
        .stripe-banner-text { flex: 1; min-width: 200px; }
        .stripe-banner-text h4 { font-family: 'Sora', sans-serif; font-size: 14px; font-weight: 700; color: var(--stripe); margin-bottom: 4px; }
        .stripe-banner-text p { font-size: 12.5px; color: var(--text-secondary); line-height: 1.5; }
        .stripe-banner-conectado { border-color: rgba(24,184,20,0.25); background: linear-gradient(135deg, rgba(24,184,20,0.07), rgba(24,184,20,0.03)); }
        .stripe-banner-conectado .stripe-banner-icon { background: rgba(24,184,20,0.12); color: var(--green); }
        .stripe-banner-conectado h4 { color: #166534; }
        .btn-stripe-connect {
            display: inline-flex; align-items: center; gap: 8px;
            background: var(--stripe); color: #fff; border: none; border-radius: 10px;
            padding: 11px 22px; font-family: 'DM Sans', sans-serif;
            font-size: 13px; font-weight: 700; text-decoration: none;
            cursor: pointer; transition: all 0.25s;
            box-shadow: 0 4px 16px var(--stripe-glow); white-space: nowrap;
        }
        .btn-stripe-connect:hover { background: #4f46e5; color: #fff; transform: translateY(-2px); box-shadow: 0 8px 24px var(--stripe-glow); }
        .stripe-account-badge {
            display: inline-flex; align-items: center; gap: 6px;
            background: rgba(24,184,20,0.12); border: 1px solid rgba(24,184,20,0.25);
            border-radius: 50px; padding: 6px 14px;
            font-size: 12px; font-weight: 600; color: #166534; white-space: nowrap;
        }
        .stripe-account-badge i { font-size: 10px; }

        /* ─── Quick cards ─── */
        .quick-section { padding: 28px 40px 20px; }
        .quick-label { font-size: 11px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: var(--blue); margin-bottom: 18px; }
        .quick-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px; }
        .quick-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 24px 20px;
            display: flex; flex-direction: column; align-items: flex-start; gap: 14px;
            text-decoration: none; color: var(--text-primary);
            backdrop-filter: blur(12px); box-shadow: 0 2px 14px rgba(0,0,0,0.05);
            transition: all 0.28s ease; opacity: 0; transform: translateY(18px);
        }
        .quick-card.visible { opacity: 1; transform: translateY(0); }
        .quick-card:hover { border-color: var(--border-hover); transform: translateY(-4px); box-shadow: 0 12px 36px rgba(25,135,194,0.12); color: var(--text-primary); }
        .qc-icon { width: 46px; height: 46px; border-radius: 13px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .qc-blue   { background: rgba(25,135,194,0.12); color: var(--blue); }
        .qc-green  { background: rgba(24,184,20,0.11);  color: var(--green); }
        .qc-red    { background: rgba(229,62,62,0.10);  color: var(--danger); }
        .qc-amber  { background: rgba(214,158,46,0.12); color: #b7791f; }
        .qc-stripe { background: rgba(99,91,255,0.12);  color: var(--stripe); }
        .quick-card h4 { font-family: 'Sora', sans-serif; font-size: 14px; font-weight: 600; }
        .quick-card span { font-size: 12px; color: var(--text-muted); }

        /* ─── Footer ─── */
        .footer {
            display: flex; align-items: center; justify-content: space-between;
            padding: 16px 40px; border-top: 1px solid var(--border);
            gap: 16px; flex-wrap: wrap; margin-top: auto;
        }
        .footer p { font-size: 12px; color: var(--text-muted); margin: 0; flex: 1; text-align: center; }

        /* ─── Back to top ─── */
        .back-top {
            position: fixed; bottom: 26px; right: 26px;
            width: 42px; height: 42px;
            background: linear-gradient(135deg, var(--blue), var(--green));
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 15px; text-decoration: none;
            box-shadow: 0 4px 18px var(--blue-glow); z-index: 300;
            opacity: 0; pointer-events: none; transition: all 0.3s;
        }
        .back-top.show { opacity:1; pointer-events: all; }
        .back-top:hover { transform: translateY(-3px); color: #fff; }

        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: #eef0f5; }
        ::-webkit-scrollbar-thumb { background: #c8d0dc; border-radius: 10px; }

        @media (max-width: 768px) {
            .sidebar { display: none; } .topbar { left: 0; } .main { margin-left: 0; }
            .quick-section { padding: 28px 16px 16px; }
            .stripe-banner { margin: 20px 16px 0; }
            .footer { padding: 16px; }
            .carousel-slide { height: 320px; }
            .slide-caption { left: 24px; bottom: 40px; }
        }
    </style>
</head>
<body>

<!-- ── Sidebar ── -->
<aside class="sidebar" id="sidebar">
    <button class="sidebar-toggle" id="sidebarToggle" title="Expandir/Colapsar menú">
        <i class="fas fa-chevron-right"></i>
    </button>
    <div class="sidebar-logo">
        <img src="img/escsinfon.png" alt="Logo Logisterra">
        <span class="sidebar-logo-text">Logisterra</span>
    </div>
    <nav class="nav-links">
        <a href="<?php echo generar_url('add.php'); ?>" class="nav-link">
            <i class="fas fa-user-plus"></i><span>Agregar</span>
        </a>
        <a href="payment.php" class="nav-link">
            <i class="fas fa-credit-card"></i><span>Pagos</span>
        </a>
        <a href="history.php" class="nav-link">
            <i class="fas fa-clock-rotate-left"></i><span>Historial</span>
        </a>
        <a href="registroadmin.php" class="nav-link">
            <i class="fas fa-user-plus"></i><span>Administrador</span>
        </a>
        <a href="trash.php" class="nav-link">
            <i class="fas fa-truck"></i><span>Servicios</span>
        </a>
        <a href="message.php" class="nav-link">
            <i class="fas fa-comment-dots"></i><span>Enviar Msg</span>
        </a>
        <a href="monitor.php" class="nav-link">
            <i class="fas fa-satellite-dish"></i><span>Monitor Live</span>
        </a>
        <div class="sidebar-bottom">
            <a href="logout.php" class="nav-link danger">
                <i class="fas fa-arrow-right-from-bracket"></i><span>Cerrar sesión</span>
            </a>
        </div>
    </nav>
</aside>

<!-- ── Topbar ── -->
<header class="topbar" id="topbar">
    <div class="topbar-brand">
        <img src="img/LT1.png" alt="Logo Logisterra" style="width:180px;">
    </div>
    <div class="topbar-divider"></div>
    <span class="topbar-page">Panel Principal</span>
    <div class="topbar-right">
        <!-- ✅ Nombre sanitizado -->
        <div class="topbar-avatar"><?php echo $nombre_inicial; ?></div>
        <a href="logout.php" class="btn-logout">
            <i class="fas fa-arrow-right-from-bracket"></i> Salir
        </a>
    </div>
</header>

<!-- ── Main ── -->
<main class="main">

    <!-- Carrusel -->
    <div class="carousel-wrap">
        <div id="heroCarousel" class="hero-carousel carousel slide"
             data-bs-ride="carousel" data-bs-interval="5000">
            <div class="carousel-indicators-custom">
                <button class="active" data-bs-target="#heroCarousel" data-bs-slide-to="0"></button>
                <button data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
                <button data-bs-target="#heroCarousel" data-bs-slide-to="2"></button>
                <button data-bs-target="#heroCarousel" data-bs-slide-to="3"></button>
            </div>
            <div class="carousel-inner">
                <div class="carousel-item active">
                    <div class="carousel-slide">
                        <div class="bg" style="background-image:url('LgMaP/slides/pluma1.jpg')"></div>
                        <div class="slide-caption">
                            <div class="pill"><i class="fas fa-circle" style="font-size:7px"></i> Control de acceso</div>
                            <h2>Acceso inteligente<br>a tu fraccionamiento</h2>
                        </div>
                    </div>
                </div>
                <div class="carousel-item">
                    <div class="carousel-slide">
                        <div class="bg" style="background-image:url('LgMaP/slides/nvocctv.jpg')"></div>
                        <div class="slide-caption">
                            <div class="pill"><i class="fas fa-circle" style="font-size:7px"></i> Videovigilancia</div>
                            <h2>Monitoreo en<br>tiempo real 24/7</h2>
                        </div>
                    </div>
                </div>
                <div class="carousel-item">
                    <div class="carousel-slide">
                        <div class="bg" style="background-image:url('LgMaP/slides/cerca2.jpg')"></div>
                        <div class="slide-caption">
                            <div class="pill"><i class="fas fa-circle" style="font-size:7px"></i> Seguridad perimetral</div>
                            <h2>Cercas electrificadas<br>de última generación</h2>
                        </div>
                    </div>
                </div>
                <div class="carousel-item">
                    <div class="carousel-slide">
                        <div class="bg" style="background-image:url('LgMaP/slides/Gemini1.png')"></div>
                        <div class="slide-caption">
                            <div class="pill"><i class="fas fa-circle" style="font-size:7px"></i> MovilApp</div>
                            <h2>Residenza MovilApp<br>de última generación</h2>
                        </div>
                    </div>
                </div>
            </div>
            <a class="carousel-btn prev" href="#heroCarousel" data-bs-slide="prev">
                <i class="fas fa-chevron-left"></i>
            </a>
            <a class="carousel-btn next" href="#heroCarousel" data-bs-slide="next">
                <i class="fas fa-chevron-right"></i>
            </a>
        </div>
    </div>

    <!-- Banner Stripe -->
    <?php if (!$stripe_conectado): ?>
    <div class="stripe-banner">
        <div class="stripe-banner-icon"><i class="fas fa-link"></i></div>
        <div class="stripe-banner-text">
            <h4>Conecta tu cuenta de cobro</h4>
            <p>Para recibir los pagos de mantenimiento directamente en tu cuenta bancaria, necesitas conectar tu cuenta con Stripe. Es rápido y seguro — Stripe maneja todo el proceso.</p>
        </div>
        <a href="stripe_connect_inicio.php" class="btn-stripe-connect">
            <i class="fas fa-link"></i> Conectar cuenta
        </a>
    </div>
    <?php else: ?>
    <div class="stripe-banner stripe-banner-conectado">
        <div class="stripe-banner-icon"><i class="fas fa-circle-check"></i></div>
        <div class="stripe-banner-text">
            <h4>Cuenta de cobro conectada</h4>
            <p>Tu cuenta bancaria está conectada con Stripe. Los pagos de mantenimiento llegarán directamente a tu cuenta.</p>
        </div>
        <div class="stripe-account-badge">
            <i class="fas fa-circle-check"></i>
            Activa · <?php echo htmlspecialchars(substr($stripe_account_id, 0, 18) . '...'); ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Accesos rápidos -->
    <section class="quick-section">
        <div class="quick-label">Acceso rápido</div>
        <div class="quick-grid">
            <a href="add.php" class="quick-card">
                <div class="qc-icon qc-blue"><i class="fas fa-user-plus"></i></div>
                <h4>Agregar</h4><span>Nuevo registro</span>
            </a>
            <a href="payment.php" class="quick-card">
                <div class="qc-icon qc-green"><i class="fas fa-credit-card"></i></div>
                <h4>Pagos</h4><span>Gestionar cobros</span>
            </a>
            <a href="history.php" class="quick-card">
                <div class="qc-icon qc-amber"><i class="fas fa-clock-rotate-left"></i></div>
                <h4>Historial</h4><span>Ver registros</span>
            </a>
            <a href="customers.php" class="quick-card">
                <div class="qc-icon qc-blue"><i class="fas fa-users"></i></div>
                <h4>Usuarios</h4><span>Lista de clientes</span>
            </a>
            <a href="registroadmin.php" class="quick-card">
                <div class="qc-icon qc-blue"><i class="fas fa-user-shield"></i></div>
                <h4>Registro Admin</h4><span>Nuevo administrador</span>
            </a>
            <a href="trash.php" class="quick-card">
                <div class="qc-icon qc-amber"><i class="fas fa-truck"></i></div>
                <h4>Servicios</h4><span>Servicios públicos</span>
            </a>
            <a href="message.php" class="quick-card">
                <div class="qc-icon qc-green"><i class="fas fa-comment-dots"></i></div>
                <h4>Mensajes</h4><span>Enviar notificación</span>
            </a>
            <a href="monitor.php" class="quick-card">
                <div class="qc-icon qc-blue"><i class="fas fa-satellite-dish"></i></div>
                <h4>Monitor Live</h4><span>Tiempo real</span>
            </a>
            <?php if (!$stripe_conectado): ?>
            <a href="stripe_connect_inicio.php" class="quick-card">
                <div class="qc-icon qc-stripe"><i class="fas fa-link"></i></div>
                <h4>Conectar Stripe</h4><span>Cuenta de cobro</span>
            </a>
            <?php else: ?>
            <a href="#" class="quick-card" style="cursor:default">
                <div class="qc-icon qc-green"><i class="fas fa-circle-check"></i></div>
                <h4>Stripe Activo</h4><span>Cuenta conectada</span>
            </a>
            <?php endif; ?>
            <a href="logout.php" class="quick-card">
                <div class="qc-icon qc-red"><i class="fas fa-arrow-right-from-bracket"></i></div>
                <h4>Salir</h4><span>Cerrar sesión</span>
            </a>
        </div>
    </section>

    <footer class="footer">
        <img src="img/LT1.png" alt="Logo Logisterra" style="height:30px;width:auto;">
        <p>© <?php echo date('Y'); ?> Logisterra · Panel de administración</p>
        <img src="img/ResidenzaMovilApp.png" alt="ResidenzaMovilApp" style="height:35px;width:auto;">
    </footer>

</main>

<a href="#" class="back-top" id="backTop"><i class="fas fa-arrow-up"></i></a>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
const sidebar   = document.getElementById('sidebar');
const topbar    = document.getElementById('topbar');
const mainEl    = document.querySelector('.main');
const toggleBtn = document.getElementById('sidebarToggle');

toggleBtn.addEventListener('click', () => {
    const expanded = sidebar.classList.toggle('expanded');
    topbar.classList.toggle('shifted', expanded);
    mainEl.style.marginLeft = expanded ? 'var(--sidebar-open)' : 'var(--sidebar-w)';
});

const backTop = document.getElementById('backTop');
window.addEventListener('scroll', () => {
    backTop.classList.toggle('show', window.scrollY > 200);
});

const cards = document.querySelectorAll('.quick-card');
const obs = new IntersectionObserver((entries) => {
    entries.forEach((e, i) => {
        if (e.isIntersecting) {
            setTimeout(() => e.target.classList.add('visible'), i * 70);
            obs.unobserve(e.target);
        }
    });
}, { threshold: 0.1 });
cards.forEach(c => obs.observe(c));

const carousel   = document.getElementById('heroCarousel');
const indicators = document.querySelectorAll('.carousel-indicators-custom button');
carousel.addEventListener('slide.bs.carousel', e => {
    indicators.forEach(b => b.classList.remove('active'));
    indicators[e.to].classList.add('active');
});

<?php if (!empty($flash_msg)): ?>
document.addEventListener('DOMContentLoaded', () => {
    Swal.fire({
        icon: '<?php echo $flash_type; ?>',
        title: '<?php echo $flash_type === "success" ? "¡Listo!" : ($flash_type === "warning" ? "Atención" : "Aviso"); ?>',
        text: '<?php echo $flash_msg; ?>',
        confirmButtonColor: '#1987C2',
        timer: 4000,
        timerProgressBar: true
    });
});
<?php endif; ?>
</script>

</body>
</html>
