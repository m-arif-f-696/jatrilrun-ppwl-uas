<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\RunnerRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends RunnerRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'event_id' => ['required', 'uuid', 'exists:events,id'],
            // Kategori harus milik event yang dipilih.
            'category_id' => [
                'required',
                'uuid',
                Rule::exists('categories', 'id')->where('event_id', $this->input('event_id')),
            ],
        ];
    }
}
