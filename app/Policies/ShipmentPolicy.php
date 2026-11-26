<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR, User::ROLE_CUSTOMER);
    }

    public function view(User $user, Shipment $shipment): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        return $user->isCustomer() && (int) $shipment->customer_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR);
    }

    public function update(User $user, Shipment $shipment): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $user->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR);
    }

    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function addTracking(User $user, Shipment $shipment): bool
    {
        return $user->is_active && $user->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR);
    }

    public function manageException(User $user, Shipment $shipment): bool
    {
        return $user->is_active && $user->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR);
    }
}
