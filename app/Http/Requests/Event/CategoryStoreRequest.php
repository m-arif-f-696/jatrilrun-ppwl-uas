<?php

namespace App\Http\Requests\Event;

use App\Http\Requests\ApiRequest;

class CategoryStoreRequest extends ApiRequest
{
    /**
     * Untuk route POST /events/{id}/categories, event diambil dari path (bukan body).
     */
    protected function prepareForValidation(): void
    {
        if ($this->route('id') !== null) {
            $this->merge(['event_id' => $this->route('id')]);
        }
    }

    public function rules(): array
    {
        return [
            'event_id' => ['required', 'uuid', 'exists:events,id'],
            'category_type_id' => ['nullable', 'uuid', 'exists:category_types,id'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'max_participant' => ['nullable', 'integer', 'min:0'],
            'quota' => ['nullable', 'integer', 'min:0'],
            'mandatory_gears' => ['nullable', 'array'],
            'mandatory_gears.*.name' => ['required', 'string', 'max:255'],
            'mandatory_gears.*.is_required' => ['sometimes', 'boolean'],
        ];
    }
}
