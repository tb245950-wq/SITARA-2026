<?php

namespace App\Http\Requests\Provisional;

use Illuminate\Foundation\Http\FormRequest;

final class AppointmentReasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_active;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:3', 'max:500']];
    }
}
