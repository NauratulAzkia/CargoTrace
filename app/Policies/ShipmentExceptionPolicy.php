<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ShipmentException;
use App\Models\User;

class ShipmentExceptionPolicy
{
    public function view(User $user, ShipmentException $exception): bool
    {
        if (in_array($user->role, [UserRole::ADMIN, UserRole::OPERATOR], true)) {
            return true;
        }

        return $user->isCustomer() && $exception->shipment?->customer_id === $user->id;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [UserRole::ADMIN, UserRole::OPERATOR], true);
    }

    public function update(User $user, ShipmentException $exception): bool
    {
        return in_array($user->role, [UserRole::ADMIN, UserRole::OPERATOR], true);
    }

    public function resolve(User $user, ShipmentException $exception): bool
    {
        return in_array($user->role, [UserRole::ADMIN, UserRole::OPERATOR], true);
    }
}
