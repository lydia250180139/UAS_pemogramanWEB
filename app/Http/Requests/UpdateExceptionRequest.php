<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR) ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(config('nextrack.exception_statuses', []))],
            'severity' => ['nullable', 'string', Rule::in(config('nextrack.exception_severities', []))],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
            'resolved_at' => ['nullable', 'date'],
        ];
    }
}
