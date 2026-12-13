<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportCasesRequest extends FormRequest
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
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt,docx', 'max:5120'],
            'archived_at' => ['required', 'date'],
            'retention_years' => ['nullable', 'integer', 'min:1', 'max:100'],
            'is_permanent' => ['nullable', 'boolean'],
            'box_id' => ['nullable', 'integer', 'exists:boxes,id'],
        ];
    }

    /**
     * Срок обязателен, если не выбрано «постоянно». Проверяем здесь, а не правилом
     * required_unless: чекбокс приходит как boolean и сравнивать его со строкой «1» ненадёжно.
     */
    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->after(function (\Illuminate\Validation\Validator $validator): void {
            if (! $this->boolean('is_permanent') && ! $this->input('retention_years')) {
                $validator->errors()->add('retention_years', 'Укажите срок хранения по умолчанию или отметьте «постоянно».');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Выберите файл с делами.',
            'file.mimes' => 'Нужен файл Excel (xlsx, xls), CSV или Word (docx).',
            'file.max' => 'Файл больше 5 МБ.',
            'archived_at.required' => 'Укажите дату архивации по умолчанию.',
        ];
    }
}
