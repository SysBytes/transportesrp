@extends('layouts.public')

@section('title', 'Transportes Ruiz Pino — Transporte de Carga Terrestre en Colombia')

@section('content')
    @php
        $whatsappMessage = rawurlencode('Hola Transportes Ruiz Pino, quisiera cotizar un transporte de mercancía.');
        $whatsappHref = 'https://wa.me/' . preg_replace('/\D+/', '', (string) config('app.whatsapp_number')) . '?text=' . $whatsappMessage;
    @endphp

    {{-- a) Hero Section --}}
    <section id="inicio" class="hero-light py-5">
        <div class="container py-lg-5">
            <div class="row align-items-center gy-5">
                <div class="col-lg-7">
                    <span class="badge rounded-pill px-3 py-2 mb-3 fw-semibold" style="background-color: #f3effc; color: #43248a; border: 1px solid #ddd6fe;">
                        <i class="bi bi-geo-alt-fill me-1"></i> Transporte Terrestre de Carga · Colombia
                    </span>
                    <h1 class="display-5 fw-bold text-dark mb-3" style="letter-spacing: -0.025em;">
                        Movemos tu mercancía con <span class="text-trp-purple">seguridad, puntualidad</span> y respaldo nacional
                    </h1>
                    <p class="lead text-secondary mb-4">
                        En <strong>Transportes Ruiz Pino</strong> conectamos empresas, bodegas y puertos en los principales corredores de Colombia mediante flota verificada por placa, seguimiento permanente y control financiero transparente.
                    </p>
                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <a href="#cotizar" class="btn btn-trp-primary btn-lg fw-semibold px-4 rounded-3">
                            <i class="bi bi-file-earmark-text me-1"></i> Solicitar cotización
                        </a>
                        <a href="{{ $whatsappHref }}" target="_blank" rel="noopener noreferrer" class="btn btn-trp-whatsapp btn-lg fw-semibold px-4 rounded-3">
                            <i class="bi bi-whatsapp me-1"></i> Cotizar por WhatsApp
                        </a>
                    </div>

                    <div class="row g-3 pt-2">
                        <div class="col-4">
                            <div class="stat-pill p-3 h-100">
                                <div class="fw-bold fs-4 text-trp-purple">24/7</div>
                                <div class="small text-secondary">Seguimiento en ruta</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-pill p-3 h-100">
                                <div class="fw-bold fs-4 text-trp-orange">100%</div>
                                <div class="small text-secondary">Placas verificadas</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-pill p-3 h-100">
                                <div class="fw-bold fs-4 text-dark">Nacional</div>
                                <div class="small text-secondary">Cobertura en Colombia</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="hero-emblem-card p-4 p-lg-5 text-center">
                        <img
                            src="{{ asset('logo-trp.png') }}"
                            alt="Emblema Transportes Ruiz Pino — Servicio de Calidad"
                            class="hero-logo-img mb-4"
                        >
                        <h2 class="h5 fw-bold text-dark mb-2">Servicio de Calidad en Cada Ruta</h2>
                        <p class="small text-secondary mb-3">
                            Control integral de anticipos, liquidación por viaje y trazabilidad documental desde el cargue hasta la entrega final.
                        </p>
                        <div class="d-flex justify-content-center flex-wrap gap-2">
                            <span class="badge bg-light text-dark border px-3 py-2">Carga Masiva</span>
                            <span class="badge bg-light text-dark border px-3 py-2">Semimasiva</span>
                            <span class="badge bg-light text-dark border px-3 py-2">Control por Placa</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- b) Servicios --}}
    <section id="servicios" class="py-5 bg-white border-bottom">
        <div class="container py-lg-4">
            <div class="text-center mx-auto mb-5" style="max-width: 680px;">
                <span class="text-trp-orange fw-bold text-uppercase small" style="letter-spacing: 0.08em;">Nuestros Servicios</span>
                <h2 class="fw-bold text-dark mt-2">Operación logística integral de principio a fin</h2>
                <p class="text-secondary mb-0">
                    Diseñamos soluciones de transporte terrestre ajustadas al volumen, la ruta y la prioridad de tu mercancía.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="card trp-card h-100 p-4">
                        <div class="service-icon mb-3"><i class="bi bi-truck-front"></i></div>
                        <h3 class="h5 fw-bold text-dark">Carga Nacional</h3>
                        <p class="text-secondary small mb-0">
                            Despachos de carga masiva y semimasiva conectando plantas, puertos y centros de distribución en todo el país.
                        </p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="card trp-card h-100 p-4">
                        <div class="service-icon orange mb-3"><i class="bi bi-shield-check"></i></div>
                        <h3 class="h5 fw-bold text-dark">Flota Verificada por Placa</h3>
                        <p class="text-secondary small mb-0">
                            Registro controlado de vehículos propios y terceros, documentación de conductores y validación previa a cada despacho.
                        </p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="card trp-card h-100 p-4">
                        <div class="service-icon blue mb-3"><i class="bi bi-geo-alt"></i></div>
                        <h3 class="h5 fw-bold text-dark">Trazabilidad Permanente</h3>
                        <p class="text-secondary small mb-0">
                            Seguimiento continuo del estado de cada viaje, novedades en carretera y confirmación oportuna de entrega.
                        </p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="card trp-card h-100 p-4">
                        <div class="service-icon green mb-3"><i class="bi bi-receipt-cutoff"></i></div>
                        <h3 class="h5 fw-bold text-dark">Liquidación Clara</h3>
                        <p class="text-secondary small mb-0">
                            Administración ordenada de anticipos, abonos y saldos por cliente y placa con soportes y comprobantes digitales.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- c) Cobertura e Indicadores de Confianza --}}
    <section id="cobertura" class="py-5 border-bottom" style="background-color: #f8fafc;">
        <div class="container py-lg-4">
            <div class="row align-items-center gy-4">
                <div class="col-lg-6">
                    <span class="text-trp-purple fw-bold text-uppercase small" style="letter-spacing: 0.08em;">Cobertura Nacional</span>
                    <h2 class="fw-bold text-dark mt-2 mb-3">Presencia en los principales corredores logísticos de Colombia</h2>
                    <p class="text-secondary mb-4">
                        Integramos el centro del país con la Costa Caribe, Antioquia, Eje Cafetero, Valle del Cauca y los Santanderes, garantizando cumplimiento de itinerarios y comunicación directa durante todo el trayecto.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge bg-white text-dark border px-3 py-2 fw-medium">Bogotá D.C.</span>
                        <span class="badge bg-white text-dark border px-3 py-2 fw-medium">Medellín</span>
                        <span class="badge bg-white text-dark border px-3 py-2 fw-medium">Cali</span>
                        <span class="badge bg-white text-dark border px-3 py-2 fw-medium">Barranquilla</span>
                        <span class="badge bg-white text-dark border px-3 py-2 fw-medium">Cartagena</span>
                        <span class="badge bg-white text-dark border px-3 py-2 fw-medium">Bucaramanga</span>
                        <span class="badge bg-white text-dark border px-3 py-2 fw-medium">Pereira / Eje Cafetero</span>
                        <span class="badge bg-white text-dark border px-3 py-2 fw-medium">Buenaventura</span>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="p-4 bg-white border rounded-4 h-100 shadow-sm">
                                <i class="bi bi-clock-history text-trp-purple fs-3"></i>
                                <h3 class="h6 fw-bold text-dark mt-3 mb-1">Atención ágil</h3>
                                <p class="small text-secondary mb-0">Respuesta oportuna a solicitudes de cotización y programación de despachos.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-4 bg-white border rounded-4 h-100 shadow-sm">
                                <i class="bi bi-lock text-trp-orange fs-3"></i>
                                <h3 class="h6 fw-bold text-dark mt-3 mb-1">Seguridad de la carga</h3>
                                <p class="small text-secondary mb-0">Protocolos de control y seguimiento permanente para cada mercancía.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-4 bg-white border rounded-4 h-100 shadow-sm">
                                <i class="bi bi-file-earmark-check text-success fs-3"></i>
                                <h3 class="h6 fw-bold text-dark mt-3 mb-1">Soportes digitales</h3>
                                <p class="small text-secondary mb-0">Comprobantes de pagos, anticipos y liquidaciones centralizados y auditables.</p>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-4 bg-white border rounded-4 h-100 shadow-sm">
                                <i class="bi bi-people text-primary fs-3"></i>
                                <h3 class="h6 fw-bold text-dark mt-3 mb-1">Respaldo personalizado</h3>
                                <p class="small text-secondary mb-0">Acompañamiento directo de nuestro equipo operativo en cada operación.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- d) Flota --}}
    <section id="flota" class="py-5 bg-white border-bottom">
        <div class="container py-lg-4">
            <div class="text-center mx-auto mb-5" style="max-width: 680px;">
                <span class="text-trp-purple fw-bold text-uppercase small" style="letter-spacing: 0.08em;">Nuestra Flota</span>
                <h2 class="fw-bold text-dark mt-2">Vehículos adecuados para cada tipo de carga</h2>
                <p class="text-secondary mb-0">
                    Contamos con operación propia y aliados estratégicos verificados por placa para asegurar disponibilidad en todo momento.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="trp-card p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <i class="bi bi-truck text-trp-purple fs-2"></i>
                            <span class="badge bg-light text-dark border">Hasta 10 Ton</span>
                        </div>
                        <h3 class="h6 fw-bold text-dark">Camión Sencillo</h3>
                        <p class="small text-secondary mb-0">Ideal para distribución regional, cargas urbanas e intermunicipales ágiles.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="trp-card p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <i class="bi bi-truck text-trp-orange fs-2"></i>
                            <span class="badge bg-light text-dark border">Hasta 17 Ton</span>
                        </div>
                        <h3 class="h6 fw-bold text-dark">Dobletroque</h3>
                        <p class="small text-secondary mb-0">Versatilidad y capacidad para mercancía industrial y carga consolidada.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="trp-card p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <i class="bi bi-truck-front-fill text-trp-purple fs-2"></i>
                            <span class="badge bg-light text-dark border">Hasta 34 Ton</span>
                        </div>
                        <h3 class="h6 fw-bold text-dark">Tractomula</h3>
                        <p class="small text-secondary mb-0">Despachos masivos de largo recorrido hacia puertos y ciudades principales.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="trp-card p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <i class="bi bi-box-seam text-success fs-2"></i>
                            <span class="badge bg-light text-dark border">Seca / Estacas</span>
                        </div>
                        <h3 class="h6 fw-bold text-dark">Furgón y Carrocería</h3>
                        <p class="small text-secondary mb-0">Opciones en furgón cerrado o estacas según los requerimientos de tu mercancía.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- e) Formulario de Cotización / Contacto --}}
    <section id="cotizar" class="py-5" style="background-color: #f8fafc;">
        <div class="container py-lg-4">
            <div class="row gy-5 align-items-start">
                <div class="col-lg-5">
                    <span class="text-trp-orange fw-bold text-uppercase small" style="letter-spacing: 0.08em;">Cotización Rápida</span>
                    <h2 class="fw-bold text-dark mt-2 mb-3">Solicita tu cotización de transporte de carga</h2>
                    <p class="text-secondary mb-4">
                        Cuéntanos el origen, destino y tipo de mercancía. Nuestro equipo comercial revisará tu solicitud en nuestro sistema interno y te responderá con la mejor alternativa logística.
                    </p>

                    <div class="d-flex flex-column gap-3">
                        <div class="d-flex align-items-start gap-3">
                            <div class="service-icon flex-shrink-0" style="width: 42px; height: 42px; font-size: 1.1rem;">
                                <i class="bi bi-check2-circle"></i>
                            </div>
                            <div>
                                <div class="fw-semibold text-dark">Respuesta directa y sin intermediarios</div>
                                <div class="small text-secondary">Atención por nuestro equipo comercial y operativo en Colombia.</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-start gap-3">
                            <div class="service-icon orange flex-shrink-0" style="width: 42px; height: 42px; font-size: 1.1rem;">
                                <i class="bi bi-whatsapp"></i>
                            </div>
                            <div>
                                <div class="fw-semibold text-dark">¿Necesitas atención inmediata?</div>
                                <div class="small text-secondary">
                                    Escríbenos directamente a
                                    <a href="{{ $whatsappHref }}" target="_blank" rel="noopener noreferrer" class="fw-semibold text-success text-decoration-none">WhatsApp &rarr;</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="quote-card p-4 p-lg-5">
                        @if (session('inquiry_success'))
                            <div class="alert alert-success d-flex align-items-center gap-2 rounded-3 mb-4" role="alert">
                                <i class="bi bi-check-circle-fill fs-5 flex-shrink-0"></i>
                                <div>{{ session('inquiry_success') }}</div>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger rounded-3 mb-4" role="alert">
                                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Revisa los siguientes campos:</div>
                                <ul class="mb-0 small ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('public.inquiries.store') }}" method="POST" novalidate>
                            @csrf

                            {{-- Honeypot anti-spam --}}
                            <div class="trp-honeypot" aria-hidden="true">
                                <label for="website_url">No llenar este campo</label>
                                <input type="text" id="website_url" name="website_url" tabindex="-1" autocomplete="off" value="">
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="full_name" class="form-label fw-semibold small">Nombre completo <span class="text-danger">*</span></label>
                                    <input
                                        type="text"
                                        id="full_name"
                                        name="full_name"
                                        value="{{ old('full_name') }}"
                                        required
                                        class="form-control form-control-lg fs-6 @error('full_name') is-invalid @enderror"
                                        placeholder="Ej. Juan Pérez"
                                    >
                                    @error('full_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="company_name" class="form-label fw-semibold small">Empresa (opcional)</label>
                                    <input
                                        type="text"
                                        id="company_name"
                                        name="company_name"
                                        value="{{ old('company_name') }}"
                                        class="form-control form-control-lg fs-6 @error('company_name') is-invalid @enderror"
                                        placeholder="Ej. Comercializadora SAS"
                                    >
                                    @error('company_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="phone" class="form-label fw-semibold small">Teléfono / WhatsApp <span class="text-danger">*</span></label>
                                    <input
                                        type="tel"
                                        id="phone"
                                        name="phone"
                                        value="{{ old('phone') }}"
                                        required
                                        class="form-control form-control-lg fs-6 @error('phone') is-invalid @enderror"
                                        placeholder="Ej. 300 123 4567"
                                    >
                                    @error('phone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="email" class="form-label fw-semibold small">Correo electrónico <span class="text-danger">*</span></label>
                                    <input
                                        type="email"
                                        id="email"
                                        name="email"
                                        value="{{ old('email') }}"
                                        required
                                        class="form-control form-control-lg fs-6 @error('email') is-invalid @enderror"
                                        placeholder="correo@empresa.com"
                                    >
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label for="origin_city" class="form-label fw-semibold small">Ciudad de origen</label>
                                    <input
                                        type="text"
                                        id="origin_city"
                                        name="origin_city"
                                        value="{{ old('origin_city') }}"
                                        class="form-control form-control-lg fs-6 @error('origin_city') is-invalid @enderror"
                                        placeholder="Ej. Bogotá"
                                    >
                                    @error('origin_city')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label for="destination_city" class="form-label fw-semibold small">Ciudad de destino</label>
                                    <input
                                        type="text"
                                        id="destination_city"
                                        name="destination_city"
                                        value="{{ old('destination_city') }}"
                                        class="form-control form-control-lg fs-6 @error('destination_city') is-invalid @enderror"
                                        placeholder="Ej. Medellín"
                                    >
                                    @error('destination_city')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label for="cargo_type" class="form-label fw-semibold small">Tipo de carga</label>
                                    <input
                                        type="text"
                                        id="cargo_type"
                                        name="cargo_type"
                                        value="{{ old('cargo_type') }}"
                                        class="form-control form-control-lg fs-6 @error('cargo_type') is-invalid @enderror"
                                        placeholder="Ej. Paletizada / Seca"
                                    >
                                    @error('cargo_type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <label for="message" class="form-label fw-semibold small">Mensaje o detalles de la carga <span class="text-danger">*</span></label>
                                    <textarea
                                        id="message"
                                        name="message"
                                        rows="4"
                                        required
                                        class="form-control @error('message') is-invalid @enderror"
                                        placeholder="Indica peso aproximado, fecha estimada de cargue o cualquier requerimiento especial..."
                                    >{{ old('message') }}</textarea>
                                    @error('message')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12 pt-2 d-flex flex-wrap gap-3 align-items-center justify-content-between">
                                    <button type="submit" class="btn btn-trp-primary btn-lg fw-semibold px-4 rounded-3">
                                        <i class="bi bi-send me-1"></i> Enviar solicitud
                                    </button>
                                    <span class="small text-secondary">
                                        <i class="bi bi-shield-lock me-1"></i> Tus datos se usan únicamente para atender tu cotización.
                                    </span>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
