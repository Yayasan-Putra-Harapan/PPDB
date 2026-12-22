<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAlumniRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isParent() ?? false;
    }

    public function rules(): array
    {
        return [
            'mdm_target_unit_id' => ['required', 'integer'],
            'is_boarding' => ['required', 'boolean'],
            'mdm_origin_unit_id' => ['required', 'integer'],
            'nis' => ['required', 'string', 'max:30'],
            'birth_date' => ['required', 'date', 'before:today'],
        ];
    }
}
