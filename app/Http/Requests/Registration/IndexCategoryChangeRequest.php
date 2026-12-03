<?php

namespace App\Http\Requests\Registration;

use App\Enums\CategoryChangeStatus;
use App\Enums\CategoryChangeType;
use App\Enums\UserRole;
use App\Http\Requests\AdminRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class IndexCategoryChangeRequest extends AdminRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ($user->hasRole(UserRole::Runner->value) || parent::authorize());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_column(CategoryChangeStatus::cases(), 'value'))],
            'type' => ['nullable', 'string', 'in:'.implode(',', array_column(CategoryChangeType::cases(), 'value'))],
            'search' => ['nullable', 'string', 'max:255'],
            'event_id' => ['nullable', 'uuid'],
            'registration_id' => ['nullable', 'uuid'],
        ];
    }
}
