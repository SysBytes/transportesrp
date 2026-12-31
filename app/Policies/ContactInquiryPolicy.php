<?php

namespace App\Policies;

use App\Models\ContactInquiry;
use App\Models\User;

class ContactInquiryPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active;
    }

    public function view(User $user, ContactInquiry $contactInquiry): bool
    {
        return (bool) $user->is_active;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ContactInquiry $contactInquiry): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperador());
    }

    public function delete(User $user, ContactInquiry $contactInquiry): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
