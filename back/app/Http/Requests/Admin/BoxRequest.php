<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BoxRequest extends FormRequest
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
        $boxId = $this->route('box')?->id;

        return [
            'code' => [
                'required', 'string', 'max:64',
                Rule::unique('boxes', 'code')->ignore($boxId),
            ],
            'shelf_id' => ['nullable', 'integer', 'exists:shelves,id'],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
            'capacity_pages' => ['required', 'integer', 'min:1', 'max:20000'],
            'floor_note' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Укажите код коробки.',
            'code.unique' => 'Коробка с таким кодом уже существует.',
            'capacity_pages.required' => 'Укажите ёмкость коробки в страницах.',
            'capacity_pages.min' => 'Ёмкость должна быть больше нуля.',
            'capacity_pages.max' => 'Ёмкость выглядит нереальной.',
            'shelf_id.exists' => 'Такой полки нет.',
            'floor_note.max' => 'Пометка о месте слишком длинная.',
        ];
    }
}
