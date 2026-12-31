<?php

namespace App\Services;

use App\Exceptions\InvalidLedgerOperationException;
use App\Models\BankAccount;
use App\Models\Pocket;
use App\Models\User;

class PocketService
{
    public function __construct(
        protected BankAccountAccessService $bankAccountAccessService,
    ) {}

    /**
     * Validates access to the target bank account and forces initial balance to 0.00.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function prepareForCreate(array $data, ?User $actor): array
    {
        if (! $actor || ! $actor->is_active || (! $actor->isAdmin() && ! $actor->isOperador())) {
            throw new InvalidLedgerOperationException('No tienes permisos para crear bolsillos.');
        }

        $bankAccountId = $data['bank_account_id'] ?? null;
        $account = $bankAccountId ? BankAccount::query()->find($bankAccountId) : null;

        if (! $account) {
            throw new InvalidLedgerOperationException('La cuenta bancaria seleccionada no existe.');
        }

        if (! $this->bankAccountAccessService->canUserAccessAccount($actor, $account)) {
            throw new InvalidLedgerOperationException(
                "No tienes permisos para crear bolsillos en la cuenta bancaria {$account->code}."
            );
        }

        if (! $account->is_active) {
            throw new InvalidLedgerOperationException(
                "La cuenta bancaria {$account->code} se encuentra inactiva."
            );
        }

        // Balance must only change through LedgerService transactions
        $data['balance'] = '0.00';

        return $data;
    }

    /**
     * Protects bank_account_id and balance from tampered form payloads on update.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function prepareForUpdate(Pocket $pocket, array $data, ?User $actor): array
    {
        if (! $actor || ! $actor->is_active || (! $actor->isAdmin() && ! $actor->isOperador())) {
            throw new InvalidLedgerOperationException('No tienes permisos para modificar bolsillos.');
        }

        $account = $pocket->relationLoaded('bankAccount')
            ? $pocket->bankAccount
            : $pocket->bankAccount()->first();

        if (! $account || ! $this->bankAccountAccessService->canUserAccessAccount($actor, $account)) {
            throw new InvalidLedgerOperationException(
                'No tienes permisos para modificar bolsillos de esta cuenta bancaria.'
            );
        }

        $data['bank_account_id'] = $pocket->bank_account_id;
        unset($data['balance']);

        return $data;
    }
}
