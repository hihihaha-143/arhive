<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShelfRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rack = $this->route('rack');
        $shelfId = $this->route('shelf')?->id;

        return [
            'level' => [
                'required', 'integer', 'min:1', 'max:20',
                Rule::unique('shelves', 'level')
                    ->where('rack_id', $rack?->id)
                    ->ignore($shelfId),
            ],
            'code' => [
                'required', 'string', 'max:16',
                Rule::unique('shelves', 'code')->ignore($shelfId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'level.required' => 'Укажите уровень полки.',
            'level.unique' => 'На этом стеллаже уже есть полка с таким уровнем.',
            'level.min' => 'Уровень начинается с 1.',
            'code.required' => 'Укажите код полки.',
            'code.unique' => 'Полка с таким кодом уже есть.',
        ];
    }
}
