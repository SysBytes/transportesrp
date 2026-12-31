<?php

namespace Database\Seeders;

use App\Actions\Users\SyncUserBankAccountsAction;
use App\Enums\UserRole;
use App\Models\BankAccount;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(SyncUserBankAccountsAction $syncUserBankAccounts): void
    {
        $accounts = BankAccount::query()
            ->whereIn('code', ['CTA1', 'CTA2'])
            ->pluck('id', 'code');

        $cta1Id = $accounts->get('CTA1');
        $cta2Id = $accounts->get('CTA2');

        $users = [
            [
                'email' => 'admin@transporteruizpino.com',
                'name' => 'Administrador General',
                'role' => UserRole::Admin,
                'is_active' => true,
                'account_ids' => array_values(array_filter([$cta1Id, $cta2Id])),
            ],
            [
                'email' => 'operador@transporteruizpino.com',
                'name' => 'Operador Financiero',
                'role' => UserRole::Operador,
                'is_active' => true,
                'account_ids' => array_values(array_filter([$cta1Id])),
            ],
            [
                'email' => 'consulta@transporteruizpino.com',
                'name' => 'Usuario Consulta',
                'role' => UserRole::Consulta,
                'is_active' => true,
                'account_ids' => array_values(array_filter([$cta2Id])),
            ],
        ];

        foreach ($users as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'role' => $data['role'],
                    'is_active' => $data['is_active'],
                    'email_verified_at' => now(),
                ],
            );

            $syncUserBankAccounts->execute($user, $data['account_ids']);
        }
    }
}
