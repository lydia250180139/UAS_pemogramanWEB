<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;

class NotificationService
{
    public function notify(
        User|int $user,
        ?Shipment $shipment,
        string $type,
        string $title,
        string $message
    ): Notification {
        $userId = $user instanceof User ? $user->id : $user;

        return Notification::create([
            'user_id' => $userId,
            'shipment_id' => $shipment?->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);
    }

    public function notifyShipmentStakeholders(
        Shipment $shipment,
        string $type,
        string $title,
        string $message
    ): void {
        $recipientIds = array_filter(array_unique([
            $shipment->customer_id,
            $shipment->operator_id,
        ]));

        foreach ($recipientIds as $recipientId) {
            $this->notify($recipientId, $shipment, $type, $title, $message);
        }
    }
}
