<?php

namespace App\Exceptions;

use LogicException;

class ImmutableLedgerException extends LogicException
{
    public static function cannotModify(): self
    {
        return new self('Los movimientos del libro contable son inmutables y no pueden ser modificados.');
    }

    public static function cannotDelete(): self
    {
        return new self('Los movimientos del libro contable son inmutables y no pueden ser eliminados.');
    }
}
