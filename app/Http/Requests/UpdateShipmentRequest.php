<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR) ?? false;
    }

    public function rules(): array
    {
        $currencies = array_keys(config('nextrack.currencies', []));

        return [
            'customer_id' => ['sometimes', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_CUSTOMER)],
            'operator_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('role', [User::ROLE_ADMIN, User::ROLE_OPERATOR])],
            'carrier_id' => ['sometimes', 'integer', 'exists:carriers,id'],
            'origin_location_id' => ['sometimes', 'integer', 'exists:locations,id'],
            'destination_location_id' => ['sometimes', 'integer', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => ['sometimes', 'string', 'max:100'],
            'cargo_description' => ['sometimes', 'string', 'max:2000'],
            'weight' => ['sometimes', 'numeric', 'min:0.01', 'max:9999999'],
            'volume' => ['sometimes', 'numeric', 'min:0.01', 'max:9999999'],
            'cargo_value' => ['sometimes', 'numeric', 'min:0'],
            'cargo_currency' => ['sometimes', 'string', 'size:3', Rule::in($currencies)],
            'shipping_cost' => ['sometimes', 'numeric', 'min:0'],
            'shipping_currency' => ['sometimes', 'string', 'size:3', Rule::in($currencies)],
            'expected_departure' => ['sometimes', 'date'],
            'expected_arrival' => ['sometimes', 'date'],
            'estimated_arrival' => ['nullable', 'date'],
            'current_status' => ['sometimes', 'string'],
            'delay_reason' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
