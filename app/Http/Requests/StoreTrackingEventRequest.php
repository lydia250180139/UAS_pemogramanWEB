<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreTrackingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR) ?? false;
    }

    public function rules(): array
    {
        return [
            'event_type' => ['required', 'string', 'max:40'],
            'event_time' => ['required', 'date'],
            'location_name' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string', 'max:2000'],
            'is_exception' => ['nullable', 'boolean'],
            'estimated_arrival' => ['nullable', 'date'],
            'delay_reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
