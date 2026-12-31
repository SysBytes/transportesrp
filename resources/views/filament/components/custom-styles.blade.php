<style>
    /* Entorno Light Mode limpio inspirado en Codebase + identidad Transportes Ruiz Pino */
    body.fi-body {
        background-color: #f1f5f9 !important;
        color: #0f172a;
    }

    /* Topbar elevado con acento superior sutil de marca */
    .fi-topbar nav {
        background-color: #ffffff !important;
        border-top: 3px solid #43248a;
        border-bottom: 1px solid #e2e8f0;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05) !important;
    }

    .fi-topbar-item-label,
    .fi-topbar nav a,
    .fi-topbar nav button {
        white-space: nowrap;
    }

    /* Tarjetas, secciones, tablas y estadísticas nítidas */
    .fi-section,
    .fi-ta-ctn,
    .fi-wi-stats-overview-stat {
        background-color: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 0.85rem !important;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04) !important;
    }

    .fi-wi-stats-overview-stat {
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    }

    .fi-wi-stats-overview-stat:hover {
        transform: translateY(-2px);
        border-color: #cbd5e1 !important;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06) !important;
    }

    /* Encabezados de tabla limpios tipo Codebase */
    .fi-ta-header-cell-label {
        font-size: 0.72rem !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.05em !important;
        color: #475569 !important;
    }

    /* Botón de menú de usuario en esquina superior derecha (estilo Codebase) */
    .trp-user-trigger {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.45rem 0.85rem;
        border-radius: 0.55rem;
        border: 1px solid #cbd5e1;
        background-color: #f8fafc;
        color: #0f172a;
        font-size: 0.875rem;
        font-weight: 600;
        line-height: 1.25;
        transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        cursor: pointer;
    }

    .trp-user-trigger:hover {
        background-color: #ffffff;
        border-color: #43248a;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06);
    }

    .trp-user-name {
        display: inline-block;
        white-space: nowrap;
        max-width: 240px;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Tarjetas de acceso rápido del Escritorio: siempre en 1 sola línea en escritorio */
    .trp-quick-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
    }

    @media (max-width: 767px) {
        .trp-quick-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .trp-quick-tile {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        gap: 0.5rem;
        padding: 1.2rem 1rem;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        text-decoration: none;
        color: #0f172a;
        transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .trp-quick-tile:hover {
        transform: translateY(-2px);
        border-color: #43248a;
        box-shadow: 0 8px 20px rgba(67, 36, 138, 0.1);
    }

    .trp-quick-icon {
        width: 44px;
        height: 44px;
        border-radius: 0.75rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background-color: #f3effc;
        color: #43248a;
    }

    .trp-quick-icon.accent-orange {
        background-color: #fff3eb;
        color: #e86a17;
    }

    .trp-quick-icon.accent-slate {
        background-color: #f1f5f9;
        color: #334155;
    }

    .trp-quick-title {
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #1e293b;
    }

    .trp-quick-sub {
        font-size: 0.75rem;
        color: #64748b;
    }

    /* Pantalla de login limpia */
    .fi-simple-main {
        border: 1px solid #e2e8f0 !important;
        border-top: 4px solid #43248a !important;
        border-radius: 1rem !important;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08) !important;
    }

    .fi-simple-header .fi-logo {
        height: auto !important;
        margin-bottom: 0.5rem;
    }

    /* Badges pastel semánticos de alto contraste */
    .trp-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.18rem 0.55rem;
        border-radius: 9999px;
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.02em;
        white-space: nowrap;
        border: 1px solid transparent;
    }

    .trp-badge-success {
        background-color: #ecfdf5;
        color: #065f46;
        border-color: #a7f3d0;
    }

    .trp-badge-danger {
        background-color: #fff1f2;
        color: #9f1239;
        border-color: #fecdd3;
    }

    .trp-badge-warning {
        background-color: #fff7ed;
        color: #9a3412;
        border-color: #fed7aa;
    }

    .trp-badge-purple {
        background-color: #f3effc;
        color: #43248a;
        border-color: #ddd6fe;
    }

    .trp-badge-info {
        background-color: #eff6ff;
        color: #1e40af;
        border-color: #bfdbfe;
    }

    .trp-badge-slate {
        background-color: #f1f5f9;
        color: #334155;
        border-color: #cbd5e1;
    }

    /* Contenedores, filtros y grillas explícitas (independientes del purge de Tailwind) */
    .trp-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.9rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        padding: 1.5rem;
    }

    .trp-card-header {
        margin-bottom: 1.25rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .trp-card-title {
        font-size: 1rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
        margin: 0;
    }

    .trp-card-subtitle {
        font-size: 0.8rem;
        color: #64748b;
        margin-top: 0.25rem;
    }

    .trp-accounts-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.25rem;
    }

    @media (max-width: 1023px) {
        .trp-accounts-grid {
            grid-template-columns: 1fr;
        }
    }

    .trp-account-box {
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        background-color: #ffffff;
    }

    .trp-account-box-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 1rem 1.25rem;
        background-color: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }

    .trp-filter-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1rem 1.25rem;
        align-items: end;
    }

    @media (min-width: 1280px) {
        .trp-filter-grid {
            grid-template-columns: repeat(6, minmax(0, 1fr));
        }
    }

    @media (max-width: 767px) {
        .trp-filter-grid {
            grid-template-columns: 1fr;
        }
    }

    .trp-filter-label {
        display: block;
        margin-bottom: 0.4rem;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
    }

    .trp-filter-control {
        width: 100%;
        height: 42px;
        padding: 0.5rem 0.85rem;
        border: 1px solid #cbd5e1;
        border-radius: 0.6rem;
        background-color: #ffffff;
        color: #0f172a;
        font-size: 0.875rem;
        line-height: 1.4;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .trp-filter-control:focus {
        outline: none;
        border-color: #43248a;
        box-shadow: 0 0 0 3px rgba(67, 36, 138, 0.12);
    }

    .trp-filter-btn {
        width: 100%;
        height: 42px;
        padding: 0.5rem 1rem;
        border: 1px solid #cbd5e1;
        border-radius: 0.6rem;
        background-color: #f8fafc;
        color: #334155;
        font-size: 0.875rem;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .trp-filter-btn:hover {
        background-color: #f1f5f9;
        border-color: #94a3b8;
    }

    .trp-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
    }

    @media (max-width: 1023px) {
        .trp-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 639px) {
        .trp-kpi-grid {
            grid-template-columns: 1fr;
        }
    }

    .trp-kpi-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        padding: 1.15rem 1.25rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .trp-table-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.9rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .trp-table-card-header {
        padding: 1rem 1.35rem;
        border-bottom: 1px solid #e2e8f0;
        background-color: #ffffff;
    }

    /* Tablas limpias de alta densidad para Dashboard y Reportes */
    .trp-report-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.84rem;
    }

    .trp-report-table thead th {
        padding: 0.75rem 1.15rem;
        text-align: left;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #475569;
        background-color: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .trp-report-table tbody td {
        padding: 0.8rem 1.15rem;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
        vertical-align: middle;
    }

    .trp-report-table tbody tr:nth-child(even) {
        background-color: #fafbfc;
    }

    .trp-report-table tbody tr:hover {
        background-color: #f1f5f9;
    }

    .trp-report-table tfoot td {
        padding: 0.85rem 1.15rem;
        background-color: #f8fafc;
        border-top: 1px solid #cbd5e1;
    }

    /* Pestañas de reportes */
    .trp-tabs-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 0.75rem;
    }

    .trp-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.5rem 0.95rem;
        border-radius: 0.6rem;
        font-size: 0.82rem;
        font-weight: 600;
        color: #475569;
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        white-space: nowrap;
    }

    .trp-tab-btn:hover {
        background-color: #f8fafc;
        color: #0f172a;
        border-color: #cbd5e1;
    }

    .trp-tab-btn.is-active {
        background-color: #43248a;
        color: #ffffff;
        border-color: #43248a;
        box-shadow: 0 2px 6px rgba(67, 36, 138, 0.2);
    }

    /* Membrete corporativo solo visible al imprimir */
    .trp-print-header {
        display: none;
    }

    @media print {
        @page {
            size: landscape;
            margin: 12mm;
        }

        body.fi-body {
            background-color: #ffffff !important;
            color: #000000 !important;
        }

        .fi-topbar,
        .fi-header-actions,
        .fi-breadcrumbs,
        .trp-no-print {
            display: none !important;
        }

        .fi-main {
            padding: 0 !important;
            margin: 0 !important;
            max-width: 100% !important;
        }

        .trp-print-header {
            display: flex !important;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 0.75rem;
            margin-bottom: 1rem;
            border-bottom: 2px solid #43248a;
        }

        .fi-section {
            box-shadow: none !important;
            border: 1px solid #cbd5e1 !important;
            break-inside: avoid;
        }

        .trp-report-table {
            font-size: 0.75rem;
        }

        .trp-report-table thead th,
        .trp-report-table tbody td,
        .trp-report-table tfoot td {
            padding: 0.4rem 0.55rem;
        }
    }
</style>
