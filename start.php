<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Logisterra – Start</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="img/escsinfon.png" rel="icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --bg-base:        #f2f4f8;
            --bg-card:        rgba(255,255,255,0.80);
            --bg-card-hover:  rgba(255,255,255,0.97);
            --border:         rgba(0,0,0,0.08);
            --border-hover:   rgba(25,135,194,0.45);
            --blue:           #1987C2;
            --blue-light:     #1572a8;
            --green:          #18b814;
            --green-glow:     rgba(36,218,30,0.18);
            --blue-glow:      rgba(25,135,194,0.20);
            --text-primary:   #0d1117;
            --text-secondary: #4a5568;
            --text-muted:     #9aa3b0;
            --radius:         20px;
            --radius-sm:      12px;
        }

        * { margin:0; padding:0; box-sizing:border-box; }
        html { scroll-behavior:smooth; }
        body {
            font-family:'DM Sans',sans-serif;
            background-color:var(--bg-base);
            color:var(--text-primary);
            min-height:100vh;
            overflow-x:hidden;
        }

        /* Noise overlay */
        body::before {
            content:''; position:fixed; inset:0;
            background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.03'/%3E%3C/svg%3E");
            pointer-events:none; z-index:0; opacity:0.4;
        }

        /* Ambient blobs */
        .ambient { position:fixed; border-radius:50%; filter:blur(120px); pointer-events:none; z-index:0; }
        .ambient-1 { width:600px; height:600px; background:radial-gradient(circle,rgba(25,135,194,0.12) 0%,transparent 70%); top:-200px; left:-150px; animation:drift1 18s ease-in-out infinite alternate; }
        .ambient-2 { width:500px; height:500px; background:radial-gradient(circle,rgba(36,218,30,0.08) 0%,transparent 70%); bottom:-100px; right:-100px; animation:drift2 22s ease-in-out infinite alternate; }
        @keyframes drift1 { from{transform:translate(0,0)} to{transform:translate(60px,40px)} }
        @keyframes drift2 { from{transform:translate(0,0)} to{transform:translate(-50px,-30px)} }

        /* ── Sidebar ── */
        .sidebar {
            position:fixed; top:0; left:0; width:72px; height:100vh;
            background:rgba(255,255,255,0.92); backdrop-filter:blur(24px);
            border-right:1px solid var(--border);
            display:flex; flex-direction:column; align-items:center;
            padding:20px 0; z-index:100;
            transition:width 0.4s cubic-bezier(0.4,0,0.2,1);
            overflow:hidden; box-shadow:2px 0 20px rgba(0,0,0,0.06);
        }
        .sidebar.expanded { width:220px; }
        .sidebar-toggle {
            width:36px; height:36px; background:rgba(25,135,194,0.10);
            border:1px solid rgba(25,135,194,0.20); border-radius:10px;
            display:flex; align-items:center; justify-content:center;
            cursor:pointer; margin-bottom:28px; flex-shrink:0;
            transition:all 0.2s; color:var(--blue); font-size:13px;
        }
        .sidebar-toggle:hover { background:rgba(25,135,194,0.18); }
        .sidebar-toggle i { transition:transform 0.4s cubic-bezier(0.4,0,0.2,1); }
        .sidebar.expanded .sidebar-toggle i { transform:rotate(180deg); }
        .sidebar-logo {
            display:flex; align-items:center; gap:10px;
            padding:0 14px; margin-bottom:10px;
            flex-shrink:0; overflow:hidden; width:100%;
        }
        .sidebar-logo img { width:38px; height:38px; object-fit:contain; flex-shrink:0; border-radius:8px; }
        .sidebar-logo-text {
            font-family:'Sora',sans-serif; font-size:13px; font-weight:700;
            white-space:nowrap; opacity:0; transition:opacity 0.25s 0.1s;
            background:linear-gradient(90deg,var(--blue-light),var(--green));
            -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;
        }
        .sidebar.expanded .sidebar-logo-text { opacity:1; }
        .nav-links { width:100%; }
        .nav-link {
            display:flex; align-items:center; gap:14px;
            padding:13px 15px; color:var(--text-secondary);
            text-decoration:none; font-size:14px; font-weight:500;
            white-space:nowrap; transition:all 0.2s;
            border-left:2px solid transparent; margin:2px 0;
        }
        .nav-link:hover { color:var(--blue); background:rgba(25,135,194,0.07); border-left-color:var(--blue); }
        .nav-link i { width:20px; text-align:center; font-size:16px; flex-shrink:0; color:var(--blue); }
        .nav-link span { opacity:0; transition:opacity 0.2s; pointer-events:none; }
        .sidebar.expanded .nav-link span { opacity:1; }
        .sidebar-bottom { margin-top:auto; width:100%; }

        /* ── Topbar ── */
        .topbar {
            position:fixed; top:0; left:72px; right:0; height:60px;
            background:rgba(255,255,255,0.82); backdrop-filter:blur(20px);
            border-bottom:1px solid var(--border);
            display:flex; align-items:center; padding:0 32px;
            z-index:90; box-shadow:0 1px 16px rgba(0,0,0,0.06);
            transition:left 0.4s cubic-bezier(0.4,0,0.2,1);
        }
        .topbar.shifted { left:220px; }
        .topbar-brand { display:flex; align-items:center; gap:10px; }
        .topbar-brand img { height:34px; width:auto; object-fit:contain; }

        /* ── Main ── */
        .main { margin-left:72px; padding-top:60px; position:relative; z-index:1; }

        /* ── Hero ── */
        .hero { padding:80px 48px 60px; position:relative; }
        .hero-pill {
            display:inline-flex; align-items:center; gap:8px;
            background:rgba(36,218,30,0.12); border:1px solid rgba(36,218,30,0.25);
            border-radius:50px; padding:6px 16px; font-size:12px;
            font-weight:600; color:var(--green); letter-spacing:0.5px;
            margin-bottom:28px; animation:fadeUp 0.6s ease both;
        }
        .hero-pill span { width:6px; height:6px; background:var(--green); border-radius:50%; animation:pulse 2s infinite; }
        @keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:0.5;transform:scale(1.4)} }
        .hero h1 {
            font-family:'Sora',sans-serif;
            font-size:clamp(36px,5vw,64px); font-weight:700;
            line-height:1.1; letter-spacing:-0.03em;
            margin-bottom:20px; animation:fadeUp 0.7s 0.1s ease both;
        }
        .hero h1 .accent {
            background:linear-gradient(90deg,var(--blue-light),var(--green));
            -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;
        }
        .hero p {
            font-size:17px; color:var(--text-secondary);
            max-width:560px; line-height:1.7; font-weight:300;
            animation:fadeUp 0.7s 0.2s ease both;
        }
        @keyframes fadeUp { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }

        /* ── Sections ── */
        .section { padding:0 48px 64px; }
        .section-label { font-size:11px; font-weight:700; letter-spacing:2px; text-transform:uppercase; color:var(--blue); margin-bottom:12px; }
        .section-title { font-family:'Sora',sans-serif; font-size:28px; font-weight:700; margin-bottom:40px; color:var(--text-primary); }

        /* ── Service cards grid ── */
        .services-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(340px,1fr)); gap:20px; }
        .service-card {
            background:var(--bg-card); border:1px solid var(--border);
            border-radius:var(--radius); padding:32px;
            display:flex; gap:24px; align-items:flex-start;
            backdrop-filter:blur(12px); transition:all 0.35s cubic-bezier(0.4,0,0.2,1);
            position:relative; overflow:hidden;
            opacity:0; transform:translateY(24px);
            box-shadow:0 2px 16px rgba(0,0,0,0.06);
        }
        .service-card.visible { opacity:1; transform:translateY(0); }
        .service-card::before {
            content:''; position:absolute; inset:0;
            background:linear-gradient(135deg,rgba(25,135,194,0.06),transparent);
            opacity:0; transition:opacity 0.3s;
        }
        .service-card:hover { border-color:var(--border-hover); background:var(--bg-card-hover); transform:translateY(-4px); box-shadow:0 20px 60px rgba(0,0,0,0.1),0 0 0 1px rgba(25,135,194,0.15); }
        .service-card:hover::before { opacity:1; }

        .card-icon { width:52px; height:52px; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:22px; flex-shrink:0; }
        .icon-blue  { background:rgba(25,135,194,0.15); color:var(--blue-light); }
        .icon-green { background:rgba(36,218,30,0.12);  color:var(--green); }
        .card-body h3 { font-family:'Sora',sans-serif; font-size:17px; font-weight:600; margin-bottom:10px; color:var(--text-primary); }
        .card-body p  { font-size:14px; color:var(--text-secondary); line-height:1.7; font-weight:300; }

        /* ── About card (secciones de detalle) ── */
        .about-card {
            background:var(--bg-card); border:1px solid var(--border);
            border-radius:var(--radius); padding:48px;
            backdrop-filter:blur(12px); position:relative; overflow:hidden;
            box-shadow:0 2px 20px rgba(0,0,0,0.07);
        }
        .about-card::after {
            content:''; position:absolute; top:0; right:0;
            width:300px; height:300px;
            background:radial-gradient(circle,var(--blue-glow) 0%,transparent 70%);
            pointer-events:none;
        }
        .about-card h3 { font-family:'Sora',sans-serif; font-size:22px; font-weight:700; margin-bottom:20px; }
        .about-card p  { font-size:15px; color:var(--text-secondary); line-height:1.8; max-width:780px; }
        .about-stats   { display:flex; gap:48px; margin-top:40px; flex-wrap:wrap; }
        .stat-item .num {
            font-family:'Sora',sans-serif; font-size:36px; font-weight:700;
            background:linear-gradient(90deg,var(--blue-light),var(--green));
            -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;
        }
        .stat-item .lbl { font-size:13px; color:var(--text-muted); margin-top:4px; }

        /* ── ul en about-card ── */
        .about-card ul { padding-left:20px; color:var(--text-secondary); font-size:14px; line-height:2; }
        .about-card ul li { margin-bottom:2px; }

        /* ── Íconos de métodos de acceso ── */
        .access-icons {
            display:flex; justify-content:center;
            gap:48px; margin-top:28px; padding-top:24px;
            border-top:1px solid var(--border); flex-wrap:wrap;
        }
        .access-icon-item { display:flex; flex-direction:column; align-items:center; gap:10px; }
        .access-icon-item span {
            font-size:11px; font-weight:700; color:var(--text-secondary);
            letter-spacing:0.8px; text-transform:uppercase;
        }

        /* ── MovilApp showcase ── */
        .app-showcase {
            display:grid; grid-template-columns:1fr 1fr; gap:32px;
            align-items:center; margin-top:8px;
        }
        .app-features { display:flex; flex-direction:column; gap:14px; }
        .app-feature-item {
            display:flex; align-items:flex-start; gap:14px;
            padding:14px 16px;
            background:rgba(25,135,194,0.05);
            border:1px solid rgba(25,135,194,0.12);
            border-radius:var(--radius-sm);
            transition:all 0.2s;
        }
        .app-feature-item:hover { background:rgba(25,135,194,0.09); border-color:rgba(25,135,194,0.25); }
        .app-feature-icon {
            width:36px; height:36px; border-radius:10px; flex-shrink:0;
            display:flex; align-items:center; justify-content:center; font-size:15px;
        }
        .app-feature-item h4 { font-size:13px; font-weight:700; color:var(--text-primary); margin-bottom:3px; }
        .app-feature-item p  { font-size:12px; color:var(--text-muted); line-height:1.5; margin:0; }
        .app-visual {
            display:flex; flex-direction:column; align-items:center; gap:16px;
        }
        .app-logo-big {
            background:linear-gradient(135deg,rgba(25,135,194,0.10),rgba(24,184,20,0.08));
            border:1px solid var(--border); border-radius:24px;
            padding:28px 32px; text-align:center;
            box-shadow:0 4px 24px rgba(0,0,0,0.06);
        }
        .app-logo-big img { height:60px; width:auto; object-fit:contain; }
        .app-badge {
            display:inline-flex; align-items:center; gap:8px;
            background:rgba(24,184,20,0.10); border:1px solid rgba(24,184,20,0.25);
            border-radius:50px; padding:6px 16px;
            font-size:12px; font-weight:700; color:var(--green); letter-spacing:0.5px;
        }
        .app-store-btns { display:flex; gap:10px; flex-wrap:wrap; justify-content:center; }
        .app-store-btn {
            display:inline-flex; align-items:center; gap:8px;
            background:var(--text-primary); color:#fff;
            border-radius:10px; padding:9px 16px;
            font-size:12px; font-weight:600; text-decoration:none;
            transition:all 0.2s;
        }
        .app-store-btn:hover { transform:translateY(-2px); color:#fff; opacity:0.85; }

        /* ── Contacto ── */
        .contact-section {
            padding:0 48px 64px;
        }
        .contact-grid {
            display:flex; justify-content:center;
            gap:20px; flex-wrap:wrap; margin-top:8px;
        }
        .contact-card {
            display:flex; flex-direction:column; align-items:center; gap:12px;
            background:var(--bg-card); border:1px solid var(--border);
            border-radius:var(--radius); padding:28px 32px;
            text-decoration:none; color:var(--text-primary);
            backdrop-filter:blur(12px);
            box-shadow:0 2px 14px rgba(0,0,0,0.05);
            transition:all 0.25s; min-width:120px;
        }
        .contact-card:hover { transform:translateY(-4px); border-color:var(--border-hover); box-shadow:0 12px 36px rgba(25,135,194,0.12); color:var(--text-primary); }
        .contact-icon {
            width:52px; height:52px; border-radius:14px;
            display:flex; align-items:center; justify-content:center;
            font-size:22px;
        }
        .contact-label { font-size:12px; font-weight:700; letter-spacing:0.5px; text-transform:uppercase; color:var(--text-secondary); }
        .contact-value { font-size:12px; color:var(--text-muted); text-align:center; }

        /* colores específicos de cada red */
        .c-facebook   { background:rgba(24,119,242,0.12); color:#1877f2; }
        .c-instagram  { background:rgba(228,64,95,0.12);  color:#e4405f; }
        .c-gmail      { background:rgba(234,67,53,0.12);  color:#ea4335; }
        .c-whatsapp   { background:rgba(37,211,102,0.12); color:#25d366; }
        .c-phone      { background:rgba(25,135,194,0.15); color:var(--blue); }

        /* ── Divider ── */
        .divider { height:1px; background:linear-gradient(90deg,transparent,var(--border),transparent); margin:0 48px 60px; }

        /* ── Footer ── */
        .footer {
            border-top:1px solid var(--border); margin:0 48px;
            padding:24px 0;
            display:flex; align-items:center; justify-content:space-between;
            flex-wrap:wrap; gap:16px;
        }
        .footer p { font-size:13px; color:var(--text-muted); }

        /* ── Login button ── */
        .btn-login {
            display:inline-flex; align-items:center; gap:8px;
            background:linear-gradient(135deg,var(--blue),#0d6aa8);
            color:#fff; border:none; border-radius:10px;
            padding:10px 20px; font-size:13px; font-weight:600;
            text-decoration:none; cursor:pointer; transition:all 0.2s;
            box-shadow:0 4px 20px var(--blue-glow);
        }
        .btn-login:hover { transform:translateY(-2px); box-shadow:0 8px 30px var(--blue-glow); color:#fff; }

        /* ── Back to top ── */
        .back-top {
            position:fixed; bottom:28px; right:28px; width:44px; height:44px;
            background:linear-gradient(135deg,var(--blue),var(--green));
            border-radius:50%; display:flex; align-items:center; justify-content:center;
            color:#fff; text-decoration:none; font-size:16px;
            box-shadow:0 4px 20px var(--blue-glow); z-index:200;
            opacity:0; pointer-events:none; transition:all 0.3s;
        }
        .back-top.show { opacity:1; pointer-events:all; }
        .back-top:hover { transform:translateY(-3px); }

        ::-webkit-scrollbar { width:5px; }
        ::-webkit-scrollbar-track { background:#f0f0f5; }
        ::-webkit-scrollbar-thumb { background:#c8d0dc; border-radius:10px; }

        @media (max-width:768px) {
            .sidebar { display:none; } .topbar { left:0; } .main { margin-left:0; }
            .hero, .section, .contact-section { padding-left:20px; padding-right:20px; }
            .divider, .footer { margin-left:20px; margin-right:20px; }
            .services-grid { grid-template-columns:1fr; }
            .about-stats { gap:28px; }
            .app-showcase { grid-template-columns:1fr; }
        }
    </style>
</head>
<body>

<div class="ambient ambient-1"></div>
<div class="ambient ambient-2"></div>

<!-- ── Sidebar ── -->
<aside class="sidebar" id="sidebar">
    <button class="sidebar-toggle" id="sidebarToggle" title="Expandir/Colapsar menu">
        <i class="fas fa-chevron-right"></i>
    </button>
    <div class="sidebar-logo">
        <img src="img/escsinfon.png" alt="Logo Logisterra">
        <span class="sidebar-logo-text">Logisterra</span>
    </div>
    <nav class="nav-links">
        <a href="#servicios"  class="nav-link"><i class="fa fa-th-large"></i><span>Servicios</span></a>
        <a href="#soluciones" class="nav-link"><i class="fa fa-cogs"></i><span>Soluciones</span></a>
        <a href="#movilapp"   class="nav-link"><i class="fa fa-mobile-alt"></i><span>MovilApp</span></a>
        <a href="#nosotros"   class="nav-link"><i class="fa fa-building"></i><span>Nosotros</span></a>
        <a href="#contacto"   class="nav-link"><i class="fa fa-address-book"></i><span>Contacto</span></a>
        
    </nav>
    <div class="sidebar-bottom">
        <a href="login.php" class="nav-link"><i class="fa fa-lock"></i><span>Acceso seguro</span></a>
    </div>
</aside>

<!-- ── Topbar ── -->
<header class="topbar" id="topbar">
    <div class="topbar-brand">
        <img src="img/LT1.png" alt="Logo Logisterra" style="width:180px;">
    </div>
    <div class="topbar-brand" style="margin-left:auto;">
        <img src="img/ResidenzaMovilApp.png" alt="Logo TerraLink" style="height:40px; width:180px;">
    </div>
</header>

<!-- ── Main ── -->
<main class="main">

    <!-- Hero -->
    <section class="hero">
        <div class="hero-pill"><span></span> Tecnología de vanguardia</div>
        <h1>Automatización<br>de residenciales<br><span class="accent">inteligente.</span></h1>
        <p>Soluciones avanzadas de seguridad y control de acceso para fraccionamientos residenciales. Mas de 30 años protegiendo lo que mas importa.</p>
    </section>

    <!-- ── Servicios ── -->
    <section class="section" id="servicios">
        <div class="section-title">Nuestros servicios</div>
        <div class="services-grid">
            <div class="service-card">
                <div class="card-icon icon-blue"><i class="fas fa-home"></i></div>
                <div class="card-body"><h3>Automatización de residenciales</h3></div>
            </div>
            <div class="service-card">
                <div class="card-icon icon-green"><i class="fas fa-fingerprint"></i></div>
                <div class="card-body"><h3>Control de acceso</h3></div>
            </div>
            <div class="service-card">
                <div class="card-icon icon-blue"><i class="fas fa-video"></i></div>
                <div class="card-body"><h3>Video vigilancia</h3></div>
            </div>
            <div class="service-card">
                <div class="card-icon icon-green"><i class="fas fa-bolt"></i></div>
                <div class="card-body"><h3>Seguridad perimetral</h3></div>
            </div>
            <div class="service-card">
                <div class="card-icon icon-blue"><i class="fas fa-mobile-alt"></i></div>
                <div class="card-body">
                    <img src="img/ResidenzaMovilApp.png" alt="TerraLink" style="height:40px;width:auto;display:block;margin:15px 0;">
                </div>
            </div>
            <div class="service-card">
                <div class="card-icon icon-green"><i class="fas fa-wifi"></i></div>
                <div class="card-body"><h3>Enlaces Inalámbricos</h3></div>
            </div>
        </div>
    </section>




    <!-- ── Automatizacion ── -->
    <section class="section" id="soluciones">
        <div class="section-title">Automatización<div class="section-label">Soluciones para tu residencial</div></div>
        <div class="about-card">
            <div class="service-card visible">
                <div class="card-icon icon-green"><i class="fas fa-home"></i></div>
                <div class="card-body">
                    <p><span style="font-weight:700;font-size:1.1em;">Automatización integral para residenciales</span></p>
                    <ul>
                        <li>Centraliza el control de accesos, la gestion de residentes y la administracion operativa del fraccionamiento</li>
                        <li>Control de acceso peatonal y vehicular por app móvil, tarjetas RFID, token y codigos QR</li>
                        <li>Gestion de visitantes en tiempo real</li>
                        <li>Registro de entradas y salidas</li>
                        <li>Mayor seguridad y control operativo</li>
                    </ul>
                    <br>
                    <p><span style="font-weight:700;font-size:1.1em;">Instalación profesional garantizada con equipos de alta calidad</span></p>
                    <ul>
                        <li>Pistones para portones abatibles de alta velocidad</li>
                        <li>Motores de cremallera para portones corredizos</li>
                        <li>Barreras vehiculares</li>
                        <li>Instalación por personal tecnico especializado</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Control de acceso ── -->
    <section class="section">
        <div class="section-title">Control de acceso inteligente<div class="section-label">Soluciones para tu residencial</div></div>
        <div class="about-card">
            <div class="service-card visible">
                <div class="card-icon icon-green"><i class="fa fa-fingerprint"></i></div>
                <div class="card-body">
                    <p><span style="font-weight:700;font-size:1.1em;">Control de acceso residentes</span></p>
                    <ul>
                        <li>Acceso por aplicación móvil para residentes</li>
                        <li>Acceso a multiresidenciales, con solo seleccionar el residencial a ingresar</li>
                        <li>Acceso peatonal por aplicación móvil, token o tarjeta RFID</li>
                        <li>Token de acceso peatonal con sistema random el cual se actualiza cada 7 dias</li>
                        
                    </ul>
                    <br>
                    <p><span style="font-weight:700;font-size:1.1em;">Control de acceso visita, proveedores y servicios públicos</span></p>
                    <ul>
                        <li>Acceso para visita y proveedores por token o QR  compartido desde la aplicación móvil</li>
                        <li>Token con vigencia seleccionable y "como llegar" con google map</li>
                        <li>Acceso para servicios públicos por día y horario seleccionable</li>
                        <li>Acceso peatonal por token o tarjeta RFID</li>
                    </ul>
                    <!-- Metodos de acceso -->
                    <div class="access-icons">
                        <div class="access-icon-item">
                            <div class="card-icon icon-blue"><i class="fas fa-mobile-alt"></i></div>
                            <span>MóvilApp</span>
                        </div>
                        <div class="access-icon-item">
                            <div class="card-icon icon-blue"><i class="fas fa-id-card"></i></div>
                            <span>RFID</span>
                        </div>
                        <div class="access-icon-item">
                            <div class="card-icon icon-blue"><i class="fas fa-key"></i></div>
                            <span>Token</span>
                        </div>
                         <div class="access-icon-item">
                            <div class="card-icon icon-blue"><i class="fas fa-qrcode"></i></div>
                            <span>QR</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Video Vigilancia ── -->
    <section class="section">
        <div class="section-title">Video Vigilancia<div class="section-label">Soluciones para tu residencial</div></div>
        <div class="about-card">
            <div class="service-card visible">
                <div class="card-icon icon-green"><i class="fas fa-video"></i></div>
                <div class="card-body">
                    <p><span style="font-weight:700;font-size:1.1em;">Video Vigilancia profesional</span></p>
                    <ul>
                        <li>Sistemas de videovigilancia con monitoreo en tiempo real</li>
                        <li>Acceso remoto desde aplicacion móvil</li>
                        <li>Instalación profesional y configuración completa del sistema</li>
                        <li>Grabación continua y respaldo de video</li>
                        <li>Tecnología analógica HD y digital IP</li>
                        <li>Sistema IP recomendado por su mayor calidad de imagen y escalabilidad</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Enlaces Inalámbricos ── -->
    <section class="section">
        <div class="section-title">Enlaces Inalámbricos PMP y PTP<div class="section-label">Soluciones para tu residencial</div></div>
        <div class="about-card">
            <div class="service-card visible">
                <div class="card-icon icon-blue"><i class="fas fa-wifi"></i></div>
                <div class="card-body">
                    <p><span style="font-weight:700;font-size:1.1em;">Conectividad inalambrica de largo alcance</span></p>
                    <ul>
                        <li>Transmisión de video IP a largas distancias sin necesidad de cableado</li>
                        <li>Tecnología PTP (Punto a Punto) para conexiónes directas de alta velocidad</li>
                        <li>Tecnología PMP (Punto a Multipunto) para distribución a multiples puntos</li>
                        <li>Baja latencia y video de alta definición incluso en entornos complejos</li>
                        <li>Transmisión estable y confiable en exteriores</li>
                        <li>Ideal para conectar cámaras en áreas sin infraestructura de red</li>
                        <li>Instalación y configuración por personal especializado</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Seguridad Perimetral ── -->
    <section class="section">
        <div class="section-title">Seguridad perimetral<div class="section-label">Soluciones para tu residencial</div></div>
        <div class="about-card">
            <div class="service-card visible">
                <div class="card-icon icon-green"><i class="fas fa-bolt"></i></div>
                <div class="card-body">
                    <p><span style="font-weight:700;font-size:1.1em;">Cerca electrificada de alta tension</span></p>
                    <ul>
                        <li>Sistema de seguridad implementado con cerca electrificada de HV</li>
                        <li>Sistema inteligente anti-plantas que reduce falsas alarmas</li>
                        <li>Activa/Desactiva el sistema desde aplicación móvil</li>
                        <li>Sirena electromagnética que se activa cuando existe una alarma o corte del cerco eléctrico</li>
                        <li>Cuenta con sistema de energía de respaldo en caso de falla eléctrica</li>
                        <li>Voltaje de 10,000 V (1,500 mts) hasta 22,000 V (2,500 mts) aproximadamente</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- ── MovilApp showcase ── -->
    <section class="section" id="movilapp">
        <div class="section-title">Aplicacion Móvil<div class="section-label">Control total desde tu dispositivo móvil</div></div>
        <div class="about-card">
            <div class="app-showcase">

                <!-- Columna izquierda: features -->
                <div class="app-features">
                    <div class="app-feature-item">
                        <div class="app-feature-icon icon-blue"><i class="fas fa-door-open"></i></div>
                        <div>
                            <h4>Apertura de accesos</h4>
                            <p>Abre portones y accesos peatonales desde tu dispositivo móvil en tiempo real</p>
                        </div>
                    </div>
                    <div class="app-feature-item">
                        <div class="app-feature-icon icon-green"><i class="fas fa-user-clock"></i></div>
                        <div>
                            <h4>Gestion de visitas</h4>
                            <p>Comparte un token de acceso con tus visitas con vigencia seleccionable</p>
                        </div>
                    </div>
                    <div class="app-feature-item">
                        <div class="app-feature-icon icon-blue"><i class="fas fa-map-location-dot"></i></div>
                        <div>
                            <h4>Como llegar</h4>
                            <p>Incluye indicaciones de Google Maps en el token codigo QR compartido</p>
                        </div>
                    </div>
                    <div class="app-feature-item">
                        <div class="app-feature-icon icon-green"><i class="fas fa-clock-rotate-left"></i></div>
                        <div>
                            <h4>Historial de accesos</h4>
                            <p>Consulta entradas y salidas de residentes, visitas y proveedores</p>
                        </div>
                    </div>
                    <div class="app-feature-item">
                        <div class="app-feature-icon icon-blue"><i class="fas fa-building-user"></i></div>
                        <div>
                            <h4>Multi-residencial</h4>
                            <p>Un solo usuario puede acceder a varios residenciales seleccionando a cual ingresar desde la misma aplicación</p>
                        </div>
                    </div>
                    <div class="app-feature-item">
                        <div class="app-feature-icon icon-green"><i class="fas fa-bell"></i></div>
                        <div>
                            <h4>Notificaciones</h4>
                            <p>Recibe avisos de accesos, visitas y recordatorios de pago</p>
                        </div>
                    </div>
                    <div class="app-feature-item">
                    <div class="app-feature-icon icon-blue"><i class="fas fa-credit-card"></i></div>
                        <div>
                            <h4>Pagos</h4>
                            <p>Consulta o realiza pagos del servicio desde tu dispositivo móvil </p>
                        </div>
                    </div>
                </div>
             
                <!-- Columna derecha: logo + badges -->
                <div class="app-visual">
                    <div class="app-logo-big">
                        <img src="img/escsinfon.png" alt="TerraLink">
                    </div><br>
                    <div class="app-logo-big">
                        <img src="img/ResidenzaMovilApp.png" alt="ResidenzaMovilApp">
                    </div>
                    <!--div class="app-badge">
                        <i class="fas fa-circle" style="font-size:8px"></i>
                        Disponible proximamente
                    </div--><br>
                    <div class="app-store-btns">
                        <a href="#" class="app-store-btn">
                            <i class="fab fa-google-play"></i> Google Play
                        </a>
                        <a href="#" class="app-store-btn">
                            <i class="fab fa-apple"></i> App Store
                        </a>
                    </div>
                    <p style="font-size:12px;color:var(--text-muted);text-align:center;margin-top:8px;">
                        Compatible con Android e iOS
                    </p>
                </div>

            </div>
        </div>
    </section>

    <div class="divider"></div>

    <!-- ── Nosotros ── -->
    <section class="section" id="nosotros">
        <div class="section-label">La empresa</div>
        <div class="section-title">Quienes somos</div>
        <div class="about-card">
            <h3>Expertos en seguridad electronica</h3>
            <p>Empresa especializada en seguridad electrónica, dedicada a proporcionar soluciones avanzadas de protección y monitoreo para residenciales, comercios e industrias. Con más de 30 años de experiencia en el sector, contamos con un equipo de profesionales altamente capacitados que garantizan un servicio confiable y eficiente.</p>
            <p style="margin-top:16px;">Nos enfocamos en la implementación de sistemas de automatización, video vigilancia, control de acceso y cercas electrificadas, adaptandonos a las necesidades especificas de cada cliente. Nuestra experiencia nos permite ofrecer asesoria experta y tecnologías de vanguardia, asegurando la protección y tranquilidad de nuestros clientes.</p>
            <div class="about-stats">
                <div class="stat-item"><div class="num">30+</div><div class="lbl">Años de experiencia</div></div>
                <div class="stat-item"><div class="num">100%</div><div class="lbl">Servicio garantizado</div></div>
            </div>
        </div>
    </section>

    <div class="divider"></div>

    <!-- ── Contacto ── -->
    <section class="contact-section" id="contacto">
        <div class="section-title" style="margin-bottom:24px;">Contáctanos</div>
        <div class="contact-grid">

            

            <!-- Gmail -->
            <a href="mailto:TU_CORREO@gmail.com" class="contact-card">
                <div class="contact-icon c-gmail"><i class="fas fa-envelope"></i></div>
                <span class="contact-label">Correo</span>
                <span class="contact-value">logisterramx@gmail.com</span>
            </a>

            <!-- WhatsApp -->
            <a href="https://wa.me/526141234567" target="_blank" class="contact-card">
                <div class="contact-icon c-whatsapp"><i class="fab fa-whatsapp"></i></div>
                <span class="contact-label">WhatsApp</span>
                <span class="contact-value">614 554-9363</span>
            </a>

            <!-- Telefono -->
            <a href="tel:+526141234567" class="contact-card">
                <div class="contact-icon c-phone"><i class="fas fa-phone"></i></div>
                <span class="contact-label">Telefono</span>
                <span class="contact-value">Próximamente</span>
            </a>
            
           

        </div>
    </section>

    <!-- ── Footer ── -->
    <footer class="footer">
        <div><img src="img/LT1.png" alt="Logisterra" style="height:30px;width:auto;"></div>
        <div style="text-align:center;flex:1;">
            <p>© <?php echo date('Y'); ?> Logisterra · Todos los derechos reservados</p>
        </div>
        <div><img src="img/ResidenzaMovilApp.png" alt="TerraLink" style="height:35px;width:auto;"></div>
    </footer>

</main>

<a href="#" class="back-top" id="backTop"><i class="fas fa-arrow-up"></i></a>

<script>
    const sidebar   = document.getElementById('sidebar');
    const topbar    = document.getElementById('topbar');
    const mainEl    = document.querySelector('.main');
    const toggleBtn = document.getElementById('sidebarToggle');

    toggleBtn.addEventListener('click', () => {
        const expanded = sidebar.classList.toggle('expanded');
        topbar.classList.toggle('shifted', expanded);
        mainEl.style.marginLeft = expanded ? '220px' : '72px';
    });

    const backTop = document.getElementById('backTop');
    window.addEventListener('scroll', () => {
        backTop.classList.toggle('show', window.scrollY > 300);
    });

    const cards    = document.querySelectorAll('.service-card:not(.visible)');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry, i) => {
            if (entry.isIntersecting) {
                setTimeout(() => entry.target.classList.add('visible'), i * 80);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });
    cards.forEach(c => observer.observe(c));
</script>

</body>
</html>
