<?php

namespace Database\Seeders;

use App\Enums\BankAccountType;
use App\Models\BankAccount;
use Illuminate\Database\Seeder;

class BankAccountSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'code' => 'CTA1',
                'name' => 'Cuenta Principal Bancolombia',
                'bank_name' => 'Bancolombia',
                'account_number' => '102-000145-89',
                'account_type' => BankAccountType::Corriente,
                'current_balance' => 0.00,
                'is_active' => true,
            ],
            [
                'code' => 'CTA2',
                'name' => 'Cuenta Operativa Davivienda',
                'bank_name' => 'Davivienda',
                'account_number' => '4500-0018-9921',
                'account_type' => BankAccountType::Ahorros,
                'current_balance' => 0.00,
                'is_active' => true,
            ],
        ];

        foreach ($accounts as $account) {
            BankAccount::updateOrCreate(
                ['code' => $account['code']],
                $account,
            );
        }
    }
}
