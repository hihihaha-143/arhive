<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreArchiveRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'applicant_lastname' => ['required', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'case_description' => ['required', 'string', 'max:1000'],
            'needed_until' => ['nullable', 'date', 'after_or_equal:today'],
            'reason' => ['nullable', 'string', 'max:2000'],
            // Honeypot: люди это поле не видят, боты заполняют.
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'applicant_lastname.required' => 'Укажите свою фамилию или ФИО.',
            'applicant_lastname.max' => 'Слишком длинное ФИО.',
            'case_description.required' => 'Напишите, какое дело нужно поднять.',
            'case_description.max' => 'Опишите дело короче — до 1000 символов.',
            'needed_until.date' => 'Дата указана неверно.',
            'needed_until.after_or_equal' => 'Срок не может быть в прошлом.',
            'department_id.exists' => 'Такого отдела нет в справочнике.',
            'reason.max' => 'Причина слишком длинная.',
        ];
    }
}
