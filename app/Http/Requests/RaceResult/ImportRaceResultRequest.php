<?php

namespace App\Http\Requests\RaceResult;

use App\Http\Requests\ApiRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class ImportRaceResultRequest extends ApiRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'File race result wajib diunggah.',
            'file.mimes' => 'File harus berformat .xlsx atau .csv.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ];
    }
}
