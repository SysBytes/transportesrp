<x-filament-panels::page>
    {{-- Membrete corporativo solo visible al imprimir / exportar PDF --}}
    <div class="trp-print-header">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <img src="{{ asset('logo-trp.png') }}" alt="Transportes Ruiz Pino" style="height: 52px; width: 52px; object-fit: contain;">
            <div>
                <div style="font-size: 1.05rem; font-weight: 800; color: #0f172a;">Transportes Ruiz Pino</div>
                <div style="font-size: 0.78rem; color: #43248a; font-weight: 700;">{{ $this->getActiveTabTitle() }}</div>
            </div>
        </div>
        <div style="text-align: right; font-size: 0.72rem; color: #475569;">
            <div>Período: <strong>{{ $dateFrom ?: 'Inicio' }}</strong> a <strong>{{ $dateTo ?: 'Hoy' }}</strong></div>
            <div>Generado: {{ now()->format('d/m/Y H:i') }}</div>
            <div>Usuario: {{ auth()->user()?->name }}</div>
        </div>
    </div>

    {{-- Barra de filtros espaciosa --}}
    <div class="trp-card trp-no-print">
        <div class="trp-filter-grid">
            <div>
                <label class="trp-filter-label">Desde</label>
                <input
                    type="date"
                    wire:model.live="dateFrom"
                    class="trp-filter-control"
                >
            </div>
            <div>
                <label class="trp-filter-label">Hasta</label>
                <input
                    type="date"
                    wire:model.live="dateTo"
                    class="trp-filter-control"
                >
            </div>
            <div>
                <label class="trp-filter-label">Cuenta Bancaria</label>
                <select wire:model.live="bankAccountId" class="trp-filter-control">
                    <option value="">Todas las permitidas</option>
                    @foreach ($this->getBankAccountOptions() as $id => $label)
                        <option value="{{ $id }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="trp-filter-label">Cliente</label>
                <select wire:model.live="clientId" class="trp-filter-control">
                    <option value="">Todos los clientes</option>
                    @foreach ($this->getClientOptions() as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="trp-filter-label">Placa</label>
                <select wire:model.live="vehicleId" class="trp-filter-control">
                    <option value="">Todas las placas</option>
                    @foreach ($this->getVehicleOptions() as $id => $plate)
                        <option value="{{ $id }}">{{ $plate }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <button type="button" wire:click="resetFilters" class="trp-filter-btn">
                    Limpiar filtros
                </button>
            </div>
        </div>
    </div>

    {{-- Navegación por pestañas --}}
    <div class="trp-tabs-bar trp-no-print">
        <button
            type="button"
            wire:click="setTab('statement')"
            class="trp-tab-btn {{ $activeTab === 'statement' ? 'is-active' : '' }}"
        >
            <x-filament::icon icon="heroicon-o-wallet" class="h-4 w-4" />
            Extracto por Cliente y Bolsillo
        </button>

        <button
            type="button"
            wire:click="setTab('vehicles')"
            class="trp-tab-btn {{ $activeTab === 'vehicles' ? 'is-active' : '' }}"
        >
            <x-filament::icon icon="heroicon-o-truck" class="h-4 w-4" />
            Viajes, Adelantos y Deuda por Placa
        </button>

        <button
            type="button"
            wire:click="setTab('reconciliation')"
            class="trp-tab-btn {{ $activeTab === 'reconciliation' ? 'is-active' : '' }}"
        >
            <x-filament::icon icon="heroicon-o-scale" class="h-4 w-4" />
            Conciliación de Cuenta Bancaria
        </button>
    </div>

    {{-- Pestaña A: Extracto por Cliente y Bolsillo --}}
    @if ($activeTab === 'statement')
        @php
            $statement = $this->getStatementReport();
        @endphp

        <div class="trp-kpi-grid">
            <div class="trp-kpi-card">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b;">Saldo Actual Bolsillos</div>
                <div style="margin-top: 0.35rem; font-size: 1.35rem; font-weight: 800; color: #0f172a;">
                    $ {{ number_format((float) $statement['totals']['current_pockets_balance'], 2, ',', '.') }}
                </div>
            </div>
            <div class="trp-kpi-card">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #047857;">Entradas del Período</div>
                <div style="margin-top: 0.35rem; font-size: 1.35rem; font-weight: 800; color: #047857;">
                    $ {{ number_format((float) $statement['totals']['total_inflows'], 2, ',', '.') }}
                </div>
            </div>
            <div class="trp-kpi-card">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #be123c;">Salidas del Período</div>
                <div style="margin-top: 0.35rem; font-size: 1.35rem; font-weight: 800; color: #be123c;">
                    $ {{ number_format((float) $statement['totals']['total_outflows'], 2, ',', '.') }}
                </div>
            </div>
            <div class="trp-kpi-card">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b;">Movimientos</div>
                <div style="margin-top: 0.35rem; font-size: 1.35rem; font-weight: 800; color: #0f172a;">
                    {{ $statement['totals']['transactions_count'] }}
                </div>
            </div>
        </div>

        <div class="trp-table-card">
            <div class="trp-table-card-header">
                <h3 class="trp-card-title">Saldos por Bolsillo (Filtrados)</h3>
            </div>
            <div style="overflow-x: auto;">
                <table class="trp-report-table">
                    <thead>
                        <tr>
                            <th>Cuenta</th>
                            <th>Bolsillo</th>
                            <th>Cliente / Clasificación</th>
                            <th style="text-align: center;">Estado</th>
                            <th style="text-align: right;">Saldo Actual (COP)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($statement['pockets'] as $pocket)
                            <tr>
                                <td><span class="trp-badge trp-badge-purple">{{ $pocket->bankAccount?->code }}</span></td>
                                <td style="font-weight: 600;">{{ $pocket->name }}</td>
                                <td>
                                    @if ($pocket->is_company_profit)
                                        <span class="trp-badge trp-badge-warning">Utilidad Empresa</span>
                                    @elseif ($pocket->client)
                                        {{ $pocket->client->name }}
                                    @else
                                        <span style="color: #64748b;">Fondo general</span>
                                    @endif
                                </td>
                                <td style="text-align: center;">
                                    <span class="trp-badge {{ $pocket->is_active ? 'trp-badge-success' : 'trp-badge-slate' }}">
                                        {{ $pocket->is_active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td style="text-align: right; font-weight: 700; white-space: nowrap;">$ {{ number_format((float) $pocket->balance, 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 1.75rem; text-align: center; color: #64748b;">No hay bolsillos para los filtros seleccionados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="trp-table-card">
            <div class="trp-table-card-header">
                <h3 class="trp-card-title">Extracto Detallado de Movimientos</h3>
            </div>
            <div style="overflow-x: auto;">
                <table class="trp-report-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Cuenta</th>
                            <th>Bolsillo</th>
                            <th>Tipo</th>
                            <th style="text-align: right;">Monto (COP)</th>
                            <th style="text-align: right;">Saldo Anterior</th>
                            <th style="text-align: right;">Nuevo Saldo</th>
                            <th>Referencia / Usuario</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($statement['transactions'] as $tx)
                            <tr>
                                <td style="white-space: nowrap;">{{ $tx->created_at?->format('d/m/Y H:i') }}</td>
                                <td><span class="trp-badge trp-badge-purple">{{ $tx->bankAccount?->code }}</span></td>
                                <td style="font-weight: 600;">{{ $tx->pocket?->name }}</td>
                                <td>
                                    <span class="trp-badge {{ $tx->type->isInflow() ? 'trp-badge-success' : 'trp-badge-warning' }}">
                                        {{ $tx->type->getLabel() }}
                                    </span>
                                </td>
                                <td style="text-align: right; font-weight: 700; white-space: nowrap;">$ {{ number_format((float) $tx->amount, 2, ',', '.') }}</td>
                                <td style="text-align: right; color: #64748b; white-space: nowrap;">$ {{ number_format((float) $tx->balance_before, 2, ',', '.') }}</td>
                                <td style="text-align: right; font-weight: 600; white-space: nowrap;">$ {{ number_format((float) $tx->balance_after, 2, ',', '.') }}</td>
                                <td>
                                    <div style="font-size: 0.78rem; font-weight: 600; color: #1e293b;">{{ $tx->reference ?: '—' }}</div>
                                    <div style="font-size: 0.74rem; color: #64748b;">{{ $tx->user?->name }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="padding: 1.75rem; text-align: center; color: #64748b;">No hay movimientos registrados para los filtros seleccionados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Pestaña B: Historial de Viajes, Adelantos y Deuda por Placa --}}
    @if ($activeTab === 'vehicles')
        @php
            $vehiclesReport = $this->getVehiclesReport();
        @endphp

        <div class="trp-kpi-grid">
            <div class="trp-kpi-card">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b;">Viajes Activos/Liquidados</div>
                <div style="margin-top: 0.35rem; font-size: 1.35rem; font-weight: 800; color: #0f172a;">
                    {{ $vehiclesReport['totals']['trips_count'] }}
                </div>
            </div>
            <div class="trp-kpi-card">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b;">Total Fletes Pactados</div>
                <div style="margin-top: 0.35rem; font-size: 1.35rem; font-weight: 800; color: #0f172a;">
                    $ {{ number_format((float) $vehiclesReport['totals']['total_freight'], 2, ',', '.') }}
                </div>
            </div>
            <div class="trp-kpi-card">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #047857;">Pagado en Viajes</div>
                <div style="margin-top: 0.35rem; font-size: 1.35rem; font-weight: 800; color: #047857;">
                    $ {{ number_format((float) $vehiclesReport['totals']['total_paid'], 2, ',', '.') }}
                </div>
            </div>
            <div class="trp-kpi-card">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #be123c;">Deuda Pendiente a Placas</div>
                <div style="margin-top: 0.35rem; font-size: 1.35rem; font-weight: 800; color: #be123c;">
                    $ {{ number_format((float) $vehiclesReport['totals']['total_balance_due'], 2, ',', '.') }}
                </div>
            </div>
        </div>

        <div class="trp-table-card">
            <div class="trp-table-card-header">
                <h3 class="trp-card-title">Resumen de Deuda por Placa</h3>
            </div>
            <div style="overflow-x: auto;">
                <table class="trp-report-table">
                    <thead>
                        <tr>
                            <th>Placa</th>
                            <th>Conductor</th>
                            <th>Vinculación</th>
                            <th style="text-align: center;">Viajes</th>
                            <th style="text-align: right;">Fletes (COP)</th>
                            <th style="text-align: right;">Pagado (COP)</th>
                            <th style="text-align: right;">Saldo Pendiente (COP)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($vehiclesReport['by_vehicle'] as $row)
                            <tr>
                                <td><span class="trp-badge trp-badge-purple">{{ $row['plate'] }}</span></td>
                                <td>{{ $row['driver_name'] ?: '—' }}</td>
                                <td><span class="trp-badge trp-badge-slate">{{ $row['ownership_type'] }}</span></td>
                                <td style="text-align: center; font-weight: 600;">{{ $row['trips_count'] }}</td>
                                <td style="text-align: right; white-space: nowrap;">$ {{ number_format((float) $row['total_freight'], 2, ',', '.') }}</td>
                                <td style="text-align: right; color: #047857; font-weight: 600; white-space: nowrap;">$ {{ number_format((float) $row['total_paid'], 2, ',', '.') }}</td>
                                <td style="text-align: right; font-weight: 800; white-space: nowrap; color: {{ (float) $row['total_balance_due'] > 0 ? '#be123c' : '#047857' }};">
                                    $ {{ number_format((float) $row['total_balance_due'], 2, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 1.75rem; text-align: center; color: #64748b;">No hay viajes para los filtros seleccionados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="trp-table-card">
            <div class="trp-table-card-header">
                <h3 class="trp-card-title">Pagos y Adelantos Realizados (Cuentas Autorizadas)</h3>
            </div>
            <div style="overflow-x: auto;">
                <table class="trp-report-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Viaje</th>
                            <th>Placa</th>
                            <th>Tipo Pago</th>
                            <th>Cuenta / Bolsillo</th>
                            <th style="text-align: right;">Monto (COP)</th>
                            <th>Referencia</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($vehiclesReport['payments'] as $payment)
                            <tr>
                                <td style="white-space: nowrap;">{{ $payment->payment_date?->format('d/m/Y') }}</td>
                                <td style="font-weight: 600;">{{ $payment->trip?->trip_code }}</td>
                                <td><span class="trp-badge trp-badge-purple">{{ $payment->vehicle?->plate }}</span></td>
                                <td><span class="trp-badge trp-badge-info">{{ $payment->payment_type?->getLabel() }}</span></td>
                                <td>
                                    <span class="trp-badge trp-badge-slate">{{ $payment->bankAccount?->code }}</span>
                                    <span style="margin-left: 0.35rem; font-size: 0.78rem; color: #475569;">{{ $payment->pocket?->name }}</span>
                                </td>
                                <td style="text-align: right; font-weight: 700; white-space: nowrap;">$ {{ number_format((float) $payment->amount, 2, ',', '.') }}</td>
                                <td style="font-size: 0.78rem; color: #475569;">{{ $payment->reference ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 1.75rem; text-align: center; color: #64748b;">No hay pagos registrados en el período seleccionado.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Pestaña C: Conciliación de Cuenta Bancaria --}}
    @if ($activeTab === 'reconciliation')
        @php
            $reconciliation = $this->getReconciliationReport();
        @endphp

        <div class="trp-kpi-grid">
            <div class="trp-kpi-card">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b;">Saldo en Cuentas</div>
                <div style="margin-top: 0.35rem; font-size: 1.35rem; font-weight: 800; color: #0f172a;">
                    $ {{ number_format((float) $reconciliation['totals']['total_bank_balance'], 2, ',', '.') }}
                </div>
            </div>
            <div class="trp-kpi-card">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b;">Suma de Bolsillos</div>
                <div style="margin-top: 0.35rem; font-size: 1.35rem; font-weight: 800; color: #0f172a;">
                    $ {{ number_format((float) $reconciliation['totals']['total_pockets_sum'], 2, ',', '.') }}
                </div>
            </div>
            <div class="trp-kpi-card">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b;">Diferencia Total (Delta)</div>
                <div style="margin-top: 0.35rem; font-size: 1.35rem; font-weight: 800; color: {{ bccomp($reconciliation['totals']['total_delta'], '0.00', 2) !== 0 ? '#be123c' : '#047857' }};">
                    $ {{ number_format((float) $reconciliation['totals']['total_delta'], 2, ',', '.') }}
                </div>
            </div>
            <div class="trp-kpi-card">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b;">Estado General</div>
                <div style="margin-top: 0.55rem;">
                    @if ($reconciliation['totals']['discrepant_accounts_count'] > 0)
                        <span class="trp-badge trp-badge-danger">
                            {{ $reconciliation['totals']['discrepant_accounts_count'] }} cuenta(s) con descuadre
                        </span>
                    @else
                        <span class="trp-badge trp-badge-success">Conciliación exacta (0 descuadres)</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="trp-table-card">
            <div class="trp-table-card-header">
                <h3 class="trp-card-title">Detalle de Conciliación por Cuenta Bancaria</h3>
            </div>
            <div style="overflow-x: auto;">
                <table class="trp-report-table">
                    <thead>
                        <tr>
                            <th>Cuenta</th>
                            <th>Banco / Número</th>
                            <th style="text-align: right;">Saldo Cuenta</th>
                            <th style="text-align: right;">Suma Bolsillos</th>
                            <th style="text-align: right;">Delta</th>
                            <th style="text-align: right;">Entradas Período</th>
                            <th style="text-align: right;">Salidas Período</th>
                            <th style="text-align: center;">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reconciliation['accounts'] as $account)
                            <tr>
                                <td>
                                    <span class="trp-badge trp-badge-purple">{{ $account['code'] }}</span>
                                    <div style="margin-top: 0.2rem; font-size: 0.78rem; font-weight: 600; color: #1e293b;">{{ $account['name'] }}</div>
                                </td>
                                <td style="font-size: 0.78rem; color: #475569;">
                                    {{ $account['bank_name'] }} · {{ $account['account_number'] }}
                                </td>
                                <td style="text-align: right; font-weight: 700; white-space: nowrap;">$ {{ number_format((float) $account['current_balance'], 2, ',', '.') }}</td>
                                <td style="text-align: right; font-weight: 600; white-space: nowrap;">$ {{ number_format((float) $account['pockets_sum'], 2, ',', '.') }}</td>
                                <td style="text-align: right; font-weight: 800; white-space: nowrap; color: {{ $account['is_discrepant'] ? '#be123c' : '#047857' }};">
                                    $ {{ number_format((float) $account['delta'], 2, ',', '.') }}
                                </td>
                                <td style="text-align: right; color: #047857; white-space: nowrap;">$ {{ number_format((float) $account['period_inflows'], 2, ',', '.') }}</td>
                                <td style="text-align: right; color: #be123c; white-space: nowrap;">$ {{ number_format((float) $account['period_outflows'], 2, ',', '.') }}</td>
                                <td style="text-align: center;">
                                    @if ($account['is_discrepant'])
                                        <span class="trp-badge trp-badge-danger">Descuadre</span>
                                    @else
                                        <span class="trp-badge trp-badge-success">Conciliada</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="padding: 1.75rem; text-align: center; color: #64748b;">No hay cuentas bancarias disponibles para conciliar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-filament-panels::page>
