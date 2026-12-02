<?php

namespace App\Http\Requests\Event;

use App\Http\Requests\ApiRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class DownloadRouteGpxRequest extends ApiRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // generated: GPX dibangun dari GeoJSON terbaru (checkpoint sesuai editan admin); original: file GPX unggahan admin.
            'source' => ['nullable', 'string', 'in:generated,original'],
        ];
    }
}
