<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR) ?? false;
    }

    public function rules(): array
    {
        $currencies = array_keys(config('nextrack.currencies', []));

        return [
            'customer_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', User::ROLE_CUSTOMER)],
            'operator_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('role', [User::ROLE_ADMIN, User::ROLE_OPERATOR])],
            'carrier_id' => ['required', 'integer', 'exists:carriers,id'],
            'origin_location_id' => ['required', 'integer', 'exists:locations,id'],
            'destination_location_id' => ['required', 'integer', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => ['required', 'string', 'max:100'],
            'cargo_description' => ['required', 'string', 'max:2000'],
            'weight' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'volume' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'cargo_value' => ['required', 'numeric', 'min:0'],
            'cargo_currency' => ['required', 'string', 'size:3', Rule::in($currencies)],
            'shipping_cost' => ['required', 'numeric', 'min:0'],
            'shipping_currency' => ['required', 'string', 'size:3', Rule::in($currencies)],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date', 'after:expected_departure'],
            'estimated_arrival' => ['nullable', 'date'],
            'delay_reason' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array'],
            'items.*.item_name' => ['required_with:items', 'string', 'max:255'],
            'items.*.sku' => ['nullable', 'string', 'max:60'],
            'items.*.hs_code' => ['nullable', 'string', 'max:30'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
            'items.*.unit_weight' => ['nullable', 'numeric', 'min:0'],
            'items.*.declared_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.currency_code' => ['nullable', 'string', 'size:3', Rule::in($currencies)],
        ];
    }
}
