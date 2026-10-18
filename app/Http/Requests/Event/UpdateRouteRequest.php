<?php

namespace App\Http\Requests\Event;

use App\Http\Requests\ApiRequest;

class UpdateRouteRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'gpx_file' => ['sometimes', 'nullable', 'string', 'max:255'],
            'distance_km' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'elevation_gain_m' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'elevation_loss_m' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'highest_point_m' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'checkpoints' => ['sometimes', 'nullable', 'array'],
            'checkpoints.*.name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'checkpoints.*.km_location' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'checkpoints.*.type' => ['sometimes', 'nullable', 'string', 'max:50'],
            'checkpoints.*.cut_off_time' => ['sometimes', 'nullable', 'date_format:H:i:s'],
            'checkpoints.*.notes' => ['sometimes', 'nullable', 'string'],
            'checkpoints.*.elevation_m' => ['sometimes', 'nullable', 'integer'],
            'checkpoints.*.lat' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'checkpoints.*.long' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
        ];
    }
}
