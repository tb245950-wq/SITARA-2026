<?php

namespace App\Http\Requests\Provisional;

use Illuminate\Foundation\Http\FormRequest;

final class ScheduleAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_active;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer', 'min:1'],
            'service_id' => ['required', 'integer', 'min:1'],
            'practitioner_profile_id' => ['required', 'integer', 'min:1'],
            'assignment_id' => ['required', 'integer', 'min:1'],
            'starts_at' => ['required', 'date'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'buffer_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
        ];
    }
}
