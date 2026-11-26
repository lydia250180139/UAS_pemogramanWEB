<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    use HasFactory;

    public const STATUS_CREATED = 'CREATED';
    public const STATUS_BOOKED = 'BOOKED';
    public const STATUS_PICKED_UP = 'PICKED_UP';
    public const STATUS_IN_TRANSIT = 'IN_TRANSIT';
    public const STATUS_DELIVERED = 'DELIVERED';

    protected $fillable = [
        'shipment_number',
        'customer_id',
        'operator_id',
        'carrier_id',
        'origin_location_id',
        'destination_location_id',
        'cargo_type',
        'cargo_description',
        'weight',
        'volume',
        'cargo_value',
        'cargo_currency',
        'shipping_cost',
        'shipping_currency',
        'expected_departure',
        'expected_arrival',
        'estimated_arrival',
        'actual_departure',
        'actual_arrival',
        'current_status',
        'is_delayed',
        'delay_hours',
        'delay_severity',
        'delay_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'float',
            'volume' => 'float',
            'cargo_value' => 'float',
            'shipping_cost' => 'float',
            'delay_hours' => 'float',
            'is_delayed' => 'boolean',
            'expected_departure' => 'datetime',
            'expected_arrival' => 'datetime',
            'estimated_arrival' => 'datetime',
            'actual_departure' => 'datetime',
            'actual_arrival' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'carrier_id');
    }

    public function originLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class, 'shipment_id');
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class, 'shipment_id')
            ->orderBy('event_time', 'asc')
            ->orderBy('id', 'asc');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class, 'shipment_id')
            ->orderByDesc('detected_at');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'shipment_id');
    }

    public function isTerminal(): bool
    {
        return in_array($this->current_status, config('nextrack.terminal_statuses', [self::STATUS_DELIVERED]), true);
    }

    public function isOnTime(): ?bool
    {
        if ($this->current_status !== self::STATUS_DELIVERED || $this->actual_arrival === null) {
            return null;
        }

        return $this->actual_arrival->lessThanOrEqualTo($this->expected_arrival);
    }

    public function getLatestTrackingEventAttribute(): ?TrackingEvent
    {
        return $this->trackingEvents->last();
    }
}
