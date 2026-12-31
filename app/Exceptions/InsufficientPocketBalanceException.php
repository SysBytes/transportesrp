<?php

namespace App\Exceptions;

use DomainException;

class InsufficientPocketBalanceException extends DomainException
{
    public static function forPocket(string $pocketName, string $available, string $required): self
    {
        $availableFormatted = number_format((float) $available, 2, ',', '.');
        $requiredFormatted = number_format((float) $required, 2, ',', '.');

        return new self(
            "Saldo insuficiente en el bolsillo \"{$pocketName}\". Disponible: \$ {$availableFormatted} COP, requerido: \$ {$requiredFormatted} COP."
        );
    }
}
