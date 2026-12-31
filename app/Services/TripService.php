<?php

namespace App\Services;

use App\Enums\TripStatus;
use App\Exceptions\InvalidTripOperationException;
use App\Models\Trip;
use App\Models\User;

class TripService
{
    public function generateNextTripCode(): string
    {
        $codes = Trip::query()
            ->where('trip_code', 'like', 'VJ-%')
            ->pluck('trip_code');

        $maxNumber = 0;

        foreach ($codes as $code) {
            if (preg_match('/^VJ-(\d+)$/i', (string) $code, $matches) === 1) {
                $number = (int) $matches[1];
                if ($number > $maxNumber) {
                    $maxNumber = $number;
                }
            }
        }

        return sprintf('VJ-%04d', $maxNumber + 1);
    }

    /**
     * Prepares and validates initial financial state for a new trip.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function prepareNewTripData(array $data, ?User $actor): array
    {
        $freight = $this->normalizeAmount($data['freight_value'] ?? 0);

        if (bccomp($freight, '0.00', 2) <= 0) {
            throw new InvalidTripOperationException('El valor del flete acordado debe ser mayor a cero.');
        }

        $rawStatus = $data['status'] ?? TripStatus::Programado->value;
        $requestedStatus = $rawStatus instanceof TripStatus
            ? $rawStatus
            : TripStatus::tryFrom((string) $rawStatus);

        $status = in_array($requestedStatus, [TripStatus::EnRuta, TripStatus::Cancelado], true)
            ? $requestedStatus
            : TripStatus::Programado;

        $tripCode = trim((string) ($data['trip_code'] ?? ''));

        $data['trip_code'] = $tripCode !== '' ? mb_strtoupper($tripCode) : $this->generateNextTripCode();
        $data['freight_value'] = $freight;
        $data['client_charge_value'] = isset($data['client_charge_value']) && $data['client_charge_value'] !== '' && $data['client_charge_value'] !== null
            ? $this->normalizeAmount($data['client_charge_value'])
            : null;
        $data['total_paid'] = '0.00';
        $data['balance_due'] = $status === TripStatus::Cancelado ? '0.00' : $freight;
        $data['status'] = $status->value;
        $data['created_by'] = $actor?->getKey();

        return $data;
    }

    /**
     * Synchronizes balance_due and status when editing a trip without breaking payment integrity.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function syncTripFinancialsBeforeUpdate(Trip $trip, array $data): array
    {
        $paid = bcadd((string) $trip->total_paid, '0', 2);
        $freight = $this->normalizeAmount($data['freight_value'] ?? $trip->freight_value);

        if (bccomp($freight, '0.00', 2) <= 0) {
            throw new InvalidTripOperationException('El valor del flete acordado debe ser mayor a cero.');
        }

        if (bccomp($freight, $paid, 2) < 0) {
            $paidFormatted = number_format((float) $paid, 2, ',', '.');
            throw new InvalidTripOperationException(
                "El valor del flete no puede ser inferior al total ya pagado (\$ {$paidFormatted} COP)."
            );
        }

        $rawStatus = $data['status'] ?? $trip->status->value;
        $requestedStatus = $rawStatus instanceof TripStatus
            ? $rawStatus
            : (TripStatus::tryFrom((string) $rawStatus) ?? $trip->status);

        if ($requestedStatus === TripStatus::Cancelado && bccomp($paid, '0.00', 2) > 0) {
            throw new InvalidTripOperationException('No se puede cancelar un viaje que ya registra adelantos o pagos.');
        }

        if ($requestedStatus === TripStatus::Cancelado) {
            $data['balance_due'] = '0.00';
            $data['status'] = TripStatus::Cancelado->value;
        } else {
            $balanceDue = bcsub($freight, $paid, 2);
            $data['balance_due'] = $balanceDue;

            if (bccomp($balanceDue, '0.00', 2) === 0) {
                $data['status'] = TripStatus::Liquidado->value;
            } elseif (bccomp($paid, '0.00', 2) > 0) {
                $data['status'] = TripStatus::ConAdelanto->value;
            } else {
                $data['status'] = in_array($requestedStatus, [TripStatus::Programado, TripStatus::EnRuta], true)
                    ? $requestedStatus->value
                    : TripStatus::Programado->value;
            }
        }

        $data['freight_value'] = $freight;
        $data['total_paid'] = $paid;
        $data['client_charge_value'] = isset($data['client_charge_value']) && $data['client_charge_value'] !== '' && $data['client_charge_value'] !== null
            ? $this->normalizeAmount($data['client_charge_value'])
            : null;

        return $data;
    }

    protected function normalizeAmount(float|string $amount): string
    {
        $raw = trim((string) $amount);

        if (! is_numeric($raw)) {
            throw new InvalidTripOperationException('El monto ingresado no es un valor numérico válido.');
        }

        return number_format((float) $raw, 2, '.', '');
    }
}
