<x-filament-widgets::widget>
    @php
        $accounts = $this->getAccountsBreakdown();
    @endphp

    <div class="trp-card">
        <div class="trp-card-header">
            <div>
                <h3 class="trp-card-title">
                    Distribución de Saldos por Cuenta y Bolsillo
                </h3>
                <p class="trp-card-subtitle">
                    Desglose consolidado por cliente y utilidades dentro de cada cuenta bancaria asignada.
                </p>
            </div>
        </div>

        @if (empty($accounts))
            <div style="border: 1px dashed #cbd5e1; border-radius: 0.75rem; background-color: #f8fafc; padding: 1.75rem; text-align: center; font-size: 0.875rem; color: #64748b;">
                No tienes cuentas bancarias asignadas actualmente.
            </div>
        @else
            <div class="trp-accounts-grid">
                @foreach ($accounts as $account)
                    @php
                        $accountBalanceFloat = (float) $account['current_balance'];
                    @endphp

                    <div class="trp-account-box">
                        <div class="trp-account-box-header">
                            <div>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <span class="trp-badge trp-badge-purple">{{ $account['code'] }}</span>
                                    <span style="font-size: 0.92rem; font-weight: 700; color: #0f172a;">{{ $account['name'] }}</span>
                                </div>
                                <div style="margin-top: 0.25rem; font-size: 0.76rem; color: #64748b;">
                                    {{ $account['bank_name'] }} · {{ $account['account_number'] }} ({{ $account['account_type'] }})
                                </div>
                            </div>

                            <div style="text-align: right;">
                                <div style="font-size: 0.95rem; font-weight: 800; color: #0f172a;">
                                    $ {{ number_format($accountBalanceFloat, 2, ',', '.') }}
                                </div>
                                <div style="margin-top: 0.3rem;">
                                    @if ($account['is_discrepant'])
                                        <span class="trp-badge trp-badge-danger">
                                            Descuadre: $ {{ number_format((float) $account['delta'], 2, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="trp-badge trp-badge-success">
                                            Conciliada
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if (empty($account['pockets']))
                            <div style="padding: 1.5rem; text-align: center; font-size: 0.8rem; color: #64748b;">
                                Esta cuenta aún no tiene bolsillos creados.
                            </div>
                        @else
                            <div style="overflow-x: auto;">
                                <table class="trp-report-table">
                                    <thead>
                                        <tr>
                                            <th>Bolsillo / Cliente</th>
                                            <th style="text-align: center;">Participación</th>
                                            <th style="text-align: right;">Saldo (COP)</th>
                                            <th style="text-align: right;">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($account['pockets'] as $pocket)
                                            @php
                                                $pocketFloat = (float) $pocket['balance'];
                                                $percentage = $accountBalanceFloat > 0
                                                    ? round(($pocketFloat / $accountBalanceFloat) * 100, 1)
                                                    : 0;
                                            @endphp
                                            <tr>
                                                <td>
                                                    <div style="font-weight: 600; color: #0f172a;">{{ $pocket['name'] }}</div>
                                                    <div style="margin-top: 0.2rem; display: flex; flex-wrap: wrap; align-items: center; gap: 0.35rem; font-size: 0.75rem; color: #64748b;">
                                                        @if ($pocket['is_company_profit'])
                                                            <span class="trp-badge trp-badge-warning">Utilidad Empresa</span>
                                                        @elseif ($pocket['client_name'])
                                                            <span>{{ $pocket['client_name'] }}</span>
                                                        @else
                                                            <span>Fondo general</span>
                                                        @endif

                                                        @if (! $pocket['is_active'])
                                                            <span class="trp-badge trp-badge-slate">Inactivo</span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td style="text-align: center; font-size: 0.78rem; font-weight: 600; color: #475569;">
                                                    {{ number_format($percentage, 1, ',', '.') }}%
                                                </td>
                                                <td style="text-align: right; font-weight: 700; color: #0f172a; white-space: nowrap;">
                                                    $ {{ number_format($pocketFloat, 2, ',', '.') }}
                                                </td>
                                                <td style="text-align: right; white-space: nowrap;">
                                                    <a
                                                        href="{{ $this->getPocketUrl($pocket['id']) }}"
                                                        style="font-size: 0.78rem; font-weight: 600; color: #43248a; text-decoration: none;"
                                                    >
                                                        Ver extracto
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="2" style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #475569;">
                                                Suma de Bolsillos
                                            </td>
                                            <td style="text-align: right; font-size: 0.9rem; font-weight: 800; color: #0f172a; white-space: nowrap;">
                                                $ {{ number_format((float) $account['pockets_sum'], 2, ',', '.') }}
                                            </td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
