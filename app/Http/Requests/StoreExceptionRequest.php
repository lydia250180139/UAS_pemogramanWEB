<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR) ?? false;
    }

    public function rules(): array
    {
        return [
            'exception_type' => ['required', 'string', Rule::in(config('nextrack.exception_types', []))],
            'severity' => ['required', 'string', Rule::in(config('nextrack.exception_severities', []))],
            'location_name' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'detected_at' => ['nullable', 'date'],
            'reason' => ['required', 'string', 'max:2000'],
            'estimated_arrival' => ['nullable', 'date'],
        ];
    }
}
