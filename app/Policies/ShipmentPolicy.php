<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            UserRole::ADMIN,
            UserRole::OPERATOR,
            UserRole::CUSTOMER,
        ], true);
    }

    public function view(User $user, Shipment $shipment): bool
    {
        if (in_array($user->role, [UserRole::ADMIN, UserRole::OPERATOR], true)) {
            return true;
        }

        return $user->isCustomer() && $shipment->customer_id === $user->id;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [UserRole::ADMIN, UserRole::OPERATOR], true);
    }

    public function update(User $user, Shipment $shipment): bool
    {
        return in_array($user->role, [UserRole::ADMIN, UserRole::OPERATOR], true);
    }

    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->isAdmin();
    }

    public function updateStatus(User $user, Shipment $shipment): bool
    {
        return in_array($user->role, [UserRole::ADMIN, UserRole::OPERATOR], true);
    }

    public function addTracking(User $user, Shipment $shipment): bool
    {
        return in_array($user->role, [UserRole::ADMIN, UserRole::OPERATOR], true);
    }

    public function manageException(User $user, Shipment $shipment): bool
    {
        return in_array($user->role, [UserRole::ADMIN, UserRole::OPERATOR], true);
    }
}
