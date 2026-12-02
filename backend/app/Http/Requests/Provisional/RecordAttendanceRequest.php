<?php

namespace App\Http\Requests\Provisional;

use Illuminate\Foundation\Http\FormRequest;

final class RecordAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_active;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:present,absent,late,excused,no_show'],
            'correction_reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
