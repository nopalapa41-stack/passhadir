<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() || $this->user()?->isTeacher();
    }

    public function rules(): array
    {
        return [
            'school_name' => ['required', 'string', 'max:255'],
            'school_start_time' => ['required', 'date_format:H:i'],
            'passcode_expiration_seconds' => ['required', 'integer', Rule::in([180, 300, 600, 900])],
            'late_tolerance_enabled' => ['required', 'boolean'],
            'daily_recap_enabled' => ['required', 'boolean'],
        ];
    }
}
