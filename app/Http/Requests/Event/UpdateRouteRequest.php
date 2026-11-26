<?php

namespace App\Http\Requests\Event;

use App\Http\Requests\ApiRequest;
use Illuminate\Validation\Rule;

class UpdateRouteRequest extends ApiRequest
{
    /**
     * Tipe checkpoint yang diterima (sesuai enum kolom checkpoints.type).
     *
     * @var list<string>
     */
    private const CHECKPOINT_TYPES = ['Start', 'Checkpoint', 'Aid_Station', 'Finish'];

    /**
     * Rapikan input sebelum divalidasi: bulatkan elevasi, string kosong jadi null,
     * dan lengkapi cut-off "HH:MM" menjadi "HH:MM:SS".
     */
    protected function prepareForValidation(): void
    {
        $data = [];

        foreach (['elevation_gain_m', 'elevation_loss_m', 'highest_point_m'] as $field) {
            if ($this->has($field)) {
                $data[$field] = $this->normalizeInteger($this->input($field));
            }
        }

        if (is_array($this->input('checkpoints'))) {
            $data['checkpoints'] = array_map(function ($checkpoint) {
                if (! is_array($checkpoint)) {
                    return $checkpoint;
                }

                if (array_key_exists('elevation_m', $checkpoint)) {
                    $checkpoint['elevation_m'] = $this->normalizeInteger($checkpoint['elevation_m']);
                }

                if (array_key_exists('cut_off_time', $checkpoint)) {
                    $cutOff = is_string($checkpoint['cut_off_time']) ? trim($checkpoint['cut_off_time']) : $checkpoint['cut_off_time'];
                    // Kosong atau placeholder strip ("—", "-") dianggap tidak ada cut-off.
                    $isBlank = $cutOff === '' || (is_string($cutOff) && preg_match('/^[\x{2014}\x{2013}-]+$/u', $cutOff) === 1);
                    $checkpoint['cut_off_time'] = $isBlank ? null : $cutOff;

                    if (is_string($checkpoint['cut_off_time']) && preg_match('/^\d{1,3}:[0-5]\d$/', $checkpoint['cut_off_time'])) {
                        $checkpoint['cut_off_time'] .= ':00';
                    }
                }

                return $checkpoint;
            }, $this->input('checkpoints'));
        }

        $this->merge($data);
    }

    public function rules(): array
    {
        return [
            'gpx_file' => ['sometimes', 'nullable', 'string', 'starts_with:temp/', 'max:255'],
            'distance_km' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999.99'],
            'elevation_gain_m' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'elevation_loss_m' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'highest_point_m' => ['sometimes', 'nullable', 'integer'],
            'checkpoints' => ['sometimes', 'nullable', 'array'],
            'checkpoints.*.name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'checkpoints.*.km_location' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999.99'],
            'checkpoints.*.type' => ['sometimes', 'nullable', 'string', Rule::in(self::CHECKPOINT_TYPES)],
            // Batas waktu berupa durasi dari start (bisa > 24 jam untuk ultra): HH:MM:SS, jam 1-3 digit.
            'checkpoints.*.cut_off_time' => ['sometimes', 'nullable', 'string', 'regex:/^\d{1,3}:[0-5]\d:[0-5]\d$/'],
            'checkpoints.*.notes' => ['sometimes', 'nullable', 'string'],
            'checkpoints.*.elevation_m' => ['sometimes', 'nullable', 'integer'],
            'checkpoints.*.lat' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'checkpoints.*.long' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'checkpoints.*.cut_off_time.regex' => 'Cut-off time harus berformat HH:MM atau HH:MM:SS.',
            'checkpoints.*.type.in' => 'Tipe checkpoint harus salah satu dari: Start, Checkpoint, Aid_Station, Finish.',
        ];
    }

    /**
     * Angka desimal dibulatkan ke integer; nilai kosong/non-numerik dibiarkan agar divalidasi apa adanya.
     */
    private function normalizeInteger(mixed $value): mixed
    {
        if ($value === '' || $value === null) {
            return null;
        }

        return is_numeric($value) ? (int) round((float) $value) : $value;
    }
}
