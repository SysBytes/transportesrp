@if (request()->routeIs('filament.admin.auth.login'))
    <div style="display: flex; flex-direction: column; align-items: center; gap: 0.75rem; margin-bottom: 0.25rem;">
        <img
            src="{{ asset('logo-trp.png') }}"
            alt="Transportes Ruiz Pino"
            style="height: 92px; width: 92px; object-fit: contain; filter: drop-shadow(0 6px 14px rgba(15, 23, 42, 0.14));"
        >
        <div style="text-align: center; line-height: 1.2;">
            <div style="font-size: 1.1rem; font-weight: 800; color: #0f172a; letter-spacing: -0.01em;">
                Transportes Ruiz Pino
            </div>
            <div style="font-size: 0.75rem; font-weight: 600; color: #43248a; text-transform: uppercase; letter-spacing: 0.08em; margin-top: 0.15rem;">
                Sistema Financiero
            </div>
        </div>
    </div>
@else
    <div style="display: inline-flex; align-items: center; gap: 0.65rem; white-space: nowrap; flex-shrink: 0;">
        <img
            src="{{ asset('favicon.png') }}"
            alt="Transportes Ruiz Pino"
            style="height: 36px; width: 36px; object-fit: contain; flex-shrink: 0;"
        >
        <div style="display: flex; flex-direction: column; line-height: 1.15; white-space: nowrap;">
            <span style="font-size: 0.95rem; font-weight: 800; color: #0f172a; letter-spacing: -0.01em;">
                Transportes Ruiz Pino
            </span>
            <span style="font-size: 0.65rem; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.06em;">
                Sistema Financiero
            </span>
        </div>
    </div>
@endif
