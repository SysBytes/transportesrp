<?php

namespace App\Actions\Public;

use App\Enums\ContactInquiryStatus;
use App\Models\ContactInquiry;

class CreateContactInquiryAction
{
    /**
     * Persists a new public quote/contact inquiry with initial status `nuevo`.
     *
     * @param  array{
     *     full_name: string,
     *     company_name?: ?string,
     *     phone: string,
     *     email: string,
     *     origin_city?: ?string,
     *     destination_city?: ?string,
     *     cargo_type?: ?string,
     *     message: string
     * }  $data
     */
    public function execute(array $data): ContactInquiry
    {
        return ContactInquiry::query()->create([
            'full_name' => $data['full_name'],
            'company_name' => $data['company_name'] ?? null,
            'phone' => $data['phone'],
            'email' => $data['email'],
            'origin_city' => $data['origin_city'] ?? null,
            'destination_city' => $data['destination_city'] ?? null,
            'cargo_type' => $data['cargo_type'] ?? null,
            'message' => $data['message'],
            'status' => ContactInquiryStatus::Nuevo,
        ]);
    }
}
