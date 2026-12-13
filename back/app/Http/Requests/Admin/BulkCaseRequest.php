<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkCaseRequest extends FormRequest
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
        return [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:cases,id'],
            'action' => ['required', Rule::in(['move_box', 'to_floor', 'clear_place', 'status', 'retention', 'delete', 'restore'])],
            'with_volumes' => ['boolean'],
            'box_id' => ['required_if:action,move_box', 'required_if:action,to_floor', 'nullable', 'integer', 'exists:boxes,id'],
            'status' => ['required_if:action,status', 'nullable', Rule::in(array_keys(\App\Models\ArchiveCase::STATUSES))],
            'retention_years' => ['nullable', 'integer', 'min:1', 'max:100'],
            'is_permanent' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ids.required' => 'Ничего не выбрано.',
            'box_id.required_if' => 'Выберите коробку.',
            'status.required_if' => 'Выберите статус.',
        ];
    }
}
