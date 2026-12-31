@php
    $scheme = request()->isSecure() || str_starts_with((string) config('app.url'), 'https://') ? 'https://' : 'http://';
    $adminUrl = $scheme . config('app.admin_domain');
    $whatsappUrl = 'https://wa.me/' . preg_replace('/\D+/', '', (string) config('app.whatsapp_number'));
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Transportes Ruiz Pino — Servicio de Calidad en Colombia')</title>
    <meta name="description" content="Transportes Ruiz Pino: transporte terrestre de carga nacional en Colombia, flota verificada por placa, trazabilidad permanente y liquidación clara.">

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --trp-purple: #43248a;
            --trp-purple-dark: #2c1460;
            --trp-purple-soft: #f3effc;
            --trp-orange: #e86a17;
            --trp-orange-soft: #fff3eb;
            --trp-gold: #f5d314;
            --trp-charcoal: #0f172a;
            --trp-slate: #475569;
            --trp-bg: #f8fafc;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 84px;
        }

        body {
            color: #1e293b;
            background-color: var(--trp-bg);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            line-height: 1.6;
        }

        .trp-tricolor-bar {
            height: 4px;
            background: linear-gradient(90deg, #f5d314 0%, #f5d314 50%, #1d4ed8 50%, #1d4ed8 75%, #dc2626 75%, #dc2626 100%);
        }

        .navbar-trp {
            background-color: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid #e2e8f0;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
        }

        .navbar-trp .nav-link {
            color: #334155;
            font-weight: 500;
            padding: 0.5rem 0.85rem;
            border-radius: 0.5rem;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .navbar-trp .nav-link:hover {
            color: var(--trp-purple);
            background-color: var(--trp-purple-soft);
        }

        .btn-trp-primary {
            background-color: var(--trp-purple);
            border-color: var(--trp-purple);
            color: #ffffff;
        }

        .btn-trp-primary:hover,
        .btn-trp-primary:focus {
            background-color: var(--trp-purple-dark);
            border-color: var(--trp-purple-dark);
            color: #ffffff;
        }

        .btn-trp-orange {
            background-color: var(--trp-orange);
            border-color: var(--trp-orange);
            color: #ffffff;
        }

        .btn-trp-orange:hover,
        .btn-trp-orange:focus {
            background-color: #cf590d;
            border-color: #cf590d;
            color: #ffffff;
        }

        .btn-trp-whatsapp {
            background-color: #16a34a;
            border-color: #16a34a;
            color: #ffffff;
        }

        .btn-trp-whatsapp:hover,
        .btn-trp-whatsapp:focus {
            background-color: #15803d;
            border-color: #15803d;
            color: #ffffff;
        }

        .text-trp-purple {
            color: var(--trp-purple) !important;
        }

        .text-trp-orange {
            color: var(--trp-orange) !important;
        }

        .hero-light {
            background: radial-gradient(circle at top right, #f3effc 0%, #ffffff 52%, #f8fafc 100%);
            border-bottom: 1px solid #e2e8f0;
        }

        .hero-emblem-card {
            background: linear-gradient(160deg, #ffffff 0%, #f8fafc 100%);
            border: 1px solid #e2e8f0;
            border-top: 4px solid var(--trp-purple);
            border-radius: 1.25rem;
            box-shadow: 0 20px 44px rgba(15, 23, 42, 0.08);
        }

        .hero-logo-img {
            width: 210px;
            max-width: 100%;
            height: auto;
            filter: drop-shadow(0 12px 24px rgba(17, 24, 39, 0.16));
        }

        .trp-card {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.95rem;
            transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .trp-card:hover {
            transform: translateY(-3px);
            border-color: var(--trp-purple);
            box-shadow: 0 14px 28px rgba(67, 36, 138, 0.09);
        }

        .service-icon {
            width: 52px;
            height: 52px;
            background-color: var(--trp-purple-soft);
            color: var(--trp-purple);
            border-radius: 0.8rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.45rem;
        }

        .service-icon.orange {
            background-color: var(--trp-orange-soft);
            color: var(--trp-orange);
        }

        .service-icon.green {
            background-color: #ecfdf5;
            color: #047857;
        }

        .service-icon.blue {
            background-color: #eff6ff;
            color: #1d4ed8;
        }

        .stat-pill {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.85rem;
        }

        .quote-card {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: 4px solid var(--trp-purple);
            border-radius: 1.15rem;
            box-shadow: 0 16px 36px rgba(15, 23, 42, 0.06);
        }

        .footer-trp {
            background-color: var(--trp-charcoal);
            color: #e2e8f0;
            border-top: 4px solid var(--trp-orange);
        }

        .footer-trp a {
            color: #cbd5e1;
            text-decoration: none;
            transition: color 0.15s ease;
        }

        .footer-trp a:hover {
            color: #ffffff;
        }

        .trp-honeypot {
            position: absolute;
            left: -10000px;
            width: 1px;
            height: 1px;
            overflow: hidden;
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">
    <div class="trp-tricolor-bar"></div>

    <nav class="navbar navbar-expand-lg navbar-trp sticky-top">
        <div class="container py-1">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-dark" href="#inicio">
                <img src="{{ asset('favicon.png') }}" alt="Logo Transportes Ruiz Pino" width="42" height="42" class="object-fit-contain">
                <div class="d-flex flex-column lh-1">
                    <span class="fw-bold fs-6 text-dark">Transportes Ruiz Pino</span>
                    <small class="text-trp-purple fw-semibold" style="font-size: 0.68rem; letter-spacing: 0.05em;">SERVICIO DE CALIDAD</small>
                </div>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Mostrar menú">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                    <li class="nav-item"><a class="nav-link" href="#inicio">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link" href="#servicios">Servicios</a></li>
                    <li class="nav-item"><a class="nav-link" href="#cobertura">Cobertura</a></li>
                    <li class="nav-item"><a class="nav-link" href="#flota">Flota</a></li>
                    <li class="nav-item"><a class="nav-link" href="#cotizar">Cotizar</a></li>
                    <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                        <a class="btn btn-trp-primary fw-semibold px-3 rounded-3 text-nowrap" href="{{ $adminUrl }}">
                            <i class="bi bi-shield-lock me-1"></i> Acceso Admin
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1">
        @yield('content', '')
    </main>

    <footer id="contacto" class="footer-trp mt-auto py-5">
        <div class="container">
            <div class="row gy-4 align-items-start">
                <div class="col-lg-5">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img src="{{ asset('logo-trp.png') }}" alt="Transportes Ruiz Pino" width="66" height="66" class="object-fit-contain">
                        <div>
                            <h5 class="fw-bold text-white mb-0">Transportes Ruiz Pino</h5>
                            <small class="text-warning fw-semibold">Servicio de Calidad en Colombia</small>
                        </div>
                    </div>
                    <p class="small text-light opacity-75 mb-3">
                        Soluciones de transporte terrestre de mercancía con cobertura nacional, vehículos verificados por placa, seguimiento continuo y total transparencia operativa y financiera.
                    </p>
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-trp-whatsapp fw-semibold px-3 rounded-3">
                        <i class="bi bi-whatsapp me-1"></i> Atención por WhatsApp
                    </a>
                </div>
                <div class="col-6 col-lg-3">
                    <h6 class="fw-semibold text-white mb-3">Navegación</h6>
                    <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                        <li><a href="#inicio">Inicio</a></li>
                        <li><a href="#servicios">Servicios</a></li>
                        <li><a href="#cobertura">Cobertura</a></li>
                        <li><a href="#flota">Flota</a></li>
                        <li><a href="#cotizar">Solicitar cotización</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-4">
                    <h6 class="fw-semibold text-white mb-3">Contacto corporativo</h6>
                    <ul class="list-unstyled small d-flex flex-column gap-2 mb-3">
                        <li><i class="bi bi-geo-alt text-warning me-2"></i>Colombia — Operación Nacional</li>
                        <li><i class="bi bi-envelope text-warning me-2"></i>contacto@{{ config('app.domain') }}</li>
                        <li><i class="bi bi-clock text-warning me-2"></i>Lunes a Sábado — Atención operativa</li>
                    </ul>
                    <a href="{{ $adminUrl }}" class="small fw-semibold text-warning">
                        <i class="bi bi-shield-lock me-1"></i> Ingresar al Portal Administrativo &rarr;
                    </a>
                </div>
            </div>
            <hr class="border-secondary my-4 opacity-50">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small opacity-75 gap-2">
                <span>&copy; {{ date('Y') }} Transportes Ruiz Pino. Todos los derechos reservados.</span>
                <span>Transporte terrestre de mercancía · Colombia</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
